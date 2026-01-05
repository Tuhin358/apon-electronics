<?php

namespace App\Models;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use Illuminate\Database\Eloquent\Model;

class LoanRepayment extends Model
{
    //
       protected $fillable = [
        'loan_id',
        'transaction_id',
        'payment_date',
        'principal_paid',
        'interest_paid',
        'total_payment',
        'payment_account_id', // Cash/Bank Account ID (100x)
        'reference_no',
        'note',
    ];

    protected $casts = [
        'principal_paid' => 'decimal:2',
        'interest_paid' => 'decimal:2',
        'total_payment' => 'decimal:2',
        'payment_date' => 'date',
    ];

    // Relationships

    /**
     * The main Loan record this repayment belongs to.
     */
    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * The corresponding GL Transaction that recorded this payment.
     */
    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * The transactional account (Cash/Bank) used for this payment.
     */
    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }
}
