<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangHargaController extends Controller
{
    public function index(Request $request): View
    {
        $barang = Barang::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('nama', 'like', "%{$cari}%")->orWhere('kode', 'like', "%{$cari}%"));
            })
            ->orderBy('kode')
            ->paginate(15)
            ->withQueryString();

        return view('pemilik.barang.index', compact('barang'));
    }

    public function edit(Barang $barang): View
    {
        return view('pemilik.barang.edit', compact('barang'));
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $data = $request->validate([
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'alasan' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
            'alasan.required' => 'Alasan perubahan wajib diisi untuk jejak perubahan.',
            'alasan.min' => 'Alasan perubahan minimal 5 karakter.',
        ]);

        if ((float) $data['harga_jual'] < (float) $data['harga_beli']) {
            throw ValidationException::withMessages([
                'harga_jual' => 'Pemilik tetap tidak boleh menetapkan harga jual di bawah harga beli karena akan merugikan toko.',
            ]);
        }

        $lama = $barang->only(['harga_beli', 'harga_jual', 'stok_minimum']);
        $barang->update([
            'harga_beli' => $data['harga_beli'],
            'harga_jual' => $data['harga_jual'],
            'stok_minimum' => $data['stok_minimum'],
        ]);

        JejakPerubahan::catat(
            'barang',
            'UBAH_HARGA',
            'beli='.$lama['harga_beli'].';jual='.$lama['harga_jual'].';min='.$lama['stok_minimum'],
            'beli='.$barang->harga_beli.';jual='.$barang->harga_jual.';min='.$barang->stok_minimum,
            $data['alasan'],
        );

        return redirect()->route('pemilik.barang.index')
            ->with('success', 'Harga dan stok minimum '.$barang->nama.' berhasil diperbarui.');
    }
}
