<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Pemasok;
use Illuminate\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $pemasok = [
            ['nama' => 'PT Sumber Sembako', 'kontak' => '0812-1111-2222', 'alamat' => 'Jl. Raya Bintaro No. 10, Tangerang Selatan'],
            ['nama' => 'PT Tirta Minuman', 'kontak' => '0813-3333-4444', 'alamat' => 'Jl. Industri Air No. 5, Tangerang'],
            ['nama' => 'CV Snack Nusantara', 'kontak' => '0815-5555-6666', 'alamat' => 'Jl. Pangan Raya No. 8, Jakarta'],
            ['nama' => 'Distributor Kebersihan', 'kontak' => '0817-7777-8888', 'alamat' => 'Jl. Kebersihan No. 12, Depok'],
        ];

        foreach ($pemasok as $row) {
            Pemasok::updateOrCreate(['nama' => $row['nama']], $row);
        }

        $barang = [
            ['kode' => 'B001', 'nama' => 'Beras 5 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 62000, 'harga_jual' => 68000, 'stok' => 40, 'stok_minimum' => 10, 'aktif' => true],
            ['kode' => 'B002', 'nama' => 'Minyak 1 L', 'kategori' => 'Sembako', 'satuan' => 'botol', 'harga_beli' => 16000, 'harga_jual' => 18000, 'stok' => 60, 'stok_minimum' => 15, 'aktif' => true],
            ['kode' => 'B003', 'nama' => 'Teh Botol', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 3800, 'harga_jual' => 5000, 'stok' => 120, 'stok_minimum' => 24, 'aktif' => true],
            ['kode' => 'B004', 'nama' => 'Air Mineral 600 ml', 'kategori' => 'Minuman', 'satuan' => 'botol', 'harga_beli' => 2000, 'harga_jual' => 3000, 'stok' => 10, 'stok_minimum' => 24, 'aktif' => true],
            ['kode' => 'B005', 'nama' => 'Gula 1 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 14000, 'harga_jual' => 16000, 'stok' => 8, 'stok_minimum' => 12, 'aktif' => true],
            ['kode' => 'B006', 'nama' => 'Kopi Sachet', 'kategori' => 'Minuman', 'satuan' => 'sachet', 'harga_beli' => 1500, 'harga_jual' => 2500, 'stok' => 200, 'stok_minimum' => 30, 'aktif' => true],
            ['kode' => 'B007', 'nama' => 'Sabun Mandi', 'kategori' => 'Perlengkapan Mandi', 'satuan' => 'pcs', 'harga_beli' => 3500, 'harga_jual' => 5000, 'stok' => 80, 'stok_minimum' => 20, 'aktif' => true],
            ['kode' => 'B008', 'nama' => 'Mie Instan', 'kategori' => 'Makanan', 'satuan' => 'bungkus', 'harga_beli' => 2800, 'harga_jual' => 3500, 'stok' => 150, 'stok_minimum' => 30, 'aktif' => true],
            ['kode' => 'B009', 'nama' => 'Beras 1 kg', 'kategori' => 'Sembako', 'satuan' => 'kantong', 'harga_beli' => 13000, 'harga_jual' => 15000, 'stok' => 25, 'stok_minimum' => 10, 'aktif' => true],
            ['kode' => 'B010', 'nama' => 'Snack Kentang', 'kategori' => 'Makanan Ringan', 'satuan' => 'bungkus', 'harga_beli' => 6000, 'harga_jual' => 8000, 'stok' => 12, 'stok_minimum' => 20, 'aktif' => true],
            ['kode' => 'B011', 'nama' => 'Pasta Gigi', 'kategori' => 'Perlengkapan Mandi', 'satuan' => 'pcs', 'harga_beli' => 7000, 'harga_jual' => 9000, 'stok' => 35, 'stok_minimum' => 10, 'aktif' => true],
            ['kode' => 'B012', 'nama' => 'Deterjen 800 g', 'kategori' => 'Kebutuhan Rumah Tangga', 'satuan' => 'pcs', 'harga_beli' => 18000, 'harga_jual' => 22000, 'stok' => 18, 'stok_minimum' => 8, 'aktif' => true],
        ];

        foreach ($barang as $row) {
            Barang::updateOrCreate(['kode' => $row['kode']], $row);
        }
    }
}
