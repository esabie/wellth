<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PointsRedeemStatus;
use App\Models\Order;
use App\Notifications\Channels\MnotifyChannel;
use App\Notifications\OrderPlacedCustomerSmsNotification;
use App\Support\BlendBottle;
use App\Support\BlendIngredients;
use App\Support\PhoneNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Throwable;

class CreateBlendOrder
{
    public function __construct(
        private BlendIngredients $ingredients,
        private BlendBottle $bottle,
    ) {}

    /**
     * @param  list<string>  $pours
     * @param  array{
     *     customer_name: string,
     *     customer_phone: string,
     *     shipping_line1: string,
     *     shipping_city: string,
     *     quantity: int,
     *     unit_price: float|int|string
     * }  $customer
     */
    public function handle(array $pours, array $customer): Order
    {
        $stored = $this->ingredients->storedPours($pours);

        if (count($stored) !== BlendBottle::maxPours()) {
            throw new InvalidArgumentException('Fill the 300ml bottle before saving.');
        }

        $quantity = (int) $customer['quantity'];
        $unitPrice = round((float) $customer['unit_price'], 2);
        $lineTotal = round($unitPrice * $quantity, 2);
        $recipe = $this->bottle->describe($stored);

        $order = DB::transaction(function () use ($customer, $stored, $quantity, $unitPrice, $lineTotal): Order {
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
                'subtotal' => $lineTotal,
                'shipping_amount' => 0,
                'service_fee_amount' => 0,
                'discount_amount' => 0,
                'loyalty_discount_amount' => 0,
                'promo_code' => null,
                'points_redeemed' => 0,
                'points_discount_amount' => 0,
                'points_earned' => null,
                'points_redeem_status' => PointsRedeemStatus::None,
                'total' => $lineTotal,
                'currency' => (string) config('shop.currency', 'GHS'),
            ]);

            $order->items()->create([
                'product_id' => null,
                'product_name' => 'Custom blend',
                'product_sku' => 'WL-BLEND',
                'product_slug' => 'custom-blend',
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'blend' => $stored,
            ]);

            return $order->refresh()->load('items');
        });

        Log::info('blend.order_created', [
            'order' => $order->uuid,
            'status' => $order->status->value,
            'recipe' => $recipe,
            'quantity' => $quantity,
            'total' => $order->total,
            'currency' => $order->currency,
            'phone' => $order->customer_phone_normalized,
        ]);

        $this->textPaymentLink($order);

        return $order;
    }

    private function textPaymentLink(Order $order): void
    {
        try {
            if (! filled(config('services.mnotify.api_key'))) {
                Log::warning('blend.payment_sms_skipped', [
                    'order' => $order->uuid,
                    'reason' => 'mnotify_not_configured',
                ]);

                return;
            }

            if (blank($order->customer_phone)) {
                Log::warning('blend.payment_sms_skipped', [
                    'order' => $order->uuid,
                    'reason' => 'missing_customer_phone',
                ]);

                return;
            }

            Notification::route(MnotifyChannel::class, PhoneNumber::forSms($order->customer_phone))
                ->notify(new OrderPlacedCustomerSmsNotification($order));

            Log::info('blend.payment_sms_queued', [
                'order' => $order->uuid,
                'phone' => $order->customer_phone_normalized,
            ]);
        } catch (Throwable $exception) {
            Log::error('blend.payment_sms_failed', [
                'order' => $order->uuid,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
