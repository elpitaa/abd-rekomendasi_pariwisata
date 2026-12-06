<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — Admin Wisata</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f0f2f5; }
        /* Sidebar */
        .sidebar {
            width: 240px; min-height: 100vh; position: fixed; top: 0; left: 0;
            background: linear-gradient(180deg, #0d6efd 0%, #084298 100%);
            z-index: 1000; display: flex; flex-direction: column;
        }
        .sidebar-brand {
            padding: 1.25rem 1.25rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,.15);
            color: white; text-decoration: none;
        }
        .sidebar-brand .brand-title { font-size: .9rem; font-weight: 700; line-height: 1.3; }
        .sidebar-brand .brand-sub   { font-size: .72rem; opacity: .75; }
        .sidebar-nav { flex: 1; padding: .75rem 0; }
        .sidebar-nav .nav-section {
            font-size: .68rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: .08em; color: rgba(255,255,255,.5);
            padding: .75rem 1.25rem .25rem;
        }
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,.8); padding: .6rem 1.25rem;
            border-radius: 0; display: flex; align-items: center; gap: .6rem;
            font-size: .88rem; transition: background .15s, color .15s;
        }
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .nav-link.active {
            background: rgba(255,255,255,.18); color: #fff;
        }
        .sidebar-nav .nav-link i { font-size: 1rem; width: 1.2rem; text-align: center; }
        .sidebar-footer {
            padding: .75rem 1.25rem; border-top: 1px solid rgba(255,255,255,.15);
        }
        /* Main */
        .main-content { margin-left: 240px; min-height: 100vh; }
        .topbar {
            background: white; box-shadow: 0 1px 4px rgba(0,0,0,.08);
            padding: .75rem 1.5rem; display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 900;
        }
        .topbar .page-title { font-size: 1.1rem; font-weight: 700; margin: 0; }
        .content-area { padding: 1.5rem; }
        /* Alert flash */
        .flash-alert { position: fixed; top: 1rem; right: 1rem; z-index: 9999; min-width: 300px; }
        @media (max-width: 767px) {
            .sidebar { transform: translateX(-100%); transition: transform .3s; }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
    @stack('styles')
</head>
<body>

{{-- ===================== SIDEBAR ===================== --}}
<aside class="sidebar" id="sidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-brand text-decoration-none">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-geo-alt-fill fs-4 text-white"></i>
            <div>
                <div class="brand-title text-white">Panel Admin</div>
                <div class="brand-sub">Rekomendasi Wisata</div>
            </div>
        </div>
    </a>

    <nav class="sidebar-nav">
        <div class="nav-section">Menu Utama</div>
        <a href="{{ route('admin.dashboard') }}"
           class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="nav-section mt-2">Data Wisata</div>
        <a href="{{ route('admin.wisata.index') }}"
           class="nav-link {{ request()->routeIs('admin.wisata.*') ? 'active' : '' }}">
            <i class="bi bi-map"></i> Kelola Destinasi
        </a>
        <a href="{{ route('admin.wisata.create') }}"
           class="nav-link {{ request()->routeIs('admin.wisata.create') ? 'active' : '' }}">
            <i class="bi bi-plus-circle"></i> Tambah Destinasi
        </a>

        <div class="nav-section mt-2">Manajemen</div>
        <a href="{{ route('admin.akun.index') }}"
           class="nav-link {{ request()->routeIs('admin.akun.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i> Kelola Akun
        </a>
        <a href="{{ route('admin.akun.create') }}"
           class="nav-link {{ request()->routeIs('admin.akun.create') ? 'active' : '' }}">
            <i class="bi bi-person-plus"></i> Tambah Akun
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="text-white-50 small mb-2">
            <i class="bi bi-person-circle me-1"></i>
            {{ auth()->user()->name }}
            <span class="badge bg-warning text-dark ms-1">Admin</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-left me-1"></i> Logout
            </button>
        </form>
    </div>
</aside>

{{-- ===================== MAIN CONTENT ===================== --}}
<div class="main-content">
    <div class="topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-sm btn-outline-secondary d-md-none" id="toggleSidebar">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="page-title">@yield('page-title', 'Dashboard')</h1>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small d-none d-md-inline">
                <i class="bi bi-clock me-1"></i>{{ now()->format('d M Y, H:i') }}
            </span>
        </div>
    </div>

    <div class="content-area">
        {{-- Flash message --}}
        @if (session('sukses'))
            <div class="flash-alert alert alert-success alert-dismissible fade show shadow" role="alert">
                <i class="bi bi-check-circle me-2"></i>{{ session('sukses') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('peringatan'))
            <div class="flash-alert alert alert-warning alert-dismissible fade show shadow" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('peringatan') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->has('hapus'))
            <div class="flash-alert alert alert-danger alert-dismissible fade show shadow" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ $errors->first('hapus') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Toggle sidebar mobile
    document.getElementById('toggleSidebar')?.addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('show');
    });
    // Auto-dismiss flash
    setTimeout(function () {
        document.querySelectorAll('.flash-alert').forEach(function (el) {
            bootstrap.Alert.getOrCreateInstance(el).close();
        });
    }, 4000);
</script>
@stack('scripts')
</body>
</html>
