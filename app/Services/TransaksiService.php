<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Support\PengaturanDiskon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransaksiService
{
    /**
     * Menyimpan transaksi penjualan secara atomik.
     *
     * @param  array<int, array{kode: string, jumlah: int}>  $items
     */
    public function simpan(
        Pengguna $kasir,
        Shift $shift,
        array $items,
        string $metodeBayar,
        float $nominalBayar,
        ?string $kunciIdempoten = null,
    ): Transaksi {
        if ($shift->terkunci || $shift->waktu_tutup !== null) {
            throw ValidationException::withMessages(['shift' => 'Shift sudah ditutup. Buka shift baru sebelum bertransaksi.']);
        }

        if ($shift->kasir_id !== $kasir->id) {
            throw ValidationException::withMessages(['shift' => 'Shift ini bukan milik kasir yang sedang login.']);
        }

        $items = $this->normalisasiItems($items);

        if ($items === []) {
            throw ValidationException::withMessages(['items' => 'Keranjang masih kosong. Tambahkan minimal satu barang.']);
        }

        if (! in_array($metodeBayar, ['tunai', 'qris', 'transfer'], true)) {
            throw ValidationException::withMessages(['metode_bayar' => 'Metode pembayaran tidak valid.']);
        }

        if ($kunciIdempoten) {
            $existing = Transaksi::where('kunci_idempoten', $kunciIdempoten)->first();

            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($kasir, $shift, $items, $metodeBayar, $nominalBayar, $kunciIdempoten) {
            // Kunci baris barang agar stok tidak race condition.
            $barang = Barang::whereIn('kode', array_keys($items))
                ->lockForUpdate()
                ->get()
                ->keyBy('kode');

            $subtotal = 0.0;
            $detail = [];

            foreach ($items as $kode => $jumlah) {
                $b = $barang->get($kode);

                if (! $b) {
                    throw ValidationException::withMessages(['items' => "Barang dengan kode {$kode} tidak ditemukan."]);
                }

                if (! $b->aktif) {
                    throw ValidationException::withMessages(['items' => "Barang {$b->nama} sedang tidak aktif dan tidak dapat dijual."]);
                }

                if ($b->stok < $jumlah) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$b->nama} tidak mencukupi. Tersedia {$b->stok}, diminta {$jumlah}.",
                    ]);
                }

                $subtotal += (float) $b->harga_jual * $jumlah;
                $detail[] = [
                    'barang' => $b,
                    'jumlah' => $jumlah,
                ];
            }

            $subtotal = round($subtotal, 2);
            $diskon = PengaturanDiskon::hitung($subtotal);
            $total = round($subtotal - $diskon, 2);

            if ($nominalBayar < $total) {
                throw ValidationException::withMessages([
                    'nominal_bayar' => 'Pembayaran kurang. Uang diterima Rp'.number_format($nominalBayar, 0, ',', '.').
                        ', total yang harus dibayar Rp'.number_format($total, 0, ',', '.').'.',
                ]);
            }

            $kembalian = round($nominalBayar - $total, 2);
            $waktu = now();

            $noTransaksi = $this->nomorBerikutnya($waktu);

            $transaksi = Transaksi::create([
                'no_transaksi' => $noTransaksi,
                'kunci_idempoten' => $kunciIdempoten,
                'shift_id' => $shift->id,
                'kasir_id' => $kasir->id,
                'waktu' => $waktu,
                'subtotal' => $subtotal,
                'diskon' => $diskon,
                'total' => $total,
                'metode_bayar' => $metodeBayar,
                'nominal_bayar' => round($nominalBayar, 2),
                'kembalian' => $kembalian,
                'status' => 'lunas',
            ]);

            foreach ($detail as $row) {
                $transaksi->detail()->create([
                    'kode_barang' => $row['barang']->kode,
                    'jumlah' => $row['jumlah'],
                    'harga_satuan' => $row['barang']->harga_jual,
                    'harga_beli' => $row['barang']->harga_beli,
                ]);

                // Stok hanya berkurang setelah transaksi berhasil disimpan.
                $row['barang']->decrement('stok', $row['jumlah']);
            }

            return $transaksi->load('detail.barang', 'kasir', 'shift');
        });
    }

    /**
     * @param  array<int, array{kode?: string, jumlah?: int|string}>  $items
     * @return array<string, int>
     */
    private function normalisasiItems(array $items): array
    {
        $hasil = [];

        foreach ($items as $item) {
            $kode = trim((string) ($item['kode'] ?? ''));
            $jumlah = (int) ($item['jumlah'] ?? 0);

            if ($kode === '' || $jumlah <= 0) {
                continue;
            }

            $hasil[$kode] = ($hasil[$kode] ?? 0) + $jumlah;
        }

        return $hasil;
    }

    private function nomorBerikutnya(\DateTimeInterface $waktu): string
    {
        $tanggal = \Carbon\Carbon::parse($waktu)->format('Ymd');
        $prefix = 'TRX-'.$tanggal.'-';

        $terakhir = Transaksi::where('no_transaksi', 'like', $prefix.'%')
            ->orderByDesc('no_transaksi')
            ->value('no_transaksi');

        $urut = 1;

        if ($terakhir) {
            $urut = ((int) substr($terakhir, -4)) + 1;
        }

        do {
            $nomor = $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            $urut++;
        } while (Transaksi::where('no_transaksi', $nomor)->exists());

        return $nomor;
    }
}
