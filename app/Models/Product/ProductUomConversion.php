<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class ProductUomConversion extends Model
{
    protected $fillable = ['product_id', 'from_uom_id', 'to_uom_id', 'conversion_factor','where_factor','base_conversion_factor'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function fromUom()
    {
        return $this->belongsTo(Uom::class, 'from_uom_id');
    }

    public function toUom()
    {
        return $this->belongsTo(Uom::class, 'to_uom_id');
    }
}
