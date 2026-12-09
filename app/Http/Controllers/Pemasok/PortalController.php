<?php

namespace App\Http\Controllers\Pemasok;

use App\Http\Controllers\Controller;
use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\PesananRestok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function dashboard(): View
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif());

        return view('pemasok.dashboard', [
            'pesananTerbaru' => (clone $pesanan)->with('barang')->latest('tanggal_pesanan')->limit(5)->get(),
        ]);
    }

    public function pesanan(): View
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())
            ->with('barang')
            ->latest('tanggal_pesanan')
            ->paginate(12);

        return view('pemasok.pesanan.index', compact('pesanan'));
    }

    public function penerimaan(): View
    {
        $penerimaan = Penerimaan::with('detail.barang')
            ->where('pemasok_id', $this->pemasokAktif()->id)
            ->latest('tanggal')
            ->paginate(12);

        return view('pemasok.penerimaan.index', compact('penerimaan'));
    }

    public function pembayaran(): View
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())
            ->with('barang')
            ->latest('tanggal_pesanan')
            ->paginate(12);

        return view('pemasok.pembayaran.index', compact('pesanan'));
    }

    public function faktur(): View
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())
            ->whereIn('status_pengiriman', ['dikirim', 'diterima'])
            ->with('barang')
            ->latest('tanggal_pesanan')
            ->paginate(12);

        return view('pemasok.faktur.index', compact('pesanan'));
    }

    public function formFaktur(int $id): View|RedirectResponse
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())
            ->with('barang')
            ->findOrFail($id);

        if (! in_array($pesanan->status_pengiriman, ['dikirim', 'diterima'], true)) {
            return redirect()->route('pemasok.faktur')
                ->with('error', 'Faktur dapat diserahkan setelah pesanan dikirim.');
        }

        if ($pesanan->no_faktur !== null) {
            return redirect()->route('pemasok.faktur')
                ->with('error', 'Faktur untuk pesanan ini sudah diserahkan.');
        }

        return view('pemasok.faktur.form', compact('pesanan'));
    }

    public function serahkanFaktur(Request $request, int $id): RedirectResponse
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())->findOrFail($id);

        if (! in_array($pesanan->status_pengiriman, ['dikirim', 'diterima'], true)) {
            return back()->with('error', 'Faktur dapat diserahkan setelah pesanan dikirim.');
        }

        if ($pesanan->no_faktur !== null) {
            return back()->with('error', 'Faktur untuk pesanan ini sudah diserahkan.');
        }

        $request->merge([
            'no_faktur' => strtoupper(trim((string) $request->input('no_faktur', ''))),
        ]);

        $data = $request->validate([
            'no_faktur' => [
                'required',
                'string',
                'max:50',
                Rule::unique('pesanan_restok', 'no_faktur'),
                Rule::unique('penerimaan', 'no_faktur'),
            ],
            'tanggal_faktur' => ['required', 'date', 'before_or_equal:today'],
            'jumlah_faktur' => ['required', 'integer', 'min:1'],
        ], [
            'no_faktur.required' => 'Nomor faktur wajib diisi.',
            'tanggal_faktur.required' => 'Tanggal faktur wajib diisi.',
            'tanggal_faktur.before_or_equal' => 'Tanggal faktur tidak boleh melebihi hari ini.',
            'jumlah_faktur.required' => 'Jumlah barang pada faktur wajib diisi.',
            'jumlah_faktur.min' => 'Jumlah barang pada faktur minimal 1.',
        ]);

        DB::transaction(function () use ($data, $pesanan) {
            $terkunci = PesananRestok::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->no_faktur !== null) {
                abort(409, 'Faktur untuk pesanan ini sudah diserahkan.');
            }

            $terkunci->update([
                'no_faktur' => strtoupper(trim($data['no_faktur'])),
                'tanggal_faktur' => $data['tanggal_faktur'],
                'jumlah_faktur' => (int) $data['jumlah_faktur'],
            ]);

            JejakPerubahan::catat(
                'pesanan_restok',
                'SERAHKAN_FAKTUR',
                null,
                json_encode([
                    'no_pesanan' => $terkunci->no_pesanan,
                    'no_faktur' => $terkunci->no_faktur,
                    'jumlah_faktur' => (int) $terkunci->jumlah_faktur,
                ], JSON_UNESCAPED_UNICODE),
                'Pemasok menyerahkan faktur melalui portal.',
            );
        });

        return redirect()->route('pemasok.faktur')
            ->with('success', 'Faktur untuk pesanan '.$pesanan->no_pesanan.' berhasil diserahkan.');
    }

    public function pengiriman(): View
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())
            ->with('barang')
            ->latest('tanggal_pesanan')
            ->paginate(12);

        return view('pemasok.pengiriman.index', compact('pesanan'));
    }

    public function konfirmasiPengiriman(int $id): RedirectResponse
    {
        $pesanan = $this->pesananQuery($this->pemasokAktif())->findOrFail($id);

        if ($pesanan->status_pengiriman !== 'menunggu_pengiriman') {
            return back()->with('error', 'Pesanan ini tidak menunggu konfirmasi pengiriman.');
        }

        $pesanan->update([
            'status_pengiriman' => 'dikirim',
            'dikirim_pada' => now(),
        ]);

        return redirect()->route('pemasok.pengiriman')
            ->with('success', 'Pengiriman untuk pesanan '.$pesanan->no_pesanan.' berhasil dikonfirmasi.');
    }

    public function profil(): View
    {
        $akun = Auth::user()->load('pemasok');
        $this->pemasokAktif();

        return view('pemasok.profil', compact('akun'));
    }

    private function pemasokAktif(): Pemasok
    {
        $pemasok = Auth::user()->pemasok;
        abort_unless($pemasok, 403, 'Akun pemasok belum terhubung ke data pemasok.');

        return $pemasok;
    }

    private function pesananQuery(Pemasok $pemasok)
    {
        return PesananRestok::where('pemasok_id', $pemasok->id);
    }
}
