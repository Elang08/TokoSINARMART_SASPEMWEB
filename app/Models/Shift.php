<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shift';

    protected $fillable = [
        'kasir_id',
        'waktu_buka',
        'waktu_tutup',
        'modal_awal',
        'uang_fisik',
        'selisih',
        'terkunci',
        'catatan_klarifikasi',
    ];

    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'modal_awal' => 'decimal:2',
            'uang_fisik' => 'decimal:2',
            'selisih' => 'decimal:2',
            'terkunci' => 'boolean',
        ];
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }

    public function transaksiLunas(): HasMany
    {
        return $this->transaksi()->where('status', 'lunas');
    }

    public function totalPenjualan(): float
    {
        return (float) $this->transaksiLunas()->sum('total');
    }

    public function penjualanTunai(): float
    {
        return (float) $this->transaksiLunas()->where('metode_bayar', 'tunai')->sum('total');
    }

    public function penjualanQris(): float
    {
        return (float) $this->transaksiLunas()->where('metode_bayar', 'qris')->sum('total');
    }

    public function penjualanTransfer(): float
    {
        return (float) $this->transaksiLunas()->where('metode_bayar', 'transfer')->sum('total');
    }

    public function uangSeharusnya(): float
    {
        return (float) $this->modal_awal + $this->penjualanTunai();
    }

    public function selisihHitung(): float
    {
        return (float) ($this->uang_fisik ?? 0) - $this->uangSeharusnya();
    }
}
