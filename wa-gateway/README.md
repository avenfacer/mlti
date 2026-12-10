# WA Gateway (Baileys)

Service Node.js kecil untuk mengirim notifikasi WhatsApp dari portal MLTI (saat ini: SIGAP).
Laravel memanggilnya lewat `App\Services\WhatsAppGateway` → `POST /send`.

> Baileys memakai protokol WhatsApp Web (tidak resmi). Gunakan nomor WA khusus kantor,
> jangan nomor pribadi, dan hindari pengiriman massal agar nomor tidak diblokir.

## Instalasi

```bash
cd wa-gateway
npm install
cp .env.example .env      # lalu isi WA_GATEWAY_TOKEN dengan string acak yang panjang
npm start
```

Butuh Node.js 20 atau lebih baru.

> Jalankan **satu** gateway saja: `npm start` di folder ini **atau** `npm run wa` dari root, jangan keduanya.
> Dua gateway dengan sesi yang sama akan saling memutus koneksi WhatsApp. Gateway kedua kini otomatis berhenti
> bila port sudah terpakai.

## Login (scan QR, sekali saja)

1. Jalankan `npm start`.
2. Buka `http://127.0.0.1:3000/qr?token=<WA_GATEWAY_TOKEN>` di browser.
3. Di HP: WhatsApp → **Perangkat tertaut** → **Tautkan perangkat** → scan QR.

Sesi disimpan di folder `auth/`. Bila sesi logout, hapus folder `auth/` lalu ulangi langkah di atas.

## Endpoint

Semua endpoint butuh header `Authorization: Bearer <WA_GATEWAY_TOKEN>` (atau `?token=` untuk dibuka di browser).

| Method | Path      | Keterangan |
|--------|-----------|------------|
| GET    | `/status` | `{connected, me, needs_qr, queued}` |
| GET    | `/qr`     | Halaman QR untuk login |
| GET    | `/groups` | Daftar grup `{id, subject}`. Pakai `id` (`xxx@g.us`) untuk `WA_SIGAP_GROUP` |
| POST   | `/send`   | Body JSON `{"to": "0812... / 62812... / xxx@g.us", "message": "teks"}` → langsung `202` |

`/send` tidak menunggu WhatsApp: pesan masuk ke antrean `data/outbox.json` lalu dikirim **satu per satu sesuai
urutan masuk**. Bila WA sedang reconnect, pesan menunggu dan dikirim begitu tersambung lagi; pesan yang gagal dicoba
ulang di posisinya (maks. `MAX_ATTEMPTS`), jadi urutan "diproses" → "selesai" tidak akan terbalik.

## Konfigurasi Laravel (`.env`)

```dotenv
WA_ENABLED=true
WA_GATEWAY_URL=http://127.0.0.1:3000
WA_GATEWAY_TOKEN=<sama dengan wa-gateway/.env>
# Opsional: bila diisi, pengaduan SIGAP baru hanya dikirim ke grup ini
WA_SIGAP_GROUP=1203630xxxxxxxxx@g.us
```

Laravel meneruskan pesan ke gateway sesaat setelah halaman selesai dimuat (tanpa menunggu worker). Antrean Laravel
(`QUEUE_CONNECTION=database`) hanya dipakai sebagai cadangan bila gateway mati, jadi worker tetap sebaiknya berjalan:
`composer dev` (sudah termasuk `queue:listen`) atau `php artisan queue:work` di server.

## Menjalankan di server (Windows)

Pakai [pm2](https://pm2.keymetrics.io/) (`npm i -g pm2`, lalu `pm2 start index.js --name wa-gateway` dan `pm2 save`)
atau NSSM untuk menjadikannya Windows Service. Biarkan `HOST=127.0.0.1` kecuali Laravel ada di mesin lain.
