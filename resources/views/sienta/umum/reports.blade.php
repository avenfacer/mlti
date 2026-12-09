@extends('layouts.app')
@section('title', 'Laporan Persediaan | SIENTA')
@php($rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'))
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Laporan & Kartu Kendali</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                    <li class="breadcrumb-item active">Laporan</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 se-no-print">
            @if ($tab === 'stok')
                <a href="{{ route('umum.sienta.reports.export', ['bulan' => $period->format('Y-m')]) }}" class="btn btn-secondary"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Ekspor CSV</a>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer me-1"></i>Cetak</button>
        </div>
    </div>

    <section class="section">
        <div class="card">
            <ul class="nav rj-tabs mb-3 se-no-print">
                <li class="nav-item"><a class="nav-link {{ $tab === 'stok' ? 'active' : '' }}" href="{{ route('umum.sienta.reports', ['tab' => 'stok', 'bulan' => $period->format('Y-m')]) }}"><i class="bi bi-table me-1"></i>Laporan Stok</a></li>
                <li class="nav-item"><a class="nav-link {{ $tab === 'kartu' ? 'active' : '' }}" href="{{ route('umum.sienta.reports', ['tab' => 'kartu', 'bulan' => $period->format('Y-m')]) }}"><i class="bi bi-journal-text me-1"></i>Kartu Kendali</a></li>
            </ul>
            <div class="card-body">
                <form method="GET" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 se-no-print">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <h5 class="card-title">{{ $tab === 'kartu' ? 'Kartu Kendali' : 'Laporan Stok' }}</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @if ($tab === 'kartu')
                            <select name="barang" class="form-select" style="width: 320px; max-width: 100%" aria-label="Pilih barang" onchange="this.form.submit()">
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected($item->id === $selected?->id)>{{ $item->kode }} — {{ $item->nama }}</option>
                                @endforeach
                            </select>
                        @endif
                        <input type="month" name="bulan" value="{{ $period->format('Y-m') }}" class="form-control se-month" aria-label="Bulan" onchange="this.form.submit()" required>
                    </div>
                </form>

                @if ($tab === 'kartu')
                    @if ($selected)
                        <div class="row g-3 mb-3">
                            <div class="col-6 col-md-3"><dl class="rj-summary mb-0"><dt>Nama Barang</dt><dd>{{ $selected->nama }}</dd></dl></div>
                            <div class="col-6 col-md-3"><dl class="rj-summary mb-0"><dt>Satuan</dt><dd>{{ $selected->satuan }}</dd></dl></div>
                            <div class="col-6 col-md-3"><dl class="rj-summary mb-0"><dt>Stok Minimum</dt><dd>{{ $selected->stok_min }}</dd></dl></div>
                            <div class="col-6 col-md-3"><dl class="rj-summary mb-0"><dt>Stok Saat Ini</dt><dd>{{ $selected->stok }}</dd></dl></div>
                        </div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light"><tr><th>Tanggal</th><th>Uraian</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Saldo</th></tr></thead>
                                <tbody>
                                    <tr><td class="text-nowrap">{{ $period->translatedFormat('d M Y') }}</td><td class="text-muted">Saldo awal bulan</td><td></td><td></td><td class="text-end fw-semibold">{{ $opening }}</td></tr>
                                    @foreach ($ledger as $row)
                                        <tr>
                                            <td class="text-nowrap">{{ $row->tanggal->translatedFormat('d M Y') }}<small class="d-block text-muted">{{ $row->tanggal->format('H:i') }}</small></td>
                                            <td>{{ $row->uraian }}</td>
                                            <td class="text-end text-success">{{ $row->masuk ? '+'.$row->masuk : '' }}</td>
                                            <td class="text-end text-danger">{{ $row->keluar ? '−'.$row->keluar : '' }}</td>
                                            <td class="text-end fw-semibold">{{ $row->saldo }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot><tr><td colspan="2" class="text-end">Jumlah bulan ini</td><td class="text-end text-success">{{ $ledger->sum('masuk') }}</td><td class="text-end text-danger">{{ $ledger->sum('keluar') }}</td><td class="text-end">{{ $ledger->last()->saldo ?? $opening }}</td></tr></tfoot>
                            </table>
                        </div>
                    @else
                        <div class="se-empty"><i class="bi bi-box"></i>Belum ada data barang.</div>
                    @endif
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 rj-table">
                            <thead class="table-light">
                                <tr><th>Kode</th><th>Nama Barang</th><th>Satuan</th><th class="text-end">Saldo Awal</th><th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Saldo Akhir</th><th class="text-end">Nilai</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($rows as $r)
                                    <tr>
                                        <td><a href="{{ route('umum.sienta.reports', ['tab' => 'kartu', 'barang' => $r['item']->id, 'bulan' => $period->format('Y-m')]) }}" class="rj-mono">{{ $r['item']->kode }}</a></td>
                                        <td>{{ $r['item']->nama }}</td>
                                        <td>{{ $r['item']->satuan }}</td>
                                        <td class="text-end">{{ $r['awal'] }}</td>
                                        <td class="text-end text-success">{{ $r['masuk'] ?: '' }}</td>
                                        <td class="text-end text-danger">{{ $r['keluar'] ?: '' }}</td>
                                        <td class="text-end fw-semibold">{{ $r['akhir'] }}</td>
                                        <td class="text-end text-nowrap">{{ $rp($r['akhir'] * $r['item']->harga) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="se-empty"><i class="bi bi-box"></i>Belum ada data barang.</td></tr>
                                @endforelse
                            </tbody>
                            @if ($rows->isNotEmpty())
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end">Total</td>
                                        <td class="text-end">{{ $rows->sum('awal') }}</td>
                                        <td class="text-end">{{ $rows->sum('masuk') }}</td>
                                        <td class="text-end">{{ $rows->sum('keluar') }}</td>
                                        <td class="text-end">{{ $rows->sum('akhir') }}</td>
                                        <td class="text-end text-nowrap">{{ $rp($rows->sum(fn ($r) => $r['akhir'] * $r['item']->harga)) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                    <small class="text-muted d-block mt-2">Nilai dihitung dari harga satuan terbaru tiap barang.</small>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush
