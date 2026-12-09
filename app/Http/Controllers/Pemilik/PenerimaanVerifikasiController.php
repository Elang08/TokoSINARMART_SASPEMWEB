<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Penerimaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenerimaanVerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $penerimaan = Penerimaan::with(['pemasok', 'pembuat', 'detail'])
            ->when($request->filled('status'), fn ($q) => $q->where('status_verifikasi', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('no_faktur', 'like', "%{$cari}%")
                    ->orWhereHas('pemasok', fn ($p) => $p->where('nama', 'like', "%{$cari}%")));
            })
            ->orderByRaw("FIELD(status_verifikasi, 'menunggu', 'disetujui', 'ditolak')")
            ->latest('tanggal')
            ->paginate(10)
            ->withQueryString();

        $jumlahMenunggu = Penerimaan::where('status_verifikasi', 'menunggu')->count();

        return view('pemilik.penerimaan.index', compact('penerimaan', 'jumlahMenunggu'));
    }

    public function show(Penerimaan $penerimaan): View
    {
        $penerimaan->load(['pemasok', 'detail.barang', 'pembuat', 'verifikator']);

        return view('pemilik.penerimaan.show', compact('penerimaan'));
    }

    public function tandaiLunas(Penerimaan $penerimaan): RedirectResponse
    {
        $berhasil = DB::transaction(function () use ($penerimaan) {
            $terkunci = Penerimaan::whereKey($penerimaan->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->status_bayar !== 'utang') {
                return false;
            }

            $statusLama = $terkunci->status_bayar;
            $terkunci->update(['status_bayar' => 'lunas']);

            JejakPerubahan::catat(
                'penerimaan',
                'TANDAI_LUNAS',
                'no_faktur='.$terkunci->no_faktur.'; status_bayar='.$statusLama,
                'no_faktur='.$terkunci->no_faktur.'; status_bayar=lunas',
                'Pemilik menandai pembayaran penerimaan sebagai lunas.',
            );

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', 'Pembayaran penerimaan ini bukan berstatus Utang.');
        }

        return back()->with('success', 'Pembayaran faktur '.$penerimaan->no_faktur.' berhasil diubah menjadi Lunas.');
    }

    public function setujui(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        if ($penerimaan->status_verifikasi !== 'menunggu') {
            return back()->with('error', 'Penerimaan ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($penerimaan, $data) {
            $penerimaan = Penerimaan::whereKey($penerimaan->id)->lockForUpdate()->firstOrFail();
            $penerimaan->load('detail.barang');

            foreach ($penerimaan->detail as $detail) {
                // Stok hanya bertambah sebesar jumlah barang BAIK.
                if ((int) $detail->jumlah_baik > 0) {
                    Barang::whereKey($detail->kode_barang)
                        ->lockForUpdate()
                        ->firstOrFail()
                        ->increment('stok', (int) $detail->jumlah_baik);
                }

                JejakPerubahan::catat(
                    'penerimaan',
                    'VERIFIKASI_ITEM',
                    null,
                    json_encode([
                        'no_faktur' => $penerimaan->no_faktur,
                        'kode' => $detail->kode_barang,
                        'jumlah_baik_masuk_stok' => (int) $detail->jumlah_baik,
                        'jumlah_rusak_kerugian' => (int) $detail->jumlah_rusak,
                        'nilai_kerugian' => (float) $detail->barang->harga_beli * (int) $detail->jumlah_rusak,
                    ], JSON_UNESCAPED_UNICODE),
                    'Pemilik menyetujui penerimaan. Stok bertambah hanya dari barang baik; barang rusak dicatat sebagai kerugian.',
                );
            }

            $penerimaan->update([
                'status_verifikasi' => 'disetujui',
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
                'catatan' => trim(($penerimaan->catatan ?? '')."\n".($data['catatan'] ?? '')) ?: $penerimaan->catatan,
            ]);

            JejakPerubahan::catat('penerimaan', 'SETUJUI', 'menunggu', 'disetujui', $data['catatan'] ?? 'Penerimaan disetujui pemilik.');
        });

        return back()->with('success', 'Penerimaan '.$penerimaan->no_faktur.' disetujui. Stok bertambah sesuai jumlah barang baik.');
    }

    public function tolak(Request $request, Penerimaan $penerimaan): RedirectResponse
    {
        if ($penerimaan->status_verifikasi !== 'menunggu') {
            return back()->with('error', 'Penerimaan ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $penerimaan->update([
            'status_verifikasi' => 'ditolak',
            'diverifikasi_oleh' => auth()->id(),
            'diverifikasi_pada' => now(),
            'catatan' => trim(($penerimaan->catatan ?? '')."\nDitolak: ".$data['alasan']),
        ]);

        JejakPerubahan::catat('penerimaan', 'TOLAK', 'menunggu', 'ditolak', $data['alasan']);

        return back()->with('success', 'Penerimaan '.$penerimaan->no_faktur.' ditolak. Stok tidak berubah.');
    }
}
