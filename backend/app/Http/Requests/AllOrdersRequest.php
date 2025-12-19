<?php

namespace App\Http\Requests;

use App\Enums\AssetSymbol;
use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class AllOrdersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
            'order_by' => 'nullable|string|in:id,amount,price,status,created_at,updated_at',
            'order_direction' => 'nullable|string|in:asc,desc',
            'symbol' => ['nullable', new Enum(AssetSymbol::class)],
            'side' => ['nullable', new Enum(OrderSide::class)],
            'status' => ['nullable', new Enum(OrderStatus::class)],
        ];
    }
}
