<?php


// app/Models/Sale/DirectSaleReturnItem.php

namespace App\Models\Sale;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectSaleReturnItem extends Model
{
    protected $table = 'direct_sale_return_items';

    protected $fillable = [
        'direct_sale_return_id', 'product_id', 'quantity', 'unit_price', 'discount', 'sub_total'
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'sub_total' => 'decimal:2',
    ];

    public function directSaleReturn(): BelongsTo { return $this->belongsTo(DirectSaleReturn::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
