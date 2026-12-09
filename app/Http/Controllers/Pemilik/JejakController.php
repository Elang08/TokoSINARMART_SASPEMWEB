<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\JejakPerubahan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JejakController extends Controller
{
    public function index(Request $request): View
    {
        $jejak = JejakPerubahan::with('pengguna')
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('tabel', 'like', "%{$cari}%")
                    ->orWhere('aksi', 'like', "%{$cari}%")
                    ->orWhere('alasan', 'like', "%{$cari}%"));
            })
            ->when($request->filled('tabel'), fn ($q) => $q->where('tabel', $request->tabel))
            ->latest('waktu')
            ->paginate(20)
            ->withQueryString();

        $daftarTabel = JejakPerubahan::select('tabel')->distinct()->orderBy('tabel')->pluck('tabel');

        return view('pemilik.jejak.index', compact('jejak', 'daftarTabel'));
    }
}
