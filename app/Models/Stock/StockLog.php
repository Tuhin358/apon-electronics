<?php

namespace App\Models\Stock;

use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use App\Models\Product\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class StockLog extends Model
{
    //

    protected $fillable = [
        'branch_id', 'product_id', 'stock_in', 'stock_out', 'transaction_date', 'transaction_type',
        'stocktable', 'reference_id', 'narration', 'transaction_id'
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
