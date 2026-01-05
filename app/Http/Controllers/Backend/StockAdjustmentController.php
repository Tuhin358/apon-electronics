<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Product\Product;
use App\Models\Product\BranchProduct;
use App\Models\Stock\StockLog;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\branch\Branch;
use App\Models\Product\Brand;
use App\Models\Product\Category;
use App\Models\Product\Size;
use App\Models\Stock\StockAdjustment;
use App\Models\Stock\StockAdjustmentItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockAdjustmentController extends Controller
{
    public function index()
    {
        $adjustments = StockAdjustment::with('items')->get();
        return view('backend.pages.stock_adjustments.index', compact('adjustments'));
    }

    public function create()
    {
        $branches = Branch::all();

        $brands = Brand::all();
        $categories = Category::all();
        $sizes = Size::all();
        return view('backend.pages.stock_adjustments.create', compact('branches','brands','categories','sizes'));
    }

     public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'adjustment_date' => 'required|date',
            'reference_no' => 'nullable|unique:stock_adjustments,reference_no',
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:0',
            'unit_cost.*' => 'required|numeric|min:0', // Required for both stock_in and stock_out
            'adjustment_type.*' => 'required|in:stock_in,stock_out',
            'narration' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $total_amount = 0;
            $productAdjustments = []; // Track stock_in adjustments for weighted average

            // Calculate total amount for transaction
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $adjustment_type = $validated['adjustment_type'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;
                $total_amount += $total_cost;

                if ($adjustment_type === 'stock_in') {
                    if (!isset($productAdjustments[$product_id])) {
                        $productAdjustments[$product_id] = ['total_quantity' => 0, 'total_cost' => 0];
                    }
                    $productAdjustments[$product_id]['total_quantity'] += $quantity;
                    $productAdjustments[$product_id]['total_cost'] += $total_cost;
                }
            }

            // Create Transaction
            $transaction = Transaction::create([
                'reference_no' => $validated['reference_no'] ?? 'ADJ-' . now()->format('Ymd') . '-' . rand(100, 999),
                'transactable_type' => StockAdjustment::class,
                'transactable_id' => 0, // Will update after creating adjustment
                'reference_type' => 'StockAdjustment',
                'transaction_date' => $validated['adjustment_date'],
                'transaction_type' => 'adjustment',
                'gross_amount' => $total_amount,
                'net_amount' => $total_amount,
                'narration' => $validated['narration'],
                'status' => 'completed',
                'branch_id' => $validated['branch_id'],
            ]);

            // Create Stock Adjustment
            $adjustment = StockAdjustment::create([
                'branch_id' => $validated['branch_id'],
                'reference_no' => $transaction->reference_no,
                'adjustment_date' => $validated['adjustment_date'],
                'narration' => $validated['narration'],
                'transaction_id' => $transaction->id,
            ]);

            // Update transactable_id
            $transaction->update(['transactable_id' => $adjustment->id]);

            // Create Stock Adjustment Items and Stock Logs
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $adjustment_type = $validated['adjustment_type'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;

                $adjustmentItem = StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'unit_cost' => $unit_cost,
                    'adjustment_type' => $adjustment_type,
                    'total_cost' => $total_cost,
                ]);

                // Update branch_products stock
                $branchProduct = BranchProduct::firstOrCreate(
                    ['branch_id' => $validated['branch_id'], 'product_id' => $product_id],
                    ['stock' => 0]
                );

                if ($adjustment_type === 'stock_in') {
                    $branchProduct->increment('stock', $quantity);
                } else {
                    if ($branchProduct->stock < $quantity) {
                        throw new \Exception("Insufficient stock for product ID {$product_id} in branch ID {$validated['branch_id']}.");
                    }
                    $branchProduct->decrement('stock', $quantity);
                }

                // Create StockLog entry
                StockLog::create([
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'stock_in' => $adjustment_type === 'stock_in' ? $quantity : 0,
                    'stock_out' => $adjustment_type === 'stock_out' ? $quantity : 0,
                    'transaction_date' => $validated['adjustment_date'],
                    'transaction_type' => 'adjustment',
                    'stocktable' => 'stock_adjustments',
                    'reference_id' => $adjustment->id,
                    'transaction_id' => $transaction->id,
                    'narration' => "Stock adjusted via {$adjustment->reference_no}",
                ]);
            }

            // Journal Entries
            $inventoryAccount = Account::where('account_code', '9001')->first();
            $adjustmentAccount = Account::where('account_code', '7010')->first(); // Stock Adjustment account

            if (!$inventoryAccount || !$adjustmentAccount) {
                throw new \Exception("Required accounts (9001 or 7010) not found.");
            }

            // Calculate stock_in and stock_out amounts for journal entries
            $stockInAmount = 0;
            $stockOutAmount = 0;
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $adjustment_type = $validated['adjustment_type'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;
                if ($adjustment_type === 'stock_in') {
                    $stockInAmount += $total_cost;
                } else {
                    $stockOutAmount += $total_cost;
                }
            }

            if ($stockInAmount > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $inventoryAccount->id,
                    'debit' => $stockInAmount,
                    'credit' => 0,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $adjustmentAccount->id,
                    'debit' => 0,
                    'credit' => $stockInAmount,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
            }

            if ($stockOutAmount > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $adjustmentAccount->id,
                    'debit' => $stockOutAmount,
                    'credit' => 0,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $inventoryAccount->id,
                    'debit' => 0,
                    'credit' => $stockOutAmount,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
            }

            // Update weighted average unit_cost for stock_in adjustments
            foreach ($productAdjustments as $product_id => $data) {
                $totalAdjustmentQuantity = $data['total_quantity'];
                $totalAdjustmentCost = $data['total_cost'];
                $adjustmentUnitCost = $totalAdjustmentQuantity > 0 ? $totalAdjustmentCost / $totalAdjustmentQuantity : 0;

                $product = Product::find($product_id);
                $currentUnitCost = $product->unit_cost ?? $adjustmentUnitCost;
                $totalCurrentStock = BranchProduct::where('product_id', $product_id)->sum('stock');
                $newStock = $totalCurrentStock + $totalAdjustmentQuantity;

                $newUnitCost = $newStock > 0
                    ? (($totalCurrentStock * $currentUnitCost) + $totalAdjustmentCost) / $newStock
                    : $adjustmentUnitCost;

                $product->update([
                    'unit_cost' => round($newUnitCost, 4),
                ]);
            }

            DB::commit();
            return redirect()->route('backend.stock-adjustments.index')->with('success', 'Stock adjustment created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock Adjustment Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to create stock adjustment: ' . $e->getMessage()]);
        }
    }


     public function edit($id)
    {
        $adjustment = StockAdjustment::with('items.product.uomConversions.fromUom', 'items.product.intermediateUom')->findOrFail($id);
        $branches = Branch::all();

        $brands = Brand::all();
        $categories = Category::all();
        $sizes = Size::all();

        return view('backend.pages.stock_adjustments.edit', compact('adjustment', 'branches','brands','categories','sizes'));
    }

    public function show($id)
{
    $adjustment = StockAdjustment::with([
        'items.product.uomConversions.fromUom',
        'items.product.intermediateUom',
        'items.product.baseUom',
        'branch'
    ])->findOrFail($id);



    return view('backend.pages.stock_adjustments.show', compact('adjustment'));
}

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'adjustment_date' => 'required|date',
            'reference_no' => 'nullable|unique:stock_adjustments,reference_no,' . $id,
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:0',
            'unit_cost.*' => 'required|numeric|min:0', // Required for both stock_in and stock_out
            'adjustment_type.*' => 'required|in:stock_in,stock_out',
            'narration' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $adjustment = StockAdjustment::findOrFail($id);
            $transaction = Transaction::findOrFail($adjustment->transaction_id);

            // Reverse original stock and journal entries
            $oldItems = $adjustment->items;
            foreach ($oldItems as $item) {
                $branchProduct = BranchProduct::where('branch_id', $adjustment->branch_id)
                    ->where('product_id', $item->product_id)
                    ->firstOrFail();

                if ($item->adjustment_type === 'stock_in') {
                    if ($branchProduct->stock < $item->quantity) {
                        throw new \Exception("Insufficient stock to reverse stock-in for product ID {$item->product_id}.");
                    }
                    $branchProduct->decrement('stock', $item->quantity);
                } else {
                    $branchProduct->increment('stock', $item->quantity);
                }

                // Delete old stock logs
                StockLog::where('reference_id', $adjustment->id)
                    ->where('stocktable', 'stock_adjustments')
                    ->where('product_id', $item->product_id)
                    ->delete();
            }

            // Delete old journal entries
            JournalEntry::where('transaction_id', $transaction->id)->delete();

            // Delete old adjustment items
            $adjustment->items()->delete();

            // Calculate total amount for new transaction
            $total_amount = 0;
            $productAdjustments = []; // Track stock_in adjustments for weighted average
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $adjustment_type = $validated['adjustment_type'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;
                $total_amount += $total_cost;

                if ($adjustment_type === 'stock_in') {
                    if (!isset($productAdjustments[$product_id])) {
                        $productAdjustments[$product_id] = ['total_quantity' => 0, 'total_cost' => 0];
                    }
                    $productAdjustments[$product_id]['total_quantity'] += $quantity;
                    $productAdjustments[$product_id]['total_cost'] += $total_cost;
                }
            }

            // Update Transaction
            $transaction->update([
                'reference_no' => $validated['reference_no'] ?? $transaction->reference_no,
                'transaction_date' => $validated['adjustment_date'],
                'gross_amount' => $total_amount,
                'net_amount' => $total_amount,
                'narration' => $validated['narration'],
                'branch_id' => $validated['branch_id'],
            ]);

            // Update Stock Adjustment
            $adjustment->update([
                'branch_id' => $validated['branch_id'],
                'reference_no' => $transaction->reference_no,
                'adjustment_date' => $validated['adjustment_date'],
                'narration' => $validated['narration'],
            ]);

            // Create new Stock Adjustment Items and Stock Logs
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $adjustment_type = $validated['adjustment_type'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;

                $adjustmentItem = StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'unit_cost' => $unit_cost,
                    'adjustment_type' => $adjustment_type,
                    'total_cost' => $total_cost,
                ]);

                // Update branch_products stock
                $branchProduct = BranchProduct::firstOrCreate(
                    ['branch_id' => $validated['branch_id'], 'product_id' => $product_id],
                    ['stock' => 0]
                );

                if ($adjustment_type === 'stock_in') {
                    $branchProduct->increment('stock', $quantity);
                } else {
                    if ($branchProduct->stock < $quantity) {
                        throw new \Exception("Insufficient stock for product ID {$product_id} in branch ID {$validated['branch_id']}.");
                    }
                    $branchProduct->decrement('stock', $quantity);
                }

                // Create StockLog entry
                StockLog::create([
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'stock_in' => $adjustment_type === 'stock_in' ? $quantity : 0,
                    'stock_out' => $adjustment_type === 'stock_out' ? $quantity : 0,
                    'transaction_date' => $validated['adjustment_date'],
                    'transaction_type' => 'adjustment',
                    'stocktable' => 'stock_adjustments',
                    'reference_id' => $adjustment->id,
                    'transaction_id' => $transaction->id,
                    'narration' => "Stock adjusted via {$adjustment->reference_no}",
                ]);
            }

            // Create new Journal Entries
            $inventoryAccount = Account::where('account_code', '9001')->first();
            $adjustmentAccount = Account::where('account_code', '7010')->first();

            if (!$inventoryAccount || !$adjustmentAccount) {
                throw new \Exception("Required accounts (9001 or 7010) not found.");
            }

            $stockInAmount = 0;
            $stockOutAmount = 0;
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $adjustment_type = $validated['adjustment_type'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;
                if ($adjustment_type === 'stock_in') {
                    $stockInAmount += $total_cost;
                } else {
                    $stockOutAmount += $total_cost;
                }
            }

            if ($stockInAmount > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $inventoryAccount->id,
                    'debit' => $stockInAmount,
                    'credit' => 0,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $adjustmentAccount->id,
                    'debit' => 0,
                    'credit' => $stockInAmount,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
            }

            if ($stockOutAmount > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $adjustmentAccount->id,
                    'debit' => $stockOutAmount,
                    'credit' => 0,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $inventoryAccount->id,
                    'debit' => 0,
                    'credit' => $stockOutAmount,
                    'entry_date' => $validated['adjustment_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'StockAdjustment',
                    'reference_id' => $adjustment->id,
                ]);
            }

            // Update weighted average unit_cost for stock_in adjustments
            foreach ($productAdjustments as $product_id => $data) {
                $totalAdjustmentQuantity = $data['total_quantity'];
                $totalAdjustmentCost = $data['total_cost'];
                $adjustmentUnitCost = $totalAdjustmentQuantity > 0 ? $totalAdjustmentCost / $totalAdjustmentQuantity : 0;

                $product = Product::find($product_id);
                $currentUnitCost = $product->unit_cost ?? $adjustmentUnitCost;
                $totalCurrentStock = BranchProduct::where('product_id', $product_id)->sum('stock');
                $newStock = $totalCurrentStock + $totalAdjustmentQuantity;

                $newUnitCost = $newStock > 0
                    ? (($totalCurrentStock * $currentUnitCost) + $totalAdjustmentCost) / $newStock
                    : $adjustmentUnitCost;

                $product->update([
                    'unit_cost' => round($newUnitCost, 4),
                ]);
            }

            DB::commit();
            return redirect()->route('backend.stock-adjustments.index')->with('success', 'Stock adjustment updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock Adjustment Update Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update stock adjustment: ' . $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $adjustment = StockAdjustment::findOrFail($id);
            $transaction = Transaction::findOrFail($adjustment->transaction_id);

            // Reverse stock changes
            foreach ($adjustment->items as $item) {
                $branchProduct = BranchProduct::where('branch_id', $adjustment->branch_id)
                    ->where('product_id', $item->product_id)
                    ->firstOrFail();

                if ($item->adjustment_type === 'stock_in') {
                    if ($branchProduct->stock < $item->quantity) {
                        throw new \Exception("Insufficient stock to reverse stock-in for product ID {$item->product_id}.");
                    }
                    $branchProduct->decrement('stock', $item->quantity);
                } else {
                    $branchProduct->increment('stock', $item->quantity);
                }
            }

            // Delete stock logs
            StockLog::where('reference_id', $adjustment->id)
                ->where('stocktable', 'stock_adjustments')
                ->delete();

            // Delete journal entries
            JournalEntry::where('transaction_id', $transaction->id)->delete();

            // Delete transaction
            $transaction->delete();

            // Delete adjustment items and adjustment
            $adjustment->items()->delete();
            $adjustment->delete();

            DB::commit();
            return redirect()->route('backend.stock-adjustments.index')->with('success', 'Stock adjustment deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Stock Adjustment Delete Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to delete stock adjustment: ' . $e->getMessage()]);
        }
    }


 public function searchProducts(Request $request)
{
    $query = trim($request->input('query', ''));
    $branchId = $request->input('branch_id');
    $brand_id = $request->input('brand_id');

    $categoryId = $request->query('category_id');
    $sizeId = $request->query('size_id');
    $productsQuery = Product::where('is_active', true)
        ->when($query, function ($q) use ($query) {

            $q->where(function ($sub) use ($query) {
                // Match product name or product code
                $sub->where('name', 'like', "%{$query}%")
                    ->orWhere('product_code', 'like', "%{$query}%");

            });
        })
        ->with([
            'uomConversions.fromUom',
            'intermediateUom',
            'baseUom',
            'size',
        ]);


   if ( $categoryId && $categoryId!="get_all") {
        $productsQuery->where('category_id', $categoryId);
    }

    // Apply size filter
    if ($sizeId && $sizeId!="get_all" ) {
        $productsQuery->where('size_id', $sizeId);
    }
    if ($brand_id && $brand_id!="get_all") {
        $productsQuery->where('brand_id', $brand_id);
    }


    $products = $productsQuery->take(20)->get();

    // Fetch branch-wise stock
    $branchStocks = [];
    if ($branchId && $products->isNotEmpty()) {
        $branchStocks = BranchProduct::where('branch_id', $branchId)
            ->whereIn('product_id', $products->pluck('id'))
            ->pluck('stock', 'product_id')
            ->toArray();
    }

    // Format results
    $result = $products->map(function ($product) use ($branchStocks) {
        $conv = $product->uomConversions->first();

        return [
            'id' => $product->id,
            'name' =>  $product->name,
            'product_code' => $product->product_code,
            'unit_cost' => $product->unit_cost ?? 0,
            'stock' => $branchStocks[$product->id] ?? 0,
            'conversion_factor' => $conv->conversion_factor ?? 1,
            'where_factor' => $conv->where_factor ?? 1,
            'base_conversion_factor' => $conv->base_conversion_factor ?? 1,
            'base_uom' => $product->baseUom->name ?? 'Unit',
            'intermediate_uom' => $product->intermediateUom->name ?? 'Unit',
            'from_uom' => $conv?->fromUom?->name ?? 'Unit',
        ];
    });

    return response()->json($result);
}

}

