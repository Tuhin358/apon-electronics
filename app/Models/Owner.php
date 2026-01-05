<?php

namespace App\Models;

use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\accounts\Transaction;
use Illuminate\Support\Facades\Log;

class Owner extends Model
{
    use HasFactory;

    // Table Name is typically 'owners'

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'share_percentage',
        'is_active', // ভবিষ্যতে একাধিক মালিকের জন্য
    ];

    // Owner-এর সাথে সমস্ত লেনদেনের সম্পর্ক (Polymorphic)
    public function transactions()
    {
        return $this->morphMany(Transaction::class, 'transactable');
    }

     public function capitalBalance()
    {
        // নিশ্চিত করুন যে Owner Capital Account কোড '3001' বিদ্যমান।
        $ownerCapitalAccount = Account::where('account_code', '3001')->first();

        if (!$ownerCapitalAccount) {
            // যদি ক্যাপিটাল অ্যাকাউন্ট না পাওয়া যায়, তাহলে 0 রিটার্ন করুন বা একটি লগ করুন।
            Log::warning('Owner Capital Account (3001) not found for owner ' . $this->id);
            return 0;
        }

        // এই মালিক এবং মালিকের ক্যাপিটাল অ্যাকাউন্টের সাথে সম্পর্কিত সমস্ত জার্নাল এন্ট্রি আনুন।
        // মালিকের ক্যাপিটাল অ্যাকাউন্টে 'ক্রেডিট' মানে মূলধন জমা, 'ডেবিট' মানে মূলধন উত্তোলন।
        $capitalEntries = JournalEntry::where('account_id', $ownerCapitalAccount->id)
            ->where('reference_type', Owner::class) // নিশ্চিত করুন যে এন্ট্রিটি এই মালিকের জন্য
            ->where('reference_id', $this->id)
            ->get();

        $balance = 0;
        foreach ($capitalEntries as $entry) {
            $balance += $entry->credit; // ক্রেডিট মানে মূলধন বাড়ছে
            $balance -= $entry->debit;  // ডেবিট মানে মূলধন কমছে
        }

        return $balance;
    }
}
