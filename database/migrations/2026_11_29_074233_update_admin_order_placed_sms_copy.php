<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('settings')->where('key', 'sms_template_order_placed_admin')->update([
            'value' => 'New order {order} from {name}. Total {currency} {total}. Waiting for payment.',
            'updated_at' => now(),
        ]);

        Cache::forget('shop_settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->where('key', 'sms_template_order_placed_admin')->update([
            'value' => 'New order {order} from {name}. Total {currency} {total}. Waiting for MoMo proof.',
            'updated_at' => now(),
        ]);

        Cache::forget('shop_settings');
    }
};
