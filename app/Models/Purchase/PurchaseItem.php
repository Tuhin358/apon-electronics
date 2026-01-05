<?php

namespace App\Models\Purchase;

use App\Models\branch\Branch;
use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    //

    protected $fillable = [
        'purchase_id', 'branch_id', 'product_id', 'quantity', 'unit_cost', 'total_cost'
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

       public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

     public function product()
    {
        return $this->belongsTo(Product::class)->with([
            'baseUom',
            'intermediateUom',
            'uomConversion'
        ]);
    }
}
