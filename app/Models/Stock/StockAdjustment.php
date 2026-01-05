<?php

namespace App\Models\Stock;

use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    protected $fillable = ['branch_id', 'reference_no', 'adjustment_date', 'narration', 'transaction_id'];

    public function items()
    {
        return $this->hasMany(\App\Models\Stock\StockAdjustmentItem::class);
    }

    public function transaction()
    {
        return $this->belongsTo(\App\Models\accounts\Transaction::class);
    }


    public function branch(){
        return $this->belongsTo(Branch::class);
    }
}
