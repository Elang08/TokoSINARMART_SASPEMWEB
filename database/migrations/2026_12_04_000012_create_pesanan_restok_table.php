<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_restok', function (Blueprint $table) {
            $table->id();
            $table->string('no_pesanan', 50)->unique();
            $table->foreignId('pemasok_id')->constrained('pemasok')->restrictOnDelete();
            $table->string('kode_barang', 20);
            $table->integer('jumlah');
            $table->decimal('harga_satuan', 12, 2);
            $table->enum('status_pengiriman', ['menunggu_pengiriman', 'dikirim', 'diterima', 'dibatalkan'])
                ->default('menunggu_pengiriman');
            $table->enum('status_pembayaran', ['belum_lunas', 'lunas'])->default('belum_lunas');
            $table->date('tanggal_pesanan');
            $table->dateTime('dikirim_pada')->nullable();
            $table->dateTime('diterima_pada')->nullable();
            $table->dateTime('dibayar_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->timestamps();

            $table->foreign('kode_barang')->references('kode')->on('barang')->restrictOnDelete();
            $table->index(['pemasok_id', 'status_pengiriman']);
            $table->index(['pemasok_id', 'status_pembayaran']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_restok');
    }
};
