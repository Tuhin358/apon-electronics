<?php

namespace App\Models\accounts;

use App\Models\branch\Branch;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    //
      protected $fillable = [
        'transaction_id',
        'account_id',
        'debit',
        'credit',
        'entry_date',
        'entry_narration',
        'branch_id',
        'reference_type',
        'reference_id',
    ];

    // Relations
    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // Polymorphic reference
    public function reference()
    {
        return $this->morphTo();
    }
}
