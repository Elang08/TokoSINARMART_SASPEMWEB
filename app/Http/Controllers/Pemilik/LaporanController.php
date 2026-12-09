<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\DetailTransaksi;
use App\Models\Penerimaan;
use App\Models\Retur;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        [$dari, $sampai] = $this->rentang($request);

        $transaksi = Transaksi::with(['detail', 'kasir'])
            ->where('status', 'lunas')
            ->whereBetween('waktu', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->get();

        $totalPenjualan = (float) $transaksi->sum('total');
        $totalDiskon = (float) $transaksi->sum('diskon');
        $totalSubtotal = (float) $transaksi->sum('subtotal');
        $labaKotor = (float) $transaksi->sum(fn (Transaksi $t) => $t->labaKotor());
        $jumlahTransaksi = $transaksi->count();
        $rataRata = $jumlahTransaksi > 0 ? $totalPenjualan / $jumlahTransaksi : 0;

        $harian = $transaksi->groupBy(fn (Transaksi $t) => $t->waktu->toDateString())
            ->map(function ($items, $tanggal) {
                return [
                    'tanggal' => Carbon::parse($tanggal),
                    'jumlah' => $items->count(),
                    'subtotal' => (float) $items->sum('subtotal'),
                    'diskon' => (float) $items->sum('diskon'),
                    'total' => (float) $items->sum('total'),
                    'laba' => (float) $items->sum(fn (Transaksi $t) => $t->labaKotor()),
                ];
            })
            ->sortKeys();

        $terlaris = DetailTransaksi::query()
            ->select('kode_barang', DB::raw('SUM(jumlah) as total_terjual'), DB::raw('SUM(jumlah * harga_satuan) as total_nilai'))
            ->with('barang')
            ->whereHas('transaksi', fn ($q) => $q->where('status', 'lunas')
                ->whereBetween('waktu', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]))
            ->groupBy('kode_barang')
            ->orderByDesc('total_terjual')
            ->limit(10)
            ->get();

        $labaPerBarang = DetailTransaksi::query()
            ->select('kode_barang')
            ->selectRaw('SUM(jumlah) as jumlah_terjual')
            ->selectRaw('1.0 * SUM(jumlah * harga_beli) / SUM(jumlah) as harga_beli')
            ->selectRaw('1.0 * SUM(jumlah * harga_satuan) / SUM(jumlah) as harga_jual')
            ->selectRaw('1.0 * SUM(jumlah * (harga_satuan - harga_beli)) / SUM(jumlah) as laba_kotor_per_unit')
            ->selectRaw('SUM(jumlah * (harga_satuan - harga_beli)) as total_laba_kotor')
            ->with('barang')
            ->whereHas('transaksi', fn ($q) => $q->where('status', 'lunas')
                ->whereBetween('waktu', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]))
            ->groupBy('kode_barang')
            ->orderByDesc('total_laba_kotor')
            ->get();

        $stokMenipis = Barang::stokMenipis()->orderByRaw('(stok_minimum - stok) DESC')->get();

        $penerimaan = Penerimaan::with(['pemasok', 'detail.barang'])
            ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()])
            ->orderByDesc('tanggal')
            ->get();

        $kerugianRusak = (float) DetailPenerimaan::with('barang')
            ->whereHas('penerimaan', fn ($q) => $q->where('status_verifikasi', 'disetujui')
                ->whereBetween('tanggal', [$dari->toDateString(), $sampai->toDateString()]))
            ->get()
            ->sum(fn (DetailPenerimaan $d) => (float) $d->barang->harga_beli * (int) $d->jumlah_rusak);

        $retur = Retur::with(['barang', 'transaksi'])
            ->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->latest()
            ->get();

        $shift = Shift::with('kasir')
            ->whereBetween('waktu_buka', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->orderByDesc('waktu_buka')
            ->get();

        return view('pemilik.laporan.index', compact(
            'dari',
            'sampai',
            'transaksi',
            'totalPenjualan',
            'totalDiskon',
            'totalSubtotal',
            'labaKotor',
            'jumlahTransaksi',
            'rataRata',
            'harian',
            'terlaris',
            'labaPerBarang',
            'stokMenipis',
            'penerimaan',
            'kerugianRusak',
            'retur',
            'shift',
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->rentang($request);

        $transaksi = Transaksi::with(['detail', 'kasir'])
            ->where('status', 'lunas')
            ->whereBetween('waktu', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->orderBy('waktu')
            ->get();

        $nama = 'laporan-penjualan-'.$dari->format('Ymd').'-'.$sampai->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($transaksi) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No Transaksi', 'Waktu', 'Kasir', 'Metode', 'Subtotal', 'Diskon', 'Total', 'Laba Kotor']);

            foreach ($transaksi as $t) {
                fputcsv($handle, [
                    $t->no_transaksi,
                    $t->waktu->format('Y-m-d H:i'),
                    $t->kasir->nama,
                    $t->labelMetode(),
                    number_format((float) $t->subtotal, 2, '.', ''),
                    number_format((float) $t->diskon, 2, '.', ''),
                    number_format((float) $t->total, 2, '.', ''),
                    number_format($t->labaKotor(), 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rentang(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();

        return [$dari, $sampai];
    }
}
