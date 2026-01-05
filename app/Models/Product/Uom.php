<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class Uom extends Model
{
    //

     protected $fillable = ['name', 'short_code', 'uom_type_id', 'parent_id', 'conversion_factor', 'status'];

    public function uomType()
    {
        return $this->belongsTo(UomType::class, 'uom_type_id');
    }

    public function parent()
    {
        return $this->belongsTo(Uom::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Uom::class, 'parent_id');
    }
}
