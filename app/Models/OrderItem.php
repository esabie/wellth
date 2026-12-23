<?php

namespace App\Models;

use App\Support\FruitBaskets;
use App\Support\MonthlyPack;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'product_id',
    'product_name',
    'product_sku',
    'product_slug',
    'unit_price',
    'quantity',
    'lactose_intolerant',
    'with_ginger',
    'line_total',
    'blend',
    'pack_contents',
    'basket_type',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'lactose_intolerant' => 'boolean',
            'with_ginger' => 'boolean',
            'line_total' => 'decimal:2',
            'blend' => 'array',
            'pack_contents' => 'array',
        ];
    }

    public function packLabel(): ?string
    {
        return app(MonthlyPack::class)->label($this->pack_contents);
    }

    public function namedQuantity(): string
    {
        $label = sprintf('%s × %d', $this->product_name, $this->quantity);
        $detail = $this->packLabel() ?? $this->basketLabel();

        return $detail === null ? $label : $label.' ('.$detail.')';
    }

    public function lactoseLabel(): ?string
    {
        if ($this->lactose_intolerant === null) {
            return null;
        }

        return $this->lactose_intolerant ? 'Lactose free milk' : 'Full Cream Milk';
    }

    public function gingerLabel(): ?string
    {
        if ($this->with_ginger === null) {
            return null;
        }

        return $this->with_ginger ? 'With Ginger' : 'Without ginger';
    }

    public function optionLabel(): ?string
    {
        return $this->lactoseLabel() ?? $this->gingerLabel() ?? $this->basketLabel();
    }

    public function basketLabel(): ?string
    {
        if (! filled($this->basket_type)) {
            return null;
        }

        $product = $this->product;

        if ($product !== null) {
            $type = app(FruitBaskets::class)->find($product, $this->basket_type);

            if ($type !== null) {
                return $type['name'];
            }
        }

        return str($this->basket_type)->headline()->toString();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
