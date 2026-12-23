<?php

use App\Support\FruitBaskets;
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
            $table->json('basket_types')->nullable()->after('ingredients');
        });

        $categoryId = DB::table('categories')->where('slug', 'fruit-baskets')->value('id');

        if ($categoryId === null) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => 'Fruit Baskets',
                'slug' => 'fruit-baskets',
                'description' => 'Fresh fruit baskets arranged for gifting and sharing.',
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $existingId = DB::table('products')->where('slug', FruitBaskets::SLUG)->value('id');
        $payload = [
            'category_id' => $categoryId,
            'name' => 'Wellth Fruit Basket',
            'sku' => FruitBaskets::SKU,
            'short_description' => 'Choose Flourish, Bloom, Vine, Blossom, or Eden.',
            'description' => 'A Wellth fruit basket arranged with fresh fruit. Pick the basket that fits the occasion, then add it to your cart.',
            'price' => FruitBaskets::defaults()[0]['price'],
            'pack_units' => 1,
            'image_path' => '/images/formulas/fruit-basket.jpg',
            'basket_types' => json_encode(FruitBaskets::defaults()),
            'stock_quantity' => 20,
            'is_active' => true,
            'sort_order' => 90,
            'updated_at' => now(),
        ];

        if ($existingId === null) {
            DB::table('products')->insert([
                ...$payload,
                'slug' => FruitBaskets::SLUG,
                'created_at' => now(),
            ]);

            return;
        }

        DB::table('products')->where('id', $existingId)->update($payload);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('basket_types');
        });
    }
};
