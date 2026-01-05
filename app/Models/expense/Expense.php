<?php

namespace App\Models\expense;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    //
      protected $fillable = [
        'expense_head_id',
        'branch_id',
        'payment_account_id', // 🚀 ADDED
        'amount',
        'date', // ADDED
        'note', // ADDED
    ];

    public function expenseHead()
    {
        return $this->belongsTo(ExpenseHead::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // 🚀 NEW: Relationship to the payment account (Cash/Bank)
    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function transaction()
    {
           return $this->morphOne(Transaction::class, 'transactable');
    }


}
