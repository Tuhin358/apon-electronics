<?php

namespace App\Models\Supplier;

use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class SupplierPayment extends Model
{
    //

     protected $fillable = [
        'supplier_id', 'branch_id', 'supplier_bank_id', 'reference_no', 'trx_id',
        'payment_date', 'amount', 'payment_account_id', 'narration', 'transaction_id'
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplierBank(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Supplier\SupplierBank::class, 'supplier_bank_id');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
