<?php

namespace App\Models\Settings;

use Illuminate\Database\Eloquent\Model;

class InvoiceSetting extends Model
{
    //
    protected $fillable = [
        'logo',
        'name',
        'contact',
        'email',
        'address',
        'invoice_footer',
        'print_invoice_after_saving',
        'use_landscape',
    ];

    protected $casts = [
        'print_invoice_after_saving' => 'boolean',
        'use_landscape' => 'boolean',
    ];

}
