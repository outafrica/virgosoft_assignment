<?php

namespace App\Observers;

use App\Events\TransferCompleted;
use App\Models\Transaction;
use App\Traits\TransactionTrait;

class TransactionObserver
{
    use TransactionTrait;

    /**
     * Handle the Transaction "created" event.
     */
    public function created(Transaction $transaction): void
    {
        $this->clearTransactionCaches();
    }

    /**
     * Handle the Transaction "updated" event.
     */
    public function updated(Transaction $transaction): void
    {
        // Clear transaction caches
        $this->clearTransactionCaches();

        // Check if status changed to successful
        if ($transaction->isDirty('status') && $transaction->status === 'successful') {
            // Load relationships if not already loaded
            $transaction->loadMissing(['senderWallet.user', 'receiverWallet.user']);
            
            // Broadcast transfer completed event
            broadcast(new TransferCompleted(
                $transaction->toArray(),
                $transaction->senderWallet->user->id,
                $transaction->receiverWallet->user->id
            ));
        }
    }

    /**
     * Handle the Transaction "deleted" event.
     */
    public function deleted(Transaction $transaction): void
    {
        $this->clearTransactionCaches();
    }
}
