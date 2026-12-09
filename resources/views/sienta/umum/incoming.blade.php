@extends('layouts.app')
@section('title', 'Barang Masuk | SIENTA')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    // Baris awal: data lama (validasi gagal) → rincian usulan pengadaan → satu baris kosong
    $initial = old('lines') ?? ($procurement
        ? $procurement->lines->map(fn ($l) => ['id' => $l->sienta_item_id, 'jumlah' => $l->jumlah, 'harga' => $l->harga])->all()
        : [['id' => null, 'jumlah' => 1, 'harga' => null]]);
@endphp
@section('content')
    <div class="pagetitle">
        <h1>Barang Masuk</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                <li class="breadcrumb-item active">Barang Masuk</li>
            </ol>
        </nav>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $errors->first() }}</div>
        @endif
        <div class="row g-4 rj-layout">
            <div class="col-xxl-7">
                <form class="card" method="POST" action="{{ route('umum.sienta.incoming.store') }}" id="se-incoming">
                    @csrf
                    @if ($procurement)
                        <input type="hidden" name="sienta_procurement_id" value="{{ $procurement->id }}">
                        <div class="alert alert-info py-2 small"><i class="bi bi-link-45deg me-1"></i>Penerimaan untuk usulan pengadaan <span class="rj-mono">{{ $procurement->kode }}</span>. Usulan otomatis ditandai <strong>Sudah Dibeli</strong> setelah disimpan.</div>
                    @endif
                    <div class="rj-step-head mb-3">
                        <span class="rj-step">1</span>
                        <div><h6>Data kuitansi</h6><small>Bukti pembelian / penerimaan barang.</small></div>
                    </div>
                    <div class="row g-3 mb-4">
                        <div class="col-md-4"><label class="form-label small fw-semibold" for="f-no">No. Kuitansi</label><input id="f-no" name="no_kuitansi" value="{{ old('no_kuitansi') }}" class="form-control" placeholder="KW-{{ now()->format('Y/m') }}/001" required></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold" for="f-tgl">Tanggal Kuitansi</label><input id="f-tgl" type="date" name="tanggal" value="{{ old('tanggal', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold" for="f-src">Sumber / Penyedia</label><input id="f-src" name="sumber" value="{{ old('sumber') }}" class="form-control" list="se-sources" placeholder="Pilih atau ketik" required>
                            <datalist id="se-sources">@foreach ($sources as $s)<option>{{ $s }}</option>@endforeach</datalist></div>
                    </div>

                    <div class="rj-step-head mb-3">
                        <span class="rj-step">2</span>
                        <div><h6>Rincian barang</h6><small>Stok bertambah setelah disimpan; harga satuan menjadi harga terbaru barang.</small></div>
                    </div>
                    <div class="table-responsive mb-3">
                        <table class="table align-middle mb-0" id="se-lines">
                            <thead class="table-light"><tr><th style="min-width: 240px">Barang</th><th style="width: 110px">Jumlah</th><th style="width: 160px">Harga Satuan</th><th class="text-end" style="width: 150px">Subtotal</th><th style="width: 48px"></th></tr></thead>
                            <tbody></tbody>
                            <tfoot><tr><td colspan="3" class="text-end">Total</td><td class="text-end text-nowrap" id="se-total">Rp 0</td><td></td></tr></tfoot>
                        </table>
                    </div>
                    <template id="se-line">
                        <tr>
                            <td><select class="form-select form-select-sm" data-f="id" required>
                                <option value="">Pilih barang…</option>
                                @foreach ($items as $item)<option value="{{ $item->id }}" data-harga="{{ $item->harga }}">{{ $item->nama }} ({{ $item->satuan }})</option>@endforeach
                            </select></td>
                            <td><input type="number" min="1" value="1" class="form-control form-control-sm se-num text-end" data-f="jumlah" required></td>
                            <td><div class="input-group input-group-sm"><span class="input-group-text">Rp</span><input type="number" min="0" class="form-control se-num text-end" data-f="harga" required></div></td>
                            <td class="text-end text-nowrap fw-semibold" data-f="sub">Rp 0</td>
                            <td class="text-center"><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove aria-label="Hapus baris"><i class="bi bi-trash"></i></button></td>
                        </tr>
                    </template>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                        <button type="button" class="btn btn-secondary" id="se-add"><i class="bi bi-plus-lg me-1"></i>Tambah Baris</button>
                        <button class="btn btn-primary"><i class="bi bi-box-arrow-in-down me-1"></i>Simpan Barang Masuk</button>
                    </div>
                </form>
            </div>

            <div class="col-xxl-5">
                <div class="card">
                    <div class="se-card-head"><h5 class="card-title">Riwayat Kuitansi</h5></div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Kuitansi</th><th>Sumber</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @forelse ($receipts as $r)
                                    <tr>
                                        <td class="text-nowrap"><span class="rj-mono">{{ $r->no_kuitansi }}</span><small class="d-block text-muted">{{ $r->tanggal->translatedFormat('d M Y') }}</small></td>
                                        <td>{{ $r->sumber }}<small class="d-block text-muted">{{ $r->lines->count() }} jenis barang{{ $r->procurement ? ' · '.$r->procurement->kode : '' }}</small></td>
                                        <td class="text-end text-nowrap">{{ $rp($r->total()) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="se-empty"><i class="bi bi-receipt"></i>Belum ada barang masuk.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $receipts->links() }}</div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush

@push('scripts')
<script>
(() => {
    const body = document.querySelector('#se-lines tbody'), tpl = document.getElementById('se-line');
    const rp = n => 'Rp ' + n.toLocaleString('id-ID');
    function recalc() {
        let total = 0;
        body.querySelectorAll('tr').forEach((tr, i) => {
            tr.querySelectorAll('[data-f]').forEach(el => { if (el.matches('select, input')) el.name = `lines[${i}][${el.dataset.f}]`; });
            const sub = (+tr.querySelector('[data-f=jumlah]').value || 0) * (+tr.querySelector('[data-f=harga]').value || 0);
            tr.querySelector('[data-f=sub]').textContent = rp(sub);
            total += sub;
        });
        document.getElementById('se-total').textContent = rp(total);
        body.querySelectorAll('[data-remove]').forEach(b => b.disabled = body.children.length === 1);
    }
    function addLine(data = {}) {
        const tr = tpl.content.firstElementChild.cloneNode(true);
        const sel = tr.querySelector('[data-f=id]'), harga = tr.querySelector('[data-f=harga]');
        if (data.id) sel.value = data.id;
        tr.querySelector('[data-f=jumlah]').value = data.jumlah ?? 1;
        harga.value = data.harga ?? (sel.selectedOptions[0]?.dataset.harga ?? '');
        sel.addEventListener('change', () => { harga.value = sel.selectedOptions[0].dataset.harga ?? ''; recalc(); });
        tr.addEventListener('input', recalc);
        tr.querySelector('[data-remove]').addEventListener('click', () => { tr.remove(); recalc(); });
        body.appendChild(tr);
        recalc();
    }
    document.getElementById('se-add').addEventListener('click', () => addLine());
    @json(array_values($initial)).forEach(addLine);
})();
</script>
@endpush
