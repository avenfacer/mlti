// Gateway WhatsApp berbasis Baileys untuk notifikasi portal MLTI.
// Endpoint: GET /status, GET /qr, GET /groups, POST /send — semua memakai token (lihat README.md).
import { Boom } from '@hapi/boom';
import { randomUUID } from 'node:crypto';
import { mkdirSync, readFileSync, renameSync, writeFileSync } from 'node:fs';
import path from 'node:path';
import * as baileys from '@whiskeysockets/baileys';
import express from 'express';
import pino from 'pino';
import QRCode from 'qrcode';

try {
    process.loadEnvFile?.(new URL('./.env', import.meta.url));
} catch {
    // .env opsional; variabel bisa juga diset dari environment.
}

const { DisconnectReason, useMultiFileAuthState, fetchLatestBaileysVersion, Browsers } = baileys;
const makeWASocket = baileys.makeWASocket ?? baileys.default?.default ?? baileys.default;

const HOST = process.env.HOST || '127.0.0.1';
const PORT = Number(process.env.PORT || 3000);
const TOKEN = process.env.WA_GATEWAY_TOKEN || '';
const BASE_DIR = path.dirname(new URL(import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1'));
const AUTH_DIR = process.env.AUTH_DIR || path.join(BASE_DIR, 'auth');
const DATA_DIR = process.env.DATA_DIR || path.join(BASE_DIR, 'data');
const OUTBOX_FILE = path.join(DATA_DIR, 'outbox.json');
const SEND_DELAY_MS = Number(process.env.SEND_DELAY_MS || 300); // jeda antar pesan agar tidak dianggap spam
const MAX_ATTEMPTS = Number(process.env.MAX_ATTEMPTS || 5);
const logger = pino({ level: process.env.LOG_LEVEL || 'info' });

if (!TOKEN) {
    logger.fatal('WA_GATEWAY_TOKEN belum diisi. Salin .env.example ke .env lalu isi token.');
    process.exit(1);
}

let sock = null;
let connected = false;
let lastQr = null;

// ---------------------------------------------------------------------------
// Outbox: pesan diterima langsung (202) lalu dikirim satu per satu sesuai urutan masuk (FIFO).
// Pesan yang gagal dicoba ulang di posisinya sendiri, jadi urutan tidak pernah terbalik.
// Disimpan ke disk agar tidak hilang saat gateway restart atau WA sedang reconnect.
// ---------------------------------------------------------------------------
mkdirSync(DATA_DIR, { recursive: true });
let outbox = [];
try {
    outbox = JSON.parse(readFileSync(OUTBOX_FILE, 'utf8'));
} catch {
    outbox = [];
}

function saveOutbox() {
    const tmp = `${OUTBOX_FILE}.tmp`;
    writeFileSync(tmp, JSON.stringify(outbox));
    renameSync(tmp, OUTBOX_FILE);
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
const registeredCache = new Map(); // jid -> boolean, agar onWhatsApp tidak dipanggil tiap pesan
let processing = false;

async function isRegistered(jid) {
    if (!jid.endsWith('@s.whatsapp.net')) return true;
    if (registeredCache.has(jid)) return registeredCache.get(jid);
    const [result] = await sock.onWhatsApp(jid);
    const exists = Boolean(result?.exists);
    registeredCache.set(jid, exists);
    return exists;
}

async function processOutbox() {
    if (processing) return;
    processing = true;
    try {
        while (connected && outbox.length > 0) {
            const item = outbox[0];
            try {
                if (await isRegistered(item.jid)) {
                    await sock.sendMessage(item.jid, { text: item.message });
                    logger.info(`Terkirim ke ${item.jid} (${item.id})`);
                } else {
                    logger.warn(`Nomor ${item.jid} tidak terdaftar di WhatsApp, pesan ${item.id} dibuang.`);
                }
                outbox.shift();
                saveOutbox();
            } catch (err) {
                item.attempts = (item.attempts || 0) + 1;
                if (item.attempts >= MAX_ATTEMPTS) {
                    logger.error(err, `Pesan ${item.id} ke ${item.jid} gagal ${item.attempts}x, dibuang.`);
                    outbox.shift();
                } else {
                    logger.warn(`Gagal kirim ${item.id} (percobaan ${item.attempts}): ${err.message}`);
                    await sleep(2000 * item.attempts);
                }
                saveOutbox();
            }
            if (outbox.length > 0) await sleep(SEND_DELAY_MS);
        }
    } finally {
        processing = false;
    }
}

async function connect() {
    const { state, saveCreds } = await useMultiFileAuthState(AUTH_DIR);
    let version;
    try {
        ({ version } = await fetchLatestBaileysVersion());
    } catch {
        version = undefined; // pakai versi bawaan Baileys
    }

    sock = makeWASocket({
        auth: state,
        version,
        browser: Browsers.ubuntu('MLTI Gateway'),
        logger: logger.child({ module: 'baileys' }, { level: 'warn' }),
        markOnlineOnConnect: false,
        syncFullHistory: false,
    });

    sock.ev.on('creds.update', saveCreds);

    sock.ev.on('connection.update', ({ connection, lastDisconnect, qr }) => {
        if (qr) {
            lastQr = qr;
            logger.info(`QR baru tersedia. Buka http://${HOST}:${PORT}/qr?token=<TOKEN> untuk scan.`);
        }

        if (connection === 'open') {
            connected = true;
            lastQr = null;
            logger.info(`Terhubung sebagai ${sock.user?.id}`);
            processOutbox();
        }

        if (connection === 'close') {
            connected = false;
            const code = new Boom(lastDisconnect?.error)?.output?.statusCode;
            if (code === DisconnectReason.loggedOut) {
                logger.error('Sesi WhatsApp logout. Hapus folder auth lalu jalankan ulang untuk scan QR baru.');
                return;
            }
            if (code === DisconnectReason.connectionReplaced) {
                // Sesi yang sama dibuka di tempat lain (mis. gateway kedua). Jangan rebutan koneksi.
                logger.fatal('Koneksi diambil alih oleh instance lain yang memakai sesi yang sama. Gateway berhenti.');
                process.exit(1);
            }
            logger.warn(`Koneksi terputus (kode ${code}), menyambung ulang...`);
            setTimeout(() => connect().catch((err) => logger.error(err, 'Gagal menyambung ulang')), 3000);
        }
    });
}

/** Normalisasi nomor Indonesia ke JID WhatsApp; ID grup (@g.us) diteruskan apa adanya. */
function toJid(to) {
    const value = String(to || '').trim();
    if (value.endsWith('@g.us') || value.endsWith('@s.whatsapp.net')) {
        return value;
    }

    let digits = value.replace(/\D+/g, '');
    if (digits.startsWith('0')) digits = `62${digits.slice(1)}`;
    else if (digits.startsWith('8')) digits = `62${digits}`;

    return digits.length >= 10 && digits.length <= 15 ? `${digits}@s.whatsapp.net` : null;
}

const app = express();
app.use(express.json({ limit: '100kb' }));

app.use((req, res, next) => {
    const header = req.get('authorization') || '';
    const token = header.startsWith('Bearer ') ? header.slice(7) : req.query.token;
    if (token !== TOKEN) {
        return res.status(401).json({ ok: false, error: 'Token tidak valid.' });
    }
    next();
});

app.get('/status', (req, res) => {
    res.json({
        ok: true,
        connected,
        me: connected ? sock?.user ?? null : null,
        needs_qr: Boolean(lastQr),
        queued: outbox.length,
    });
});

app.get('/qr', async (req, res) => {
    if (connected) {
        return res.type('html').send('<p>WhatsApp sudah terhubung. Tidak perlu scan QR.</p>');
    }
    if (!lastQr) {
        return res.type('html').send('<p>QR belum tersedia, muat ulang halaman ini beberapa detik lagi.</p>');
    }
    const dataUrl = await QRCode.toDataURL(lastQr, { width: 320 });
    res.type('html').send(`<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta http-equiv="refresh" content="20">
<title>Scan QR WhatsApp</title></head><body style="font-family:sans-serif;text-align:center;padding:2rem">
<h2>Scan dengan WhatsApp &rarr; Perangkat tertaut</h2><img src="${dataUrl}" alt="QR WhatsApp">
<p>Halaman memuat ulang otomatis setiap 20 detik.</p></body></html>`);
});

app.get('/groups', async (req, res) => {
    if (!connected) return res.status(503).json({ ok: false, error: 'WhatsApp belum terhubung.' });
    try {
        const groups = await sock.groupFetchAllParticipating();
        res.json({ ok: true, groups: Object.values(groups).map((g) => ({ id: g.id, subject: g.subject })) });
    } catch (err) {
        logger.error(err, 'Gagal mengambil daftar grup');
        res.status(500).json({ ok: false, error: err.message });
    }
});

app.post('/send', (req, res) => {
    const { to, message } = req.body || {};
    if (!to || !message || typeof message !== 'string') {
        return res.status(422).json({ ok: false, error: 'Field "to" dan "message" wajib diisi.' });
    }

    const jid = toJid(to);
    if (!jid) {
        return res.status(422).json({ ok: false, error: 'Nomor tujuan tidak valid.' });
    }

    const item = { id: randomUUID(), jid, message, attempts: 0, created_at: new Date().toISOString() };
    outbox.push(item);
    saveOutbox();
    processOutbox();

    // Langsung dibalas; pengiriman berjalan di belakang sesuai urutan.
    res.status(202).json({ ok: true, queued: true, id: item.id, position: outbox.length, connected });
});

// Sambungkan ke WhatsApp hanya setelah port berhasil dipakai: mencegah dua gateway
// berjalan bersamaan dengan sesi yang sama (keduanya akan saling memutus koneksi).
const server = app.listen(PORT, HOST);
server.on('listening', () => {
    logger.info(`WA gateway berjalan di http://${HOST}:${PORT}`);
    connect().catch((err) => {
        logger.fatal(err, 'Gagal memulai koneksi WhatsApp');
        process.exit(1);
    });
});
server.on('error', (err) => {
    if (err.code === 'EADDRINUSE') {
        logger.fatal(`Port ${PORT} sudah dipakai. Kemungkinan gateway sudah berjalan; hentikan dulu yang lama.`);
    } else {
        logger.fatal(err, 'Server HTTP gagal berjalan');
    }
    process.exit(1);
});
