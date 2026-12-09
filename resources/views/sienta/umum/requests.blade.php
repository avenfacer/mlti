@extends('layouts.app')
@section('title', 'Permintaan Barang | SIENTA')
@section('content')
    <div class="pagetitle">
        <h1>Permintaan Barang</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                <li class="breadcrumb-item active">Permintaan Barang</li>
            </ol>
        </nav>
    </div>
    <section class="section">
        <div class="card">
            <ul class="nav rj-tabs mb-3">
                <li class="nav-item"><a class="nav-link {{ $status ? '' : 'active' }}" href="{{ route('umum.sienta.requests', request()->only('q', 'bulan')) }}">Semua <span class="badge bg-rj-primary">{{ $counts->sum() }}</span></a></li>
                @foreach (\App\Models\SientaRequest::STATUS_LABELS as $key => [$label, $color])
                    <li class="nav-item"><a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('umum.sienta.requests', ['status' => $key] + request()->only('q', 'bulan')) }}">{{ $label }}
                        @if ($counts[$key] ?? 0)<span class="badge bg-{{ $color }} {{ $color === 'warning' ? 'text-dark' : '' }}">{{ $counts[$key] }}</span>@endif
                    </a></li>
                @endforeach
            </ul>
            <div class="card-body">
                <form method="GET" class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    <input type="month" name="bulan" value="{{ request('bulan') }}" class="form-control se-month" placeholder="Semua bulan" aria-label="Bulan" onchange="this.form.submit()">
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width: 260px" placeholder="Cari kode / pemohon / tim" aria-label="Cari permintaan">
                    <button class="btn btn-primary" aria-label="Cari"><i class="bi bi-search"></i></button>
                    @if (request()->hasAny(['q', 'bulan']))
                        <a href="{{ route('umum.sienta.requests', array_filter(['status' => $status])) }}" class="btn btn-secondary">Reset</a>
                    @endif
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 rj-table">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Pemohon</th>
                                <th>Barang</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $req)
                                @php($pending = $req->isPending())
                                <tr>
                                    <td><span class="rj-mono">{{ $req->kode }}</span></td>
                                    <td style="max-width: 220px"><strong>{{ $req->user->name ?? '-' }}</strong><small class="d-block text-muted">{{ $req->team->fungsi ?? '' }}</small></td>
                                    <td style="min-width: 200px">{{ $req->lines->first()?->item->nama }}
                                        @if ($req->lines->count() > 1)<small class="text-muted">+{{ $req->lines->count() - 1 }} lainnya</small>@endif
                                        <small class="d-block text-muted">{{ $req->lines->sum('jumlah') }} unit diminta</small>
                                    </td>
                                    <td class="text-nowrap">{{ $req->created_at->translatedFormat('d M Y') }}<small class="d-block text-muted">{{ $req->created_at->format('H:i') }}</small></td>
                                    <td>@include('sienta._status-badge', ['model' => $req])</td>
                                    <td class="text-center"><a href="{{ route('umum.sienta.requests.show', $req) }}" class="btn btn-sm {{ $pending ? 'btn-primary' : 'btn-secondary' }} text-nowrap">
                                        <i class="bi {{ $pending ? 'bi-pencil-square' : 'bi-eye' }}"></i> {{ $pending ? 'Tindak Lanjut' : 'Detail' }}</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="se-empty"><i class="bi bi-inbox"></i>Tidak ada permintaan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $requests->links() }}</div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush
