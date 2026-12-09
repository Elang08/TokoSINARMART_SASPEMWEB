<?php

namespace App\Services;

use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DeteksiDuplikat
{
    /**
     * Mendeteksi pasangan transaksi yang diduga duplikat:
     * - kasir dan shift sama,
     * - total dan rincian barang (kode + jumlah) identik,
     * - selisih waktu <= 120 detik,
     * - minimal salah satu tidak memiliki kunci idempoten.
     *
     * @return Collection<int, array{utama: Transaksi, duplikat: Transaksi, selisih_detik: int}>
     */
    public function cari(int $hariTerakhir = 14): Collection
    {
        $transaksi = Transaksi::query()
            ->with(['detail', 'kasir'])
            ->where('waktu', '>=', now()->subDays($hariTerakhir))
            ->whereIn('status', ['lunas', 'diduga_duplikat'])
            ->orderBy('waktu')
            ->get();

        $kelompok = [];

        foreach ($transaksi as $trx) {
            $signature = $trx->detail
                ->sortBy('kode_barang')
                ->map(fn ($d) => $d->kode_barang.':'.$d->jumlah)
                ->implode('|');

            $key = $trx->kasir_id.'#'.$trx->shift_id.'#'.number_format((float) $trx->total, 2, '.', '').'#'.$signature;
            $kelompok[$key][] = $trx;
        }

        $hasil = collect();

        foreach ($kelompok as $items) {
            if (count($items) < 2) {
                continue;
            }

            for ($i = 0; $i < count($items) - 1; $i++) {
                for ($j = $i + 1; $j < count($items); $j++) {
                    $a = $items[$i];
                    $b = $items[$j];

                    $selisih = (int) abs(Carbon::parse($a->waktu)->diffInSeconds(Carbon::parse($b->waktu)));

                    if ($selisih > 120) {
                        continue;
                    }

                    if (! empty($a->kunci_idempoten) && ! empty($b->kunci_idempoten)) {
                        continue;
                    }

                    $hasil->push([
                        'utama' => $a,
                        'duplikat' => $b,
                        'selisih_detik' => $selisih,
                    ]);
                }
            }
        }

        return $hasil->sortByDesc(fn ($pair) => $pair['duplikat']->waktu->timestamp)->values();
    }

    /**
     * Cari pasangan duplikat untuk satu transaksi.
     */
    public function pasangan(Transaksi $transaksi): ?Transaksi
    {
        return $this->cari(30)
            ->first(function ($pair) use ($transaksi) {
                return $pair['utama']->id === $transaksi->id || $pair['duplikat']->id === $transaksi->id;
            })['duplikat'] ?? null;
    }
}
