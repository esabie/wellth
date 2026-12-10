<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\LoyaltyWallet;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ShopPeople
{
    public function customerCount(): int
    {
        return $this->distinctCustomerCount(paidOnly: false);
    }

    public function paidCustomerCount(): int
    {
        return $this->distinctCustomerCount(paidOnly: true);
    }

    public function loyaltyWalletCount(): int
    {
        return LoyaltyWallet::query()->count();
    }

    public function referrerCount(): int
    {
        return (int) PromoCode::query()
            ->whereNotNull('referrer_phone_normalized')
            ->where('referrer_phone_normalized', '!=', '')
            ->selectRaw('count(distinct referrer_phone_normalized) as aggregate')
            ->value('aggregate');
    }

    public function adminCount(): int
    {
        return User::query()->count();
    }

    /**
     * One row per unique customer phone from orders.
     *
     * @return Builder<Order>
     */
    public function customersQuery(): Builder
    {
        return $this->groupedCustomersQuery(paidOnly: false);
    }

    /**
     * One row per phone that has at least one successfully paid order.
     * Counts and totals include only those paid orders.
     *
     * @return Builder<Order>
     */
    public function paidCustomersQuery(): Builder
    {
        return $this->groupedCustomersQuery(paidOnly: true);
    }

    /**
     * One row per unique referrer phone from promo codes.
     *
     * @return Builder<PromoCode>
     */
    public function referrersQuery(): Builder
    {
        return PromoCode::query()
            ->fromSub(
                PromoCode::query()
                    ->select([
                        DB::raw('MIN(id) as id'),
                        'referrer_phone_normalized',
                        DB::raw('MAX(referrer_name) as referrer_name'),
                        DB::raw('MAX(referrer_phone) as referrer_phone'),
                        DB::raw('COUNT(*) as promo_codes_count'),
                    ])
                    ->whereNotNull('referrer_phone_normalized')
                    ->where('referrer_phone_normalized', '!=', '')
                    ->groupBy('referrer_phone_normalized'),
                'promo_codes',
            );
    }

    /**
     * @return Builder<Order>
     */
    private function groupedCustomersQuery(bool $paidOnly): Builder
    {
        $orders = Order::query()
            ->from('orders as shop_orders')
            ->select([
                DB::raw($this->groupedCustomerKey().' as id'),
                'shop_orders.customer_phone_normalized',
                DB::raw('MAX(shop_orders.customer_name) as customer_name'),
                DB::raw('MAX(shop_orders.customer_email) as customer_email'),
                DB::raw('MAX(shop_orders.customer_phone) as customer_phone'),
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('MAX(shop_orders.created_at) as last_ordered_at'),
                DB::raw('SUM(shop_orders.total) as lifetime_total'),
            ])
            ->whereNotNull('shop_orders.customer_phone_normalized')
            ->where('shop_orders.customer_phone_normalized', '!=', '')
            ->when($paidOnly, fn (Builder $query): Builder => $this->paid($query))
            ->groupBy('shop_orders.customer_phone_normalized');

        return Order::query()->fromSub($orders, 'orders');
    }

    /**
     * Filament reloads a row with a string key. SQLite will not match that
     * string against an aggregated integer, so the grouped id is text.
     */
    private function groupedCustomerKey(): string
    {
        $type = DB::connection()->getDriverName() === 'mysql' ? 'CHAR' : 'TEXT';

        return "CAST(MIN(shop_orders.id) AS {$type})";
    }

    private function distinctCustomerCount(bool $paidOnly): int
    {
        $query = Order::query()
            ->whereNotNull('customer_phone_normalized')
            ->where('customer_phone_normalized', '!=', '')
            ->when($paidOnly, fn (Builder $query): Builder => $this->paid($query));

        return (int) $query
            ->selectRaw('count(distinct customer_phone_normalized) as aggregate')
            ->value('aggregate');
    }

    /**
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    private function paid(Builder $query): Builder
    {
        return $query->whereIn('status', [
            OrderStatus::Paid,
            OrderStatus::Preparing,
            OrderStatus::Shipped,
            OrderStatus::Delivered,
        ]);
    }
}
