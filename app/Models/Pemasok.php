<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pemasok extends Model
{
    protected $table = 'pemasok';

    protected $fillable = ['nama', 'kontak', 'alamat'];

    public function penerimaan(): HasMany
    {
        return $this->hasMany(Penerimaan::class);
    }

    public function akun(): HasOne
    {
        return $this->hasOne(Pengguna::class);
    }

    public function pesananRestok(): HasMany
    {
        return $this->hasMany(PesananRestok::class);
    }
}
