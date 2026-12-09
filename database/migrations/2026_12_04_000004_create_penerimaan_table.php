<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penerimaan', function (Blueprint $table) {
            $table->id();
            $table->string('no_faktur', 50)->unique();
            $table->foreignId('pemasok_id')->constrained('pemasok')->restrictOnDelete();
            $table->date('tanggal');
            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->enum('status_bayar', ['tunai', 'utang'])->default('tunai');
            $table->date('jatuh_tempo')->nullable();
            $table->foreignId('dibuat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index('status_verifikasi');
            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerimaan');
    }
};
