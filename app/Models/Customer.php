<?php

namespace App\Models;

use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\Sale\Sale;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    //

    protected $fillable = ['name', 'email', 'phone', 'address', 'credit_limit'];
    protected $appends = ['due_amount'];

    public function openingBalance()
    {
        return $this->morphOne(OpeningBalance::class, 'entity');
    }



     public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function getDueAmountAttribute()
    {
        $accountsReceivable = Account::where('account_code', '1005')->first();
        if (!$accountsReceivable) {
            return 0;
        }

        $query = JournalEntry::where('account_id', $accountsReceivable->id)
            ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
            ->where('transactions.transactable_type', self::class)
            ->where('transactions.transactable_id', $this->id);

        $debit = $query->sum('journal_entries.debit');
        $credit = $query->sum('journal_entries.credit');

        return $debit - $credit; // Receivable = Debit (owed to us) - Credit (payments)
    }

    public function getTotalProfitAttribute()
    {
        return $this->sales->sum('total_profit');
    }


    public function phones(){
        return $this->hasMany(CustomerPhone::class,"customer_id");
    }

     public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }
}
