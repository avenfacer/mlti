@extends('layouts.app')
@section('title', 'Data Barang | SIENTA')
@php($rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'))
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Data Barang Persediaan</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                    <li class="breadcrumb-item active">Data Barang</li>
                </ol>
            </nav>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#se-item-modal"><i class="bi bi-plus-lg me-1"></i>Tambah Barang</button>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $errors->first() }}</div>
        @endif
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div class="se-filter" role="group" aria-label="Filter kategori">
                        <input type="radio" class="btn-check" name="se-cat" id="cat-all" value="" checked>
                        <label class="btn btn-secondary" for="cat-all">Semua</label>
                        @foreach ($items->pluck('kategori')->unique()->values() as $i => $cat)
                            <input type="radio" class="btn-check" name="se-cat" id="cat-{{ $i }}" value="{{ $cat }}">
                            <label class="btn btn-secondary" for="cat-{{ $i }}">{{ $cat }}</label>
                        @endforeach
                        <input type="radio" class="btn-check" name="se-cat" id="cat-low" value="__low">
                        <label class="btn btn-secondary" for="cat-low"><i class="bi bi-exclamation-triangle"></i> Stok menipis</label>
                    </div>
                    <input type="search" id="se-search" class="form-control" style="max-width: 240px" placeholder="Cari nama / kode" aria-label="Cari barang">
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 rj-table">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Nama Barang</th>
                                <th>Kategori</th>
                                <th style="width: 190px">Stok</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end">Nilai</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $item)
                                <tr data-row data-cat="{{ $item->kategori }}" data-low="{{ $item->isLow() ? 1 : 0 }}" data-text="{{ strtolower($item->kode.' '.$item->nama) }}" class="{{ $item->aktif ? '' : 'opacity-50' }}">
                                    <td><span class="rj-mono">{{ $item->kode }}</span></td>
                                    <td>{{ $item->nama }} @unless ($item->aktif)<span class="badge bg-secondary ms-1">Nonaktif</span>@endunless</td>
                                    <td><span class="rj-chip">{{ $item->kategori }}</span></td>
                                    <td>
                                        <div class="d-flex justify-content-between small mb-1">
                                            <span class="fw-semibold {{ $item->stok === 0 ? 'text-danger' : ($item->isLow() ? 'text-warning' : '') }}">{{ $item->stok }} {{ $item->satuan }}</span>
                                            <span class="text-muted">min {{ $item->stok_min }}</span>
                                        </div>
                                        <div class="se-bar {{ $item->stockTone() }}"><span style="width: {{ $item->stockPercent() }}%"></span></div>
                                    </td>
                                    <td class="text-end text-nowrap">{{ $rp($item->harga) }}</td>
                                    <td class="text-end text-nowrap">{{ $rp($item->harga * $item->stok) }}</td>
                                    <td class="text-center"><div class="rj-actions">
                                        <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#se-item-modal"
                                            data-item="{{ json_encode($item->only(['kode', 'nama', 'kategori', 'satuan', 'stok_min', 'harga'])) }}" data-url="{{ route('umum.sienta.items.update', $item) }}"><i class="bi bi-pencil"></i> Ubah</button>
                                        <a href="{{ route('umum.sienta.reports', ['tab' => 'kartu', 'barang' => $item->id]) }}" class="btn btn-sm btn-secondary" title="Kartu kendali"><i class="bi bi-journal-text"></i></a>
                                        <form method="POST" action="{{ route('umum.sienta.items.toggle', $item) }}" onsubmit="return confirm('{{ $item->aktif ? 'Nonaktifkan barang ini dari katalog?' : 'Aktifkan kembali barang ini?' }}')">
                                            @csrf
                                            <button class="btn btn-sm btn-secondary" title="{{ $item->aktif ? 'Nonaktifkan' : 'Aktifkan' }}"><i class="bi {{ $item->aktif ? 'bi-eye-slash' : 'bi-eye' }}"></i></button>
                                        </form>
                                    </div></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="se-empty"><i class="bi bi-box"></i>Belum ada barang. Klik <strong>Tambah Barang</strong>.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($items->isNotEmpty())
                            <tfoot>
                                <tr>
                                    <td colspan="5" class="text-end">Total nilai persediaan</td>
                                    <td class="text-end text-nowrap">{{ $rp($items->sum(fn ($i) => $i->harga * $i->stok)) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal tambah / ubah barang --}}
    <div class="modal fade" id="se-item-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('umum.sienta.items.store') }}" data-store="{{ route('umum.sienta.items.store') }}">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="se-modal-title">Tambah Barang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-4"><label class="form-label small fw-semibold" for="f-kode">Kode</label><input id="f-kode" name="kode" class="form-control" maxlength="30" required></div>
                        <div class="col-8"><label class="form-label small fw-semibold" for="f-nama">Nama Barang</label><input id="f-nama" name="nama" class="form-control" required></div>
                        <div class="col-6"><label class="form-label small fw-semibold" for="f-kat">Kategori</label>
                            <select id="f-kat" name="kategori" class="form-select">@foreach ($categories as $cat)<option>{{ $cat }}</option>@endforeach</select></div>
                        <div class="col-6"><label class="form-label small fw-semibold" for="f-sat">Satuan</label><input id="f-sat" name="satuan" class="form-control" placeholder="Pcs, Rim, Kotak…" required></div>
                        <div class="col-6"><label class="form-label small fw-semibold" for="f-min">Stok Minimum</label><input id="f-min" type="number" min="0" name="stok_min" class="form-control se-num" value="0" required></div>
                        <div class="col-6"><label class="form-label small fw-semibold" for="f-harga">Harga Satuan (Rp)</label><input id="f-harga" type="number" min="0" name="harga" class="form-control se-num" value="0" required></div>
                        <div class="col-6" data-only-add><label class="form-label small fw-semibold" for="f-awal">Stok Awal</label><input id="f-awal" type="number" min="0" name="stok_awal" class="form-control se-num" value="0"></div>
                    </div>
                    <small class="text-muted d-block mt-3" data-only-edit><i class="bi bi-info-circle"></i> Stok tidak diubah di sini — stok bertambah lewat Barang Masuk dan berkurang lewat permintaan.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush

@push('scripts')
<script>
(() => {
    const rows = [...document.querySelectorAll('[data-row]')];
    function filter() {
        const q = document.getElementById('se-search').value.toLowerCase();
        const cat = document.querySelector('[name=se-cat]:checked').value;
        rows.forEach(r => r.classList.toggle('d-none', !(
            (!cat || (cat === '__low' ? r.dataset.low === '1' : r.dataset.cat === cat)) && r.dataset.text.includes(q))));
    }
    document.getElementById('se-search').addEventListener('input', filter);
    document.querySelectorAll('[name=se-cat]').forEach(r => r.addEventListener('change', filter));

    document.getElementById('se-item-modal').addEventListener('show.bs.modal', e => {
        const btn = e.relatedTarget, form = e.target.querySelector('form');
        const edit = !!btn?.dataset.item;
        form.reset();
        form.action = edit ? btn.dataset.url : form.dataset.store;
        form.elements._method.value = edit ? 'PUT' : 'POST';
        document.getElementById('se-modal-title').textContent = edit ? 'Ubah Barang' : 'Tambah Barang';
        form.querySelectorAll('[data-only-add]').forEach(el => el.classList.toggle('d-none', edit));
        form.querySelectorAll('[data-only-edit]').forEach(el => el.classList.toggle('d-none', !edit));
        if (edit) Object.entries(JSON.parse(btn.dataset.item)).forEach(([k, v]) => { if (form.elements[k]) form.elements[k].value = v; });
    });
})();
</script>
@endpush
