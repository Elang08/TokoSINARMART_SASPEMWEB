<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan', function (Blueprint $table) {
            $table->enum('status_bayar', ['tunai', 'utang', 'lunas'])->default('tunai')->change();
        });
    }

    public function down(): void
    {
        Schema::table('penerimaan', function (Blueprint $table) {
            $table->enum('status_bayar', ['tunai', 'utang'])->default('tunai')->change();
        });
    }
};
