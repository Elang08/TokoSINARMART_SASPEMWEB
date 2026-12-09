<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\Penerimaan;
use App\Models\PesananRestok;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\DeteksiDuplikat;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function pemilik(DeteksiDuplikat $deteksi): View
    {
        $hariIni = now()->toDateString();

        $stokMenipis = Barang::stokMenipis()
            ->orderByRaw('(stok_minimum - stok) DESC')
            ->limit(8)
            ->get();

        $penerimaanMenunggu = Penerimaan::with(['pemasok', 'detail'])
            ->where('status_verifikasi', 'menunggu')
            ->latest('tanggal')
            ->limit(5)
            ->get();
        $returMenunggu = Retur::with(['barang', 'transaksi'])
            ->where('status', 'menunggu')
            ->latest()
            ->limit(5)
            ->get();

        $shiftHariIni = Shift::with('kasir')
            ->whereDate('waktu_buka', $hariIni)
            ->orderByDesc('waktu_buka')
            ->get();

        $shiftAktif = Shift::with('kasir')->where('terkunci', false)->whereNull('waktu_tutup')->get();

        $transaksiCuriga = $deteksi->cari()->take(5);
        $transaksiTerbaru = Transaksi::with(['kasir', 'detail'])
            ->where('status', 'lunas')
            ->latest('waktu')
            ->limit(6)
            ->get();

        return view('dashboard.pemilik', compact(
            'stokMenipis',
            'penerimaanMenunggu',
            'returMenunggu',
            'shiftHariIni',
            'shiftAktif',
            'transaksiCuriga',
            'transaksiTerbaru',
        ));
    }

    public function gudang(): View
    {
        $barangTerbaru = Barang::latest()->limit(5)->get();
        $stokMenipis = Barang::stokMenipis()->orderByRaw('(stok_minimum - stok) DESC')->get();
        $penerimaanTerbaru = Penerimaan::with(['pemasok', 'detail'])
            ->latest('tanggal')
            ->limit(5)
            ->get();
        $pesananRestokTerbaru = PesananRestok::with(['pemasok', 'barang'])
            ->latest('tanggal_pesanan')
            ->limit(5)
            ->get();

        $barangRusak = DetailPenerimaan::with(['barang', 'penerimaan.pemasok'])
            ->where('jumlah_rusak', '>', 0)
            ->latest()
            ->limit(8)
            ->get();

        return view('dashboard.gudang', compact(
            'barangTerbaru',
            'stokMenipis',
            'penerimaanTerbaru',
            'pesananRestokTerbaru',
            'barangRusak',
        ));
    }

    public function kasir(): View
    {
        $kasir = Auth::user();
        $shiftAktif = $kasir->shiftAktif();

        $riwayatTerakhir = Transaksi::with('detail')
            ->where('kasir_id', $kasir->id)
            ->latest('waktu')
            ->limit(6)
            ->get();

        $returTerbaru = Retur::with(['barang', 'transaksi'])
            ->where('diajukan_oleh', $kasir->id)
            ->latest()
            ->limit(5)
            ->get();

        $stokMenipis = Barang::stokMenipis()->limit(6)->get();

        return view('dashboard.kasir', compact(
            'kasir',
            'shiftAktif',
            'riwayatTerakhir',
            'returTerbaru',
            'stokMenipis',
        ));
    }
}
