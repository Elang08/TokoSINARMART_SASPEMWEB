<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jejak_perubahan', function (Blueprint $table) {
            $table->id();
            $table->dateTime('waktu');
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('tabel', 50);
            $table->string('aksi', 50);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamps();

            $table->index('waktu');
            $table->index(['tabel', 'aksi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jejak_perubahan');
    }
};
