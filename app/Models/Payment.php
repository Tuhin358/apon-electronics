<?php

namespace App\Models;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use App\Models\Sale\Sale;
use App\Models\Supplier\SupplierBank;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'payable_type',
        'payable_id',
        'branch_id',
        'payment_type',
        'payment_date',
        'amount',
        'payment_account_id',
        'reference_no',
        'trx_id',
        'narration',
        'transaction_id',
        'sale_id',
        'supplier_bank_id',
        'previous_due',
        'current_due',
    ];

    public function payable()
    {
        return $this->morphTo();
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function supplierBank()
    {
        return $this->belongsTo(SupplierBank::class);
    }
}
