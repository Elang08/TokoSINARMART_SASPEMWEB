<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    protected $table = 'pengguna';

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password_hash',
        'peran',
        'pemasok_id',
        'aktif',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'password_hash' => 'string',
        ];
    }

    /**
     * Kolom password kustom (bukan "password" bawaan Laravel).
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function isPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }

    public function isAdminGudang(): bool
    {
        return $this->peran === 'admin_gudang';
    }

    public function isKasir(): bool
    {
        return $this->peran === 'kasir';
    }

    public function isPemasok(): bool
    {
        return $this->peran === 'pemasok';
    }

    public function labelPeran(): string
    {
        return match ($this->peran) {
            'pemilik' => 'Pemilik',
            'admin_gudang' => 'Admin Gudang',
            'kasir' => 'Kasir',
            'pemasok' => 'Pemasok',
            default => ucfirst($this->peran),
        };
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    public function shift(): HasMany
    {
        return $this->hasMany(Shift::class, 'kasir_id');
    }

    public function shiftAktif(): ?Shift
    {
        return $this->shift()->where('terkunci', false)->whereNull('waktu_tutup')->latest('waktu_buka')->first();
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'kasir_id');
    }

    public function penerimaanDibuat(): HasMany
    {
        return $this->hasMany(Penerimaan::class, 'dibuat_oleh');
    }

    public function returDiajukan(): HasMany
    {
        return $this->hasMany(Retur::class, 'diajukan_oleh');
    }

    public function jejak(): HasMany
    {
        return $this->hasMany(JejakPerubahan::class, 'pengguna_id');
    }
}
