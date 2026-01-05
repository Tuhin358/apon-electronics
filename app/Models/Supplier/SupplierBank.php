<?php

namespace App\Models\Supplier;

use Illuminate\Database\Eloquent\Model;

class SupplierBank extends Model
{
    protected $fillable = [
        'supplier_id',
        'bank_name',
        'branch',
        'account_number',
        'routing_number',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

}
