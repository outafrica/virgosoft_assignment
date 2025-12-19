<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $trades = collect();

        if ($this->relationLoaded('buyTrades')) {
            $trades = $trades->merge($this->buyTrades);
        }

        if ($this->relationLoaded('sellTrades')) {
            $trades = $trades->merge($this->sellTrades);
        }

        return [
            'id' => $this->id,
            'user' => new OrderUserResource($this->whenLoaded('user')),
            'asset' => new OrderAssetResource($this->whenLoaded('asset')),
            'side' => $this->side,
            'price' => $this->price,
            'amount' => $this->amount,
            'status' => $this->status,
            'trades' => $trades->isNotEmpty() ? TradeResource::collection($trades) : [],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
