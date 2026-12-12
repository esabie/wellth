<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PointsRedeemStatus;
use App\Models\Order;
use App\Support\BlendBottle;
use App\Support\BlendIngredients;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class CreateBlendOrder
{
    public function __construct(
        private BlendIngredients $ingredients,
        private BlendBottle $bottle,
        private LogOrderPlacedCustomerSms $paymentSms,
    ) {}

    /**
     * @param  list<array{pours: list<string>, quantity: int, unit_price: float|int|string}>  $blends
     * @param  array{
     *     customer_name: string,
     *     customer_phone: string,
     *     shipping_line1: string,
     *     shipping_city: string
     * }  $customer
     */
    public function handle(array $blends, array $customer): Order
    {
        if ($blends === []) {
            throw new InvalidArgumentException('Add a blend before saving.');
        }

        $lines = [];

        foreach ($blends as $blend) {
            $stored = $this->ingredients->storedPours($blend['pours']);

            if (count($stored) !== BlendBottle::maxPours()) {
                throw new InvalidArgumentException('Fill the 300ml bottle before saving.');
            }

            $quantity = (int) $blend['quantity'];
            $unitPrice = round((float) $blend['unit_price'], 2);
            $lines[] = [
                'stored' => $stored,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => round($unitPrice * $quantity, 2),
                'recipe' => $this->bottle->describe($stored),
            ];
        }

        $subtotal = round(array_sum(array_column($lines, 'line_total')), 2);

        $order = DB::transaction(function () use ($customer, $lines, $subtotal): Order {
            $order = Order::query()->create([
                'status' => OrderStatus::Pending,
                'customer_name' => $customer['customer_name'],
                'customer_email' => null,
                'customer_phone' => $customer['customer_phone'],
                'customer_phone_normalized' => PhoneNumber::normalize($customer['customer_phone']),
                'shipping_line1' => $customer['shipping_line1'],
                'shipping_line2' => null,
                'shipping_city' => $customer['shipping_city'],
                'shipping_region' => null,
                'shipping_notes' => null,
                'subtotal' => $subtotal,
                'shipping_amount' => 0,
                'service_fee_amount' => 0,
                'discount_amount' => 0,
                'loyalty_discount_amount' => 0,
                'promo_code' => null,
                'points_redeemed' => 0,
                'points_discount_amount' => 0,
                'points_earned' => null,
                'points_redeem_status' => PointsRedeemStatus::None,
                'total' => $subtotal,
                'currency' => (string) config('shop.currency', 'GHS'),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => null,
                    'product_name' => 'Custom blend',
                    'product_sku' => 'WL-BLEND',
                    'product_slug' => 'custom-blend',
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                    'blend' => $line['stored'],
                ]);
            }

            return $order->refresh()->load('items');
        });

        Log::info('blend.order_created', [
            'order' => $order->uuid,
            'status' => $order->status->value,
            'recipes' => array_column($lines, 'recipe'),
            'total' => $order->total,
            'currency' => $order->currency,
            'phone' => $order->customer_phone_normalized,
        ]);

        $this->paymentSms->handle($order);

        return $order;
    }
}
