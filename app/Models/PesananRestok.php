<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesananRestok extends Model
{
    protected $table = 'pesanan_restok';

    protected $fillable = [
        'no_pesanan',
        'pemasok_id',
        'kode_barang',
        'jumlah',
        'harga_satuan',
        'status_pengiriman',
        'status_pembayaran',
        'tanggal_pesanan',
        'dikirim_pada',
        'diterima_pada',
        'dibayar_pada',
        'no_faktur',
        'tanggal_faktur',
        'jumlah_faktur',
        'catatan',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'decimal:2',
            'tanggal_pesanan' => 'date',
            'dikirim_pada' => 'datetime',
            'diterima_pada' => 'datetime',
            'dibayar_pada' => 'datetime',
            'tanggal_faktur' => 'date',
            'jumlah_faktur' => 'integer',
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'kode_barang', 'kode');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function totalNilai(): float
    {
        return (int) $this->jumlah * (float) $this->harga_satuan;
    }

    public function labelPengiriman(): string
    {
        return match ($this->status_pengiriman) {
            'menunggu_pengiriman' => 'Menunggu Pengiriman',
            'dikirim' => 'Dikirim',
            'diterima' => 'Diterima',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst($this->status_pengiriman),
        };
    }

    public function labelPembayaran(): string
    {
        return $this->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Lunas';
    }
}
