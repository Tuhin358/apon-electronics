<?php

namespace App\Models\hrm;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    //
     protected $table = 'departments';

    protected $fillable = [
        'name',
        'description',
    ];
}
