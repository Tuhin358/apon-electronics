<?php

namespace App\Models\accounts;

use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    //

     protected $fillable = [
        'branch_id',
        'account_code',
        'account_number',
        'name',
        'total_debit',
        'total_credit',
        'is_fixed',
        'type',
        'usage_type',
    ];

    // Relationships
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }

    // Helpers
    public function balance()
    {

    $debits = $this->journalEntries()->sum('debit');
    $credits = $this->journalEntries()->sum('credit');

    switch ($this->type) {
        case 'asset':
        case 'expense':
        case 'contra_liability':
        case 'contra_equity':
        case 'contra_income':
            // Normal balance = Debit side
            return $debits - $credits;

        case 'liability':
        case 'equity':
        case 'income':
        case 'contra_asset':
        case 'contra_expense':
            // Normal balance = Credit side
            return $credits - $debits;

        default:
            return $debits - $credits; // default fallback
    }
    }
}
