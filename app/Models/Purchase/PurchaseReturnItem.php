<?php

namespace App\Models\Purchase;

use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturnItem extends Model
{
    //

     protected $table = 'purchase_return_items';
    protected $guarded = ['id'];

    // সম্পর্ক: মূল Purchase Return-এর সাথে
    public function purchaseReturn()
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    // সম্পর্ক: প্রোডাক্টের সাথে
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

}
