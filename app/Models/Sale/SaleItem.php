<?php

namespace App\Models\Sale;

use App\Models\branch\Branch;
use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    //
     protected $fillable = [
        'sale_id', 'branch_id', 'product_id', 'quantity', 'unit_price',
        'discount', 'sub_total', 'profit'
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
