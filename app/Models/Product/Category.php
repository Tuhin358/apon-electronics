<?php

namespace App\Models\Product;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    //

    protected $fillable = ['name', 'is_parent', 'order'];

    // Parent category relationship
    public function parent()
    {
        return $this->belongsTo(Category::class, 'is_parent');
    }

    // Subcategories relationship
    public function subcategories()
    {
        return $this->hasMany(Category::class, 'is_parent');
    }
}
