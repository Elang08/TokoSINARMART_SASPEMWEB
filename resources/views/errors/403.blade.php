<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak &middot; Toko Sinar Mart</title>
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="error-page">
    <div class="error-card">
        <div class="error-code">403</div>
        <h1>Akses Ditolak</h1>
        <p>Halaman ini bukan untuk peran Anda. Sistem membatasi setiap menu sesuai hak akses: Pemilik, Admin Gudang, dan Kasir.</p>
        @auth
            @php
                $dashboard = match (auth()->user()->peran) {
                    'pemilik' => route('pemilik.dashboard'),
                    'admin_gudang' => route('gudang.dashboard'),
                    default => route('kasir.dashboard'),
                };
            @endphp
            <a href="{{ $dashboard }}" class="btn btn-primary"><i class="bi bi-house-door me-1"></i> Kembali ke Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</a>
        @endauth
        <div class="error-note">Toko Sinar Mart &middot; Sistem Informasi Penjualan &amp; Persediaan</div>
    </div>
</body>
</html>
