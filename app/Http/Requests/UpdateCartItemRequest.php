<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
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
            'quantity' => ['required', 'integer', 'min:0', 'max:48'],
            'lactose_intolerant' => ['sometimes', 'nullable', 'boolean'],
            'with_ginger' => ['sometimes', 'nullable', 'boolean'],
            'line' => ['sometimes', 'string', 'max:80'],
        ];
    }
}
