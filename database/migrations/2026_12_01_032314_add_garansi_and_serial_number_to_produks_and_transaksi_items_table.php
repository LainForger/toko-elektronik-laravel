<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->string('garansi')->default('Garansi Toko 7 Hari, Resmi 1 Tahun')->after('stok');
        });

        Schema::table('transaksi_items', function (Blueprint $table) {
            $table->string('serial_number')->nullable()->after('subtotal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produks', function (Blueprint $table) {
            $table->dropColumn('garansi');
        });

        Schema::table('transaksi_items', function (Blueprint $table) {
            $table->dropColumn('serial_number');
        });
    }
};
