<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\Sale\SaleItem; // Assuming your sales line item model
use App\Models\Product\Product; // Your Product model
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TopProductReportController extends Controller
{
    public function index(Request $request)
    {
        // --- 1. Filter Setup ---
        $range = $request->input('range', 'month'); // Default to This Month
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');
        $limit = $request->input('limit', 10); // Default to Top 10

        // Determine Start and End Dates based on the preset range
        if (!$start_date || !$end_date || $range !== 'custom') {
            [$start_date, $end_date] = $this->getDateRange($range);
        } else {
            // Use custom dates, ensure they are valid Carbon objects for the query
            $start_date = Carbon::parse($start_date)->startOfDay();
            $end_date = Carbon::parse($end_date)->endOfDay();
        }

        // --- 2. Query for Top Products ---
        $top_products = SaleItem::query()
            // Join with 'sales' table to filter by date (assuming SaleItem has sale_id)
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')

            // Filter by the calculated date range
            ->whereBetween('sales.sale_date', [$start_date, $end_date])

            // Group by Product ID
            ->groupBy('sale_items.product_id')

            // Select the product ID and calculate total sold quantity
            ->select('sale_items.product_id', DB::raw('SUM(sale_items.quantity) as total_sold'))

            // Rank by total sold quantity (descending)
            ->orderByDesc('total_sold')

            // Apply the limit
            ->take($limit)
            ->get();

        // --- 3. Hydrate Data (Attach Product Details) ---
        $product_ids = $top_products->pluck('product_id')->toArray();
        $products = Product::whereIn('id', $product_ids)->get()->keyBy('id');

        $report_data = $top_products->map(function ($item, $index) use ($products) {
            $product = $products->get($item->product_id);

            // Assuming Product model has a baseUom relationship/attribute
            $uom = $product->baseUom->name ?? 'Pcs';

            return [
                'rank' => $index + 1,
                'product_name' => $product->name ?? 'N/A',
                'product_id' => $product->id ?? 'N/A',
                'total_sold_quantity' => number_format($item->total_sold, 2),
                'total_sold_alt' => $item->product->toAlternativeUnit($item->total_sold),
                'base_uom' => $uom,
            ];
        });

        // --- 4. Return to View ---
        return view('backend.pages.reports.top_product_report', compact(
            'report_data',
            'start_date',
            'end_date',
            'range',
            'limit'
        ));
    }

    /**
     * Helper to determine the date range based on preset selection.
     */
    private function getDateRange(string $range): array
    {
        $start = null;
        $end = Carbon::now()->endOfDay();

        switch ($range) {
            case 'today':
                $start = Carbon::now()->startOfDay();
                break;
            case 'week':
                $start = Carbon::now()->startOfWeek();
                break;
            case 'month':
                $start = Carbon::now()->startOfMonth();
                break;
            case 'year':
                $start = Carbon::now()->startOfYear();
                break;
            default: // Default to 'month' if range is unknown
                $start = Carbon::now()->startOfMonth();
                break;
        }

        return [$start->toDateString(), $end->toDateString()];
    }
}
