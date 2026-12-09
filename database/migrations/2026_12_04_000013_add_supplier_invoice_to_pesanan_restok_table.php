<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_restok', function (Blueprint $table) {
            $table->string('no_faktur', 50)->nullable()->unique()->after('dibayar_pada');
            $table->date('tanggal_faktur')->nullable()->after('no_faktur');
            $table->unsignedInteger('jumlah_faktur')->nullable()->after('tanggal_faktur');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan_restok', function (Blueprint $table) {
            $table->dropUnique(['no_faktur']);
            $table->dropColumn(['no_faktur', 'tanggal_faktur', 'jumlah_faktur']);
        });
    }
};
