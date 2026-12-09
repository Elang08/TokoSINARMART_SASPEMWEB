<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\JejakPerubahan;
use App\Models\Shift;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(): View
    {
        $kasir = Auth::user();
        $shiftAktif = $kasir->shiftAktif();

        $riwayat = Shift::with('kasir')
            ->where('kasir_id', $kasir->id)
            ->orderByDesc('waktu_buka')
            ->paginate(8);

        $rekap = null;

        if ($shiftAktif) {
            $rekap = [
                'tunai' => $shiftAktif->penjualanTunai(),
                'qris' => $shiftAktif->penjualanQris(),
                'transfer' => $shiftAktif->penjualanTransfer(),
                'seharusnya' => $shiftAktif->uangSeharusnya(),
                'jumlah' => $shiftAktif->transaksiLunas()->count(),
                'total' => $shiftAktif->totalPenjualan(),
            ];
        }

        return view('kasir.shift.index', compact('kasir', 'shiftAktif', 'riwayat', 'rekap'));
    }

    public function buka(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'modal_awal' => ['required', 'numeric', 'min:0'],
        ], [
            'modal_awal.required' => 'Modal awal wajib diisi.',
            'modal_awal.min' => 'Modal awal tidak boleh negatif.',
        ]);

        $kasir = Auth::user();

        if ($kasir->shiftAktif()) {
            return redirect()->route('kasir.shift.index')->with('error', 'Anda masih memiliki shift aktif. Tutup shift tersebut terlebih dahulu.');
        }

        $shift = Shift::create([
            'kasir_id' => $kasir->id,
            'waktu_buka' => now(),
            'modal_awal' => $data['modal_awal'],
            'terkunci' => false,
        ]);

        JejakPerubahan::catat('shift', 'BUKA', null, json_encode(['id' => $shift->id, 'modal_awal' => $data['modal_awal']]), 'Kasir membuka shift.');

        return redirect()->route('kasir.shift.index')->with('success', 'Shift berhasil dibuka dengan modal awal Rp'.number_format((float) $data['modal_awal'], 0, ',', '.').'.');
    }

    public function tutup(Request $request): RedirectResponse
    {
        $kasir = Auth::user();
        $shift = $kasir->shiftAktif();

        if (! $shift) {
            return redirect()->route('kasir.shift.index')->with('error', 'Tidak ada shift aktif yang bisa ditutup.');
        }

        $data = $request->validate([
            'uang_fisik' => ['required', 'numeric', 'min:0'],
            'catatan_klarifikasi' => ['nullable', 'string', 'max:1000'],
        ], [
            'uang_fisik.required' => 'Uang fisik di laci wajib diisi.',
            'uang_fisik.min' => 'Uang fisik tidak boleh negatif.',
        ]);

        $seharusnya = $shift->uangSeharusnya();
        $selisih = round((float) $data['uang_fisik'] - $seharusnya, 2);

        if (abs($selisih) > 0.009 && empty(trim((string) ($data['catatan_klarifikasi'] ?? '')))) {
            throw ValidationException::withMessages([
                'catatan_klarifikasi' => 'Ada selisih uang Rp'.number_format(abs($selisih), 0, ',', '.').
                    '. Wajib isi catatan klarifikasi sebelum menutup shift.',
            ]);
        }

        DB::transaction(function () use ($shift, $data, $selisih) {
            $shift->update([
                'waktu_tutup' => now(),
                'uang_fisik' => $data['uang_fisik'],
                'selisih' => $selisih,
                'terkunci' => true,
                'catatan_klarifikasi' => $data['catatan_klarifikasi'] ?? null,
            ]);

            JejakPerubahan::catat(
                'shift',
                'TUTUP',
                json_encode(['modal_awal' => $shift->modal_awal, 'seharusnya' => $shift->uangSeharusnya()]),
                json_encode(['uang_fisik' => $data['uang_fisik'], 'selisih' => $selisih, 'terkunci' => true]),
                $data['catatan_klarifikasi'] ?? 'Shift ditutup tanpa selisih.',
                $shift->kasir_id,
            );
        });

        return redirect()->route('kasir.shift.index')->with('success', 'Shift berhasil ditutup. Selisih: Rp'.number_format($selisih, 0, ',', '.').'. Shift terkunci dan tidak dapat diubah.');
    }
}
