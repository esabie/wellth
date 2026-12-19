<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('a paid order renders an official receipt', function () {
    $order = Order::factory()->paid()->create([
        'customer_name' => 'Ama Mensah',
        'subtotal' => '200.00',
        'discount_amount' => '10.00',
        'loyalty_discount_amount' => '10.00',
        'service_fee_amount' => '3.00',
        'total' => '193.00',
        'payment_proof_path' => 'payment-proofs/example.jpg',
        'paid_at' => Carbon::parse('2026-12-05 08:51:00', 'Africa/Accra'),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'product_name' => 'Ginja',
        'quantity' => 10,
        'unit_price' => '20.00',
        'line_total' => '200.00',
        'with_ginger' => true,
    ]);

    $this->get(route('checkout.receipt', $order))
        ->assertOk()
        ->assertSee('<title>Receipt · '.config('app.name').'</title>', false)
        ->assertSee('content="noindex, nofollow"', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('Checkout/Receipt')
            ->where('order.customer_name', 'Ama Mensah')
            ->where('order.issued_at', '05/12/2026 08:51 AM')
            ->where('order.payment_method', 'MoMo')
            ->where('order.items.0.product_name', 'Ginja')
            ->where('order.items.0.quantity', 10)
            ->where('order.items.0.option_label', 'With Ginger')
            ->where('order.summary.0.label', 'Items')
            ->where('order.summary.0.text', '10')
            ->where('order.summary.1.label', 'Sub Total')
            ->where('order.summary.1.amount', '200.00')
            ->where('order.summary.2.label', 'Loyalty discount')
            ->where('order.summary.2.amount', '-10.00')
            ->where('order.summary.3.label', 'Service fee')
            ->where('order.summary.3.amount', '3.00')
            ->where('order.summary.4.label', 'Grand Total')
            ->where('order.summary.4.amount', '193.00')
            ->where('order.summary.4.emphasis', true)
            ->where('order.summary.5.label', 'Paid by')
            ->where('order.summary.5.text', 'MoMo')
        );
});

test('the receipt names how the order was paid', function (array $attributes, string $method) {
    $order = Order::factory()->paid()->create($attributes);

    OrderItem::factory()->create(['order_id' => $order->id]);

    $this->get(route('checkout.receipt', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.payment_method', $method)
        );
})->with([
    'momo proof' => [['payment_proof_path' => 'payment-proofs/example.jpg', 'paystack_access_code' => 'ACCESS'], 'MoMo'],
    'paystack' => [['payment_proof_path' => null, 'paystack_access_code' => 'ACCESS'], 'Paystack'],
    'cash' => [['payment_proof_path' => null, 'paystack_access_code' => null], 'Cash'],
]);

test('an awaiting confirmation receipt uses the time the payment was submitted', function () {
    $order = Order::factory()->create([
        'status' => OrderStatus::AwaitingConfirmation,
        'payment_proof_path' => 'payment-proofs/example.jpg',
        'payment_submitted_at' => Carbon::parse('2026-12-05 09:15:00', 'Africa/Accra'),
        'paid_at' => null,
    ]);

    OrderItem::factory()->create(['order_id' => $order->id]);

    $this->get(route('checkout.receipt', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.issued_at', '05/12/2026 09:15 AM')
            ->where('order.payment_method', 'MoMo')
        );
});

test('a pending order cannot open a receipt', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Pending]);

    $this->get(route('checkout.receipt', $order))->assertNotFound();
});
