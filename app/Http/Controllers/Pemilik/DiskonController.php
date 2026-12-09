<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Support\PengaturanDiskon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiskonController extends Controller
{
    public function index(): View
    {
        $pengaturan = PengaturanDiskon::get();

        return view('pemilik.diskon.index', compact('pengaturan'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'aktif' => ['nullable', 'boolean'],
            'persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_belanja' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'persen.required' => 'Persentase diskon wajib diisi.',
            'persen.max' => 'Persentase diskon maksimal 100%.',
            'min_belanja.required' => 'Minimum belanja wajib diisi.',
        ]);

        PengaturanDiskon::simpan($data, auth()->id());

        return back()->with('success', 'Aturan diskon berhasil diperbarui.');
    }
}
