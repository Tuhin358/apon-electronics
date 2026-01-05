<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Stock\ProductDamage;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductDamageController extends Controller
{
    /**
     * Display a listing of the resource (Index View).
     */
    public function index()
    {
        $damages = ProductDamage::with(['product', 'branch'])->latest()->paginate(20);
        return view('backend.pages.damage.index', compact('damages'));
    }

    /**
     * Show the form for creating a new resource (Create View).
     */
    public function create()
    {
        $products = Product::where('is_active', true)
            ->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')
            ->select('id', 'name', 'product_code')
            ->get();
        $branches = Branch::select('id', 'name')->get();


        $brands = Brand::all();
        $categories = Category::all();
        $sizes = Size::all();

        return view('backend.pages.damage.create', compact('products', 'branches','brands','categories','sizes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'damage_date' => 'required|date',
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:0.01',
            'unit_cost.*' => 'required|numeric|min:0',
            'narration' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();



            $inventoryAssetId = Account::where("account_code","9001")->first()->id;
            $damageExpenseId = Account::where("account_code","7008")->first()->id;

            if (!$inventoryAssetId || !$damageExpenseId) {
                throw new \Exception("Required fixed accounts not found in COA (9001/7008).");
            }

            $branchId = $request->input('branch_id');
            $damageDate = $request->input('damage_date');
            $referenceNo = $this->generateDamageReferenceNo();
            $narration = $request->input('narration');
            $totalCost = 0;

            // Create Master Transaction
            $masterTransaction = Transaction::create([
                'reference_no' => $referenceNo,
                'transactable_type' => ProductDamage::class,
                'transactable_id' => 0, // Temporary, will update later
                'reference_type' => ProductDamage::class,
                'transaction_date' => $damageDate,
                'transaction_type' => 'Product Damage',
                'gross_amount' => 0, // Temporary, will update
                'net_amount' => 0, // Temporary, will update
                'narration' => $narration,
                'status' => 'completed',
                'branch_id' => $branchId,
            ]);


            // Process each product
            foreach ($request->input('product_id', []) as $index => $productId) {
                $quantity = (float) $request->input('quantity')[$index];
                $unitCost = (float) $request->input('unit_cost')[$index];
                $productTotalCost = $quantity * $unitCost;
                $totalCost += $productTotalCost;

                // Check current stock availability
                $currentStock = BranchProduct::where('branch_id', $branchId)
                    ->where('product_id', $productId)
                    ->value('stock');
                if ($currentStock < $quantity) {
                    throw new \Exception("Insufficient stock ({$currentStock}) for product ID {$productId} to record damage of {$quantity} units.");
                }

                // Create Product Damage Entry
                $productDamage = ProductDamage::create([
                    'reference_no' => $referenceNo,
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'transaction_id' => $masterTransaction->id,
                    'damage_date' => $damageDate,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $productTotalCost,
                    'narration' => $narration,
                ]);


                // Stock Adjustment (Stock Out)
                StockLog::create([
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'stock_in' => 0.00,
                    'stock_out' => $quantity,
                    'transaction_date' => $damageDate,
                    'transaction_type' => 'Product Damage',
                    'stocktable' => 'product_damages',
                    'reference_id' => $productDamage->id,
                    'narration' => 'Stock out due to Damage: ' . $referenceNo,
                    'transaction_id' => $masterTransaction->id,
                ]);



                BranchProduct::where('branch_id', $branchId)
                    ->where('product_id', $productId)
                    ->decrement('stock', $quantity);
            }

            // Update Master Transaction with total cost
            $masterTransaction->update([
                'transactable_id' => $productDamage->id, // Use the last damage ID
                'gross_amount' => $totalCost,
                'net_amount' => $totalCost,
            ]);



            // Journal Entries
            // DEBIT: Damage Expense
            JournalEntry::create([
                'transaction_id' => $masterTransaction->id,
                'account_id' => $damageExpenseId,
                'debit' => $totalCost,
                'credit' => 0.00,
                'entry_date' => $damageDate,
                'entry_narration' => 'DEBIT: Product Damage Expense (Ref: ' . $referenceNo . ')',
                'branch_id' => $branchId,
                'reference_type' => ProductDamage::class,
                'reference_id' => $productDamage->id,
            ]);



            // CREDIT: Inventory Asset
            JournalEntry::create([
                'transaction_id' => $masterTransaction->id,
                'account_id' => $inventoryAssetId,
                'debit' => 0.00,
                'credit' => $totalCost,
                'entry_date' => $damageDate,
                'entry_narration' => 'CREDIT: Inventory Asset reduction due to Damage ' . $referenceNo,
                'branch_id' => $branchId,
                'reference_type' => ProductDamage::class,
                'reference_id' => $productDamage->id,
            ]);

            DB::commit();

            return redirect()->route('backend.damage.index')
                ->with('success', 'Product Damage recorded successfully: ' . $referenceNo);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product Damage Failed: ' . $e->getMessage(), ['exception' => $e]);

            return $e;
            return redirect()->back()
                ->withInput()
                ->with('error', 'Product Damage failed: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ProductDamage $damage)
    {
        $products = Product::where('is_active', true)
            ->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')
            ->select('id', 'name', 'product_code')
            ->get();
        $branches = Branch::select('id', 'name')->get();



        $brands = Brand::all();
        $categories = Category::all();
        $sizes = Size::all();

        return view('backend.pages.damage.edit', compact('damage', 'products', 'branches','brands','categories','sizes'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ProductDamage $damage)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'damage_date' => 'required|date',
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:0.01',
            'unit_cost.*' => 'required|numeric|min:0',
            'narration' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $oldQuantity = $damage->quantity;
            $oldProductId = $damage->product_id;
            $oldBranchId = $damage->branch_id;
            $transactionId = $damage->transaction_id;

            // Reverse the previous transaction effects
            BranchProduct::where('branch_id', $oldBranchId)
                ->where('product_id', $oldProductId)
                ->increment('stock', $oldQuantity);

            StockLog::where('transaction_id', $transactionId)->delete();
            JournalEntry::where('transaction_id', $transactionId)->delete();
            $masterTransaction = Transaction::find($transactionId);

            // Fetch fixed accounts
            $accounts = Account::whereIn('account_code', ['9001', '7008'])
                ->pluck('id', 'account_code');
            $inventoryAssetId = $accounts['9001'] ?? null;
            $damageExpenseId = $accounts['7008'] ?? null;

            if (!$inventoryAssetId || !$damageExpenseId) {
                throw new \Exception("Required fixed accounts not found in COA (9001/7008).");
            }

            $branchId = $request->input('branch_id');
            $damageDate = $request->input('damage_date');
            $narration = $request->input('narration');
            $totalCost = 0;

            // Process new products
            foreach ($request->input('product_id', []) as $index => $productId) {
                $quantity = (float) $request->input('quantity')[$index];
                $unitCost = (float) $request->input('unit_cost')[$index];
                $productTotalCost = $quantity * $unitCost;
                $totalCost += $productTotalCost;

                // Check stock availability
                $currentStock = BranchProduct::where('branch_id', $branchId)
                    ->where('product_id', $productId)
                    ->value('stock');
                if ($currentStock < $quantity) {
                    throw new \Exception("Insufficient stock ({$currentStock}) for product ID {$productId} to record damage of {$quantity} units.");
                }

                // Update or create new Product Damage Entry
                $damage->update([
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'damage_date' => $damageDate,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $productTotalCost,
                    'narration' => $narration,
                ]);

                // Stock Adjustment (Stock OUT)
                StockLog::create([
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'stock_in' => 0.00,
                    'stock_out' => $quantity,
                    'transaction_date' => $damageDate,
                    'transaction_type' => 'Product Damage',
                    'stocktable' => 'product_damages',
                    'reference_id' => $damage->id,
                    'narration' => 'Stock out due to Damage: ' . $damage->reference_no,
                    'transaction_id' => $masterTransaction->id,
                ]);

                BranchProduct::where('branch_id', $branchId)
                    ->where('product_id', $productId)
                    ->decrement('stock', $quantity);
            }

            // Update Master Transaction
            $masterTransaction->update([
                'transactable_id' => $damage->id,
                'transaction_date' => $damageDate,
                'gross_amount' => $totalCost,
                'net_amount' => $totalCost,
                'narration' => $narration,
                'branch_id' => $branchId,
            ]);

            // New Journal Entries
            JournalEntry::create([
                'transaction_id' => $masterTransaction->id,
                'account_id' => $damageExpenseId,
                'debit' => $totalCost,
                'credit' => 0.00,
                'entry_date' => $damageDate,
                'entry_narration' => 'DEBIT: Product Damage Expense (Ref: ' . $damage->reference_no . ')',
                'branch_id' => $branchId,
                'reference_type' => ProductDamage::class,
                'reference_id' => $damage->id,
            ]);

            JournalEntry::create([
                'transaction_id' => $masterTransaction->id,
                'account_id' => $inventoryAssetId,
                'debit' => 0.00,
                'credit' => $totalCost,
                'entry_date' => $damageDate,
                'entry_narration' => 'CREDIT: Inventory Asset reduction due to Damage ' . $damage->reference_no,
                'branch_id' => $branchId,
                'reference_type' => ProductDamage::class,
                'reference_id' => $damage->id,
            ]);

            DB::commit();

            return redirect()->route('backend.damage.index')
                ->with('success', 'Product Damage updated successfully: ' . $damage->reference_no);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product Damage Update Failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Update failed: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ProductDamage $damage)
    {
        try {
            DB::beginTransaction();

            $transactionId = $damage->transaction_id;
            $quantity = $damage->quantity;
            $productId = $damage->product_id;
            $branchId = $damage->branch_id;
            $referenceNo = $damage->reference_no;

            // Reverse Stock Adjustment
            BranchProduct::where('branch_id', $branchId)
                ->where('product_id', $productId)
                ->increment('stock', $quantity);

            // Delete related financial and log entries
            JournalEntry::where('transaction_id', $transactionId)->delete();
            StockLog::where('transaction_id', $transactionId)->delete();
            Transaction::where('id', $transactionId)->delete();

            // Delete the Damage record
            $damage->delete();

            DB::commit();

            return redirect()->route('backend.damage.index')
                ->with('success', 'Product Damage entry ' . $referenceNo . ' deleted and effects successfully reversed.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product Damage Delete Failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Deletion failed: ' . $e->getMessage());
        }
    }

    /**
     * Search products for autocomplete.
     */


    public function searchProducts(Request $request)
{
    $query = trim($request->query('query', ''));
    $branchId = $request->query('branch_id');
    $brand_id = $request->query('brand_id');

    $categoryId = $request->query('category_id');
    $sizeId = $request->query('size_id');

     $productsQuery = Product::where('is_active', true);

    // Apply search query
    if ($query) {
        $productsQuery->where(function ($sub) use ($query) {
            $sub->where('name', 'like', '%' . $query . '%')
                ->orWhere('product_code', 'like', '%' . $query . '%');
        });
    }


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


    $products = $productsQuery->take(15)->get();

    // collect product IDs
    $productIds = $products->pluck('id');

    // get branch-wise stock
    $branchStocks = [];
    if ($branchId && $productIds->isNotEmpty()) {
        $branchStocks = BranchProduct::where('branch_id', $branchId)
            ->whereIn('product_id', $productIds)
            ->pluck('stock', 'product_id')
            ->toArray();
    }

    // map and format data
    $products = $products->map(function ($product) use ($branchId, $branchStocks) {
        $conv = $product->uomConversions->first();

        return [
            'id' => $product->id,
            'name' => ($product->size ? $product->size->name . ' ' : '') . $product->name,
            'product_code' => $product->product_code,
            'unit_cost' => $product->unit_cost ?? 0,
            'stock' => $branchId ? ($branchStocks[$product->id] ?? 0) : 0,
            'conversion_factor' => $conv->conversion_factor ?? 1,
            'where_factor' => $conv->where_factor ?? 1,
            'base_conversion_factor' => $conv->base_conversion_factor ?? 1,
            'base_uom' => $product->baseUom->name ?? 'Unit',
            'intermediate_uom' => $product->intermediateUom->name ?? 'Unit',
            'from_uom' => $conv?->fromUom?->name ?? 'Unit',
        ];
    });

    return response()->json($products);
}


    /**
     * Helper function to generate a unique reference number.
     */
    private function generateDamageReferenceNo()
    {
        $count = ProductDamage::whereDate('created_at', now()->toDateString())->count() + 1;
        return 'D-' . now()->format('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
