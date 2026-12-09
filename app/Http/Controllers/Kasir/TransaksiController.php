<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Transaksi;
use App\Services\TransaksiService;
use App\Support\PengaturanDiskon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $kasir = Auth::user();
        $shiftAktif = $kasir->shiftAktif();

        if (! $shiftAktif) {
            return redirect()->route('kasir.shift.index')
                ->with('error', 'Anda harus membuka shift terlebih dahulu sebelum melakukan transaksi.');
        }

        $barang = Barang::aktif()->where('stok', '>', 0)->orderBy('nama')->get();
        $diskon = PengaturanDiskon::get();

        return view('kasir.transaksi.index', compact('kasir', 'shiftAktif', 'barang', 'diskon'));
    }

    public function cari(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $barang = Barang::aktif()
            ->where('stok', '>', 0)
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('nama', 'like', "%{$q}%")->orWhere('kode', 'like', "%{$q}%")))
            ->orderBy('nama')
            ->limit(12)
            ->get(['kode', 'nama', 'kategori', 'satuan', 'harga_jual', 'stok']);

        return response()->json($barang);
    }

    public function store(Request $request, TransaksiService $service): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode' => ['required', 'string', 'exists:barang,kode'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', 'in:tunai,qris,transfer'],
            'nominal_bayar' => ['required', 'numeric', 'min:0'],
            'kunci_idempoten' => ['nullable', 'string', 'max:80'],
        ], [
            'items.required' => 'Keranjang masih kosong.',
            'items.*.kode.exists' => 'Ada barang di keranjang yang tidak ditemukan.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1.',
            'metode_bayar.required' => 'Pilih metode pembayaran.',
            'nominal_bayar.required' => 'Uang diterima wajib diisi.',
        ]);

        $kasir = Auth::user();
        $shift = $kasir->shiftAktif();

        if (! $shift) {
            throw ValidationException::withMessages(['shift' => 'Shift tidak aktif. Buka shift terlebih dahulu.']);
        }

        $transaksi = $service->simpan(
            $kasir,
            $shift,
            $data['items'],
            $data['metode_bayar'],
            (float) $data['nominal_bayar'],
            $data['kunci_idempoten'] ?? null,
        );

        return redirect()->route('kasir.transaksi.struk', $transaksi)
            ->with('success', 'Pembayaran berhasil. Stok sudah diperbarui dan struk siap dicetak.');
    }

    public function struk(Transaksi $transaksi): View
    {
        abort_unless($transaksi->kasir_id === Auth::id() || Auth::user()->isPemilik(), 403);

        $transaksi->load(['detail.barang', 'kasir', 'shift']);

        return view('kasir.transaksi.struk', compact('transaksi'));
    }

    public function riwayat(Request $request): View
    {
        $kasir = Auth::user();

        $transaksi = Transaksi::with(['detail', 'shift'])
            ->where('kasir_id', $kasir->id)
            ->when($request->filled('tanggal'), fn ($q) => $q->whereDate('waktu', $request->tanggal))
            ->when($request->filled('q'), fn ($q) => $q->where('no_transaksi', 'like', '%'.$request->q.'%'))
            ->latest('waktu')
            ->paginate(12)
            ->withQueryString();

        return view('kasir.transaksi.riwayat', compact('transaksi'));
    }
}
