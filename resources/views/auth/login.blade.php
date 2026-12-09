<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk &middot; Toko Sinar Mart</title>

    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
<div class="login-page">
    <section class="login-panel">
        <div class="login-card">
            <div class="mb-4">
                <div>
                    <strong class="d-block">Toko Sinar Mart</strong>
                    <small class="text-muted">Sistem Informasi Toko</small>
                </div>
            </div>

            <h2>Selamat datang kembali</h2>
            <p class="sub">Masuk dengan akun yang diberikan pemilik toko.</p>

            @include('partials.flash')

            <form method="POST" action="{{ route('login.proses') }}" autocomplete="on">
                @csrf
                <div class="mb-3">
                    <label for="login" class="form-label">Username atau Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control @error('login') is-invalid @enderror" id="login"
                               name="login" value="{{ old('login') }}" placeholder="contoh: pemilik" required autofocus>
                    </div>
                    @error('login')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password"
                               name="password" placeholder="Masukkan password" required>
                    </div>
                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 mt-2">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Aplikasi
                </button>
            </form>

            <div class="demo-box">
                <div class="title">Akun demo (klik untuk mengisi)</div>
                <button type="button" class="demo-btn" data-demo-user="pemilik" data-demo-password="pemilik123">
                    <span class="role"><i class="bi bi-person-gear me-1"></i> Pemilik</span>
                    <span class="cred">pemilik / pemilik123</span>
                </button>
                <button type="button" class="demo-btn" data-demo-user="gudang" data-demo-password="gudang123">
                    <span class="role"><i class="bi bi-boxes me-1"></i> Admin Gudang</span>
                    <span class="cred">gudang / gudang123</span>
                </button>
                <button type="button" class="demo-btn" data-demo-user="kasir" data-demo-password="kasir123">
                    <span class="role"><i class="bi bi-cash-register me-1"></i> Kasir</span>
                    <span class="cred">kasir / kasir123</span>
                </button>
                <button type="button" class="demo-btn" data-demo-user="pemasok" data-demo-password="pemasok123">
                    <span class="role"><i class="bi bi-truck me-1"></i> Pemasok</span>
                    <span class="cred">pemasok / pemasok123</span>
                </button>
            </div>

            <p class="text-center text-muted mt-4 mb-0" style="font-size:.75rem">
                &copy; {{ date('Y') }} Toko Sinar Mart. Semua hak dilindungi.
            </p>
        </div>
    </section>
</div>

<script src="{{ asset('assets/vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>
