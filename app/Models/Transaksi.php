<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Transaksi extends Model
{
    protected $table = 'transaksi';

    protected static function booted(): void
    {
        static::updating(function (Transaksi $transaksi) {
            if ($transaksi->getOriginal('status') !== 'lunas') {
                return;
            }

            $terkunci = [
                'no_transaksi', 'shift_id', 'kasir_id', 'waktu', 'subtotal',
                'diskon', 'total', 'metode_bayar', 'nominal_bayar', 'kembalian',
            ];

            foreach ($terkunci as $kolom) {
                if ($transaksi->isDirty($kolom)) {
                    throw ValidationException::withMessages([
                        'transaksi' => 'Transaksi yang sudah lunas tidak dapat diubah. Gunakan fitur retur untuk mengembalikan barang.',
                    ]);
                }
            }
        });
    }

    protected $fillable = [
        'no_transaksi',
        'kunci_idempoten',
        'shift_id',
        'kasir_id',
        'waktu',
        'subtotal',
        'diskon',
        'total',
        'metode_bayar',
        'nominal_bayar',
        'kembalian',
        'status',
        'catatan_pemeriksaan',
        'diperiksa_oleh',
        'diperiksa_pada',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
            'subtotal' => 'decimal:2',
            'diskon' => 'decimal:2',
            'total' => 'decimal:2',
            'nominal_bayar' => 'decimal:2',
            'kembalian' => 'decimal:2',
            'diperiksa_pada' => 'datetime',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'kasir_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class);
    }

    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diperiksa_oleh');
    }

    public function totalItem(): int
    {
        return (int) $this->detail->sum('jumlah');
    }

    public function labaKotor(): float
    {
        $laba = $this->detail->sum(function (DetailTransaksi $d) {
            return ((float) $d->harga_satuan - (float) $d->harga_beli) * (int) $d->jumlah;
        });

        return (float) $laba - (float) $this->diskon;
    }

    public function labelMetode(): string
    {
        return match ($this->metode_bayar) {
            'tunai' => 'Tunai',
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            default => ucfirst($this->metode_bayar),
        };
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'lunas' => 'Lunas',
            'diduga_duplikat' => 'Diduga Duplikat',
            default => ucfirst($this->status),
        };
    }
}
