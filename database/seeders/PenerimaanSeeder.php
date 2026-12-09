<?php

namespace Database\Seeders;

use App\Models\JejakPerubahan;
use App\Models\Pemasok;
use App\Models\Penerimaan;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;

class PenerimaanSeeder extends Seeder
{
    public function run(): void
    {
        $gudang = Pengguna::where('username', 'gudang')->firstOrFail();
        $pemilik = Pengguna::where('username', 'pemilik')->firstOrFail();
        $tirta = Pemasok::where('nama', 'PT Tirta Minuman')->firstOrFail();
        $sumber = Pemasok::where('nama', 'PT Sumber Sembako')->firstOrFail();

        // Faktur 24 botol air mineral: 22 baik, 2 penyok. Masih menunggu verifikasi.
        $pending = Penerimaan::updateOrCreate(
            ['no_faktur' => 'FKT-'.now()->format('Ymd').'-001'],
            [
                'pemasok_id' => $tirta->id,
                'tanggal' => now()->toDateString(),
                'status_verifikasi' => 'menunggu',
                'status_bayar' => 'tunai',
                'jatuh_tempo' => null,
                'dibuat_oleh' => $gudang->id,
                'catatan' => 'Faktur 24 botol air mineral. 22 baik, 2 botol penyok. Menunggu keputusan pemilik.',
            ],
        );

        $pending->detail()->updateOrCreate(
            ['kode_barang' => 'B004'],
            [
                'jumlah_faktur' => 24,
                'jumlah_baik' => 22,
                'jumlah_rusak' => 2,
                'catatan' => '2 botol penyok',
            ],
        );

        // Penerimaan lama yang sudah disetujui (stok sudah termasuk dalam data barang).
        $disetujui = Penerimaan::updateOrCreate(
            ['no_faktur' => 'FKT-'.now()->subDays(5)->format('Ymd').'-001'],
            [
                'pemasok_id' => $sumber->id,
                'tanggal' => now()->subDays(5)->toDateString(),
                'status_verifikasi' => 'disetujui',
                'status_bayar' => 'tunai',
                'jatuh_tempo' => null,
                'dibuat_oleh' => $gudang->id,
                'diverifikasi_oleh' => $pemilik->id,
                'diverifikasi_pada' => now()->subDays(5)->setTime(10, 30),
                'catatan' => 'Penerimaan beras sudah diverifikasi.',
            ],
        );

        $disetujui->detail()->updateOrCreate(
            ['kode_barang' => 'B001'],
            [
                'jumlah_faktur' => 20,
                'jumlah_baik' => 20,
                'jumlah_rusak' => 0,
                'catatan' => null,
            ],
        );

        // Contoh penerimaan ditolak agar status verifikasi lengkap.
        $ditolak = Penerimaan::updateOrCreate(
            ['no_faktur' => 'FKT-'.now()->subDays(3)->format('Ymd').'-001'],
            [
                'pemasok_id' => $sumber->id,
                'tanggal' => now()->subDays(3)->toDateString(),
                'status_verifikasi' => 'ditolak',
                'status_bayar' => 'utang',
                'jatuh_tempo' => now()->subDays(3)->addDays(14)->toDateString(),
                'dibuat_oleh' => $gudang->id,
                'diverifikasi_oleh' => $pemilik->id,
                'diverifikasi_pada' => now()->subDays(3)->setTime(15, 0),
                'catatan' => 'Ditolak: jumlah fisik tidak sesuai faktur.',
            ],
        );

        $ditolak->detail()->updateOrCreate(
            ['kode_barang' => 'B005'],
            [
                'jumlah_faktur' => 10,
                'jumlah_baik' => 4,
                'jumlah_rusak' => 6,
                'catatan' => 'Kemasan gula banyak yang sobek',
            ],
        );

        JejakPerubahan::create([
            'waktu' => now()->subMinutes(45),
            'pengguna_id' => $gudang->id,
            'tabel' => 'penerimaan',
            'aksi' => 'TAMBAH',
            'nilai_lama' => null,
            'nilai_baru' => 'no_faktur='.$pending->no_faktur.';status=menunggu',
            'alasan' => 'Admin gudang mencatat penerimaan 24 botol air mineral (22 baik, 2 rusak).',
        ]);
    }
}
