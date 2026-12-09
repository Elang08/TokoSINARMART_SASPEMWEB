<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Retur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReturPersetujuanController extends Controller
{
    public function index(Request $request): View
    {
        $retur = Retur::with(['barang', 'transaksi.kasir', 'pengaju', 'penyetuju'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('no_retur', 'like', "%{$cari}%")
                    ->orWhereHas('transaksi', fn ($t) => $t->where('no_transaksi', 'like', "%{$cari}%")));
            })
            ->orderByRaw("FIELD(status, 'menunggu', 'disetujui', 'ditolak')")
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $jumlahMenunggu = Retur::where('status', 'menunggu')->count();

        return view('pemilik.retur.index', compact('retur', 'jumlahMenunggu'));
    }

    public function setujui(Request $request, Retur $retur): RedirectResponse
    {
        if ($retur->status !== 'menunggu') {
            return back()->with('error', 'Retur ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'catatan_pemilik' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($retur, $data) {
            $retur = Retur::whereKey($retur->id)->lockForUpdate()->firstOrFail();
            $retur->load('barang', 'transaksi');

            if ($retur->layak_jual) {
                Barang::whereKey($retur->kode_barang)->lockForUpdate()->increment('stok', (int) $retur->jumlah);
            }

            $retur->update([
                'status' => 'disetujui',
                'disetujui_oleh' => auth()->id(),
                'disetujui_pada' => now(),
                'catatan_pemilik' => $data['catatan_pemilik'] ?? null,
            ]);

            JejakPerubahan::catat(
                'retur',
                'SETUJUI',
                'menunggu',
                'disetujui',
                'Barang layak jual: '.($retur->layak_jual ? 'ya, stok +'.$retur->jumlah : 'tidak, tidak menambah stok (kerugian)').'. '.($data['catatan_pemilik'] ?? ''),
            );
        });

        return back()->with('success', 'Retur '.$retur->no_retur.' disetujui.'
            .($retur->layak_jual ? ' Barang layak jual dikembalikan ke stok.' : ' Barang tidak layak jual tidak menambah stok.'));
    }

    public function tolak(Request $request, Retur $retur): RedirectResponse
    {
        if ($retur->status !== 'menunggu') {
            return back()->with('error', 'Retur ini sudah diproses sebelumnya.');
        }

        $data = $request->validate([
            'catatan_pemilik' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'catatan_pemilik.required' => 'Alasan penolakan retur wajib diisi.',
            'catatan_pemilik.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $retur->update([
            'status' => 'ditolak',
            'disetujui_oleh' => auth()->id(),
            'disetujui_pada' => now(),
            'catatan_pemilik' => $data['catatan_pemilik'],
        ]);

        JejakPerubahan::catat('retur', 'TOLAK', 'menunggu', 'ditolak', $data['catatan_pemilik']);

        return back()->with('success', 'Retur '.$retur->no_retur.' ditolak.');
    }
}
