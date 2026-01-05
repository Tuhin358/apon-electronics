<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class People extends Model
{
    //

    use SoftDeletes;

     protected $fillable = [
        'name',
        'father_name',
        'phone',
        'nid_number',
        'address',
        'is_active',
    ];
}
