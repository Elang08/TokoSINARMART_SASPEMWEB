<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_id')->constrained('pengguna')->restrictOnDelete();
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup')->nullable();
            $table->decimal('modal_awal', 12, 2)->default(0);
            $table->decimal('uang_fisik', 12, 2)->nullable();
            $table->decimal('selisih', 12, 2)->nullable();
            $table->boolean('terkunci')->default(false);
            $table->text('catatan_klarifikasi')->nullable();
            $table->timestamps();

            $table->index(['kasir_id', 'terkunci']);
            $table->index('waktu_buka');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift');
    }
};
