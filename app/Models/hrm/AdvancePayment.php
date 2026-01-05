<?php

namespace App\Models\hrm;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\hrm\Employee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AdvancePayment extends Model
{
    use \App\HasTransactions;

    protected $table = 'advance_payments';

    protected $fillable = [
        'employee_id',
        'branch_id',
        'amount',
        'payment_date',
        'payment_month',
        'payment_account_id',
        'narration',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date:Y-m-d',
        'payment_month' => 'date:Y-m-d',
    ];

    // Relationships
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function branch()
    {
        return $this->belongsTo(\App\Models\branch\Branch::class);
    }

    /**
     * Create accounting entries for the advance payment (Dr: 6001, Cr: Payment Account)
     */
    public function createTransaction()
    {
        $employeeName = $this->employee->name;
        $narration = $this->narration ?? "Advance Payment to {$employeeName} on {$this->payment_date->format('Y-m-d')} for {$this->payment_month->format('F Y')}";

        // Create master transaction in transactions table
        $transaction = Transaction::create([
            'reference_no' => 'ADVANCE-' . $this->id . '-' . now()->timestamp . '-' . Str::random(6),
            'transactable_id' => $this->id,
            'transactable_type' => self::class,
            'reference_type' => 'Advance Payment',
            'reference_id' => $this->id,
            'transaction_date' => $this->payment_date,
            'transaction_type' => 'Advance Payment',
            'gross_amount' => $this->amount,
            'net_amount' => $this->amount,
            'narration' => $narration,
            'status' => 'completed',
            'branch_id' => $this->branch_id,
        ]);

        // Dr: 6001 Employee Receivable (amount)
        $this->createJournalEntry('6001', $this->amount, 0, $narration, $this->payment_date, $transaction);

        // Cr: Payment Account (e.g., 1001 Bank)
        $paymentAccount = Account::findOrFail($this->payment_account_id);
        $this->createJournalEntry($paymentAccount->account_code, 0, $this->amount, $narration, $this->payment_date, $transaction);

        return $transaction;
    }

    /**
     * Create a journal entry in the journal_entries table
     */
    protected function createJournalEntry(string $accountCode, float $debit, float $credit, string $narration, $date = null, Transaction $transaction = null)
    {
        $account = Account::where('account_code', $accountCode)->firstOrFail();
        $transactionDate = $date instanceof Carbon ? $date->toDateString() : ($date ?? now()->toDateString());

        // Create journal entry
        $journalEntry = $account->journalEntries()->create([
            'transaction_id' => $transaction->id,
            'account_id' => $account->id,
            'debit' => abs($debit),
            'credit' => abs($credit),
            'entry_date' => $transactionDate,
            'entry_narration' => $narration,
            'branch_id' => $this->branch_id,
            'reference_type' => 'Advance Payment',
            'reference_id' => $this->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update account balances
        $account->increment('total_debit', $debit);
        $account->increment('total_credit', $credit);

        return $journalEntry;
    }
}
