@extends('layouts.app')
@section('title', 'Riwayat Permintaan Barang | SIENTA')
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Riwayat Permintaan Barang</h1>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('sienta.create') }}">SIENTA</a></li>
                    <li class="breadcrumb-item active">Riwayat</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('sienta.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Permintaan</a>
    </div>
    <section class="section">
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 rj-table">
                        <thead class="table-light">
                            <tr>
                                <th>Kode</th>
                                <th>Tanggal</th>
                                <th>Barang</th>
                                <th>Tim</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $req)
                                <tr>
                                    <td><a href="{{ route('sienta.show', $req) }}" class="rj-mono">{{ $req->kode }}</a></td>
                                    <td class="text-nowrap">{{ $req->created_at->translatedFormat('d M Y') }}<small class="d-block text-muted">{{ $req->created_at->format('H:i') }}</small></td>
                                    <td style="min-width: 220px">
                                        {{ $req->lines->first()?->item->nama }}
                                        @if ($req->lines->count() > 1)
                                            <small class="text-muted">+{{ $req->lines->count() - 1 }} lainnya</small>
                                        @endif
                                    </td>
                                    <td>{{ $req->team->fungsi ?? '-' }}</td>
                                    <td>@include('sienta._status-badge', ['model' => $req])</td>
                                    <td class="text-center"><a href="{{ route('sienta.show', $req) }}" class="btn btn-sm btn-secondary text-nowrap"><i class="bi bi-eye"></i> Detail</a></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="se-empty">
                                        <i class="bi bi-basket"></i>Belum ada permintaan.
                                        <a href="{{ route('sienta.create') }}">Buat permintaan sekarang</a>.
                                    </td>
                                </tr>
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
