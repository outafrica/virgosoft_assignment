<?php

namespace App\Http\Requests;

use App\Enums\AssetSymbol;
use App\Enums\OrderSide;
use App\Rules\SufficientBalanceForOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreateLimitOrderRequest extends FormRequest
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
            'symbol' => ['required', new Enum(AssetSymbol::class)],
            'side' => [
                'required',
                new Enum(OrderSide::class),
                new SufficientBalanceForOrder(
                    userId: $this->user()->id,
                    side: $this->input('side'),
                    symbol: $this->input('symbol'),
                    amount: $this->input('amount') ?? 0,
                    price: $this->input('price') ?? 0
                ),
            ],
            'price' => 'required|numeric|min:0.01',
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
            ],
        ];
    }

    /**
     * Get the validated data from the request, with enums cast.
     *
     * @param  array|int|string|null  $key
     * @param  mixed  $default
     * @return mixed
     */
    public function validated($key = null, $default = null)
    {
        $validated = parent::validated($key, $default);

        // If a specific key is requested, return it as-is
        if ($key !== null) {
            return $validated;
        }

        // Cast string values to enums
        if (isset($validated['side'])) {
            $validated['side'] = OrderSide::from($validated['side']);
        }

        if (isset($validated['symbol'])) {
            $validated['symbol'] = AssetSymbol::from($validated['symbol']);
        }

        return $validated;
    }

    /**
     * Magic getter to access validated enum properties
     *
     * @param string $key
     * @return mixed
     */
    public function __get($key)
    {
        $validated = $this->validated();

        if (array_key_exists($key, $validated)) {
            return $validated[$key];
        }

        return parent::__get($key);
    }
}

