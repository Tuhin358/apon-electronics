<?php

namespace App\Models\Product;

use App\Models\Sale\SaleItem;
use App\Models\Supplier\Supplier;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'product_code',
        'name',
        'slug',
        'description',
        'image',
        'category_id',
        'brand_id',
        'grade_id',
        'size_id',
        'color_id',
        'base_uom_id',
        'intermediate_uom_id',
        'unit_cost',
        'unit_price',
        'type',
        'is_active',
        'support_negative_sale',
        'alert_qty'
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function grade()
    {
        return $this->belongsTo(Grade::class);
    }

    public function size()
    {
        return $this->belongsTo(Size::class);
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }

    public function baseUom()
    {
        return $this->belongsTo(Uom::class, 'base_uom_id');
    }

    public function intermediateUom()
    {
        return $this->belongsTo(Uom::class, 'intermediate_uom_id');
    }

    public function branchProducts()
    {
        return $this->hasMany(BranchProduct::class);
    }

    public function uomConversions()
    {
        return $this->hasMany(ProductUomConversion::class);
    }


    public function uomConversion()
    {
        // ধরে নেওয়া হচ্ছে uom_conversions টেবিল আছে যা প্রোডাক্টের কনভার্সন ডেটা রাখে।
        return $this->hasOne(ProductUomConversion::class);
    }


    public function toAlternativeUnit($baseQuantity)
    {
        if ($this->uomConversions->isEmpty()) {
            return number_format($baseQuantity, 2);
        }

        $conversion = $this->uomConversions->first();
        $fromUom = $conversion->fromUom ? $conversion->fromUom->name : 'crtn';
        $toUom = $conversion->toUom ? $conversion->toUom->name : 'pcs';
        $conversionFactor = $conversion->conversion_factor ?: 25; // Default to 25
        $whereFactor = $conversion->where_factor ?: 1;
        $baseConversionFactor = $conversion->base_conversion_factor ?: 1;


        $intermediateQuantity = ($baseQuantity * $whereFactor) / $baseConversionFactor;
        $fromUomCount = floor($intermediateQuantity / $conversionFactor); // Whole cartons
        $toUomCount = $intermediateQuantity - ($fromUomCount * $conversionFactor); // Precise remainder


        $result = [];

        if ($conversionFactor != 0) {
            if ($fromUomCount > 0) {
                $result[] = (int) $fromUomCount . " {$fromUom}";
            }

            // Only include pieces if non-zero
            if ($toUomCount > 0.0001) { // Avoid floating-point issues
                $formattedToUomCount = $toUomCount == floor($toUomCount)
                    ? (int) $toUomCount
                    : number_format($toUomCount, 2);
                $result[] = "{$formattedToUomCount} {$toUom}";
            }
        } else {
            $result[] = number_format($intermediateQuantity, 2) . " {$toUom}";
        }

        return count($result) > 0 ? implode(' ', $result) : number_format($intermediateQuantity, 2) . " {$toUom}";
    }


    /**
     * Convert a quantity from alternative unit to base unit (e.g., "2 Box 5 Pcs" or "2,5" to 35 SFT).
     *
     * @param  string  $input  Alternative unit quantity (e.g., "2 Box 5 Pcs" or "2,5")
     * @return float|null Quantity in base unit or null if no conversion exists or input is invalid
     */
        public function toBaseUnit($input)
    {
        if (! $this->intermediate_uom_id || $this->uomConversions->isEmpty()) {
            return 0;
        }

        $conversion = $this->uomConversions->first();
        if (! $conversion || $this->intermediate_uom_id != $conversion->to_uom_id) {
            return 0;
        }

        $conversionFactor = (float) $conversion->conversion_factor ?: 1; // e.g., 15 (1 Box = 15 Pcs)
        $whereFactor = (float) $conversion->where_factor ?: 1;           // e.g., 1 (from 1 Pcs)
        $baseConversionFactor = (float) $conversion->base_conversion_factor ?: 1; // e.g., 2 (from 2 SFT)

        $fromUomCount = 0;
        $toUomCount = 0;

        if (is_string($input) && strpos($input, ',')) {
            // Format: "2,5" (2 Box, 5 Pcs)
            [$fromUomCount, $toUomCount] = array_map('floatval', explode(',', $input));
        } else {
            // Format: "2 Box 5 Pcs" or "2 box 5 pcs"
            preg_match('/(\d+\.?\d*)\s*Box\s*(\d*\.?\d*)\s*Pcs/i', $input, $matches);
            $fromUomCount = isset($matches[1]) ? (float) $matches[1] : 0;
            $toUomCount = isset($matches[2]) ? (float) $matches[2] : 0;
        }

        // Calculate intermediate quantity (Pcs)
        $intermediateQuantity = ($fromUomCount * $conversionFactor) + $toUomCount;

        // Avoid divide by zero
        if ($whereFactor == 0) {
            $whereFactor = 1;
        }

        // Convert intermediate quantity (Pcs) to base unit
        $baseQuantity = ($intermediateQuantity * $baseConversionFactor) / $whereFactor;

        return round($baseQuantity, 4); // 4 decimal places
    }


    public function suppliers()
    {
        return $this->belongsToMany(Supplier::class, 'supplier_has_products', 'product_id', 'supplier_id');
    }

    public function stockForBranch($branchId)
{
    return $this->branchProducts()->where('branch_id', $branchId)->value('stock') ?? 0;
}



    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function getTotalProfitAttribute()
    {
        return $this->saleItems->sum('profit');
    }

    public function total_qty()
    {
        // Ensure branchProducts relation is loaded (avoid extra queries if already eager loaded)
        if ($this->relationLoaded('branchProducts')) {
            return $this->branchProducts->sum('stock');
        }

        // Otherwise fetch directly from DB
        return $this->branchProducts()->sum('stock');
    }

}
