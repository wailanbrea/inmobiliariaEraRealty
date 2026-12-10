<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['DOP', 'USD'] as $currency) {
            $column = 'maintenance_fee_'.strtolower($currency);
            if (! Schema::hasColumn('properties', $column)) {
                Schema::table('properties', fn (Blueprint $table) => $table->decimal($column, 12, 2)->nullable());
            }
            DB::table('properties')->where('currency', $currency)->whereNotNull('maintenance_fee')
                ->whereNull($column)->update([$column => DB::raw('maintenance_fee')]);
        }
    }

    public function down(): void
    {
        Schema::table('properties', fn (Blueprint $table) => $table->dropColumn(['maintenance_fee_dop', 'maintenance_fee_usd']));
    }
};
