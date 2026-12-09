<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Gudang\BarangController as GudangBarangController;
use App\Http\Controllers\Gudang\PemasokController;
use App\Http\Controllers\Gudang\PenerimaanController as GudangPenerimaanController;
use App\Http\Controllers\Gudang\PesananRestokController;
use App\Http\Controllers\Kasir\ReturController as KasirReturController;
use App\Http\Controllers\Kasir\ShiftController as KasirShiftController;
use App\Http\Controllers\Kasir\TransaksiController as KasirTransaksiController;
use App\Http\Controllers\Pemasok\PortalController as PemasokPortalController;
use App\Http\Controllers\Pemilik\BarangHargaController;
use App\Http\Controllers\Pemilik\DiskonController;
use App\Http\Controllers\Pemilik\JejakController;
use App\Http\Controllers\Pemilik\LaporanController;
use App\Http\Controllers\Pemilik\PenerimaanVerifikasiController;
use App\Http\Controllers\Pemilik\PenggunaController;
use App\Http\Controllers\Pemilik\ReturPersetujuanController;
use App\Http\Controllers\Pemilik\ShiftReportController;
use App\Http\Controllers\Pemilik\TransaksiMonitorController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(LoginController::dashboardRoute(Auth::user()));
    }

    return redirect()->route('login');
})->name('beranda');

Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Area Pemilik
|--------------------------------------------------------------------------
*/
Route::prefix('pemilik')->name('pemilik.')->middleware(['auth', 'role:pemilik'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'pemilik'])->name('dashboard');
    Route::get('/profil', [AkunController::class, 'profil'])->name('profil');

    Route::resource('pengguna', PenggunaController::class)->except(['show', 'destroy']);
    Route::post('pengguna/{pengguna}/status', [PenggunaController::class, 'toggle'])->name('pengguna.toggle');

    Route::get('barang', [BarangHargaController::class, 'index'])->name('barang.index');
    Route::get('barang/{barang}/edit', [BarangHargaController::class, 'edit'])->name('barang.edit');
    Route::put('barang/{barang}', [BarangHargaController::class, 'update'])->name('barang.update');

    Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('laporan/export', [LaporanController::class, 'export'])->name('laporan.export');

    Route::get('penerimaan', [PenerimaanVerifikasiController::class, 'index'])->name('penerimaan.index');
    Route::get('penerimaan/{penerimaan}', [PenerimaanVerifikasiController::class, 'show'])->name('penerimaan.show');
    Route::post('penerimaan/{penerimaan}/tandai-lunas', [PenerimaanVerifikasiController::class, 'tandaiLunas'])->name('penerimaan.tandai-lunas');
    Route::post('penerimaan/{penerimaan}/setujui', [PenerimaanVerifikasiController::class, 'setujui'])->name('penerimaan.setujui');
    Route::post('penerimaan/{penerimaan}/tolak', [PenerimaanVerifikasiController::class, 'tolak'])->name('penerimaan.tolak');

    Route::get('retur', [ReturPersetujuanController::class, 'index'])->name('retur.index');
    Route::post('retur/{retur}/setujui', [ReturPersetujuanController::class, 'setujui'])->name('retur.setujui');
    Route::post('retur/{retur}/tolak', [ReturPersetujuanController::class, 'tolak'])->name('retur.tolak');

    Route::get('transaksi', [TransaksiMonitorController::class, 'index'])->name('transaksi.index');
    Route::get('transaksi/{transaksi}', [TransaksiMonitorController::class, 'show'])->name('transaksi.show');
    Route::post('transaksi/{transaksi}/tandai', [TransaksiMonitorController::class, 'tandai'])->name('transaksi.tandai');
    Route::post('transaksi/{transaksi}/bersihkan', [TransaksiMonitorController::class, 'bersihkan'])->name('transaksi.bersihkan');

    Route::get('shift', [ShiftReportController::class, 'index'])->name('shift.index');
    Route::get('shift/{shift}', [ShiftReportController::class, 'show'])->name('shift.show');

    Route::get('diskon', [DiskonController::class, 'index'])->name('diskon.index');
    Route::put('diskon', [DiskonController::class, 'update'])->name('diskon.update');

    Route::get('jejak', [JejakController::class, 'index'])->name('jejak.index');
});

/*
|--------------------------------------------------------------------------
| Area Admin Gudang
|--------------------------------------------------------------------------
*/
Route::prefix('gudang')->name('gudang.')->middleware(['auth', 'role:admin_gudang'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'gudang'])->name('dashboard');
    Route::get('/profil', [AkunController::class, 'profil'])->name('profil');

    Route::get('pesanan-restok', [PesananRestokController::class, 'index'])->name('pesanan-restok.index');
    Route::get('pesanan-restok/create', [PesananRestokController::class, 'create'])->name('pesanan-restok.create');
    Route::post('pesanan-restok', [PesananRestokController::class, 'store'])->name('pesanan-restok.store');
    Route::post('pesanan-restok/{pesanan}/terima', [PesananRestokController::class, 'terima'])->name('pesanan-restok.terima');
    Route::post('pesanan-restok/{pesanan}/bayar', [PesananRestokController::class, 'bayar'])->name('pesanan-restok.bayar');

    Route::get('stok', [GudangPenerimaanController::class, 'stok'])->name('stok.index');

    Route::get('barang', [GudangBarangController::class, 'index'])->name('barang.index');
    Route::get('barang/create', [GudangBarangController::class, 'create'])->name('barang.create');
    Route::post('barang', [GudangBarangController::class, 'store'])->name('barang.store');
    Route::get('barang/{barang}', [GudangBarangController::class, 'show'])->name('barang.show');
    Route::get('barang/{barang}/edit', [GudangBarangController::class, 'edit'])->name('barang.edit');
    Route::put('barang/{barang}', [GudangBarangController::class, 'update'])->name('barang.update');
    Route::post('barang/{barang}/status', [GudangBarangController::class, 'toggle'])->name('barang.toggle');

    Route::get('penerimaan', [GudangPenerimaanController::class, 'index'])->name('penerimaan.index');
    Route::get('penerimaan/create', [GudangPenerimaanController::class, 'create'])->name('penerimaan.create');
    Route::post('penerimaan', [GudangPenerimaanController::class, 'store'])->name('penerimaan.store');
    Route::get('penerimaan/rusak', [GudangPenerimaanController::class, 'rusak'])->name('penerimaan.rusak');
    Route::get('penerimaan/{penerimaan}', [GudangPenerimaanController::class, 'show'])->name('penerimaan.show');

    Route::get('pemasok', [PemasokController::class, 'index'])->name('pemasok.index');
    Route::get('pemasok/create', [PemasokController::class, 'create'])->name('pemasok.create');
    Route::post('pemasok', [PemasokController::class, 'store'])->name('pemasok.store');
    Route::get('pemasok/{pemasok}/edit', [PemasokController::class, 'edit'])->name('pemasok.edit');
    Route::put('pemasok/{pemasok}', [PemasokController::class, 'update'])->name('pemasok.update');
});

/*
|--------------------------------------------------------------------------
| Area Kasir
|--------------------------------------------------------------------------
*/
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'role:kasir'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'kasir'])->name('dashboard');
    Route::get('/profil', [AkunController::class, 'profil'])->name('profil');

    Route::get('shift', [KasirShiftController::class, 'index'])->name('shift.index');
    Route::post('shift/buka', [KasirShiftController::class, 'buka'])->name('shift.buka');
    Route::post('shift/tutup', [KasirShiftController::class, 'tutup'])->name('shift.tutup');

    Route::get('transaksi', [KasirTransaksiController::class, 'index'])->name('transaksi.index');
    Route::get('transaksi/cari', [KasirTransaksiController::class, 'cari'])->name('transaksi.cari');
    Route::post('transaksi', [KasirTransaksiController::class, 'store'])->name('transaksi.store');
    Route::get('transaksi/{transaksi}/struk', [KasirTransaksiController::class, 'struk'])->name('transaksi.struk');
    Route::get('riwayat', [KasirTransaksiController::class, 'riwayat'])->name('transaksi.riwayat');

    Route::get('retur', [KasirReturController::class, 'index'])->name('retur.index');
    Route::post('retur', [KasirReturController::class, 'store'])->name('retur.store');
});

/*
|--------------------------------------------------------------------------
| Portal Pemasok
|--------------------------------------------------------------------------
*/
Route::prefix('pemasok')->name('pemasok.')->middleware(['auth', 'role:pemasok'])->group(function () {
    Route::get('/dashboard', [PemasokPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/pesanan', [PemasokPortalController::class, 'pesanan'])->name('pesanan');
    Route::get('/penerimaan', [PemasokPortalController::class, 'penerimaan'])->name('penerimaan');
    Route::get('/pembayaran', [PemasokPortalController::class, 'pembayaran'])->name('pembayaran');
    Route::get('/faktur', [PemasokPortalController::class, 'faktur'])->name('faktur');
    Route::get('/faktur/{id}', [PemasokPortalController::class, 'formFaktur'])->name('faktur.form');
    Route::post('/faktur/{id}', [PemasokPortalController::class, 'serahkanFaktur'])->name('faktur.store');
    Route::get('/pengiriman', [PemasokPortalController::class, 'pengiriman'])->name('pengiriman');
    Route::post('/pengiriman/{id}/konfirmasi', [PemasokPortalController::class, 'konfirmasiPengiriman'])->name('pengiriman.konfirmasi');
    Route::get('/profil', [PemasokPortalController::class, 'profil'])->name('profil');
});
