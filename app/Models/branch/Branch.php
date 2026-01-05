<?php

namespace App\Models\branch;

use App\Models\Product\BranchProduct;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    //

     use SoftDeletes;

    protected $fillable = [
        'name', 'code', 'phone', 'address', 'is_primary'
    ];

 protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function branchProducts()
    {
        return $this->hasMany(BranchProduct::class);
    }
}
