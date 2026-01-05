<?php

namespace App\Models\Stock;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;

class StockAdjustmentItem extends Model
{
    protected $fillable = ['stock_adjustment_id', 'branch_id', 'product_id', 'quantity', 'unit_cost', 'adjustment_type', 'total_cost'];

    public function product(){
        return $this->belongsTo(Product::class);
    }
}
