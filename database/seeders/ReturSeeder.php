<?php

namespace Database\Seeders;

use App\Models\JejakPerubahan;
use App\Models\Pengguna;
use App\Models\Retur;
use App\Models\Transaksi;
use Illuminate\Database\Seeder;

class ReturSeeder extends Seeder
{
    public function run(): void
    {
        $rina = Pengguna::where('username', 'kasir')->firstOrFail();
        $hariKasus = now()->subDays(2);
        $transaksi = Transaksi::where('no_transaksi', 'TRX-'.$hariKasus->format('Ymd').'-0007')->first();

        if (! $transaksi) {
            return;
        }

        $retur = Retur::create([
            'no_retur' => 'RTR-'.now()->format('Ymd').'-0001',
            'transaksi_id' => $transaksi->id,
            'kode_barang' => 'B003',
            'jumlah' => 1,
            'alasan' => 'Botol teh bocor saat dibuka pembeli. Masih dalam batas 2 hari.',
            'tindakan' => 'kembalikan_uang',
            'layak_jual' => false,
            'status' => 'menunggu',
            'diajukan_oleh' => $rina->id,
            'catatan_pemilik' => null,
        ]);

        JejakPerubahan::create([
            'waktu' => now()->subMinutes(20),
            'pengguna_id' => $rina->id,
            'tabel' => 'retur',
            'aksi' => 'AJUKAN',
            'nilai_lama' => null,
            'nilai_baru' => 'no_retur='.$retur->no_retur.';no_transaksi='.$transaksi->no_transaksi.';jumlah=1;layak_jual=0',
            'alasan' => 'Pembeli meretur 1 teh botol bocor. Barang tidak layak jual.',
        ]);
    }
}
