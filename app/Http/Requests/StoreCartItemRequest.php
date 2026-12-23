<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Support\FruitBaskets;
use App\Support\MonthlyPack;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class StoreCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:48'],
            'lactose_intolerant' => ['sometimes', 'nullable', 'boolean'],
            'with_ginger' => ['sometimes', 'nullable', 'boolean'],
            'pack' => ['sometimes', 'array', 'min:1'],
            'pack.*.product_id' => ['required', 'integer'],
            'pack.*.quantity' => ['required', 'integer', 'min:1'],
            'basket_type' => ['sometimes', 'nullable', 'string', 'max:40'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $product = Product::query()->find($this->integer('product_id'));

            if ($product === null) {
                return;
            }

            if ($product->requiresLactoseChoice()
                && (! $this->exists('lactose_intolerant') || $this->input('lactose_intolerant') === null)) {
                $validator->errors()->add(
                    'lactose_intolerant',
                    'Please choose a milk option before adding Cloudy Carrot.',
                );
            }

            if ($product->requiresGingerChoice()
                && (! $this->exists('with_ginger') || $this->input('with_ginger') === null)) {
                $validator->errors()->add(
                    'with_ginger',
                    'Please choose a ginger option before adding Tigernut Drink.',
                );
            }

            if ($product->choosesBasketType()) {
                try {
                    app(FruitBaskets::class)->require($product, $this->input('basket_type'));
                } catch (InvalidArgumentException $exception) {
                    $validator->errors()->add('basket_type', $exception->getMessage());
                }
            } elseif ($this->filled('basket_type')) {
                $validator->errors()->add('basket_type', 'Only Wellth Fruit Basket uses a basket type.');
            }

            if (! $this->exists('pack')) {
                return;
            }

            if (! $product->choosesPack()) {
                $validator->errors()->add('pack', 'Only the monthly pack can be customized.');

                return;
            }

            try {
                app(MonthlyPack::class)->selection(
                    $this->input('pack', []),
                    max(1, (int) $product->pack_units),
                );
            } catch (InvalidArgumentException $exception) {
                $validator->errors()->add('pack', $exception->getMessage());
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lactose_intolerant.boolean' => 'Please choose a milk option before adding Cloudy Carrot.',
            'with_ginger.boolean' => 'Please choose a ginger option before adding Tigernut Drink.',
        ];
    }
}
