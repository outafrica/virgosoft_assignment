<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Traits\TransactionTrait;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessTransactionJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels, TransactionTrait;

    public $tries = 3;
    public $timeout = 30;
    public $backoff = [5, 10, 20]; // Retry after 5s, 10s, 20s

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Transaction $transaction
    ) {
        // Set queue priority based on transaction amount
        $this->onQueue($this->transaction->amount > 1000 ? 'high' : 'default');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info('Processing transaction', ['transaction_id' => $this->transaction->id]);

            // Only process pending transactions
            if ($this->transaction->status !== 'pending') {
                Log::warning('Transaction not in pending status', [
                    'transaction_id' => $this->transaction->id,
                    'status' => $this->transaction->status
                ]);
                return;
            }

            // Reload transaction to get latest state
            $this->transaction->refresh();

            // Complete the transaction (release escrow and transfer funds)
            $this->completeTransaction($this->transaction);

            Log::info('Transaction completed successfully', [
                'transaction_id' => $this->transaction->id
            ]);

        } catch (\Exception $e) {
            Log::error('Transaction processing failed', [
                'transaction_id' => $this->transaction->id,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts()
            ]);

            // If all retries exhausted, mark transaction as failed
            if ($this->attempts() >= $this->tries) {
                $this->transaction->update(['status' => 'failed']);
                Log::error('Transaction marked as failed after retries', [
                    'transaction_id' => $this->transaction->id
                ]);
            }

            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Transaction job failed permanently', [
            'transaction_id' => $this->transaction->id,
            'error' => $exception->getMessage()
        ]);

        // Mark transaction as failed
        $this->transaction->update(['status' => 'failed']);
    }
}
