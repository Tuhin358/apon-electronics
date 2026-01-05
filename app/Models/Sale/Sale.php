<?php

namespace App\Models\Sale;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    //


      protected $fillable = [
        'branch_id', 'customer_id', 'reference_no', 'sale_date', 'previous_due',
        'subtotal', 'total_discount', 'vat_amount', 'grand_total', 'total_payable',
        'total_paid', 'current_due', 'payment_account_id', 'narration', 'document',
        'transaction_id', 'total_profit'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }


    public function paymentAccount(){
        return $this->belongsTo(Account::class,"payment_account_id");
    }
}
