<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftReportController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $dari = $request->filled('dari') ? Carbon::parse($request->dari) : now()->startOfMonth();
        $sampai = $request->filled('sampai') ? Carbon::parse($request->sampai) : now();

        $shift = Shift::with('kasir')
            ->when($request->filled('kasir'), fn ($q) => $q->where('kasir_id', $request->kasir))
            ->whereBetween('waktu_buka', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])
            ->orderByDesc('waktu_buka')
            ->paginate(10)
            ->withQueryString();

        $semua = Shift::whereBetween('waktu_buka', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])->get();
        $ringkasan = [
            'jumlah' => $semua->count(),
            'terbuka' => $semua->where('terkunci', false)->count(),
            'selisih_total' => (float) $semua->sum('selisih'),
            'shift_selisih' => $semua->filter(fn ($s) => $s->selisih !== null && (float) $s->selisih !== 0.0)->count(),
        ];

        $kasir = \App\Models\Pengguna::where('peran', 'kasir')->orderBy('nama')->get();

        return view('pemilik.shift.index', compact('shift', 'ringkasan', 'dari', 'sampai', 'kasir'));
    }

    public function show(Shift $shift): View
    {
        $shift->load(['kasir', 'transaksi' => fn ($q) => $q->orderBy('waktu')]);

        $rekap = [
            'tunai' => $shift->penjualanTunai(),
            'qris' => $shift->penjualanQris(),
            'transfer' => $shift->penjualanTransfer(),
            'seharusnya' => $shift->uangSeharusnya(),
            'jumlah' => $shift->transaksiLunas()->count(),
        ];

        return view('pemilik.shift.show', compact('shift', 'rekap'));
    }
}
