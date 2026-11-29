<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PREVIOUS = 'Hi {first_name}, we received your Wellth order {order} ({currency} {total}). Complete MoMo payment and upload your screenshot to confirm.';

    private const PAYMENT_LINK = 'Hi {first_name}, your Wellth order {order} ({currency} {total}) is awaiting payment. Complete checkout here: {payment_url}';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('settings')
            ->where('key', 'sms_template_order_placed_customer')
            ->where('value', self::PREVIOUS)
            ->update([
                'value' => self::PAYMENT_LINK,
                'updated_at' => now(),
            ]);

        Cache::forget('shop_settings');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')
            ->where('key', 'sms_template_order_placed_customer')
            ->where('value', self::PAYMENT_LINK)
            ->update([
                'value' => self::PREVIOUS,
                'updated_at' => now(),
            ]);

        Cache::forget('shop_settings');
    }
};
