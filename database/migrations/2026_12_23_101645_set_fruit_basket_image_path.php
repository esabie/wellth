<?php

use App\Support\FruitBaskets;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('products')
            ->where('slug', FruitBaskets::SLUG)
            ->where(function ($query): void {
                $query->whereNull('image_path')->orWhere('image_path', '');
            })
            ->update([
                'image_path' => '/images/formulas/fruit-basket.jpg',
                'updated_at' => now(),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('products')
            ->where('slug', FruitBaskets::SLUG)
            ->where('image_path', '/images/formulas/fruit-basket.jpg')
            ->update([
                'image_path' => null,
                'updated_at' => now(),
            ]);
    }
};
