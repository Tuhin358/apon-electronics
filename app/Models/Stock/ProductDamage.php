<?php

namespace App\Models\Stock;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductDamage extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $table = 'product_damages';
    protected $dates = ['damage_date'];

    /**
     * Get the product associated with the damage.
     */
    public function product()
    {
        return $this->belongsTo(\App\Models\Product\Product::class, 'product_id');
    }

    /**
     * Get the branch where the damage occurred.
     */
    public function branch()
    {
        return $this->belongsTo(\App\Models\branch\Branch::class, 'branch_id');
    }

    /**
     * Get the master transaction associated with the damage.
     */
    public function transaction()
    {
        return $this->belongsTo(\App\Models\accounts\Transaction::class, 'transaction_id');
    }
}
