<!-- ======= Header ======= -->
<header id="header" class="header fixed-top d-flex align-items-center">

  <div class="d-flex align-items-center justify-content-between">
    <a href="{{ route('dashboard') }}" class="logo d-none d-xl-flex align-items-center">
      <img src="{{ asset('assets/img/logo.svg') }}" class="brand-logo" alt="MLTI">
    </a>
    <i class="bi bi-list toggle-sidebar-btn text-white"></i>
  </div><!-- End Logo -->

  <nav class="header-nav ms-auto">
    <ul class="d-flex align-items-center">

      @auth
        @php $unreadNotifications = auth()->user()->unreadNotifications; @endphp
          <!-- ======= Notifications Dropdown ======= -->
          <li class="nav-item dropdown">
            <a class="nav-link nav-icon" href="#" data-bs-toggle="dropdown" aria-label="Notifikasi">
              <i class="bi bi-bell"></i>
              @if($unreadNotifications->count() > 0)
                <span class="badge bg-danger badge-number" style="font-size: 0.65rem; padding: 3px 5px;">{{ $unreadNotifications->count() }}</span>
              @endif
            </a><!-- End Notification Icon -->

            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow notifications nf-menu border-0 shadow-lg">
              <li class="nf-head">
                <span>Notifikasi</span>
                @if($unreadNotifications->count() > 0)
                  <span class="nf-count">{{ $unreadNotifications->count() }} baru</span>
                @endif
              </li>

              <li class="nf-list">
                @forelse($unreadNotifications->take(5) as $notification)
                  @php
                    $data = $notification->data;
                    $kind = $data['kind'] ?? 'device';
                    // [ikon, warna latar, warna ikon] per jenis notifikasi
                    [$icon, $bg, $fg] = match ($kind) {
                      'room_booking' => ['bi-door-open', '#fff1f7', 'var(--color-primary)'],
                      'sienta' => ['bi-box-seam', '#eef4ff', '#5b8fd9'],
                      'sigap' => ['bi-tools', '#fff7e0', '#c99400'],
                      default => ['bi-pc-display', '#fdecee', '#dc3545'],
                    };
                    $title = $data['title'] ?? 'Laporan '.ucfirst($data['issue_type'] ?? 'Kerusakan');
                    $message = $data['message'] ?? $data['description'] ?? '';
                    $url = $data['url'] ?? route('notifications.index');
                  @endphp
                  <a href="{{ $url }}" class="nf-item">
                    <span class="nf-icon" style="background: {{ $bg }}; color: {{ $fg }}"><i class="bi {{ $icon }}"></i></span>
                    <span class="nf-body">
                      <span class="nf-title">{{ $title }}</span>
                      @if($message)<span class="nf-text">{{ $message }}</span>@endif
                      <span class="nf-time"><i class="bi bi-clock"></i>{{ $notification->created_at->diffForHumans() }}</span>
                    </span>
                  </a>
                @empty
                  <div class="nf-empty"><i class="bi bi-bell-slash"></i>Tidak ada notifikasi baru</div>
                @endforelse
              </li>

              <li class="nf-foot">
                <a href="{{ route('notifications.index') }}">Lihat semua notifikasi <i class="bi bi-arrow-right"></i></a>
              </li>
            </ul><!-- End Notification Dropdown Items -->
          </li><!-- End Notification Nav -->

        <li class="nav-item dropdown pe-3">
          <a class="nav-link nav-profile d-flex align-items-center pe-0" href="#" data-bs-toggle="dropdown">
            <div class="d-flex align-items-center justify-content-center bg-white rounded-circle text-primary fw-bold shadow-sm" style="width: 36px; height: 36px; border: 2px solid var(--color-accent);">
              {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>
            <span class="d-none d-md-block dropdown-toggle ps-2 text-white fw-bold">{{ auth()->user()->name }}</span>
          </a><!-- End Profile Image Icon -->

          <ul class="dropdown-menu dropdown-menu-end dropdown-menu-arrow profile border-0 shadow-lg" style="min-width: 260px;">
            <li class="dropdown-header py-3 bg-light text-dark text-start rounded-top">
              <h6 class="fw-bold mb-2" style="font-size: 0.95rem; color: #99C2FF;">{{ auth()->user()->name }}</h6>
              <div class="d-flex flex-column gap-1 small text-muted" style="font-size: 0.8rem;">
                <div><span class="fw-bold" style="color: #FF84BA;">{{ auth()->user()->nip_lama }}</span></div>
                <div><span class="fw-bold" style="color: #99C2FF;">{{ auth()->user()->jabatan ?: '-' }}</span></div>
              </div>
            </li>
            <li>
              <hr class="dropdown-divider my-0">
            </li>
            <li>
              <a class="dropdown-item d-flex align-items-center py-2" href="{{ route('profile.whatsapp') }}">
                <i class="bi bi-whatsapp me-2 fs-5"></i>
                <span>Nomor WhatsApp</span>
              </a>
            </li>
            <li>
              <a class="dropdown-item d-flex align-items-center py-2 text-danger fw-bold" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="bi bi-box-arrow-right me-2 fs-5"></i>
                <span>Keluar</span>
              </a>
              <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                @csrf
              </form>
            </li>
          </ul><!-- End Profile Dropdown Items -->
        </li><!-- End Profile Nav -->
      @endauth

    </ul>
  </nav><!-- End Navigation -->

</header><!-- End Header -->
