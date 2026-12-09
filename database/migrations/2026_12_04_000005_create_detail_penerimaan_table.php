<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaan')->cascadeOnDelete();
            $table->string('kode_barang', 20);
            $table->integer('jumlah_faktur');
            $table->integer('jumlah_baik');
            $table->integer('jumlah_rusak')->default(0);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->foreign('kode_barang')->references('kode')->on('barang')->restrictOnDelete();
            $table->index('penerimaan_id');
            $table->index('kode_barang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaan');
    }
};
