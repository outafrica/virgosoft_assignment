<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TradeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'buy_order_id' => $this->buy_order_id,
            'sell_order_id' => $this->sell_order_id,
            'buyer_id' => $this->buyer_id,
            'seller_id' => $this->seller_id,
            'symbol' => $this->symbol,
            'price' => $this->price,
            'amount' => $this->amount,
            'fee' => $this->fee,
            'total_cost' => $this->total_cost,
            'created_at' => $this->created_at,
        ];
    }
}
