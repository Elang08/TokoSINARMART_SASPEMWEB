<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use App\Models\PesananRestok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananRestokController extends Controller
{
    public function index(Request $request): View
    {
        $pesanan = PesananRestok::with(['pemasok', 'barang'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $cari = $request->string('q');
                $query->where(fn ($inner) => $inner
                    ->where('no_pesanan', 'like', "%{$cari}%")
                    ->orWhereHas('pemasok', fn ($supplier) => $supplier->where('nama', 'like', "%{$cari}%"))
                    ->orWhereHas('barang', fn ($item) => $item->where('nama', 'like', "%{$cari}%")));
            })
            ->when($request->filled('status_pengiriman'), fn ($query) => $query->where('status_pengiriman', $request->status_pengiriman))
            ->latest('tanggal_pesanan')
            ->paginate(12)
            ->withQueryString();

        $noFaktur = $pesanan->getCollection()->pluck('no_faktur')->filter()->all();
        $fakturTercatat = Penerimaan::whereIn('no_faktur', $noFaktur)->pluck('no_faktur')->all();

        return view('gudang.pesanan-restok.index', compact('pesanan', 'fakturTercatat'));
    }

    public function create(): View
    {
        return view('gudang.pesanan-restok.form', [
            'pemasok' => Pemasok::whereHas('akun')->orderBy('nama')->get(),
            'barang' => Barang::where('aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'no_pesanan' => ['required', 'string', 'max:50', 'unique:pesanan_restok,no_pesanan'],
            'pemasok_id' => ['required', 'exists:pemasok,id'],
            'kode_barang' => ['required', 'exists:barang,kode'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'harga_satuan' => ['required', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'no_pesanan.required' => 'Nomor pesanan wajib diisi.',
            'no_pesanan.unique' => 'Nomor pesanan sudah digunakan.',
            'pemasok_id.required' => 'Pemasok wajib dipilih.',
            'kode_barang.required' => 'Barang wajib dipilih.',
            'jumlah.min' => 'Jumlah pesanan minimal 1.',
        ]);

        if (! Pengguna::where('peran', 'pemasok')->where('pemasok_id', $data['pemasok_id'])->exists()) {
            throw ValidationException::withMessages([
                'pemasok_id' => 'Pemasok ini belum memiliki akun portal. Buat akun pemasok terlebih dahulu.',
            ]);
        }

        $pesanan = PesananRestok::create([
            ...$data,
            'status_pengiriman' => 'menunggu_pengiriman',
            'status_pembayaran' => 'belum_lunas',
            'tanggal_pesanan' => now()->toDateString(),
            'dibuat_oleh' => $request->user()->id,
        ]);

        JejakPerubahan::catat(
            'pesanan_restok',
            'TAMBAH',
            null,
            json_encode(['no_pesanan' => $pesanan->no_pesanan, 'pemasok_id' => $pesanan->pemasok_id]),
            'Admin gudang membuat pesanan restok.',
        );

        return redirect()->route('gudang.pesanan-restok.index')
            ->with('success', 'Pesanan '.$pesanan->no_pesanan.' berhasil dibuat.');
    }

    public function terima(PesananRestok $pesanan): RedirectResponse
    {
        if ($pesanan->status_pengiriman !== 'dikirim') {
            return back()->with('error', 'Pesanan hanya dapat diterima setelah pemasok mengonfirmasi pengiriman.');
        }

        if (! $pesanan->no_faktur || ! $pesanan->tanggal_faktur || ! $pesanan->jumlah_faktur) {
            return back()->with('error', 'Pemasok harus menyerahkan faktur sebelum pesanan dapat diterima.');
        }

        DB::transaction(function () use ($pesanan) {
            $terkunci = PesananRestok::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();
            if ($terkunci->status_pengiriman !== 'dikirim') {
                throw ValidationException::withMessages(['pesanan' => 'Status pengiriman pesanan sudah berubah.']);
            }
            if (! $terkunci->no_faktur || ! $terkunci->tanggal_faktur || ! $terkunci->jumlah_faktur) {
                throw ValidationException::withMessages(['pesanan' => 'Pemasok harus menyerahkan faktur sebelum pesanan dapat diterima.']);
            }
            $terkunci->update([
                'status_pengiriman' => 'diterima',
                'diterima_pada' => now(),
            ]);
        });

        JejakPerubahan::catat('pesanan_restok', 'DITERIMA', null, $pesanan->no_pesanan, 'Admin gudang menerima pesanan restok.');

        return back()->with('success', 'Status pesanan diperbarui menjadi diterima. Catat Penerimaan untuk memasukkan stok.');
    }

    public function bayar(PesananRestok $pesanan): RedirectResponse
    {
        if ($pesanan->status_pengiriman !== 'diterima') {
            return back()->with('error', 'Pembayaran dapat dicatat setelah pesanan diterima.');
        }

        if ($pesanan->status_pembayaran === 'lunas') {
            return back()->with('error', 'Pesanan ini sudah berstatus lunas.');
        }

        $pesanan->update([
            'status_pembayaran' => 'lunas',
            'dibayar_pada' => now(),
        ]);

        JejakPerubahan::catat('pesanan_restok', 'DIBAYAR', null, $pesanan->no_pesanan, 'Admin gudang memperbarui status pembayaran pesanan.');

        return back()->with('success', 'Status pembayaran pesanan diperbarui menjadi lunas.');
    }
}
