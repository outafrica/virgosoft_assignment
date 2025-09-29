<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Get the authenticated user ID
        $userId = auth()->id();
        
        return [
            'id' => $this->id,
            'date' => $this->created_at->toISOString(),
            'sender_name' => $this->senderWallet->user->name ?? 'Unknown',
            'receiver_name' => $this->receiverWallet->user->name ?? 'Unknown',
            'amount' => (float) $this->amount,
            'status' => $this->status, // Direct status - no mapping needed
            'transaction_type' => $this->determineTransactionType($userId),
        ];
    }

    /**
     * Determine if this is a credit or debit transaction for the current user
     */
    private function determineTransactionType(?string $userId): string
    {
        if (!$userId) {
            return 'unknown';
        }
        
        // If user is the receiver, it's a credit (money in)
        if ($this->receiverWallet && $this->receiverWallet->user_id === $userId) {
            return 'credit';
        }
        
        // If user is the sender, it's a debit (money out)
        if ($this->senderWallet && $this->senderWallet->user_id === $userId) {
            return 'debit';
        }
        
        return 'unknown';
    }
}
