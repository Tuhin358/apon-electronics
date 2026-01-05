<?php

namespace App;

use App\Models\accounts\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasTransactions
{
    /**
     * Define the polymorphic relationship to the Transaction model.
     */
    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, 'transactable');
    }

    /**
     * Create a single transaction entry (Debit or Credit) linked to the model.
     */
     public function createTransactionEntry(string $accountCode, float $debit, float $credit, string $narration, $date = null, Transaction $transaction = null): Transaction
    {
        $debit = abs($debit);
        $credit = abs($credit);
        $transactionDate = $date instanceof Carbon ? $date->toDateString() : ($date ?? now()->toDateString());

        return $this->transactions()->create([
            'account_code' => $accountCode,
            'transaction_date' => $transactionDate,
            'debit' => $debit,
            'credit' => $credit,
            'narration' => $narration,
            'transaction_id' => $transaction ? $transaction->id : null,
        ]);
    }
}

