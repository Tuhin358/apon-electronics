<?php

namespace App\Models\accounts;

use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    //
      protected $fillable = [
        'reference_no',
        'transactable_id',
        'transactable_type',
        'reference_type',
        'reference_id',
        'transaction_date',
        'transaction_type',
        'gross_amount',
        'net_amount',
        'narration',
        'status',
        'branch_id',
    ];

    // Branch relation
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // Polymorphic relation (Customer, Supplier, Employee etc.)
    public function transactable()
    {
        return $this->morphTo();
    }

    // Journal Entries relation
    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }
}
