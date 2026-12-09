<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retur extends Model
{
    protected $table = 'retur';

    protected $fillable = [
        'no_retur',
        'transaksi_id',
        'kode_barang',
        'jumlah',
        'alasan',
        'tindakan',
        'layak_jual',
        'status',
        'diajukan_oleh',
        'disetujui_oleh',
        'disetujui_pada',
        'catatan_pemilik',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'layak_jual' => 'boolean',
            'disetujui_pada' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diajukan_oleh');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'disetujui_oleh');
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu Persetujuan',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function nilaiRetur(): float
    {
        $detail = $this->transaksi?->detail->firstWhere('kode_barang', $this->kode_barang);

        return (float) ($detail?->harga_satuan ?? 0) * (int) $this->jumlah;
    }
}
