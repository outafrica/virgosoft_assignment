<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    use HasFactory, HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sender_wallet_id',
        'receiver_wallet_id',
        'amount',
        'commission_amount',
        'total_amount',
        'status',
        'description',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    /**
     * Get the sender wallet for this transaction.
     */
    public function senderWallet(): BelongsTo
    {
        return $this->belongsTo(UserWallet::class, 'sender_wallet_id');
    }

    /**
     * Get the receiver wallet for this transaction.
     */
    public function receiverWallet(): BelongsTo
    {
        return $this->belongsTo(UserWallet::class, 'receiver_wallet_id');
    }

    /**
     * Get the sender user through the sender wallet.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_wallet_id', 'id')
            ->join('wallets', 'wallets.user_id', '=', 'users.id')
            ->where('wallets.id', $this->sender_wallet_id);
    }

    /**
     * Get the receiver user through the receiver wallet.
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_wallet_id', 'id')
            ->join('wallets', 'wallets.user_id', '=', 'users.id')
            ->where('wallets.id', $this->receiver_wallet_id);
    }

    /**
     * Get the escrow associated with the transaction.
     */
    public function escrow(): HasOne
    {
        return $this->hasOne(Escrow::class);
    }
}
