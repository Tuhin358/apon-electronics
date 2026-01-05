<?php
// app/Models/Purchase/PurchaseReturn.php

namespace App\Models\Purchase;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Supplier\Supplier;
use App\Models\branch\Branch;
use App\Models\Purchase\Purchase; // The parent Purchase model
use App\Models\accounts\Transaction;
use App\Models\accounts\Account;

class PurchaseReturn extends Model
{
    use HasFactory;

     protected $table = 'purchase_returns';
    protected $guarded = ['id'];

    // সম্পর্ক: সাপ্লায়ারের সাথে
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // সম্পর্ক: ব্রাঞ্চের সাথে
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    // সম্পর্ক: অরিজিনাল পারচেজের সাথে
    public function originalPurchase()
    {
        return $this->belongsTo(Purchase::class, 'original_purchase_id');
    }

    // সম্পর্ক: রিটার্ন আইটেমগুলির সাথে
    public function returnItems()
    {
        return $this->hasMany(PurchaseReturnItem::class);
    }

    // সম্পর্ক: মাস্টার ট্রানজাকশনের সাথে
    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    // সম্পর্ক: রিফান্ড যে অ্যাকাউন্টে জমা হয়েছে তার সাথে
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
