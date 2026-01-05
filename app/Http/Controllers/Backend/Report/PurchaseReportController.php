<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\Purchase\PurchaseItem;
use App\Models\Purchase\PurchaseReturnItem;
use App\Models\Supplier\Supplier;
use App\Models\Product\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PurchaseReportController extends Controller
{
    public function index(Request $request)
    {
        // Get filter inputs
        $start_date = $request->input('start_date', now()->startOfYear()->toDateString());
        $end_date = $request->input('end_date', now()->endOfYear()->toDateString());
        $supplier_id = $request->input('supplier_id');
        $product_id = $request->input('product_id');

        // 1. Base Query: Get Purchase Items
        $query = PurchaseItem::query()
            ->with(['purchase.supplier', 'product.baseUom', 'product.uomConversions.fromUom', 'product.uomConversions.toUom'])
            ->whereHas('purchase', function (Builder $q) use ($start_date, $end_date, $supplier_id) {
                // Filter by date range
                $q->whereBetween('purchase_date', [$start_date, $end_date]);

                // Filter by Supplier
                if ($supplier_id) {
                    $q->where('supplier_id', $supplier_id);
                }
            });

        // Filter by Product (if requested)
        if ($product_id) {
            $query->where('product_id', $product_id);
        }

        $purchase_items = $query
            ->orderBy('id', 'desc')
            ->get();

        // 2. Process Data and Calculate Return Quantity
        $report_data = $purchase_items->map(function ($item) {
            $purchase = $item->purchase;

            // Calculate total quantity returned for this product within this purchase/supplier context
            $returned_qty_base_unit = PurchaseReturnItem::where('product_id', $item->product_id)
                ->whereHas('purchaseReturn', function ($q) use ($purchase) {
                    // Check if the return belongs to the same supplier/purchase context
                    $q->where('supplier_id', $purchase->supplier_id);
                })
                ->sum('quantity');

            // Purchase Quantity in Alternative Unit
            $alt_purchase_qty = $item->product->toAlternativeUnit($item->quantity);

            // Returned Quantity in Alternative Unit
            $alt_returned_qty = $returned_qty_base_unit > 0
                ? $item->product->toAlternativeUnit($returned_qty_base_unit)
                : '0 ' . ($item->product->intermediateUom->name ?? $item->product->baseUom->name);


            return [
                'purchase_id' => $purchase->id,
                'reference_no' => $purchase->reference_no,
                'purchase_date' => $purchase->purchase_date,
                'supplier_name' => $purchase->supplier->name,
                'product_name' => $item->product->name,

                'unit_cost' => $item->unit_cost,
                'subtotal_cost' => $item->total_cost, // RENAME to subtotal_cost

                'purchase_qty_base' => $item->quantity,
                'purchase_uom_base' => $item->product->baseUom->name,
                'purchase_qty_alt' => $alt_purchase_qty ?? $item->quantity . ' ' . $item->product->baseUom->name,

                'returned_qty_base' => $returned_qty_base_unit,
                'returned_qty_alt' => $alt_returned_qty,

                'net_qty_base' => $item->quantity - $returned_qty_base_unit,
                // Net cost calculation removed as per request
            ];
        });

        // 3. Totals and Filters for View
        // Now calculating total_subtotal_cost
        $total_subtotal_cost = $report_data->sum('subtotal_cost');

        // Get all suppliers and products for dropdown filters
        $all_suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $all_products = Product::orderBy('name')->get(['id', 'name']);

        return view('backend.pages.reports.purchase_report', compact(
            'report_data',
            'total_subtotal_cost', // Pass the new total variable
            'all_suppliers',
            'all_products',
            'start_date',
            'end_date',
            'supplier_id',
            'product_id'
        ));
    }
}
