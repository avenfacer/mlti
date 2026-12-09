@extends('layouts.app')
@section('title', 'KAK '.$procurement->kode.' | SIENTA')
@php($rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'))
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Usulan Pengadaan</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('umum.sienta.procurement') }}">Pengadaan</a></li>
                    <li class="breadcrumb-item active">{{ $procurement->kode }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 se-no-print">
            @if ($procurement->status === \App\Models\SientaProcurement::MENUNGGU)
                <a href="{{ route('umum.sienta.incoming', ['pengadaan' => $procurement->kode]) }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-down me-1"></i>Terima Barang</a>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-secondary"><i class="bi bi-printer me-1"></i>Cetak KAK</button>
        </div>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $errors->first() }}</div>
        @endif
        <div class="row g-4 rj-layout">
            <div class="{{ $procurement->status === \App\Models\SientaProcurement::MENUNGGU ? 'col-xl-8' : 'col-12' }}">
                <div class="card">
                    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
                        <div class="rj-code"><small>Kerangka Acuan Kerja · Pengadaan Persediaan</small><strong>{{ $procurement->kode }}</strong></div>
                        @include('sienta._status-badge', ['model' => $procurement])
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><dl class="rj-summary mb-0"><dt>Tanggal Usulan</dt><dd>{{ $procurement->created_at->translatedFormat('d F Y') }}</dd></dl></div>
                        <div class="col-md-4"><dl class="rj-summary mb-0"><dt>Asal Usulan</dt><dd>{{ $procurement->sourceLabel() }}</dd></dl></div>
                        <div class="col-md-4"><dl class="rj-summary mb-0"><dt>Diusulkan oleh</dt><dd>{{ $procurement->creator->name ?? '-' }}</dd></dl></div>
                        <div class="col-12"><dl class="rj-summary mb-0"><dt>Keterangan</dt><dd class="{{ $procurement->keterangan ? '' : 'empty' }}">{{ $procurement->keterangan ?? 'Tidak ada keterangan' }}</dd></dl></div>
                    </div>
                    @if ($procurement->decision_note)
                        <div class="rj-note mb-3"><strong>Alasan penolakan:</strong> {{ $procurement->decision_note }}</div>
                    @endif
                    @if ($procurement->receipt)
                        <div class="alert alert-success py-2 small"><i class="bi bi-receipt me-1"></i>Diterima dengan kuitansi <span class="rj-mono">{{ $procurement->receipt->no_kuitansi }}</span> ({{ $procurement->receipt->tanggal->translatedFormat('d M Y') }}, {{ $procurement->receipt->sumber }}).</div>
                    @endif
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light"><tr><th>#</th><th>Barang</th><th class="text-end">Jumlah</th><th class="text-end">Harga Satuan</th><th class="text-end">Subtotal</th></tr></thead>
                            <tbody>
                                @foreach ($procurement->lines as $i => $line)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td>{{ $line->item->nama }}<small class="d-block text-muted">{{ $line->item->kode }}</small></td>
                                        <td class="text-end text-nowrap">{{ $line->jumlah }} {{ $line->item->satuan }}</td>
                                        <td class="text-end text-nowrap">{{ $rp($line->harga) }}</td>
                                        <td class="text-end text-nowrap">{{ $rp($line->jumlah * $line->harga) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot><tr><td colspan="4" class="text-end">Estimasi total</td><td class="text-end text-nowrap">{{ $rp($procurement->total()) }}</td></tr></tfoot>
                        </table>
                    </div>
                </div>
            </div>
            @if ($procurement->status === \App\Models\SientaProcurement::MENUNGGU)
                <div class="col-xl-4 se-no-print">
                    <form class="card rj-sticky" method="POST" action="{{ route('umum.sienta.procurement.reject', $procurement) }}" onsubmit="return confirm('Tolak usulan pengadaan ini?')">
                        @csrf
                        <div class="rj-action-label">Tolak usulan</div>
                        <textarea name="catatan" rows="3" maxlength="500" class="form-control mb-2" placeholder="Alasan penolakan" required>{{ old('catatan') }}</textarea>
                        <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Tolak Usulan</button>
                    </form>
                </div>
            @endif
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush
