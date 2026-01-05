<?php

namespace App\Models\expense;

use App\Models\accounts\Account;
use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseHead extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'branch_id',
        'account_id', // 🚀 ADDED: Linked Expense Account ID
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // 🚀 NEW: Relationship to the linked Expense Account
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
