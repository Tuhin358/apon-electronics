<?php

namespace App\Models\Supplier;

use App\Models\product\Product;
use Illuminate\Database\Eloquent\Model;

class SupplierHasProduct extends Model
{
    //

    protected $table = 'supplier_has_products';
    protected $fillable = [
        'supplier_id',
        'product_id',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
