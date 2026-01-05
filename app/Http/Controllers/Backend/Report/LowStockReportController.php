<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\Product\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LowStockReportController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->integer('per_page', 20);

        // Optimized Query
        $low_stock_products = Product::query()
            ->select([
                'products.id',
                'products.name',
                'products.product_code',
                'products.alert_qty',
                DB::raw('SUM(branch_products.stock) as total_stock')
            ])
            ->join('branch_products', 'products.id', '=', 'branch_products.product_id')
            ->groupBy('products.id', 'products.name', 'products.product_code', 'products.alert_qty')
            ->havingRaw('total_stock <= products.alert_qty')
            ->orderBy('total_stock', 'asc') // Stock kom gulo agey dekhano logic-wise bhalo
            ->paginate($perPage)
            ->through(function ($product) {
                // Through method use korle pagination object er bhetorei data transform hoye jay
                return [
                    'id'           => $product->id,
                    'name'         => $product->name,
                    'product_code' => $product->product_code,
                    'total_stock'  => round($product->total_stock, 2),
                    'alert_qty'    => round($product->alert_qty, 2),
                    'difference'   => round($product->alert_qty - $product->total_stock, 2),
                ];
            });

        return view('backend.pages.reports.low_stock_report', [
            'report_data' => $low_stock_products // Ekhon direct paginate object pass kora jabe
        ]);
    }
}