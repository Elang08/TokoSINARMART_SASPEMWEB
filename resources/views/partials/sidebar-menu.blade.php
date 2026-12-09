@php
    $u = auth()->user();
    $isPemilik = $u->isPemilik();
    $isGudang = $u->isAdminGudang();
    $isKasir = $u->isKasir();
    $isPemasok = $u->isPemasok();
    $dashboardRoute = match ($u->peran) {
        'pemilik' => 'pemilik.dashboard',
        'admin_gudang' => 'gudang.dashboard',
        'kasir' => 'kasir.dashboard',
        'pemasok' => 'pemasok.dashboard',
        default => 'login',
    };
    $profileRoute = $isPemilik ? 'pemilik.profil' : ($isGudang ? 'gudang.profil' : ($isKasir ? 'kasir.profil' : 'pemasok.profil'));
    $r = fn (array $names) => request()->routeIs(...$names);
@endphp

<div class="sidebar-brand px-2">
    <div class="brand-mark"><i class="bi bi-shop-window" aria-hidden="true"></i></div>
    <div>
        <div class="brand-name">Toko Sinar Mart</div>
        <div class="brand-sub">Sistem Informasi Toko</div>
    </div>
</div>

<span class="sidebar-role">{{ $u->labelPeran() }}</span>

<nav class="sidebar-nav">
    <div class="nav-label">Utama</div>
    <a href="{{ route($dashboardRoute) }}" class="sidebar-link {{ $r(['*.dashboard']) ? 'active' : '' }}">
        <i class="bi bi-house-door" aria-hidden="true"></i> Dashboard
    </a>

    @if ($isPemilik)
        <div class="nav-label">Operasional</div>
        <a href="{{ route('pemilik.transaksi.index') }}" class="sidebar-link {{ $r(['pemilik.transaksi.*']) ? 'active' : '' }}">
            <i class="bi bi-receipt" aria-hidden="true"></i> Monitoring Transaksi
        </a>
        <a href="{{ route('pemilik.penerimaan.index') }}" class="sidebar-link {{ $r(['pemilik.penerimaan.*']) ? 'active' : '' }}">
            <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i> Verifikasi Penerimaan
        </a>
        <a href="{{ route('pemilik.retur.index') }}" class="sidebar-link {{ $r(['pemilik.retur.*']) ? 'active' : '' }}">
            <i class="bi bi-arrow-return-left" aria-hidden="true"></i> Persetujuan Retur
        </a>
        <a href="{{ route('pemilik.shift.index') }}" class="sidebar-link {{ $r(['pemilik.shift.*']) ? 'active' : '' }}">
            <i class="bi bi-clock-history" aria-hidden="true"></i> Laporan Shift
        </a>

        <div class="nav-label">Master &amp; Laporan</div>
        <a href="{{ route('pemilik.barang.index') }}" class="sidebar-link {{ $r(['pemilik.barang.*']) ? 'active' : '' }}">
            <i class="bi bi-tag" aria-hidden="true"></i> Harga Barang
        </a>
        <a href="{{ route('pemilik.laporan.index') }}" class="sidebar-link {{ $r(['pemilik.laporan.*']) ? 'active' : '' }}">
            <i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i> Laporan Penjualan
        </a>
        <a href="{{ route('pemilik.pengguna.index') }}" class="sidebar-link {{ $r(['pemilik.pengguna.*']) ? 'active' : '' }}">
            <i class="bi bi-people" aria-hidden="true"></i> Kelola Pengguna
        </a>

        <div class="nav-label">Pengaturan</div>
        <a href="{{ route('pemilik.diskon.index') }}" class="sidebar-link {{ $r(['pemilik.diskon.*']) ? 'active' : '' }}">
            <i class="bi bi-percent" aria-hidden="true"></i> Kelola Diskon
        </a>
        <a href="{{ route('pemilik.jejak.index') }}" class="sidebar-link {{ $r(['pemilik.jejak.*']) ? 'active' : '' }}">
            <i class="bi bi-journal-text" aria-hidden="true"></i> Jejak Perubahan
        </a>
    @endif

    @if ($isGudang)
        <div class="nav-label">Persediaan</div>
        <a href="{{ route('gudang.barang.index') }}" class="sidebar-link {{ $r(['gudang.barang.*']) ? 'active' : '' }}">
            <i class="bi bi-box-seam" aria-hidden="true"></i> Data Barang
        </a>
        <a href="{{ route('gudang.stok.index') }}" class="sidebar-link {{ $r(['gudang.stok.*']) ? 'active' : '' }}">
            <i class="bi bi-clipboard-data" aria-hidden="true"></i> Kelola Stok
        </a>
        <a href="{{ route('gudang.pemasok.index') }}" class="sidebar-link {{ $r(['gudang.pemasok.*']) ? 'active' : '' }}">
            <i class="bi bi-truck" aria-hidden="true"></i> Data Pemasok
        </a>
        <a href="{{ route('gudang.pesanan-restok.index') }}" class="sidebar-link {{ $r(['gudang.pesanan-restok.*']) ? 'active' : '' }}">
            <i class="bi bi-cart-plus" aria-hidden="true"></i> Pesanan Restok
        </a>
        <a href="{{ route('gudang.penerimaan.create') }}" class="sidebar-link {{ $r(['gudang.penerimaan.create']) ? 'active' : '' }}">
            <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i> Penerimaan Barang
        </a>
        <a href="{{ route('gudang.penerimaan.index') }}" class="sidebar-link {{ $r(['gudang.penerimaan.index','gudang.penerimaan.show']) ? 'active' : '' }}">
            <i class="bi bi-clock-history" aria-hidden="true"></i> Riwayat Penerimaan
        </a>
        <a href="{{ route('gudang.penerimaan.rusak') }}" class="sidebar-link {{ $r(['gudang.penerimaan.rusak']) ? 'active' : '' }}">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Barang Rusak
        </a>
    @endif

    @if ($isKasir)
        <div class="nav-label">Penjualan</div>
        <a href="{{ route('kasir.transaksi.index') }}" class="sidebar-link {{ $r(['kasir.transaksi.index']) ? 'active' : '' }}">
            <i class="bi bi-cart" aria-hidden="true"></i> Transaksi Baru (POS)
        </a>
        <a href="{{ route('kasir.transaksi.riwayat') }}" class="sidebar-link {{ $r(['kasir.transaksi.riwayat','kasir.transaksi.struk']) ? 'active' : '' }}">
            <i class="bi bi-receipt-cutoff" aria-hidden="true"></i> Riwayat Transaksi
        </a>
        <a href="{{ route('kasir.retur.index') }}" class="sidebar-link {{ $r(['kasir.retur.*']) ? 'active' : '' }}">
            <i class="bi bi-arrow-return-left" aria-hidden="true"></i> Ajukan Retur
        </a>

        <div class="nav-label">Shift</div>
        <a href="{{ route('kasir.shift.index') }}" class="sidebar-link {{ $r(['kasir.shift.*']) ? 'active' : '' }}">
            <i class="bi bi-clock" aria-hidden="true"></i> Buka / Tutup Shift
        </a>
    @endif

    @if ($isPemasok)
        <div class="nav-label">Pemasok</div>
        <a href="{{ route('pemasok.pesanan') }}" class="sidebar-link {{ $r(['pemasok.pesanan']) ? 'active' : '' }}">
            <i class="bi bi-cart-check" aria-hidden="true"></i> Pesanan Restok
        </a>
        <a href="{{ route('pemasok.faktur') }}" class="sidebar-link {{ $r(['pemasok.faktur*']) ? 'active' : '' }}">
            <i class="bi bi-file-earmark-text" aria-hidden="true"></i> Serahkan Faktur
        </a>
        <a href="{{ route('pemasok.penerimaan') }}" class="sidebar-link {{ $r(['pemasok.penerimaan']) ? 'active' : '' }}">
            <i class="bi bi-box-arrow-in-down" aria-hidden="true"></i> Status Penerimaan
        </a>
        <a href="{{ route('pemasok.pembayaran') }}" class="sidebar-link {{ $r(['pemasok.pembayaran']) ? 'active' : '' }}">
            <i class="bi bi-credit-card" aria-hidden="true"></i> Status Pembayaran
        </a>
        <a href="{{ route('pemasok.pengiriman') }}" class="sidebar-link {{ $r(['pemasok.pengiriman*']) ? 'active' : '' }}">
            <i class="bi bi-truck" aria-hidden="true"></i> Konfirmasi Pengiriman
        </a>
    @endif

    <div class="nav-label">Akun</div>
    <a href="{{ route($profileRoute) }}" class="sidebar-link {{ $r(['*.profil']) ? 'active' : '' }}">
        <i class="bi bi-person" aria-hidden="true"></i> Profil Saya
    </a>
</nav>

<div class="sidebar-user">
    <span class="avatar">{{ strtoupper(substr($u->nama, 0, 1)) }}</span>
    <div>
        <div class="user-name">{{ $u->nama }}</div>
        <div class="user-role">{{ '@'.$u->username }} · {{ $u->labelPeran() }}</div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn-logout" title="Logout" aria-label="Logout">
            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
        </button>
    </form>
</div>
