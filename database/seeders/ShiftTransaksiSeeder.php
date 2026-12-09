<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShiftTransaksiSeeder extends Seeder
{
    public function run(): void
    {
        $rina = Pengguna::where('username', 'kasir')->firstOrFail();
        $sari = Pengguna::where('username', 'kasir2')->firstOrFail();

        // ===== Shift lama sesuai studi kasus: selisih -Rp5.000 =====
        $hariKasus = now()->subDays(2)->startOfDay();
        $shiftKasus = Shift::create([
            'kasir_id' => $rina->id,
            'waktu_buka' => $hariKasus->copy()->setTime(7, 0),
            'waktu_tutup' => $hariKasus->copy()->setTime(14, 0),
            'modal_awal' => 200000,
            'uang_fisik' => 308050,
            'selisih' => -5000,
            'terkunci' => true,
            'catatan_klarifikasi' => 'Catatan laci: "ambil Rp5.000" tanpa waktu, tujuan, dan persetujuan pemilik.',
        ]);

        $this->transaksi(
            shift: $shiftKasus,
            kasir: $rina,
            waktu: $hariKasus->copy()->setTime(9, 41),
            items: ['B001' => 1, 'B002' => 2, 'B003' => 3],
            metode: 'tunai',
            nominal: 120000,
            no: 'TRX-'.$hariKasus->format('Ymd').'-0007',
            kunci: 'demo-kasus-0007',
        );

        // Kiriman kedua dengan rincian sama, 1 menit kemudian, tanpa kunci idempoten.
        $this->transaksi(
            shift: $shiftKasus,
            kasir: $rina,
            waktu: $hariKasus->copy()->setTime(9, 42),
            items: ['B001' => 1, 'B002' => 2, 'B003' => 3],
            metode: 'tunai',
            nominal: 120000,
            no: 'TRX-'.$hariKasus->format('Ymd').'-0008',
            kunci: null,
        );

        JejakPerubahan::create([
            'waktu' => $hariKasus->copy()->setTime(14, 1),
            'pengguna_id' => $rina->id,
            'tabel' => 'shift',
            'aksi' => 'TUTUP',
            'nilai_lama' => 'modal_awal=200000',
            'nilai_baru' => 'uang_fisik=308050;selisih=-5000;terkunci=1',
            'alasan' => 'Catatan laci: "ambil Rp5.000" tanpa waktu, tujuan, dan persetujuan pemilik.',
        ]);

        // ===== Transaksi hari ini pada shift aktif Rina =====
        $shiftAktif = Shift::create([
            'kasir_id' => $rina->id,
            'waktu_buka' => now()->startOfDay()->setTime(7, 0),
            'waktu_tutup' => null,
            'modal_awal' => 150000,
            'terkunci' => false,
        ]);

        $this->transaksi(
            shift: $shiftAktif,
            kasir: $rina,
            waktu: now()->startOfDay()->setTime(8, 15),
            items: ['B001' => 1, 'B002' => 1, 'B003' => 2],
            metode: 'tunai',
            nominal: 100000,
            no: 'TRX-'.now()->format('Ymd').'-0001',
            kunci: 'demo-hari-ini-0001',
        );

        $this->transaksi(
            shift: $shiftAktif,
            kasir: $rina,
            waktu: now()->startOfDay()->setTime(10, 5),
            items: ['B006' => 4, 'B008' => 3, 'B007' => 2],
            metode: 'qris',
            nominal: 30500,
            no: 'TRX-'.now()->format('Ymd').'-0002',
            kunci: 'demo-hari-ini-0002',
        );

        $this->transaksi(
            shift: $shiftAktif,
            kasir: $rina,
            waktu: now()->startOfDay()->setTime(11, 30),
            items: ['B009' => 2, 'B012' => 1, 'B011' => 1],
            metode: 'transfer',
            nominal: 61000,
            no: 'TRX-'.now()->format('Ymd').'-0003',
            kunci: 'demo-hari-ini-0003',
        );

        $this->transaksi(
            shift: $shiftAktif,
            kasir: $rina,
            waktu: now()->startOfDay()->setTime(12, 10),
            items: ['B001' => 2],
            metode: 'tunai',
            nominal: 130000,
            no: 'TRX-'.now()->format('Ymd').'-0004',
            kunci: 'demo-hari-ini-0004',
        );

        // ===== Riwayat 6 hari terakhir untuk grafik dan laporan shift =====
        $riwayat = [
            1 => ['items' => ['B001' => 1], 'metode' => 'tunai', 'nominal' => 70000],
            3 => ['items' => ['B002' => 2, 'B003' => 4], 'metode' => 'qris', 'nominal' => 56000],
            4 => ['items' => ['B006' => 10, 'B008' => 5], 'metode' => 'tunai', 'nominal' => 50000],
            5 => ['items' => ['B007' => 3, 'B011' => 2], 'metode' => 'transfer', 'nominal' => 33000],
            6 => ['items' => ['B012' => 2, 'B009' => 1], 'metode' => 'tunai', 'nominal' => 60000],
        ];

        foreach ($riwayat as $mundur => $row) {
            $hari = now()->subDays($mundur);
            $shift = Shift::create([
                'kasir_id' => $sari->id,
                'waktu_buka' => $hari->copy()->startOfDay()->setTime(7, 0),
                'waktu_tutup' => $hari->copy()->startOfDay()->setTime(14, 0),
                'modal_awal' => 100000,
                'uang_fisik' => 100000, // diperbaiki di bawah setelah transaksi dibuat
                'selisih' => 0,
                'terkunci' => true,
                'catatan_klarifikasi' => null,
            ]);

            $trx = $this->transaksi(
                shift: $shift,
                kasir: $sari,
                waktu: $hari->copy()->startOfDay()->setTime(9, 0),
                items: $row['items'],
                metode: $row['metode'],
                nominal: $row['nominal'],
                no: 'TRX-'.$hari->format('Ymd').'-0001',
                kunci: 'demo-riwayat-'.$hari->format('Ymd'),
            );

            $fisik = (float) $shift->modal_awal + $shift->penjualanTunai();
            $shift->update(['uang_fisik' => $fisik, 'selisih' => 0]);
        }
    }

    private function transaksi(
        Shift $shift,
        Pengguna $kasir,
        Carbon $waktu,
        array $items,
        string $metode,
        float $nominal,
        string $no,
        ?string $kunci = null,
    ): Transaksi {
        $subtotal = 0.0;
        $detail = [];

        foreach ($items as $kode => $jumlah) {
            $barang = Barang::whereKey($kode)->firstOrFail();
            $subtotal += (float) $barang->harga_jual * $jumlah;
            $detail[] = [$barang, $jumlah];
        }

        $subtotal = round($subtotal, 2);
        $diskon = $subtotal > 100000 ? round($subtotal * 0.05, 2) : 0.0;
        $total = round($subtotal - $diskon, 2);

        $transaksi = Transaksi::create([
            'no_transaksi' => $no,
            'kunci_idempoten' => $kunci,
            'shift_id' => $shift->id,
            'kasir_id' => $kasir->id,
            'waktu' => $waktu,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'total' => $total,
            'metode_bayar' => $metode,
            'nominal_bayar' => $nominal,
            'kembalian' => round($nominal - $total, 2),
        ]);

        foreach ($detail as [$barang, $jumlah]) {
            $transaksi->detail()->create([
                'kode_barang' => $barang->kode,
                'jumlah' => $jumlah,
                'harga_satuan' => $barang->harga_jual,
                'harga_beli' => $barang->harga_beli,
            ]);
        }

        $transaksi->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();

        return $transaksi;
    }
}
