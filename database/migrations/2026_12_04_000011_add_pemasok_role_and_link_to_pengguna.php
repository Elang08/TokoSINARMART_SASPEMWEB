<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('peran', 20)->change();
            $table->foreignId('pemasok_id')
                ->nullable()
                ->unique()
                ->constrained('pemasok')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropForeign(['pemasok_id']);
            $table->dropUnique(['pemasok_id']);
            $table->dropColumn('pemasok_id');
            $table->enum('peran', ['pemilik', 'admin_gudang', 'kasir'])->change();
        });
    }
};
