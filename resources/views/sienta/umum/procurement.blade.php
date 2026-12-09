@extends('layouts.app')
@section('title', 'Pengadaan | SIENTA')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    // Data barang untuk JS (baris usulan) — kunci = id barang
    $catalog = $items->mapWithKeys(fn ($i) => [$i->id => [
        'nama' => $i->nama, 'satuan' => $i->satuan, 'harga' => $i->harga,
        'info' => "Stok {$i->stok} / min {$i->stok_min} {$i->satuan}",
    ]]);
    $oldLines = array_values(array_filter((array) old('items', []), fn ($l) => ! empty($l['id'])));
@endphp
@section('content')
    <div class="pagetitle">
        <h1>Pengadaan Barang</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                <li class="breadcrumb-item active">Pengadaan</li>
            </ol>
        </nav>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $errors->first() }}</div>
        @endif
        <div class="row g-4 rj-layout mb-4">
            {{-- Form usulan: kosong, barang ditambahkan manual --}}
            <div class="col-xl-7">
                <form class="card h-100 mb-0" method="POST" action="{{ route('umum.sienta.procurement.store') }}" id="se-proc-form">
                    @csrf
                    <div class="rj-summary-head">
                        <h6 class="mb-0"><i class="bi bi-cart-plus me-1"></i>Buat Usulan Pengadaan</h6>
                        <small>Tambahkan barang yang akan diadakan beserta jumlahnya</small>
                    </div>

                    <div class="d-flex gap-2 mb-3">
                        <div class="flex-grow-1 min-w-0">
                            <select class="form-select" id="se-pick" aria-label="Pilih barang">
                                <option value="">Pilih barang…</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->nama }} ({{ $item->satuan }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="btn btn-secondary text-nowrap" id="se-pick-add"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
                    </div>

                    <div id="se-proc-list"></div>
                    <div class="se-empty" id="se-proc-empty"><i class="bi bi-basket"></i>Belum ada barang. Pilih barang di atas atau dari daftar <strong>Perlu Diadakan</strong>.</div>

                    <div class="se-proc-total mt-2" id="se-proc-total-row">
                        <span class="small text-muted"><i class="bi bi-calculator me-1"></i>Estimasi total · <span id="se-proc-count">0</span> jenis, <span id="se-proc-units">0</span> unit</span>
                        <strong id="se-proc-total">Rp 0</strong>
                    </div>

                    <div class="mt-3">
                        <label class="form-label small fw-semibold" for="se-kak">Keterangan / KAK singkat</label>
                        <textarea id="se-kak" name="keterangan" rows="2" maxlength="1000" class="form-control" placeholder="Mis. pemenuhan stok persediaan Triwulan I">{{ old('keterangan') }}</textarea>
                    </div>
                    <button class="btn btn-primary w-100 mt-3" id="se-proc-submit" disabled><i class="bi bi-send me-1"></i>Buat Usulan Pengadaan</button>
                </form>
            </div>

            {{-- Informasi: barang yang perlu diadakan --}}
            <div class="col-xl-5">
                <div class="card h-100 mb-0">
                    <div class="se-card-head">
                        <h5 class="card-title">Perlu Diadakan</h5>
                        <span class="se-period-chip"><i class="bi bi-exclamation-triangle"></i>{{ $needs->count() }} barang</span>
                    </div>
                    <p class="small text-muted mb-3">Barang aktif dengan stok di bawah atau sama dengan batas minimum. Kebutuhan dihitung agar stok kembali dua kali batas minimum.</p>
                    <div class="se-need-list">
                        @forelse ($needs as $item)
                            @php($need = max(1, $item->stok_min * 2 - $item->stok))
                            <div class="se-need">
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-truncate">{{ $item->nama }}</div>
                                    <div class="se-bar {{ $item->stockTone() }} my-1"><span style="width: {{ $item->stockPercent() }}%"></span></div>
                                    <small class="text-muted">Stok <strong class="{{ $item->stok === 0 ? 'text-danger' : 'text-warning' }}">{{ $item->stok }}</strong> / min {{ $item->stok_min }} {{ $item->satuan }} · butuh ±{{ $need }} <span class="text-nowrap">(≈ {{ $rp($need * $item->harga) }})</span></small>
                                    @if ($pending->has($item->id))
                                        <small class="d-block text-info"><i class="bi bi-hourglass-split"></i> Sudah diusulkan di <span class="rj-mono">{{ $pending[$item->id] }}</span></small>
                                    @endif
                                </div>
                                <button type="button" class="btn btn-sm btn-secondary text-nowrap" data-need="{{ $item->id }}" data-qty="{{ $need }}" title="Tambahkan ke usulan"><i class="bi bi-plus-lg"></i> Usulkan</button>
                            </div>
                        @empty
                            <div class="se-empty"><i class="bi bi-check2-circle"></i>Semua stok di atas batas minimum.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Daftar usulan: lebar penuh agar kolom tidak terlipat --}}
        <div class="card">
            <div class="se-card-head"><h5 class="card-title">Daftar Usulan Pengadaan</h5></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Kode</th><th>Asal Usulan</th><th>Barang</th><th class="text-end">Estimasi</th><th>Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($proposals as $p)
                            <tr>
                                <td class="text-nowrap"><a href="{{ route('umum.sienta.procurement.show', $p) }}" class="rj-mono">{{ $p->kode }}</a><small class="d-block text-muted">{{ $p->created_at->translatedFormat('d M Y') }}</small></td>
                                <td style="min-width: 180px">{{ $p->sourceLabel() }}</td>
                                <td class="text-nowrap">{{ $p->lines->count() }} jenis · {{ $p->lines->sum('jumlah') }} unit</td>
                                <td class="text-end text-nowrap">{{ $rp($p->total()) }}</td>
                                <td class="text-nowrap">@include('sienta._status-badge', ['model' => $p])</td>
                                <td class="text-end"><div class="rj-actions">
                                    <a href="{{ route('umum.sienta.procurement.show', $p) }}" class="btn btn-sm btn-secondary"><i class="bi bi-file-earmark-text"></i> KAK</a>
                                    @if ($p->status === \App\Models\SientaProcurement::MENUNGGU)
                                        <a href="{{ route('umum.sienta.incoming', ['pengadaan' => $p->kode]) }}" class="btn btn-sm btn-primary"><i class="bi bi-box-arrow-in-down"></i> Terima</a>
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="se-empty"><i class="bi bi-cart"></i>Belum ada usulan pengadaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $proposals->links() }}</div>
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
    <style>
        .se-need-list { max-height: 420px; overflow-y: auto; margin: 0 -6px; padding: 0 6px; scrollbar-width: thin; scrollbar-color: #ffd4e5 transparent; }
        .se-need { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px dashed var(--border-color); }
        .se-need:last-child { border-bottom: 0; }
        .se-need .se-bar { height: 5px; }
        .se-need .btn.added { background: linear-gradient(135deg, var(--color-primary), var(--color-secondary)) !important; color: #fff !important; border-color: transparent !important; }
        .se-proc-line { display: grid; grid-template-columns: 1fr 140px 120px 34px; gap: 12px; align-items: center; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 10px; margin-bottom: 8px; background: #fffafd; }
        .se-proc-line .input-group-text { min-width: 58px; justify-content: center; font-size: .78rem; background: #fff9fc; border-color: var(--border-color); color: var(--text-secondary); }
        .se-proc-line .form-control { text-align: right; }
        .se-proc-line .se-del { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #ffe4e6; background: #fff; color: #e11d48; }
        .se-proc-line .se-del:hover { background: #ffe4e6; }
        .se-proc-line .se-sub { text-align: right; font-weight: 600; color: var(--text-primary); font-size: .85rem; white-space: nowrap; }
        .se-proc-line .se-sub small { display: block; font-weight: 400; color: #b59fa8; font-size: .7rem; }
        .se-proc-total { display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; border-radius: 10px; background: linear-gradient(135deg, rgba(255, 132, 186, .1), rgba(153, 194, 255, .12)); }
        .se-proc-total strong { font-size: 1.15rem; color: var(--text-primary); }
        @media (max-width: 576px) { .se-proc-line { grid-template-columns: 1fr 34px; } .se-proc-line .input-group, .se-proc-line .se-sub { grid-column: 1; text-align: left; } }
    </style>
@endpush

@push('scripts')
<script>
(() => {
    const catalog = @json($catalog);
    const list = document.getElementById('se-proc-list');
    const pick = document.getElementById('se-pick');
    const esc = s => String(s).replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
    const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    function sync() {
        const lines = [...list.children];
        lines.forEach((row, i) => row.querySelectorAll('input[data-f]').forEach(inp => { inp.name = `items[${i}][${inp.dataset.f}]`; }));
        let total = 0, units = 0;
        lines.forEach(row => {
            const qty = Math.max(0, +row.querySelector('[data-f=jumlah]').value || 0);
            const sub = qty * catalog[row.dataset.id].harga;
            row.querySelector('[data-sub]').textContent = rp(sub);
            total += sub;
            units += qty;
        });
        document.getElementById('se-proc-total').textContent = rp(total);
        document.getElementById('se-proc-count').textContent = lines.length;
        document.getElementById('se-proc-units').textContent = units;
        document.getElementById('se-proc-empty').classList.toggle('d-none', lines.length > 0);
        document.getElementById('se-proc-total-row').classList.toggle('d-none', lines.length === 0);
        document.getElementById('se-proc-submit').disabled = lines.length === 0;
        const ids = new Set(lines.map(r => r.dataset.id));
        document.querySelectorAll('[data-need]').forEach(b => {
            const added = ids.has(b.dataset.need);
            b.classList.toggle('added', added);
            b.innerHTML = added ? '<i class="bi bi-check2"></i> Diusulkan' : '<i class="bi bi-plus-lg"></i> Usulkan';
        });
    }

    function add(id, qty = 1) {
        if (!catalog[id]) return;
        const existing = list.querySelector(`[data-id="${id}"]`);
        if (existing) { existing.querySelector('[data-f=jumlah]').focus(); return; }
        const it = catalog[id];
        list.insertAdjacentHTML('beforeend', `<div class="se-proc-line" data-id="${esc(id)}">
            <div class="min-w-0"><div class="fw-semibold small text-truncate">${esc(it.nama)}</div><small class="text-muted">${esc(it.info)}</small></div>
            <div class="input-group input-group-sm">
                <input type="hidden" data-f="id" value="${esc(id)}">
                <input type="number" data-f="jumlah" class="form-control se-num" min="1" value="${+qty || 1}" aria-label="Jumlah ${esc(it.nama)}" required>
                <span class="input-group-text">${esc(it.satuan)}</span>
            </div>
            <div class="se-sub"><span data-sub>${rp((+qty || 1) * it.harga)}</span><small>@ ${rp(it.harga)}</small></div>
            <button type="button" class="se-del" data-del aria-label="Hapus ${esc(it.nama)}" title="Hapus"><i class="bi bi-trash"></i></button>
        </div>`);
        sync();
    }

    list.addEventListener('input', sync);
    list.addEventListener('click', e => { if (e.target.closest('[data-del]')) { e.target.closest('.se-proc-line').remove(); sync(); } });
    document.getElementById('se-pick-add').addEventListener('click', () => { add(pick.value); pick.value = ''; });
    pick.addEventListener('change', () => { if (pick.value) { add(pick.value); pick.value = ''; } });
    document.querySelectorAll('[data-need]').forEach(b => b.addEventListener('click', () => {
        const row = list.querySelector(`[data-id="${b.dataset.need}"]`);
        row ? (row.remove(), sync()) : add(b.dataset.need, b.dataset.qty);
    }));

    // Kembalikan isian bila validasi gagal
    @json($oldLines).forEach(l => add(String(l.id), l.jumlah));
    sync();
})();
</script>
@endpush
