@extends('layouts.app')
@section('title', 'Nomor WhatsApp | MLTI')
@section('content')
    <div class="pagetitle">
        <h1>Nomor WhatsApp</h1>
        <p class="text-muted mb-0">Nomor ini dipakai untuk mengirim kabar layanan (mis. status pengaduan SIGAP) lewat WhatsApp.</p>
    </div>

    <section class="section">
        <div class="row">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-body pt-4">
                        <form method="POST" action="{{ route('profile.whatsapp.update') }}">
                            @csrf
                            @method('PATCH')
                            <label for="no_wa" class="form-label fw-semibold">Nomor WhatsApp</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-whatsapp"></i></span>
                                <input type="text" name="no_wa" id="no_wa" inputmode="tel" maxlength="20"
                                       value="{{ old('no_wa', $user->no_wa) }}"
                                       class="form-control @error('no_wa') is-invalid @enderror"
                                       placeholder="Contoh: 081234567890">
                                @error('no_wa')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text mb-3">Kosongkan bila tidak ingin menerima notifikasi WhatsApp.</div>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
