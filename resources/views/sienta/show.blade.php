@extends('layouts.app')
@section('title', $request->kode.' | SIENTA')
@php
    $status = $request->status;
    $pending = $request->isPending();
    $canDecide = $admin && $pending;
    $hasShortage = $request->lines->contains(fn ($l) => $l->item->stok < $l->jumlah);
    $done = in_array($status, [\App\Models\SientaRequest::DISETUJUI, \App\Models\SientaRequest::PENGADAAN]);
    $failed = in_array($status, [\App\Models\SientaRequest::DITOLAK, \App\Models\SientaRequest::DIBATALKAN]);
    // [judul, keterangan, ikon, state]
    $steps = [
        ['Diajukan', $request->created_at->translatedFormat('d M Y, H:i'), 'bi-send', 'done'],
        ['Verifikasi Gudang', $pending ? 'Menunggu Tim Umum' : ($request->handled_at?->translatedFormat('d M Y, H:i') ?? ($status === \App\Models\SientaRequest::DIBATALKAN ? 'Dibatalkan pemohon' : '-')), 'bi-clipboard-check', $pending ? 'current' : ($failed ? 'fail' : 'done')],
        ['Barang Diserahkan', $done ? 'Ambil di gudang persediaan' : '-', 'bi-box-seam', $done ? 'done' : ''],
    ];
@endphp
@section('content')
    <div class="pagetitle d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div>
            <h1>Detail Permintaan</h1>
            <nav>
                <ol class="breadcrumb">
                    @if ($admin)
                        <li class="breadcrumb-item"><a href="{{ route('umum.sienta.dashboard') }}">SIENTA</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('umum.sienta.requests') }}">Permintaan Barang</a></li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ route('sienta.create') }}">SIENTA</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('sienta.history') }}">Riwayat</a></li>
                    @endif
                    <li class="breadcrumb-item active">{{ $request->kode }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 se-no-print">
            @if (! $admin && $pending)
                <form method="POST" action="{{ route('sienta.cancel', $request) }}" onsubmit="return confirm('Batalkan permintaan ini?')">
                    @csrf
                    <button class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Batalkan</button>
                </form>
            @endif
            <button type="button" onclick="window.print()" class="btn btn-secondary"><i class="bi bi-printer me-1"></i>Cetak Blanko</button>
        </div>
    </div>

    <section class="section">
        @if ($errors->any())
            <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $errors->first() }}</div>
        @endif
        <div class="row g-4 rj-layout">
            <div class="{{ $canDecide ? 'col-xl-8' : 'col-12' }}">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
                            <div class="rj-code"><small>Kode Permintaan</small><strong>{{ $request->kode }}</strong></div>
                            <div>@include('sienta._status-badge', ['model' => $request])</div>
                        </div>

                        <ol class="se-steps p-0 mb-4">
                            @foreach ($steps as [$title, $desc, $icon, $state])
                                <li class="{{ $state }}"><span class="rj-dot"><i class="bi {{ $state === 'fail' ? 'bi-x-lg' : $icon }}"></i></span><strong>{{ $title }}</strong>{{ $desc }}</li>
                            @endforeach
                        </ol>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4"><dl class="rj-summary mb-0"><dt>Pemohon</dt><dd>{{ $request->user->name ?? '-' }}<small class="d-block text-muted fw-normal">{{ $request->user->jabatan ?? '' }}</small></dd></dl></div>
                            <div class="col-md-4"><dl class="rj-summary mb-0"><dt>Tim / Ruangan</dt><dd>{{ $request->team->fungsi ?? '-' }}</dd></dl></div>
                            <div class="col-md-4"><dl class="rj-summary mb-0"><dt>Keperluan</dt><dd class="{{ $request->catatan ? '' : 'empty' }}">{{ $request->catatan ?? 'Tidak ada catatan' }}</dd></dl></div>
                        </div>

                        @if ($request->decision_note || $request->handler)
                            <div class="rj-note mb-3">
                                <strong>{{ $request->handler->name ?? 'Tim Umum' }}:</strong> {{ $request->decision_note ?? 'Tanpa catatan.' }}
                            </div>
                        @endif
                        @if ($request->procurement)
                            <div class="alert alert-info py-2 small"><i class="bi bi-cart-plus me-1"></i>Kekurangan barang diajukan ke pengadaan
                                @if ($admin)<a href="{{ route('umum.sienta.procurement.show', $request->procurement) }}" class="rj-mono">{{ $request->procurement->kode }}</a>@else<span class="rj-mono">{{ $request->procurement->kode }}</span>@endif
                                · {{ $request->procurement->statusLabel() }}.
                            </div>
                        @endif

                        <form method="POST" action="{{ $admin ? route('umum.sienta.requests.decide', $request) : '#' }}" id="se-decide">
                            @csrf
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Barang</th>
                                            <th class="text-end">Diminta</th>
                                            @if ($canDecide)<th class="text-end">Stok Gudang</th>@endif
                                            <th class="text-end">Disetujui</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($request->lines as $i => $line)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td>{{ $line->item->nama }}<small class="d-block text-muted">{{ $line->item->kode }} · {{ $line->item->kategori }}</small></td>
                                                <td class="text-end text-nowrap">{{ $line->jumlah }} {{ $line->item->satuan }}</td>
                                                @if ($canDecide)
                                                    <td class="text-end text-nowrap {{ $line->item->stok < $line->jumlah ? 'text-danger fw-semibold' : '' }}">{{ $line->item->stok }} {{ $line->item->satuan }}</td>
                                                @endif
                                                <td class="text-end text-nowrap">
                                                    @if ($canDecide)
                                                        <input type="number" name="disetujui[{{ $line->id }}]" class="form-control form-control-sm se-input-sm ms-auto text-end" min="0" max="{{ min($line->jumlah, $line->item->stok) }}" value="{{ old('disetujui.'.$line->id, min($line->jumlah, $line->item->stok)) }}" aria-label="Jumlah disetujui {{ $line->item->nama }}">
                                                    @elseif ($line->disetujui === null)
                                                        <span class="text-muted">–</span>
                                                    @else
                                                        <span class="fw-semibold {{ $line->disetujui < $line->jumlah ? 'text-warning' : 'text-success' }}">{{ $line->disetujui }} {{ $line->item->satuan }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if ($canDecide)
                <div class="col-xl-4 se-no-print">
                    <div class="card rj-sticky">
                        <div class="card-body">
                            <div class="rj-summary-head">
                                <h6 class="mb-0"><i class="bi bi-clipboard-check me-1"></i>Tindak Lanjut</h6>
                                <small>Verifikasi & penyerahan barang oleh gudang</small>
                            </div>
                            <div class="rj-action-group">
                                <label class="rj-action-label" for="se-note">Catatan untuk pemohon <span class="fw-normal">(wajib bila ditolak)</span></label>
                                <textarea id="se-note" name="catatan" form="se-decide" rows="3" maxlength="500" class="form-control" placeholder="Mis. barang dapat diambil di gudang lantai 1">{{ old('catatan') }}</textarea>
                            </div>
                            <div class="rj-action-group">
                                <div class="rj-action-label">Keputusan</div>
                                @if ($hasShortage)
                                    <label class="form-check small mb-2">
                                        <input type="hidden" name="ajukan_kekurangan" value="0" form="se-decide">
                                        <input class="form-check-input" type="checkbox" name="ajukan_kekurangan" value="1" form="se-decide" checked>
                                        <span class="form-check-label">Ajukan kekurangan stok ke pengadaan</span>
                                    </label>
                                @endif
                                <div class="d-grid gap-2">
                                    <button form="se-decide" name="aksi" value="setujui" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Setujui & Serahkan Barang</button>
                                    <button form="se-decide" name="aksi" value="tolak" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Tolak Permintaan</button>
                                </div>
                                <small class="text-muted d-block mt-2">Jumlah disetujui bisa dikurangi per barang (maksimal sebanyak stok). Stok langsung berkurang saat disetujui.</small>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection

@push('styles')
    @include('sienta._styles')
@endpush
