<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->string('kode', 20)->primary();
            $table->string('nama', 120);
            $table->string('kategori', 60);
            $table->string('satuan', 30)->default('pcs');
            $table->decimal('harga_beli', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2)->default(0);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index('nama');
            $table->index('kategori');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
