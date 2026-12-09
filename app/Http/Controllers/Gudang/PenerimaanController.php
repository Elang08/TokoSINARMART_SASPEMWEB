<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\DetailPenerimaan;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananRestok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PenerimaanController extends Controller
{
    public function index(Request $request): View
    {
        $penerimaan = Penerimaan::with(['pemasok', 'pembuat', 'detail'])
            ->when($request->filled('status'), fn ($q) => $q->where('status_verifikasi', $request->status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $cari = $request->string('q');
                $q->where(fn ($x) => $x->where('no_faktur', 'like', "%{$cari}%")
                    ->orWhereHas('pemasok', fn ($p) => $p->where('nama', 'like', "%{$cari}%")));
            })
            ->latest('tanggal')
            ->paginate(10)
            ->withQueryString();

        return view('gudang.penerimaan.index', compact('penerimaan'));
    }

    public function create(Request $request): View
    {
        $pemasok = Pemasok::orderBy('nama')->get();
        $barang = Barang::where('aktif', true)->orderBy('nama')->get();
        $pesananRestok = null;

        if ($request->filled('pesanan_restok_id')) {
            $pesananRestok = PesananRestok::with(['barang', 'pemasok'])
                ->whereKey($request->integer('pesanan_restok_id'))
                ->where('status_pengiriman', 'diterima')
                ->whereNotNull('no_faktur')
                ->firstOrFail();

            abort_if(
                Penerimaan::where('no_faktur', $pesananRestok->no_faktur)->exists(),
                404,
                'Penerimaan untuk faktur ini sudah dicatat.',
            );
        }

        return view('gudang.penerimaan.create', compact('pemasok', 'barang', 'pesananRestok'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'no_faktur' => strtoupper(trim((string) $request->input('no_faktur', ''))),
        ]);

        $noFakturPesananUnik = Rule::unique('pesanan_restok', 'no_faktur');
        if ($request->filled('pesanan_restok_id')) {
            $noFakturPesananUnik->ignore((int) $request->input('pesanan_restok_id'));
        }

        $data = $request->validate([
            'no_faktur' => [
                'required',
                'string',
                'max:50',
                'unique:penerimaan,no_faktur',
                $noFakturPesananUnik,
            ],
            'pesanan_restok_id' => ['nullable', 'integer', 'exists:pesanan_restok,id'],
            'pemasok_id' => ['nullable', 'exists:pemasok,id'],
            'pemasok_baru' => ['nullable', 'string', 'max:120'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'status_bayar' => ['required', 'in:tunai,utang'],
            'jatuh_tempo' => ['nullable', 'required_if:status_bayar,utang', 'date', 'after_or_equal:tanggal'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kode_barang' => ['required', 'exists:barang,kode'],
            'items.*.jumlah_faktur' => ['required', 'integer', 'min:1'],
            'items.*.jumlah_baik' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_rusak' => ['required', 'integer', 'min:0'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'no_faktur.required' => 'Nomor faktur wajib diisi.',
            'no_faktur.unique' => 'Nomor faktur sudah pernah dicatat.',
            'tanggal.required' => 'Tanggal penerimaan wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal penerimaan tidak boleh melebihi hari ini.',
            'status_bayar.required' => 'Status pembayaran wajib dipilih.',
            'jatuh_tempo.required_if' => 'Tanggal jatuh tempo wajib diisi untuk pembayaran utang.',
            'items.required' => 'Minimal satu barang harus dicatat.',
            'items.*.kode_barang.exists' => 'Barang yang dipilih tidak ditemukan.',
            'items.*.jumlah_faktur.min' => 'Jumlah faktur minimal 1.',
        ]);

        if (! $data['pemasok_id'] && empty($data['pemasok_baru'])) {
            throw ValidationException::withMessages(['pemasok_id' => 'Pilih pemasok atau isi nama pemasok baru.']);
        }

        $items = $data['items'];
        $kodeTerpakai = [];

        foreach ($items as $index => $item) {
            if (in_array($item['kode_barang'], $kodeTerpakai, true)) {
                throw ValidationException::withMessages(['items' => 'Satu barang tidak boleh dicatat dua kali dalam satu faktur.']);
            }

            $kodeTerpakai[] = $item['kode_barang'];

            if ((int) $item['jumlah_baik'] + (int) $item['jumlah_rusak'] !== (int) $item['jumlah_faktur']) {
                throw ValidationException::withMessages([
                    "items.{$index}.jumlah_baik" => 'Jumlah baik + jumlah rusak harus sama dengan jumlah faktur.',
                ]);
            }
        }

        if (! empty($data['pesanan_restok_id'])) {
            $pesananRestok = PesananRestok::whereKey($data['pesanan_restok_id'])
                ->where('status_pengiriman', 'diterima')
                ->whereNotNull('no_faktur')
                ->firstOrFail();

            $sesuaiFaktur = $data['no_faktur'] === $pesananRestok->no_faktur
                && (int) ($data['pemasok_id'] ?? 0) === (int) $pesananRestok->pemasok_id
                && count($items) === 1
                && $items[0]['kode_barang'] === $pesananRestok->kode_barang
                && (int) $items[0]['jumlah_faktur'] === (int) $pesananRestok->jumlah_faktur;

            if (! $sesuaiFaktur) {
                throw ValidationException::withMessages([
                    'no_faktur' => 'Data penerimaan harus sesuai dengan faktur yang diserahkan pemasok.',
                ]);
            }
        }

        $penerimaan = DB::transaction(function () use ($data, $items) {
            $pemasokId = $data['pemasok_id'];

            if (! $pemasokId && ! empty($data['pemasok_baru'])) {
                $pemasokId = Pemasok::firstOrCreate(['nama' => trim($data['pemasok_baru'])])->id;
            }

            $penerimaan = Penerimaan::create([
                'no_faktur' => strtoupper(trim($data['no_faktur'])),
                'pemasok_id' => $pemasokId,
                'tanggal' => $data['tanggal'],
                'status_verifikasi' => 'menunggu',
                'status_bayar' => $data['status_bayar'],
                'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
                'dibuat_oleh' => auth()->id(),
                'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($items as $item) {
                $penerimaan->detail()->create([
                    'kode_barang' => $item['kode_barang'],
                    'jumlah_faktur' => (int) $item['jumlah_faktur'],
                    'jumlah_baik' => (int) $item['jumlah_baik'],
                    'jumlah_rusak' => (int) $item['jumlah_rusak'],
                    'catatan' => $item['catatan'] ?? null,
                ]);
            }

            return $penerimaan;
        });

        JejakPerubahan::catat(
            'penerimaan',
            'TAMBAH',
            null,
            json_encode(['no_faktur' => $penerimaan->no_faktur, 'status' => 'menunggu', 'jumlah_item' => count($items)]),
            'Admin gudang mencatat penerimaan. Stok belum bertambah sebelum disetujui pemilik.',
        );

        return redirect()->route('gudang.penerimaan.show', $penerimaan)
            ->with('success', 'Penerimaan '.$penerimaan->no_faktur.' berhasil dicatat dan menunggu verifikasi pemilik. Stok belum bertambah.');
    }

    public function show(Penerimaan $penerimaan): View
    {
        $penerimaan->load(['pemasok', 'detail.barang', 'pembuat', 'verifikator']);

        return view('gudang.penerimaan.show', compact('penerimaan'));
    }

    public function rusak(Request $request): View
    {
        $detail = DetailPenerimaan::with(['barang', 'penerimaan.pemasok'])
            ->where('jumlah_rusak', '>', 0)
            ->when($request->filled('q'), fn ($q) => $q->whereHas('barang', fn ($b) => $b->where('nama', 'like', '%'.$request->q.'%')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalRusak = (int) DetailPenerimaan::sum('jumlah_rusak');
        $totalKerugian = (float) DetailPenerimaan::with('barang')->where('jumlah_rusak', '>', 0)->get()
            ->sum(fn (DetailPenerimaan $d) => (float) $d->barang->harga_beli * (int) $d->jumlah_rusak);

        return view('gudang.penerimaan.rusak', compact('detail', 'totalRusak', 'totalKerugian'));
    }

    public function stok(): View
    {
        $barang = Barang::orderBy('stok')->orderBy('nama')->get();
        $nilaiInventori = (float) $barang->sum(fn (Barang $b) => (float) $b->harga_beli * (int) $b->stok);
        $stokMenipis = $barang->filter(fn (Barang $b) => $b->isStokMenipis());
        $totalUnit = (int) $barang->sum('stok');

        return view('gudang.stok.index', compact('barang', 'nilaiInventori', 'stokMenipis', 'totalUnit'));
    }
}
