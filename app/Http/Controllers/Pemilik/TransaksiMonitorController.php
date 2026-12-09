<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\JejakPerubahan;
use App\Models\Transaksi;
use App\Services\DeteksiDuplikat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiMonitorController extends Controller
{
    public function index(Request $request, DeteksiDuplikat $deteksi): View
    {
        $transaksi = Transaksi::with(['kasir', 'shift', 'detail.barang'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('metode'), fn ($q) => $q->where('metode_bayar', $request->metode))
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('waktu', $request->tanggal))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('no_transaksi', 'like', "%{$cari}%")
                    ->orWhereHas('kasir', fn ($k) => $k->where('nama', 'like', "%{$cari}%")));
            })
            ->latest('waktu')
            ->paginate(15)
            ->withQueryString();

        $pasangan = $deteksi->cari();

        return view('pemilik.transaksi.index', compact('transaksi', 'pasangan'));
    }

    public function show(Transaksi $transaksi, DeteksiDuplikat $deteksi): View
    {
        $transaksi->load(['kasir', 'shift', 'detail.barang', 'retur.barang', 'pemeriksa']);
        $pasangan = $deteksi->cari()->first(fn ($p) => $p['utama']->id === $transaksi->id || $p['duplikat']->id === $transaksi->id);

        return view('pemilik.transaksi.show', compact('transaksi', 'pasangan'));
    }

    public function tandai(Request $request, Transaksi $transaksi, DeteksiDuplikat $deteksi): RedirectResponse
    {
        $pasangan = $deteksi->cari()->first(fn ($pair) => $pair['utama']->id === $transaksi->id || $pair['duplikat']->id === $transaksi->id);

        if ($transaksi->status !== 'lunas' || ! $pasangan) {
            return back()->with('error', 'Penandaan hanya dapat dilakukan pada transaksi lunas yang terdeteksi memiliki kemiripan.');
        }

        $data = $request->validateWithBag('tandaiDuplikat', [
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan pemeriksaan wajib diisi.',
            'alasan.min' => 'Alasan pemeriksaan minimal 5 karakter.',
        ]);

        $lama = $transaksi->status;

        $transaksi->update([
            'status' => 'diduga_duplikat',
            'catatan_pemeriksaan' => $data['alasan'],
            'diperiksa_oleh' => auth()->id(),
            'diperiksa_pada' => now(),
        ]);

        JejakPerubahan::catat(
            'transaksi',
            'TANDAI_DUPLIKAT',
            $lama,
            'status=diduga_duplikat; no_transaksi='.$transaksi->no_transaksi,
            $data['alasan'],
        );

        return back()->with('success', 'Transaksi '.$transaksi->no_transaksi.' ditandai diduga duplikat beserta alasannya.');
    }

    public function bersihkan(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $lama = $transaksi->status;

        $transaksi->update([
            'status' => 'lunas',
            'catatan_pemeriksaan' => $data['alasan'],
            'diperiksa_oleh' => auth()->id(),
            'diperiksa_pada' => now(),
        ]);

        JejakPerubahan::catat('transaksi', 'BERSIHKAN_TANDA', $lama, 'lunas', $data['alasan']);

        return back()->with('success', 'Tanda pemeriksaan pada transaksi '.$transaksi->no_transaksi.' sudah diperbarui.');
    }
}
