<?php

namespace App\Models\Supplier;

use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\OpeningBalance;
use App\Models\Payment;
use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'company_name',
        'website',
        'note',
        'balance_date',
        'balance_type',
        'opening_balance',
        'is_deleted'
    ];



        protected $appends = ['due_amount','due_amount_negetive'];

    public function banks()
    {
        return $this->hasMany(SupplierBank::class);
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'supplier_has_products', 'supplier_id', 'product_id');
    }


            public function purchases()
        {
            return $this->hasMany(\App\Models\Purchase\Purchase::class);
        }

       public function payments()
    {
        return $this->morphMany(Payment::class, 'payable');
    }


  public function getDueAmountAttribute()
{
    $accountsPayable = Account::where('account_code', '2009')->first();
    if (!$accountsPayable) {
        return 0;
    }

    $query = JournalEntry::where('account_id', $accountsPayable->id)
        ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
        ->where('transactions.transactable_type', self::class)
        ->where('transactions.transactable_id', $this->id);

    $debit = $query->sum('journal_entries.debit');
    $credit = $query->sum('journal_entries.credit');

    return $credit - $debit; // Due amount = Credit (liability) - Debit (payments)
}
public function openingBalance()
{
    return $this->morphOne(OpeningBalance::class, 'entity');
}



    public function getDueAmountNegetiveAttribute()
    {
        $dueAmount = $this->due_amount;
        return $dueAmount < 0 ? abs($dueAmount) : 0;
    }
}
