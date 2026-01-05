<?php

namespace App\Models;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use App\Models\Sale\Sale;
use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    //

     protected $fillable = [
        'customer_id', 'branch_id', 'sale_id', 'payment_date', 'amount',
        'payment_account_id', 'reference_no', 'narration', 'document', 'transaction_id'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }


       public function paymentAccount(){
        return $this->belongsTo(Account::class,"payment_account_id");
    }
}
