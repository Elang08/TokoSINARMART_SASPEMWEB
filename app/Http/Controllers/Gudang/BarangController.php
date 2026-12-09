<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailTransaksi;
use App\Models\JejakPerubahan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function index(Request $request): View
    {
        $barang = Barang::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('nama', 'like', "%{$cari}%")->orWhere('kode', 'like', "%{$cari}%"));
            })
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->kategori))
            ->when($request->filled('status'), fn ($q) => $q->where('aktif', $request->status === 'aktif'))
            ->when($request->boolean('menipis'), fn ($q) => $q->stokMenipis())
            ->orderBy('kode')
            ->paginate(12)
            ->withQueryString();

        $kategori = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');
        $jumlahMenipis = Barang::stokMenipis()->count();

        return view('gudang.barang.index', compact('barang', 'kategori', 'jumlahMenipis'));
    }

    public function create(): View
    {
        $kategori = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('gudang.barang.form', [
            'barang' => new Barang(['aktif' => true, 'satuan' => 'pcs', 'stok' => 0, 'stok_minimum' => 0]),
            'mode' => 'create',
            'kategori' => $kategori,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['kode'] = strtoupper(trim($data['kode']));
        $data['aktif'] = $request->boolean('aktif');

        $barang = Barang::create($data);

        JejakPerubahan::catat('barang', 'TAMBAH', null, json_encode($barang->only([
            'kode', 'nama', 'kategori', 'harga_beli', 'harga_jual', 'stok', 'stok_minimum',
        ])), 'Admin gudang menambahkan barang baru.');

        return redirect()->route('gudang.barang.index')
            ->with('success', 'Barang '.$barang->nama.' berhasil ditambahkan.');
    }

    public function edit(Barang $barang): View
    {
        $kategori = Barang::select('kategori')->distinct()->orderBy('kategori')->pluck('kategori');

        return view('gudang.barang.form', [
            'barang' => $barang,
            'mode' => 'edit',
            'kategori' => $kategori,
        ]);
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $data = $this->validasi($request, $barang);
        $data['aktif'] = $request->boolean('aktif');
        $lama = $barang->only(['nama', 'kategori', 'satuan', 'harga_beli', 'harga_jual', 'stok', 'stok_minimum', 'aktif']);

        $barang->update($data);

        JejakPerubahan::catat('barang', 'UBAH', json_encode($lama), json_encode($barang->only(array_keys($lama))), 'Admin gudang memperbarui data barang.');

        return redirect()->route('gudang.barang.index')
            ->with('success', 'Data barang '.$barang->nama.' berhasil diperbarui.');
    }

    public function toggle(Barang $barang): RedirectResponse
    {
        $barang->update(['aktif' => ! $barang->aktif]);

        JejakPerubahan::catat(
            'barang',
            $barang->aktif ? 'AKTIFKAN' : 'NONAKTIFKAN',
            null,
            $barang->kode,
            'Barang tidak dihapus agar riwayat transaksi tetap utuh.',
        );

        return back()->with('success', 'Barang '.$barang->nama.' berhasil '.($barang->aktif ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function show(Barang $barang): View
    {
        $terjual = (int) DetailTransaksi::where('kode_barang', $barang->kode)
            ->whereHas('transaksi', fn ($q) => $q->where('status', 'lunas'))
            ->sum('jumlah');

        $riwayat = DetailTransaksi::with('transaksi')
            ->where('kode_barang', $barang->kode)
            ->latest()
            ->limit(10)
            ->get();

        return view('gudang.barang.show', compact('barang', 'terjual', 'riwayat'));
    }

    private function validasi(Request $request, ?Barang $barang = null): array
    {
        $data = $request->validate([
            'kode' => [$barang ? 'sometimes' : 'required', 'string', 'max:20', 'alpha_dash', 'unique:barang,kode'.($barang ? ','.$barang->kode.',kode' : '')],
            'nama' => ['required', 'string', 'max:120'],
            'kategori' => ['required', 'string', 'max:60'],
            'satuan' => ['required', 'string', 'max:30'],
            'harga_beli' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'gte:harga_beli'],
            'stok' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'alasan_stok' => ['nullable', 'string', 'max:255'],
        ], [
            'kode.required' => 'Kode barang wajib diisi.',
            'kode.unique' => 'Kode barang sudah digunakan. Kode barang harus unik.',
            'kode.alpha_dash' => 'Kode barang hanya boleh huruf, angka, strip, dan garis bawah.',
            'nama.required' => 'Nama barang wajib diisi.',
            'kategori.required' => 'Kategori wajib diisi.',
            'satuan.required' => 'Satuan wajib diisi.',
            'harga_beli.required' => 'Harga beli wajib diisi.',
            'harga_beli.numeric' => 'Harga beli harus berupa angka.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka.',
            'harga_jual.gte' => 'Harga jual tidak boleh lebih rendah dari harga beli. Harga jual di bawah harga beli hanya boleh ditetapkan pemilik melalui menu Harga Barang.',
            'stok.required' => 'Stok wajib diisi.',
            'stok.min' => 'Stok tidak boleh negatif.',
            'stok_minimum.required' => 'Stok minimum wajib diisi.',
        ]);

        unset($data['alasan_stok']);

        if ($barang) {
            // Kode barang (primary key) tidak diubah agar relasi riwayat tetap aman.
            unset($data['kode']);
        }

        return $data;
    }
}
