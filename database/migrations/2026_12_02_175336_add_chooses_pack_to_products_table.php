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
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('chooses_pack')->default(false)->after('pack_units');
        });

        DB::table('products')
            ->where(function ($query): void {
                $query->whereIn('slug', ['monthly-shot-pack', 'wellth-ritual'])
                    ->orWhere('sku', 'WL-MONTHLY');
            })
            ->update(['chooses_pack' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('chooses_pack');
        });
    }
};
