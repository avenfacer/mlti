@extends('layouts.app')
@section('title', 'Dashboard Persediaan | SIENTA')
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Dashboard Persediaan</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
                    <li class="breadcrumb-item active">SIENTA</li>
                </ol>
            </nav>
        </div>
        <form method="GET">
            <input type="month" name="bulan" value="{{ $period->format('Y-m') }}" max="{{ now()->format('Y-m') }}" class="form-control se-month" aria-label="Periode" onchange="this.form.submit()" required>
        </form>
    </div>

    <section class="section">
        <div class="row g-3 mb-4">
            @foreach ($stats as $i => [$label, $value, $icon, $tone])
                <div class="col-6 col-md-4 col-xxl-2">
                    <div class="card se-stat">
                        <div class="se-stat-top">
                            <span class="se-stat-icon se-tone-{{ $tone }}"><i class="bi {{ $icon }}"></i></span>
                            @if (in_array($i, [3, 5]))<span class="se-period">{{ $period->translatedFormat('M Y') }}</span>@endif
                        </div>
                        <div><small title="{{ $label }}">{{ $label }}</small><strong>{{ $value }}</strong></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card h-100 mb-0">
                    <div class="se-card-head"><h5 class="card-title">Barang Paling Banyak Keluar</h5><span class="se-period-chip"><i class="bi bi-calendar3"></i>{{ $period->translatedFormat('F Y') }}</span></div>
                    @forelse ($topItems as [$name, $qty])
                        <div class="se-rank"><span>{{ $name }}</span><strong>{{ $qty }} <small class="text-muted fw-normal">unit</small></strong><div class="se-bar"><span style="width: {{ $qty / max(1, $topItems->max(1)) * 100 }}%"></span></div></div>
                    @empty
                        <div class="se-empty"><i class="bi bi-bar-chart"></i>Belum ada barang keluar pada periode ini.</div>
                    @endforelse
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card h-100 mb-0">
                    <div class="se-card-head"><h5 class="card-title">Pemakaian per Tim</h5><span class="se-period-chip"><i class="bi bi-calendar3"></i>{{ $period->translatedFormat('F Y') }}</span></div>
                    @forelse ($perTeam as [$name, $qty])
                        <div class="se-rank"><span>{{ $name }}</span><strong>{{ $qty }} <small class="text-muted fw-normal">unit</small></strong><div class="se-bar"><span style="width: {{ $qty / max(1, $perTeam->max(1)) * 100 }}%"></span></div></div>
                    @empty
                        <div class="se-empty"><i class="bi bi-people"></i>Belum ada pemakaian pada periode ini.</div>
                    @endforelse
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card h-100 mb-0">
                    <div class="se-card-head">
                        <h5 class="card-title">Permintaan Terbaru</h5>
                        <a href="{{ route('umum.sienta.requests') }}" class="small">Lihat semua <i class="bi bi-arrow-right"></i></a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Kode</th><th>Pemohon</th><th class="text-center">Jenis</th><th>Status</th></tr></thead>
                            <tbody>
                                @forelse ($latest as $req)
                                    <tr>
                                        <td><a href="{{ route('umum.sienta.requests.show', $req) }}" class="rj-mono">{{ $req->kode }}</a><small class="d-block text-muted">{{ $req->created_at->translatedFormat('d M, H:i') }}</small></td>
                                        <td>{{ $req->user->name ?? '-' }}<small class="d-block text-muted">{{ $req->team->fungsi ?? '' }}</small></td>
                                        <td class="text-center">{{ $req->lines->count() }}</td>
                                        <td>@include('sienta._status-badge', ['model' => $req])</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="se-empty"><i class="bi bi-inbox"></i>Belum ada permintaan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card h-100 mb-0">
                    <div class="se-card-head">
                        <h5 class="card-title">Stok Menipis</h5>
                        <a href="{{ route('umum.sienta.procurement') }}" class="small">Ajukan pengadaan <i class="bi bi-arrow-right"></i></a>
                    </div>
                    @forelse ($lowStock as $item)
                        <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                            <div class="text-truncate">
                                <div class="fw-semibold small text-truncate">{{ $item->nama }}</div>
                                <small class="text-muted">Minimum {{ $item->stok_min }} {{ $item->satuan }}</small>
                            </div>
                            <span class="badge rounded-pill {{ $item->stok === 0 ? 'bg-danger' : 'bg-warning text-dark' }} text-nowrap">{{ $item->stok === 0 ? 'Habis' : $item->stok.' '.$item->satuan }}</span>
                        </div>
                    @empty
                        <div class="se-empty"><i class="bi bi-check2-circle"></i>Semua stok di atas batas minimum.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush
