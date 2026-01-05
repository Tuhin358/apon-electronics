<?php

namespace App\Models\Settings;

use Illuminate\Database\Eloquent\Model;

class GeneralSetting extends Model
{
    protected $fillable = ['logo', 'logo_dark', 'logo_sm', 'email', 'phone', 'address'];
}
