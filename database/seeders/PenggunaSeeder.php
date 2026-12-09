<?php

namespace Database\Seeders;

use App\Models\Pemasok;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nama' => 'Pemilik Sinar Mart',
                'username' => 'pemilik',
                'email' => 'pemilik@sinarmart.test',
                'password' => 'pemilik123',
                'peran' => 'pemilik',
            ],
            [
                'nama' => 'Admin Gudang',
                'username' => 'gudang',
                'email' => 'gudang@sinarmart.test',
                'password' => 'gudang123',
                'peran' => 'admin_gudang',
            ],
            [
                'nama' => 'Rina',
                'username' => 'kasir',
                'email' => 'kasir@sinarmart.test',
                'password' => 'kasir123',
                'peran' => 'kasir',
            ],
            [
                'nama' => 'Sari',
                'username' => 'kasir2',
                'email' => 'kasir2@sinarmart.test',
                'password' => 'kasir123',
                'peran' => 'kasir',
            ],
            [
                'nama' => 'Budi',
                'username' => 'gudang2',
                'email' => 'gudang2@sinarmart.test',
                'password' => 'gudang123',
                'peran' => 'admin_gudang',
            ],
        ];

        // Akun pemasok (supplier) + tautkan ke data pemasok.
        $pemasok = Pemasok::updateOrCreate(
            ['nama' => 'PT Sumber Sembako'],
            ['kontak' => '0812-1111-2222', 'alamat' => 'Jl. Raya Bintaro No. 10, Tangerang Selatan'],
        );

        $data[] = [
            'nama' => 'Pemasok PT Sumber Sembako',
            'username' => 'pemasok',
            'email' => 'pemasok@sinarmart.test',
            'password' => 'pemasok123',
            'peran' => 'pemasok',
            'pemasok_id' => $pemasok->id,
        ];

        foreach ($data as $row) {
            Pengguna::updateOrCreate(
                ['username' => $row['username']],
                [
                    'nama' => $row['nama'],
                    'email' => $row['email'],
                    'password_hash' => Hash::make($row['password']),
                    'peran' => $row['peran'],
                    'pemasok_id' => $row['pemasok_id'] ?? null,
                    'aktif' => true,
                ],
            );
        }
    }
}
