<!doctype html>
<html lang="id" data-bs-theme="light">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="color-scheme" content="light" />
    <meta name="theme-color" content="#3B1D12" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Panel Admin') · Jumala Living</title>

    <link rel="icon" href="{{ asset('logo.jpeg') }}?v={{ @filemtime(public_path('logo.jpeg')) ?: '5' }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('assets-dashboard-admin/css/jl-admin.css') }}?v={{ @filemtime(public_path('assets-dashboard-admin/css/jl-admin.css')) ?: '1' }}">

    @stack('styles')
  </head>

  @php
    $user = Auth::user();
    $isSuperAdmin = $user->isSuperAdmin();
    $roleLabel = $isSuperAdmin ? 'Super Admin' : 'Admin Operasional';

    $currentPageLabel = match(true) {
      request()->routeIs('admin.dashboard') => 'Dashboard',
      request()->routeIs('admin.kamar.create') => 'Tambah Kamar',
      request()->routeIs('admin.kamar.edit') => 'Edit Kamar',
      request()->routeIs('admin.kamar.show') => 'Detail Kamar',
      request()->routeIs('admin.kamar.*') => 'Kamar',
      request()->routeIs('admin.properti.*') => 'Profil & Fasilitas Hunian',
      request()->routeIs('admin.booking.*') => 'Permintaan Booking',
      request()->routeIs('admin.testimoni.*') => 'Testimoni',
      request()->routeIs('admin.users.*') => 'Kelola Admin',
      request()->routeIs('admin.sosial.media.*') => 'Sosial Media',
      request()->routeIs('admin.payment-methods.*') => 'Metode Pembayaran',
      request()->routeIs('admin.profile.*') => 'Profil Akun',
      default => 'Admin',
    };

    $isKamarSubPage = request()->routeIs('admin.kamar.create', 'admin.kamar.edit', 'admin.kamar.show');
    $pending = (int) ($pendingBookingCount ?? 0);

    $navGroups = [
      'Operasional' => [
        ['route' => 'admin.dashboard',     'match' => 'admin.dashboard',   'icon' => 'bi-grid-1x2',          'label' => 'Dashboard'],
        ['route' => 'admin.kamar.index',   'match' => 'admin.kamar.*',     'icon' => 'bi-door-open',         'label' => 'Kamar'],
        ['route' => 'admin.booking.index', 'match' => 'admin.booking.*',   'icon' => 'bi-calendar-check',    'label' => 'Permintaan Booking', 'badge' => $pending],
      ],
      'Konten Website' => [
        ['route' => 'admin.properti.edit',   'match' => 'admin.properti.*',   'icon' => 'bi-house-gear',        'label' => 'Profil & Fasilitas'],
        ['route' => 'admin.testimoni.index', 'match' => 'admin.testimoni.*',  'icon' => 'bi-chat-square-quote', 'label' => 'Testimoni'],
      ],
    ];

    if ($isSuperAdmin) {
      $navGroups['Pengaturan'] = [
        ['route' => 'admin.payment-methods.index', 'match' => 'admin.payment-methods.*', 'icon' => 'bi-credit-card-2-front', 'label' => 'Metode Pembayaran'],
        ['route' => 'admin.sosial.media.index',    'match' => 'admin.sosial.media.*',    'icon' => 'bi-share',              'label' => 'Sosial Media'],
        ['route' => 'admin.users.index',           'match' => 'admin.users.*',           'icon' => 'bi-people',             'label' => 'Kelola Admin'],
      ];
    }
  @endphp

  <body class="jl-admin">
    <script>
      // Terapkan status sidebar tersimpan sebelum render agar tidak berkedip.
      try { if (window.innerWidth >= 992 && localStorage.getItem('jl_sidebar_collapsed') === '1') document.body.classList.add('jl-sidebar-collapsed'); } catch (e) {}
    </script>

    <div class="jl-shell">
      <!-- Sidebar -->
      <aside class="jl-sidebar" id="jlSidebar" aria-label="Navigasi utama">
        <a href="{{ route('admin.dashboard') }}" class="jl-sidebar-brand">
          <img src="{{ asset('logo.jpeg') }}?v={{ @filemtime(public_path('logo.jpeg')) ?: '5' }}" alt="Jumala Living" class="jl-brand-logo">
          <span class="jl-brand-name">Jumala Living<small>Panel Pengelola</small></span>
        </a>

        <div class="jl-sidebar-scroll">
          @foreach($navGroups as $groupLabel => $items)
            <div class="jl-nav-group">
              <div class="jl-nav-group-label">{{ $groupLabel }}</div>
              <ul class="jl-nav-list">
                @foreach($items as $item)
                  @php $isActive = request()->routeIs($item['match']); @endphp
                  <li>
                    <a href="{{ route($item['route']) }}"
                       class="jl-nav-link {{ $isActive ? 'active' : '' }} {{ !empty($item['badge']) ? 'has-badge' : '' }}"
                       title="{{ $item['label'] }}"
                       @if($isActive) aria-current="page" @endif>
                      <i class="jl-nav-icon bi {{ $item['icon'] }}"></i>
                      <span class="jl-nav-text">{{ $item['label'] }}</span>
                      @if(!empty($item['badge']))
                        <span class="jl-nav-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                      @endif
                    </a>
                  </li>
                @endforeach
              </ul>
            </div>
          @endforeach
        </div>

        <div class="jl-sidebar-footer">
          <a href="{{ route('home') }}" target="_blank" rel="noopener" class="jl-nav-link" title="Lihat website">
            <i class="jl-nav-icon bi bi-box-arrow-up-right"></i>
            <span class="jl-nav-text">Lihat website</span>
          </a>
        </div>
      </aside>
      <div class="jl-sidebar-backdrop" data-jl-close-sidebar></div>

      <div class="jl-main">
        <!-- Topbar -->
        <header class="jl-topbar">
          <div class="jl-topbar-start">
            <button type="button" class="jl-icon-btn" data-jl-toggle-sidebar aria-label="Buka atau tutup menu" aria-controls="jlSidebar">
              <i class="bi bi-list"></i>
            </button>

            <nav aria-label="Breadcrumb" class="min-w-0">
              <ol class="jl-breadcrumb">
                @if(request()->routeIs('admin.dashboard'))
                  <li aria-current="page">Dashboard</li>
                @else
                  <li class="d-none d-sm-flex"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                  @if($isKamarSubPage)
                    <li class="d-none d-sm-flex"><a href="{{ route('admin.kamar.index') }}">Kamar</a></li>
                  @endif
                  <li aria-current="page">{{ $currentPageLabel }}</li>
                @endif
              </ol>
            </nav>
          </div>

          <div class="jl-topbar-end">
            <button type="button" class="jl-search-trigger" data-bs-toggle="modal" data-bs-target="#globalSearchModal" aria-label="Pencarian cepat (Ctrl+K)">
              <i class="bi bi-search"></i>
              <span>Cari halaman…</span>
              <kbd class="jl-kbd">Ctrl K</kbd>
            </button>

            <!-- Notifikasi booking -->
            <div class="dropdown">
              <button type="button" class="jl-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi booking">
                <i class="bi bi-bell"></i>
                @if($pending > 0)<span class="jl-dot">{{ $pending > 99 ? '99+' : $pending }}</span>@endif
              </button>
              <div class="dropdown-menu dropdown-menu-end jl-notif-menu">
                <div class="jl-notif-head">
                  <span>Booking menunggu</span>
                  @if($pending > 0)<span class="badge badge-subtle-warning">{{ $pending }}</span>@endif
                </div>
                @forelse(($navbarPendingBookings ?? collect()) as $nb)
                  <a href="{{ route('admin.booking.index') }}" class="jl-notif-item">
                    <strong class="text-truncate">{{ $nb->name }}</strong>
                    <small>{{ $nb->productKamarKosan->room ?? 'Kamar' }} · Rp {{ number_format((float) $nb->total_price, 0, ',', '.') }} · {{ \Carbon\Carbon::parse($nb->created_at)->diffForHumans() }}</small>
                  </a>
                @empty
                  <div class="text-center text-muted fs-8 py-4 px-3">Tidak ada booking yang menunggu verifikasi.</div>
                @endforelse
                <div class="jl-notif-foot">
                  <a href="{{ route('admin.booking.index') }}" class="btn btn-light btn-sm w-100">Lihat semua booking</a>
                </div>
              </div>
            </div>

            <!-- Menu akun -->
            <div class="dropdown">
              <button type="button" class="jl-user-trigger" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                <span class="jl-avatar">{{ strtoupper(substr($user->name ?? 'A', 0, 1)) }}</span>
                <span class="jl-user-meta d-none d-md-block">
                  <strong>{{ $user->name ?? 'Admin' }}</strong>
                  <span>{{ $roleLabel }}</span>
                </span>
                <i class="bi bi-chevron-expand text-muted jl-user-chevron d-none d-md-inline"></i>
              </button>
              <div class="dropdown-menu dropdown-menu-end" style="min-width: 15rem;">
                <div class="px-2 py-2">
                  <div class="fw-semibold text-dark text-truncate">{{ $user->name }}</div>
                  <div class="fs-8 text-muted text-truncate">{{ $user->email }}</div>
                </div>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route('admin.profile.edit') }}"><i class="bi bi-person-gear"></i>Pengaturan akun</a>
                <a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i>Lihat website</a>
                <div class="dropdown-divider"></div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                  @csrf
                  <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right"></i>Keluar</button>
                </form>
              </div>
            </div>
          </div>
        </header>

        <main class="jl-content" id="main-content">
          @yield('content')
        </main>

        <footer class="jl-footer">
          <div class="container-fluid d-flex justify-content-between align-items-center gap-2">
            <span>&copy; {{ date('Y') }} Jumala Living</span>
            <span class="d-none d-sm-inline">Sistem manajemen hunian</span>
          </div>
        </footer>
      </div>
    </div>

    <!-- Pencarian cepat -->
    <div class="modal fade jl-palette" id="globalSearchModal" tabindex="-1" aria-labelledby="globalSearchTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="visually-hidden" id="globalSearchTitle">Pencarian cepat</h2>
            <i class="bi bi-search text-muted me-2"></i>
            <input type="text" id="globalQuickSearchInput" class="form-control jl-palette-input" placeholder="Cari halaman…" autocomplete="off" aria-label="Cari halaman">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body p-2" id="quickSearchResults">
            @php
              $paletteItems = [
                ['admin.dashboard', 'bi-grid-1x2', 'Dashboard', 'Ringkasan hunian dan aktivitas terbaru'],
                ['admin.kamar.index', 'bi-door-open', 'Kamar', 'Daftar unit, harga sewa, dan ketersediaan'],
                ['admin.kamar.create', 'bi-plus-lg', 'Tambah kamar', 'Buat unit kamar baru'],
                ['admin.booking.index', 'bi-calendar-check', 'Permintaan booking', 'Verifikasi reservasi dan bukti transfer'],
                ['admin.properti.edit', 'bi-house-gear', 'Profil & fasilitas hunian', 'Foto utama, lokasi, dan fasilitas bersama'],
                ['admin.testimoni.index', 'bi-chat-square-quote', 'Testimoni', 'Ulasan penghuni'],
              ];
              if ($isSuperAdmin) {
                $paletteItems[] = ['admin.payment-methods.index', 'bi-credit-card-2-front', 'Metode pembayaran', 'Rekening bank, QRIS, dan tunai'];
                $paletteItems[] = ['admin.sosial.media.index', 'bi-share', 'Sosial media', 'WhatsApp, Instagram, dan TikTok'];
                $paletteItems[] = ['admin.users.index', 'bi-people', 'Kelola admin', 'Akun pengelola'];
              }
              $paletteItems[] = ['admin.profile.edit', 'bi-person-gear', 'Pengaturan akun', 'Profil dan kata sandi'];
            @endphp

            @foreach($paletteItems as [$pRoute, $pIcon, $pTitle, $pDesc])
              <a href="{{ route($pRoute) }}" class="jl-palette-item search-palette-item">
                <i class="bi {{ $pIcon }}"></i>
                <span><strong>{{ $pTitle }}</strong><small>{{ $pDesc }}</small></span>
              </a>
            @endforeach

            <div id="quickSearchEmptyState" class="text-center py-4 px-3 text-muted d-none">Halaman tidak ditemukan.</div>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>

    <script>
      (function () {
        const body = document.body;
        const isDesktop = () => window.innerWidth >= 992;

        document.querySelector('[data-jl-toggle-sidebar]')?.addEventListener('click', function () {
          if (isDesktop()) {
            const collapsed = body.classList.toggle('jl-sidebar-collapsed');
            try { localStorage.setItem('jl_sidebar_collapsed', collapsed ? '1' : '0'); } catch (e) {}
          } else {
            body.classList.toggle('jl-sidebar-open');
          }
        });

        document.querySelector('[data-jl-close-sidebar]')?.addEventListener('click', () => body.classList.remove('jl-sidebar-open'));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') body.classList.remove('jl-sidebar-open'); });
        window.addEventListener('resize', () => { if (isDesktop()) body.classList.remove('jl-sidebar-open'); });

        // Pencarian cepat (Ctrl/Cmd + K)
        document.addEventListener('DOMContentLoaded', function () {
          const modalEl = document.getElementById('globalSearchModal');
          const input = document.getElementById('globalQuickSearchInput');
          const items = Array.from(document.querySelectorAll('#quickSearchResults .jl-palette-item'));
          const empty = document.getElementById('quickSearchEmptyState');
          if (!modalEl || !input) return;

          const filter = q => {
            let visible = 0;
            items.forEach(item => {
              const show = item.textContent.toLowerCase().includes(q);
              item.style.display = show ? 'flex' : 'none';
              if (show) visible++;
            });
            empty?.classList.toggle('d-none', visible > 0);
          };

          modalEl.addEventListener('shown.bs.modal', () => { input.value = ''; filter(''); input.focus(); });
          input.addEventListener('input', () => filter(input.value.toLowerCase().trim()));
          input.addEventListener('keydown', e => {
            if (e.key === 'Enter') items.find(i => i.style.display !== 'none')?.click();
          });
          document.addEventListener('keydown', e => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
              e.preventDefault();
              bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
          });
        });
      })();
    </script>

    @include('backend.dashboard.partials.scripts-forms')

    @stack('scripts')
  </body>
</html>
