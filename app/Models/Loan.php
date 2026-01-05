<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\accounts\Account;      // Import your existing Account model
use App\Models\accounts\Transaction; // Import your existing Transaction model

class Loan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'person_id',
        'loan_type', // 'given' or 'taken'
        'loan_amount',
        'paid_amount', // Principal paid/received so far
        'interest_rate',
        'total_interest_amount', // Planned/Accrued interest
        'interest_paid',         // Interest paid/received so far
        'loan_date',
        'due_date',
        'purpose',
        'status', // 'ongoing', 'completed', 'defaulted'
        'principal_account_id', // Account 2002 or 2001/2003
        'interest_account_id',  // Account 4004 or 7007
    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'total_interest_amount' => 'decimal:2',
        'interest_paid' => 'decimal:2',
        'loan_date' => 'date',
        'due_date' => 'date',
    ];

    // Relationships

    /**
     * The person (borrower or lender) associated with the loan.
     */
    public function person()
    {
        return $this->belongsTo(People::class, 'person_id');
    }

    /**
     * The GL account for the principal amount (Asset or Liability).
     */
    public function principalAccount()
    {
        return $this->belongsTo(Account::class, 'principal_account_id');
    }

    /**
     * The GL account for the interest (Income or Expense).
     */
    public function interestAccount()
    {
        return $this->belongsTo(Account::class, 'interest_account_id');
    }

    /**
     * All repayment transactions made against this loan.
     */
    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class);
    }

    /**
     * Polymorphic relationship to link the initial GL Transaction (Optional - depends on your Transaction table design)
     */
    public function transaction()
    {
        return $this->morphMany(Transaction::class, 'reference');
    }
}
