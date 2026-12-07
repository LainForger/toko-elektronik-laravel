<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transaksis', function (Blueprint $table) {
            if (!Schema::hasColumn('transaksis', 'subtotal')) {
                $table->bigInteger('subtotal')->default(0)->after('pelanggan_id');
            }
            if (!Schema::hasColumn('transaksis', 'diskon_tipe')) {
                $table->string('diskon_tipe')->default('nominal')->after('subtotal');
            }
            if (!Schema::hasColumn('transaksis', 'diskon_nilai')) {
                $table->decimal('diskon_nilai', 12, 2)->default(0)->after('diskon_tipe');
            }
            if (!Schema::hasColumn('transaksis', 'diskon_nominal')) {
                $table->bigInteger('diskon_nominal')->default(0)->after('diskon_nilai');
            }
        });

        DB::table('transaksis')->where('subtotal', 0)->update(['subtotal' => DB::raw('total_harga')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columns = array_values(array_filter(
            ['subtotal', 'diskon_tipe', 'diskon_nilai', 'diskon_nominal'],
            fn (string $col) => Schema::hasColumn('transaksis', $col)
        ));

        if (!empty($columns)) {
            Schema::table('transaksis', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
