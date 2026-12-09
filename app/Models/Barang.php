<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barang extends Model
{
    protected $table = 'barang';

    protected $primaryKey = 'kode';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimum',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function scopeStokMenipis(Builder $query): Builder
    {
        return $query->where('aktif', true)->whereColumn('stok', '<', 'stok_minimum');
    }

    public function detailPenerimaan(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class, 'kode_barang', 'kode');
    }

    public function pesananRestok(): HasMany
    {
        return $this->hasMany(PesananRestok::class, 'kode_barang', 'kode');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'kode_barang', 'kode');
    }

    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class, 'kode_barang', 'kode');
    }

    public function isStokMenipis(): bool
    {
        return $this->aktif && $this->stok < $this->stok_minimum;
    }

    public function margin(): float
    {
        return (float) $this->harga_jual - (float) $this->harga_beli;
    }
}
