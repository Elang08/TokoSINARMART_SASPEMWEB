<?php

namespace App\Support;

use App\Models\JejakPerubahan;
use Illuminate\Support\Facades\Storage;

class PengaturanDiskon
{
    public const FILE = 'pengaturan_diskon.json';

    public static function default(): array
    {
        return [
            'aktif' => true,
            'persen' => 5,
            'min_belanja' => 100000,
            'catatan' => 'Diskon otomatis 5% untuk total belanja di atas Rp100.000 (Aturan Bisnis No. 3).',
        ];
    }

    public static function get(): array
    {
        $path = storage_path('app/'.self::FILE);

        if (! is_file($path)) {
            return self::default();
        }

        $data = json_decode((string) file_get_contents($path), true);

        return array_merge(self::default(), is_array($data) ? $data : []);
    }

    public static function simpan(array $data, ?int $penggunaId = null): array
    {
        $lama = self::get();

        $baru = [
            'aktif' => (bool) ($data['aktif'] ?? false),
            'persen' => (float) ($data['persen'] ?? 0),
            'min_belanja' => (float) ($data['min_belanja'] ?? 0),
            'catatan' => trim((string) ($data['catatan'] ?? '')),
        ];

        Storage::disk('local')->put(self::FILE, json_encode($baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        JejakPerubahan::catat(
            'pengaturan_diskon',
            'UBAH',
            json_encode($lama, JSON_UNESCAPED_UNICODE),
            json_encode($baru, JSON_UNESCAPED_UNICODE),
            'Pemilik memperbarui aturan diskon otomatis.',
            $penggunaId,
        );

        return $baru;
    }

    public static function hitung(float $subtotal): float
    {
        $pengaturan = self::get();

        if (! $pengaturan['aktif']) {
            return 0.0;
        }

        if ($subtotal <= (float) $pengaturan['min_belanja']) {
            return 0.0;
        }

        return round($subtotal * ((float) $pengaturan['persen'] / 100), 2);
    }

    public static function label(): string
    {
        $p = self::get();

        if (! $p['aktif']) {
            return 'Diskon otomatis nonaktif';
        }

        return rtrim(rtrim(number_format((float) $p['persen'], 2, ',', '.'), '0'), ',').'% untuk belanja di atas Rp'.number_format((float) $p['min_belanja'], 0, ',', '.');
    }
}
