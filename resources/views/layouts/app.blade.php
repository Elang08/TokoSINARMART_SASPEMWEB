<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &middot; Toko Sinar Mart</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @stack('head')
</head>
<body>
    <aside class="sidebar d-none d-lg-flex">
        @include('partials.sidebar-menu')
    </aside>

    <div class="offcanvas offcanvas-start sidebar" tabindex="-1" id="sidebarMobile" aria-labelledby="sidebarMobileLabel">
        <div class="d-flex flex-column h-100">
            @include('partials.sidebar-menu')
        </div>
    </div>

    <div class="app-main">
        <header class="topbar">
            <button class="btn btn-outline-secondary btn-sm d-lg-none btn-icon" type="button"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebarMobile" aria-controls="sidebarMobile" aria-label="Buka menu">
                <i class="bi bi-list"></i>
            </button>

            <div class="page-crumb">
                <i class="bi bi-house-door me-1"></i> Sinar Mart
                <span class="mx-1">/</span>
                <strong>@yield('crumb', 'Dashboard')</strong>
            </div>

            <div class="topbar-date">
                <i class="bi bi-calendar3"></i>
                {{ now()->locale('id')->translatedFormat('l, d F Y') }}
            </div>
            <div class="topbar-user">{{ auth()->user()->nama }}</div>
        </header>

        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="app-footer">
            <span>&copy; {{ date('Y') }} Toko Sinar Mart &mdash; Sistem Informasi Penjualan &amp; Persediaan</span>
            <span>Peran: <strong>{{ auth()->user()->labelPeran() ?? '-' }}</strong></span>
        </footer>
    </div>

    <script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/app.js') }}"></script>
    @stack('scripts')
</body>
</html>
