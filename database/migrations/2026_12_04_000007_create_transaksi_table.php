<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 30)->unique();
            $table->string('kunci_idempoten', 80)->nullable()->unique();
            $table->foreignId('shift_id')->constrained('shift')->restrictOnDelete();
            $table->foreignId('kasir_id')->constrained('pengguna')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->enum('metode_bayar', ['tunai', 'qris', 'transfer']);
            $table->decimal('nominal_bayar', 12, 2);
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->enum('status', ['lunas', 'diduga_duplikat'])->default('lunas');
            $table->text('catatan_pemeriksaan')->nullable();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->dateTime('diperiksa_pada')->nullable();
            $table->timestamps();

            $table->index('waktu');
            $table->index('status');
            $table->index('kasir_id');
            $table->index('shift_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
