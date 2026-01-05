<?php

namespace App\Models;

use App\Models\accounts\Transaction;
use Illuminate\Database\Eloquent\Model;

class OpeningBalance extends Model
{
    //

    protected $fillable = ['entity_type', 'entity_id', 'type', 'amount', 'balance_date', 'transaction_id'];

    public function entity()
    {
        return $this->morphTo();
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
