<?php

namespace App\Models\hrm;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;





class Payroll extends Model
{
    use \App\HasTransactions;

    protected $table = 'payrolls';

    protected $fillable = [
        'employee_id',
        'branch_id',
        'payroll_month',
        'gross_salary',
        'advance_adjustment',
        'final_net_pay',
        'paid_amount',
        'payment_status',
        'paid_at',
        'payment_account_id',
    ];

    protected $casts = [
        'gross_salary' => 'decimal:2',
        'advance_adjustment' => 'decimal:2',
        'final_net_pay' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'payroll_month' => 'date:Y-m-d',
        'paid_at' => 'datetime',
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

    /**
     * Get the remaining amount to be paid
     */
    public function getRemainingAmountAttribute()
    {
        return $this->final_net_pay - $this->paid_amount;
    }

    /**
     * Calculate total advance payments for the employee in the payroll month
     */
    public function getTotalAdvanceAttribute()
    {
        if (!Schema::hasTable('advance_payments')) {
            return $this->advance_adjustment;
        }

        return AdvancePayment::where('employee_id', $this->employee_id)
            ->where('payment_date', '>=', $this->payroll_month->startOfMonth())
            ->where('payment_date', '<=', $this->payroll_month->endOfMonth())
            ->sum('amount');
    }

    /**
     * Create DUE transaction (Dr: 7001, Cr: 6002, Dr: 6001 for advance if applicable)
     */
    public function createDueTransaction()
    {
        $employeeName = $this->employee->name;
        $month = $this->payroll_month->format('F Y');
        $narration = "Salary Expense for {$employeeName} - {$month}";

        // Create master transaction in transactions table
        $transaction = Transaction::create([
            'reference_no' => 'PAYROLL-' . $this->id . '-' . now()->timestamp . '-' . Str::random(6),
            'transactable_id' => $this->id,
            'transactable_type' => self::class,
            'reference_type' => 'Payroll',
            'reference_id' => $this->id,
            'transaction_date' => $this->created_at,
            'transaction_type' => 'Payroll Due',
            'gross_amount' => $this->gross_salary,
            'net_amount' => $this->final_net_pay,
            'narration' => $narration,
            'status' => 'completed',
            'branch_id' => $this->branch_id,
        ]);

        // Dr: 7001 Salary Expense (gross_salary)
        $this->createJournalEntry('7001', $this->gross_salary, 0, $narration, $this->created_at, $transaction);

        // Cr: 6002 Payroll Payable (final_net_pay)
        $this->createJournalEntry('6002', 0, $this->final_net_pay, $narration, $this->created_at, $transaction);

        // Dr: 6001 Employee Receivable (advance_adjustment) if applicable
        // if ($this->advance_adjustment > 0) {
        //     $advanceNarration = "Advance Adjustment for {$employeeName} - {$month}";
        //     $this->createJournalEntry('6001',0, $this->advance_adjustment, $advanceNarration, $this->created_at, $transaction);
        // }

        return $transaction;
    }

    /**
     * Create PAID transaction (Dr: 6002, Cr: Payment Account) for full or partial payment
     */
    public function createPaidTransaction(float $paymentAmount, $paymentDate, $paymentAccountId)
    {
        $employeeName = $this->employee->name;
        $month = $this->payroll_month->format('F Y');
        $paymentAccount = Account::findOrFail($paymentAccountId);
        $accountName = $paymentAccount->name ?? 'Bank Account';
        $narration = "Salary Payment to {$employeeName} - {$month} via {$accountName}";

        // Create master transaction in transactions table
        $transaction = Transaction::create([
            'reference_no' => 'PAYMENT-' . $this->id . '-' . now()->timestamp . '-' . Str::random(6),
            'transactable_id' => $this->id,
            'transactable_type' => self::class,
            'reference_type' => 'Payroll',
            'reference_id' => $this->id,
            'transaction_date' => $paymentDate,
            'transaction_type' => 'Payroll Payment',
            'gross_amount' => $paymentAmount,
            'net_amount' => $paymentAmount,
            'narration' => $narration,
            'status' => 'completed',
            'branch_id' => $this->branch_id,
        ]);

        // Dr: 6002 Payroll Payable (payment_amount)
        $this->createJournalEntry('6002', $paymentAmount, 0, $narration, $paymentDate, $transaction);

        // Cr: Payment Account (e.g., 1001 Bank)
        $this->createJournalEntry($paymentAccount->account_code, 0, $paymentAmount, $narration, $paymentDate, $transaction);




        // Update paid_amount and payment_status
        $this->paid_amount += $paymentAmount;
        $this->payment_status = $this->remaining_amount <= 0 ? 'Paid' : 'Partially Paid';
        $this->paid_at = $this->paid_at ?? $paymentDate;
        $this->payment_account_id = $this->payment_account_id ?? $paymentAccountId;
        $this->save();


        if($this->remaining_amount==0){
                    if ($this->advance_adjustment > 0) {
            $advanceNarration = "Advance Adjustment for {$employeeName} - {$month}";
            $this->createJournalEntry('6001',0, $this->advance_adjustment, $advanceNarration, $this->created_at, $transaction);
        }
        }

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
            'reference_type' => $transaction->reference_type ?? 'Payroll',
            'reference_id' => $transaction->reference_id ?? $this->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update account balances
        $account->increment('total_debit', $debit);
        $account->increment('total_credit', $credit);

        return $journalEntry;
    }
}
