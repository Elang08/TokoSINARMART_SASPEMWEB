<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';

    protected $fillable = [
        'no_faktur',
        'pemasok_id',
        'tanggal',
        'status_verifikasi',
        'status_bayar',
        'jatuh_tempo',
        'dibuat_oleh',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jatuh_tempo' => 'date',
            'diverifikasi_pada' => 'datetime',
        ];
    }

    public function pemasok(): BelongsTo
    {
        return $this->belongsTo(Pemasok::class);
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPenerimaan::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'diverifikasi_oleh');
    }

    public function totalFaktur(): int
    {
        return (int) $this->detail->sum('jumlah_faktur');
    }

    public function totalBaik(): int
    {
        return (int) $this->detail->sum('jumlah_baik');
    }

    public function totalRusak(): int
    {
        return (int) $this->detail->sum('jumlah_rusak');
    }

    public function nilaiKerugian(): float
    {
        return (float) $this->detail->sum(function (DetailPenerimaan $d) {
            return (float) $d->barang->harga_beli * (int) $d->jumlah_rusak;
        });
    }

    public function labelStatus(): string
    {
        return match ($this->status_verifikasi) {
            'menunggu' => 'Menunggu Verifikasi',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => ucfirst($this->status_verifikasi),
        };
    }
}
