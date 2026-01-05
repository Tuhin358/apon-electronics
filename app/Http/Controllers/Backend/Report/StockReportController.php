<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product\Product; // Corrected Namespace
use App\Models\Product\Category; // Assuming Category model exists
use App\Models\Product\Brand; // Assuming Brand model exists
use App\Models\Stock\StockLog; // The key model for this report

class StockReportController extends Controller
{
    /**
     * সকল প্রোডাক্টের জন্য মুভমেন্ট ডেটা গণনা করা
     */
    private function getStockMovementData($productIds)
    {
        // StockLog থেকে সমস্ত প্রয়োজনীয় ডেটা এক ক্যোয়ারিতে আনা
        $logs = StockLog::whereIn('product_id', $productIds)
            ->select('product_id', 'transaction_type',
                DB::raw('SUM(stock_in) as total_in'),
                DB::raw('SUM(stock_out) as total_out')
            )
            ->groupBy('product_id', 'transaction_type')
            ->get();

        $movements = [];

        // ডেটা প্রক্রিয়াকরণ ও নির্দিষ্ট হেডগুলোতে বিন্যাস করা
        foreach ($productIds as $id) {
            $movements[$id] = [
                'opening_stock' => 0.0,
                'purchased' => 0.0,
                'sale' => 0.0,
                'purchase_returned' => 0.0,
                'sale_returned' => 0.0,
                'damaged' => 0.0,
                'adjustment_in' => 0.0,
                'adjustment_out' => 0.0,
            ];
        }

        foreach ($logs as $log) {
            $type = $log->transaction_type;
            $productId = $log->product_id;

            // Inflow Logics
            if ($type == 'OpeningStock') {
                $movements[$productId]['opening_stock'] += $log->total_in;
            }
           elseif ($type == 'purchase') {
                $movements[$productId]['purchased'] += $log->total_in;
            }

            elseif ($type == 'Sale Return') {
                $movements[$productId]['sale_returned'] += $log->total_in;
            } elseif ($type == 'adjustment' && $log->total_in > 0) {
                $movements[$productId]['adjustment_in'] += $log->total_in;
            }

            // Outflow Logics
            if ($type == 'sale') {
                $movements[$productId]['sale'] += $log->total_out;
            } elseif ($type == 'Purchase Return') {
                $movements[$productId]['purchase_returned'] += $log->total_out;
            } elseif ($type == 'Product Damage') {
                $movements[$productId]['damaged'] += $log->total_out;
            } elseif ($type == 'StockAdjustment' && $log->total_out > 0) {
                $movements[$productId]['adjustment_out'] += $log->total_out;
            }
        }

        return $movements;
    }


    public function index(Request $request, $report_type = 'all')
    {
        // --- ১. ফিল্টার লজিক ---
        $product_id = $request->input('product_id');
        $brand_id = $request->input('brand_id');
        $category_id = $request->input('category_id');
        $search_term = $request->input('search');

        $productsQuery = Product::query()
            ->with(['category', 'brand', 'baseUom', 'intermediateUom', 'uomConversion']); // UOM ও Conversion রিলেশন

        if ($product_id) {
            $productsQuery->where('id', $product_id);
        }
        if ($brand_id) {
            $productsQuery->where('brand_id', $brand_id);
        }
        if ($category_id) {
            $productsQuery->where('category_id', $category_id);
        }
        if ($search_term) {
            $productsQuery->where(function($q) use ($search_term) {
                $q->where('name', 'like', '%'.$search_term.'%')
                  ->orWhere('product_code', 'like', '%'.$search_term.'%');
            });
        }

        $products = $productsQuery->get();
        $productIds = $products->pluck('id');

        // --- ২. ইনভেন্টরি মুভমেন্ট আনা ---
        $movements = $this->getStockMovementData($productIds);

        $report_data = [];

        // --- ৩. চূড়ান্ত রিপোর্ট ডেটা তৈরি ও ব্যালেন্স ক্যালকুলেশন ---
        foreach ($products as $product) {
            $movement = $movements[$product->id] ?? [];




            // Inflows (Base UOM)
            $opening_stock = $movement['opening_stock'] ?? 0;
            $purchased = $movement['purchased'] ?? 0;
            $sale_returned = $movement['sale_returned'] ?? 0;
            $adjustment_in = $movement['adjustment_in'] ?? 0;
            $total_inflow = $purchased + $sale_returned + $adjustment_in + $opening_stock;

            // Outflows (Base UOM)
            $sale = $movement['sale'] ?? 0;
            $purchase_returned = $movement['purchase_returned'] ?? 0;
            $damaged = $movement['damaged'] ?? 0;
            $adjustment_out = $movement['adjustment_out'] ?? 0;
            $total_outflow = $sale + $purchase_returned + $damaged + $adjustment_out;

            // Available Stock (Base UOM)
            $available_stock_base = $total_inflow - $total_outflow;

            // Available Stock (Alt UOM) - Product Model-এর ফাংশন ব্যবহার
            $available_stock_alt_text = $product->toAlternativeUnit($available_stock_base);

            // Price & Value Calculation (Assuming 'unit_cost' and 'unit_price' exist on product)
            $purchase_value = $available_stock_base * $product->unit_cost;
            $sell_value = $available_stock_base * $product->unit_price;

            // ইন-স্টক এবং আউট-অফ-স্টক ফিল্টারিং
            if ($report_type == 'in_stock' && $available_stock_base <= 0) continue;
            if ($report_type == 'out_of_stock' && $available_stock_base > 0) continue;

            $report_data[] = [
                'id' => $product->id,
                'image' => $product->image,
                'product_name' => $product->name . ' (' . $product->product_code . ')',
                'category' => $product->category->name ?? 'N/A',
                'base_uom_name' => $product->baseUom->name ?? 'pcs',

                // Price
                'unit_price' => $product->unit_price,

                // Movement (In Base UOM)
                'opening_stock' => $opening_stock,
                'purchased' => $purchased,
                'purchase_returned' => $purchase_returned,
                'sale' => $sale,
                'damaged' => $damaged,
                'returned' => $sale_returned, // Sale Returned কে 'Returned' কলামে দেখাচ্ছি
                'adjustment' => $adjustment_in - $adjustment_out,

                // Final Stock & Value
                'available_stock_base' => $available_stock_base,
                'available_stock_alt_text' => $available_stock_alt_text,
                'sell_value' => $sell_value,
                'purchase_value' => $purchase_value,
            ];
        }

        // --- ৪. ভিউতে পাঠানো ---
        return view('backend.pages.reports.stock_report_unified', [
            'report_data' => $report_data,
            'report_type' => $report_type,
            'filters' => [
                'categories' => Category::select('id', 'name')->get(),
                'brands' => Brand::select('id', 'name')->get(),
                'products' => Product::select('id', 'name', 'product_code')->get()
            ],
            // ... current filter values to keep state
            'current_product_id' => $product_id,
            'current_brand_id' => $brand_id,
            'current_category_id' => $category_id,
            'current_search' => $search_term,
        ]);
    }
}
