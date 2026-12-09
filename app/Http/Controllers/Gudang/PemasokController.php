<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Pemasok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemasokController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $pemasok = Pemasok::withCount('penerimaan')
            ->when($cari !== '', fn ($query) => $query->where(function ($query) use ($cari) {
                $query->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kontak', 'like', "%{$cari}%");
            }))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('gudang.pemasok.index', compact('pemasok'));
    }

    public function create(): View
    {
        return view('gudang.pemasok.form', [
            'mode' => 'create',
            'pemasok' => new Pemasok,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', 'unique:pemasok,nama'],
            'kontak' => ['nullable', 'string', 'max:80'],
            'alamat' => ['nullable', 'string', 'max:200'],
        ], [
            'nama.required' => 'Nama pemasok wajib diisi.',
            'nama.unique' => 'Nama pemasok sudah terdaftar.',
        ]);

        $pemasok = Pemasok::create($data);

        $redirect = $request->boolean('dari_daftar')
            ? redirect()->route('gudang.pemasok.index')
            : back();

        return $redirect->with('success', 'Pemasok '.$pemasok->nama.' berhasil ditambahkan.');
    }

    public function edit(Pemasok $pemasok): View
    {
        return view('gudang.pemasok.form', [
            'mode' => 'edit',
            'pemasok' => $pemasok,
        ]);
    }

    public function update(Request $request, Pemasok $pemasok): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120', Rule::unique('pemasok', 'nama')->ignore($pemasok->id)],
            'kontak' => ['nullable', 'string', 'max:80'],
            'alamat' => ['nullable', 'string', 'max:200'],
        ], [
            'nama.required' => 'Nama pemasok wajib diisi.',
            'nama.unique' => 'Nama pemasok sudah terdaftar.',
        ]);

        $pemasok->update($data);

        return redirect()->route('gudang.pemasok.index')
            ->with('success', 'Data pemasok '.$pemasok->nama.' berhasil diperbarui.');
    }
}
