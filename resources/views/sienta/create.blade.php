@extends('layouts.app')
@section('title', 'Permintaan Barang | SIENTA')
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Permintaan Barang Persediaan</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('sienta.create') }}">SIENTA</a></li>
                    <li class="breadcrumb-item active">Buat Permintaan</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('sienta.history') }}" class="btn btn-secondary"><i class="bi bi-clock-history me-1"></i>Riwayat Permintaan</a>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('sienta.store') }}" id="se-form">
            @csrf
            <div class="row g-4 rj-layout">
                {{-- Katalog --}}
                <div class="col-xl-8">
                    <div class="card">
                        <div class="card-body">
                            <div class="rj-step-head mb-3">
                                <span class="rj-step">1</span>
                                <div>
                                    <h6>Pilih barang</h6>
                                    <small>Stok yang tampil adalah stok gudang saat ini. Barang yang stoknya kurang tetap bisa diminta; kekurangannya dapat diajukan ke pengadaan.</small>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                                <div class="se-filter" role="group" aria-label="Filter kategori">
                                    <input type="radio" class="btn-check" name="se-cat" id="cat-all" value="" checked form="se-none">
                                    <label class="btn btn-secondary" for="cat-all">Semua</label>
                                    @foreach ($categories as $i => $cat)
                                        <input type="radio" class="btn-check" name="se-cat" id="cat-{{ $i }}" value="{{ $cat }}" form="se-none">
                                        <label class="btn btn-secondary" for="cat-{{ $i }}">{{ $cat }}</label>
                                    @endforeach
                                </div>
                                <input type="search" id="se-search" class="form-control" style="max-width: 240px" placeholder="Cari nama / kode barang" aria-label="Cari barang" form="se-none">
                            </div>

                            <div class="row g-3" id="se-catalog">
                                @forelse ($items as $item)
                                    <div class="col-md-6 col-xxl-4" data-item data-id="{{ $item->id }}" data-nama="{{ $item->nama }}" data-kode="{{ $item->kode }}" data-cat="{{ $item->kategori }}" data-satuan="{{ $item->satuan }}" data-stok="{{ $item->stok }}">
                                        <div class="se-item {{ $item->stok === 0 ? 'out' : '' }}">
                                            <div class="d-flex gap-2 align-items-start">
                                                <span class="se-item-icon"><i class="bi {{ $item->icon() }}"></i></span>
                                                <div class="flex-grow-1">
                                                    <h6>{{ $item->nama }}</h6>
                                                    <span class="se-meta">{{ $item->kode }} · {{ $item->kategori }}</span>
                                                </div>
                                            </div>
                                            <div>
                                                <div class="d-flex justify-content-between se-meta mb-1">
                                                    <span>Stok</span>
                                                    @if ($item->stok === 0)
                                                        <span class="text-danger fw-semibold">Habis</span>
                                                    @else
                                                        <span class="{{ $item->isLow() ? 'text-warning' : '' }} fw-semibold">{{ $item->stok }} {{ $item->satuan }}</span>
                                                    @endif
                                                </div>
                                                <div class="se-bar {{ $item->stockTone() }}"><span style="width: {{ $item->stockPercent() }}%"></span></div>
                                            </div>
                                            <div class="mt-auto d-flex justify-content-between align-items-center pt-1">
                                                <button type="button" class="btn btn-sm btn-primary" data-add><i class="bi bi-plus-lg"></i> Tambah</button>
                                                <div class="se-qty d-none" data-qty>
                                                    <button type="button" data-step="-1" aria-label="Kurangi">−</button>
                                                    <input type="number" min="0" value="0" class="se-num" aria-label="Jumlah {{ $item->nama }}" form="se-none">
                                                    <button type="button" data-step="1" aria-label="Tambah">+</button>
                                                </div>
                                                <small class="se-meta">per {{ $item->satuan }}</small>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 se-empty"><i class="bi bi-box"></i>Belum ada barang persediaan. Hubungi Tim Umum.</div>
                                @endforelse
                                <div class="col-12 se-empty d-none" id="se-noresult"><i class="bi bi-search"></i>Barang tidak ditemukan.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Ringkasan --}}
                <div class="col-xl-4">
                    <div class="card rj-sticky">
                        <div class="card-body">
                            <div class="rj-summary-head">
                                <h6 class="mb-0"><i class="bi bi-cart3 me-1"></i>Ringkasan Permintaan</h6>
                                <small><span id="se-count">0</span> jenis barang dipilih</small>
                            </div>
                            <div id="se-cart"></div>
                            <div id="se-hidden"></div>

                            <hr>
                            <div class="rj-step-head mb-3">
                                <span class="rj-step">2</span>
                                <div><h6>Data permintaan</h6><small>Diverifikasi oleh Tim Umum (gudang persediaan).</small></div>
                            </div>
                            <dl class="rj-summary mb-2">
                                <dt>Pemohon</dt>
                                <dd>{{ auth()->user()->name }}<small class="d-block text-muted fw-normal">{{ auth()->user()->jabatan }}</small></dd>
                            </dl>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="se-tim">Tim / Ruangan</label>
                                <select id="se-tim" name="team_id" class="form-select" required>
                                    <option value="">Pilih tim…</option>
                                    @foreach ($teams as $team)
                                        <option value="{{ $team->id }}" @selected(old('team_id', auth()->user()->fungsi) == $team->id)>{{ $team->fungsi }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold" for="se-note">Keperluan <span class="text-muted fw-normal">(opsional)</span></label>
                                <textarea id="se-note" name="catatan" rows="2" maxlength="500" class="form-control" placeholder="Mis. untuk kegiatan pencacahan Susenas">{{ old('catatan') }}</textarea>
                            </div>
                            <button class="btn btn-primary w-100" id="se-submit" disabled><i class="bi bi-send me-1"></i>Kirim Permintaan</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush

@push('scripts')
<script>
(() => {
    const cart = new Map();
    const cards = [...document.querySelectorAll('[data-item]')];
    const cartEl = document.getElementById('se-cart');
    const hidden = document.getElementById('se-hidden');
    const esc = s => String(s).replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
    const byId = id => cards.find(el => el.dataset.id === String(id));

    function setQty(card, qty) {
        qty = Math.max(0, Math.min(9999, parseInt(qty, 10) || 0));
        qty ? cart.set(card.dataset.id, qty) : cart.delete(card.dataset.id);
        card.querySelector('.se-item').classList.toggle('in-cart', qty > 0);
        card.querySelector('[data-add]').classList.toggle('d-none', qty > 0);
        card.querySelector('[data-qty]').classList.toggle('d-none', qty === 0);
        card.querySelector('[data-qty] input').value = qty;
        render();
    }

    function render() {
        document.getElementById('se-count').textContent = cart.size;
        document.getElementById('se-submit').disabled = cart.size === 0;
        hidden.innerHTML = '';
        if (!cart.size) {
            cartEl.innerHTML = '<div class="se-empty"><i class="bi bi-basket"></i>Belum ada barang dipilih.</div>';
            return;
        }
        let i = 0;
        cartEl.innerHTML = [...cart].map(([id, qty]) => {
            const c = byId(id).dataset;
            hidden.insertAdjacentHTML('beforeend', `<input type="hidden" name="items[${i}][id]" value="${esc(id)}"><input type="hidden" name="items[${i++}][jumlah]" value="${qty}">`);
            const warn = qty > +c.stok ? `<small class="d-block text-warning"><i class="bi bi-exclamation-circle"></i> Melebihi stok (${c.stok} ${esc(c.satuan)})</small>` : '';
            return `<div class="se-cart-line"><div class="flex-grow-1"><div class="fw-semibold small">${esc(c.nama)}</div>${warn}</div>
                <span class="text-nowrap fw-semibold">${qty} <small class="text-muted fw-normal">${esc(c.satuan)}</small></span>
                <button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove="${esc(id)}" aria-label="Hapus"><i class="bi bi-x-circle"></i></button></div>`;
        }).join('');
    }

    cards.forEach(card => {
        card.querySelector('[data-add]').addEventListener('click', () => setQty(card, 1));
        card.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () =>
            setQty(card, (cart.get(card.dataset.id) || 0) + +b.dataset.step)));
        card.querySelector('[data-qty] input').addEventListener('change', e => setQty(card, e.target.value));
    });
    cartEl.addEventListener('click', e => {
        const b = e.target.closest('[data-remove]');
        if (b) setQty(byId(b.dataset.remove), 0);
    });

    function filter() {
        const q = document.getElementById('se-search').value.toLowerCase();
        const cat = document.querySelector('[name=se-cat]:checked').value;
        let shown = 0;
        cards.forEach(c => {
            const ok = (!cat || c.dataset.cat === cat) && (c.dataset.nama + ' ' + c.dataset.kode).toLowerCase().includes(q);
            c.classList.toggle('d-none', !ok);
            shown += ok;
        });
        document.getElementById('se-noresult').classList.toggle('d-none', shown > 0 || !cards.length);
    }
    document.getElementById('se-search').addEventListener('input', filter);
    document.querySelectorAll('[name=se-cat]').forEach(r => r.addEventListener('change', filter));
    render();
})();
</script>
@endpush
