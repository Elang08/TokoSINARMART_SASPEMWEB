<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Retur;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReturController extends Controller
{
    public function index(Request $request): View
    {
        $transaksi = null;
        $itemTersedia = collect();
        $noTransaksi = trim((string) $request->query('no_transaksi', ''));

        if ($noTransaksi !== '') {
            $transaksi = Transaksi::with(['detail.barang', 'kasir', 'retur'])
                ->where('no_transaksi', $noTransaksi)
                ->first();

            if ($transaksi) {
                $itemTersedia = $transaksi->detail->map(function ($d) use ($transaksi) {
                    $diretur = (int) $transaksi->retur
                        ->where('kode_barang', $d->kode_barang)
                        ->where('status', '!=', 'ditolak')
                        ->sum('jumlah');

                    return [
                        'kode' => $d->kode_barang,
                        'nama' => $d->barang?->nama ?? $d->kode_barang,
                        'jumlah_beli' => (int) $d->jumlah,
                        'sudah_retur' => $diretur,
                        'tersisa' => max(0, (int) $d->jumlah - $diretur),
                        'harga' => (float) $d->harga_satuan,
                    ];
                });
            }
        }

        $riwayat = Retur::with(['barang', 'transaksi', 'penyetuju'])
            ->where('diajukan_oleh', Auth::id())
            ->latest()
            ->limit(10)
            ->get();

        return view('kasir.retur.index', compact('transaksi', 'itemTersedia', 'noTransaksi', 'riwayat'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_transaksi' => ['required', 'string', 'exists:transaksi,no_transaksi'],
            'kode_barang' => ['required', 'string', 'exists:barang,kode'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'tindakan' => ['required', 'in:kembalikan_uang,tukar_barang'],
            'layak_jual' => ['nullable', 'boolean'],
        ], [
            'no_transaksi.required' => 'Nomor transaksi wajib diisi.',
            'no_transaksi.exists' => 'Nomor transaksi tidak ditemukan.',
            'kode_barang.required' => 'Barang yang diretur wajib dipilih.',
            'jumlah.required' => 'Jumlah retur wajib diisi.',
            'jumlah.min' => 'Jumlah retur minimal 1.',
            'alasan.required' => 'Alasan retur wajib diisi.',
            'alasan.min' => 'Alasan retur minimal 5 karakter.',
        ]);

        $transaksi = Transaksi::with('detail')->where('no_transaksi', $data['no_transaksi'])->firstOrFail();

        if (now()->greaterThan(Carbon::parse($transaksi->waktu)->addDays(2))) {
            throw ValidationException::withMessages([
                'no_transaksi' => 'Retur ditolak. Batas waktu retur maksimal 2 hari setelah transaksi.',
            ]);
        }

        $detail = $transaksi->detail->firstWhere('kode_barang', $data['kode_barang']);

        if (! $detail) {
            throw ValidationException::withMessages(['kode_barang' => 'Barang tersebut tidak ada pada transaksi ini.']);
        }

        $sudahDiretur = (int) $transaksi->retur()
            ->where('kode_barang', $data['kode_barang'])
            ->where('status', '!=', 'ditolak')
            ->sum('jumlah');

        $sisa = (int) $detail->jumlah - $sudahDiretur;

        if ((int) $data['jumlah'] > $sisa) {
            throw ValidationException::withMessages([
                'jumlah' => "Jumlah retur melebihi sisa barang yang bisa diretur ({$sisa}).",
            ]);
        }

        $layakJual = $request->boolean('layak_jual');

        $retur = DB::transaction(function () use ($data, $transaksi, $layakJual) {
            $tanggal = now()->format('Ymd');
            $prefix = 'RTR-'.$tanggal.'-';
            $terakhir = Retur::where('no_retur', 'like', $prefix.'%')->orderByDesc('no_retur')->value('no_retur');
            $urut = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

            do {
                $noRetur = $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
                $urut++;
            } while (Retur::where('no_retur', $noRetur)->exists());

            return Retur::create([
                'no_retur' => $noRetur,
                'transaksi_id' => $transaksi->id,
                'kode_barang' => $data['kode_barang'],
                'jumlah' => (int) $data['jumlah'],
                'alasan' => $data['alasan'],
                'tindakan' => $data['tindakan'],
                'layak_jual' => $layakJual,
                'status' => 'menunggu',
                'diajukan_oleh' => Auth::id(),
            ]);
        });

        \App\Models\JejakPerubahan::catat(
            'retur',
            'AJUKAN',
            null,
            json_encode([
                'no_retur' => $retur->no_retur,
                'no_transaksi' => $transaksi->no_transaksi,
                'kode' => $data['kode_barang'],
                'jumlah' => (int) $data['jumlah'],
                'layak_jual' => $layakJual,
            ]),
            'Kasir mengajukan retur atas permintaan pembeli.',
        );

        return redirect()->route('kasir.retur.index', ['no_transaksi' => $transaksi->no_transaksi])
            ->with('success', 'Retur '.$retur->no_retur.' berhasil diajukan dan menunggu persetujuan pemilik. Stok belum berubah.');
    }
}
