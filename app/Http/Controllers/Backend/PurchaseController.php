<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\branch\Branch;
use App\Models\Product\Product;
use App\Models\Purchase\Purchase;
use App\Models\Purchase\PurchaseItem;
use App\Models\Stock\StockLog;
use App\Models\Supplier\Supplier;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\Product\BranchProduct;
use App\Models\Product\Brand;
use App\Models\Product\Category;
use App\Models\Product\Size;
use App\Models\Settings\InvoiceSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Product\Grade;
use App\Models\Product\Color;
use App\Models\Product\Uom;
class PurchaseController extends Controller
{
    public function index()
    {
        // Fetch the latest purchase ID for each supplier
        $latestPurchases = Purchase::select('id', 'supplier_id')
            ->whereIn('id', function ($query) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('purchases')
                    ->groupBy('supplier_id');
            })->pluck('id')->toArray();

        return view('backend.pages.purchases.index', compact('latestPurchases'));
    }

    public function create()
    {
        $branches = Branch::all();
        $suppliers = Supplier::where("is_deleted", false)->get();
        $products = Product::where('is_active', true)->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')->get();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();


        $brands = Brand::get();
        $categories = Category::get();
        $sizes = Size::get();
        
        
        
        $grades = Grade::all();
        $colors = Color::all();
        $uoms = Uom::all();


        return view('backend.pages.purchases.create', compact('branches', 'suppliers', 'products', 'payment_accounts','brands','categories','sizes','grades','colors','uoms'));
    }



    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'reference_no' => 'nullable|unique:purchases,reference_no',
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:0',
            'unit_cost.*' => 'required|numeric|min:0',
            'shipping_cost' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'total_paid' => 'nullable|numeric|min:0',
            'payment_account_id' => 'nullable|exists:accounts,id',
            'narration' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $subtotal = 0;
            foreach ($validated['quantity'] as $index => $quantity) {
                $subtotal += $quantity * $validated['unit_cost'][$index];
            }
            $purchase_amount = $subtotal + ($validated['shipping_cost'] ?? 0) - ($validated['discount'] ?? 0);
            $total_paid = $validated['total_paid'] ?? 0;

            $supplier_prev_due = Supplier::find($validated['supplier_id'])->due_amount;

            $lastPurchase = Purchase::latest('id')->first();
            $nextNumber = $lastPurchase ? ((int) str_replace('PUR-', '', $lastPurchase->reference_no)) + 1 : 1;

            $referenceNo = 'PUR-' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
            $transaction = Transaction::create([
                'reference_no' => $validated['reference_no'] ?? $referenceNo,
                'transactable_type' => Supplier::class,
                'transactable_id' => $validated['supplier_id'],
                'reference_type' => 'Purchase',
                'transaction_date' => $validated['purchase_date'],
                'transaction_type' => 'purchase',
                'gross_amount' => $purchase_amount,
                'net_amount' => $purchase_amount,
                'narration' => $validated['narration'],
                'status' => 'completed',
                'branch_id' => $validated['branch_id'],
            ]);

            $current_due = $purchase_amount + $supplier_prev_due - $total_paid;

            $purchase = Purchase::create([
                'branch_id' => $validated['branch_id'],
                'supplier_id' => $validated['supplier_id'],
                'reference_no' => $transaction->reference_no,
                'purchase_date' => $validated['purchase_date'],
                'subtotal' => $subtotal,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                 'discount' => $validated['discount'] ?? 0,
                'total_payable' => $purchase_amount + $supplier_prev_due,
                'total_paid' => $total_paid,
                'current_due' => $current_due,
                'payment_account_id' => $validated['payment_account_id'] ?? null,
                'narration' => $validated['narration'],
                'transaction_id' => $transaction->id,
            ]);

            $productPurchases = [];
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;

                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'unit_cost' => $unit_cost,
                    'total_cost' => $total_cost,
                ]);

                $branchProduct = BranchProduct::firstOrCreate(
                    ['branch_id' => $validated['branch_id'], 'product_id' => $product_id],
                    ['stock' => 0]
                );
                $branchProduct->increment('stock', $quantity);

                StockLog::create([
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'stock_in' => $quantity,
                    'stock_out' => 0,
                    'transaction_date' => $validated['purchase_date'],
                    'transaction_type' => 'purchase',
                    'stocktable' => 'purchases',
                    'reference_id' => $purchase->id,
                    'transaction_id' => $transaction->id,
                    'narration' => "Stock added via purchase {$purchase->reference_no}",
                ]);

                if (!isset($productPurchases[$product_id])) {
                    $productPurchases[$product_id] = ['total_quantity' => 0, 'total_cost' => 0];
                }
                $productPurchases[$product_id]['total_quantity'] += $quantity;
                $productPurchases[$product_id]['total_cost'] += $total_cost;
            }

            $inventoryAccount = Account::where('account_code', '9001')->first();
            $accountsPayable = Account::where('account_code', '2009')->first();

            if (!$inventoryAccount || !$accountsPayable) {
                throw new \Exception("Required accounts (9001 or 2009) not found.");
            }

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $inventoryAccount->id,
                'debit' => $purchase_amount,
                'credit' => 0,
                'entry_date' => $validated['purchase_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
            ]);

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $accountsPayable->id,
                'debit' => 0,
                'credit' => $purchase_amount,
                'entry_date' => $validated['purchase_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
            ]);

            if ($total_paid > 0 && $validated['payment_account_id']) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $accountsPayable->id,
                    'debit' => $total_paid,
                    'credit' => 0,
                    'entry_date' => $validated['purchase_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'Purchase',
                    'reference_id' => $purchase->id,
                ]);

                $paymentAccount = Account::find($validated['payment_account_id']);
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $paymentAccount->id,
                    'debit' => 0,
                    'credit' => $total_paid,
                    'entry_date' => $validated['purchase_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'Purchase',
                    'reference_id' => $purchase->id,
                ]);
            }

            foreach ($productPurchases as $product_id => $data) {
                $totalPurchaseQuantity = $data['total_quantity'];
                $totalPurchaseCost = $data['total_cost'];
                $purchaseUnitCost = $totalPurchaseQuantity > 0 ? $totalPurchaseCost / $totalPurchaseQuantity : 0;

                $product = Product::find($product_id);
                $currentUnitCost = $product->unit_cost ?? $purchaseUnitCost;
                $totalCurrentStock = BranchProduct::where('product_id', $product_id)->sum('stock');
                $newStock = $totalCurrentStock + $totalPurchaseQuantity;

                $newUnitCost = $newStock > 0
                    ? (($totalCurrentStock * $currentUnitCost) + $totalPurchaseCost) / $newStock
                    : $purchaseUnitCost;

                $product->update([
                    'unit_cost' => round($newUnitCost, 4),
                ]);
            }

            DB::commit();
            return redirect()->route('backend.purchase.index')->with('success', 'Purchase created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create purchase: ' . $e->getMessage()]);
        }
    }




    public function getData(Request $request)
    {
        $query = Purchase::with('supplier', 'branch');

        if ($request->has('search') && $request->search != '') {
            $searchTerm = '%' . $request->search . '%';
            $query->whereHas('supplier', function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm);
            })->orWhere('reference_no', 'like', $searchTerm);
        }

        $purchases = $query->latest()->paginate(10);

        return response()->json([
            'data' => $purchases->items(),
            'links' => (string) $purchases->links('pagination::bootstrap-5'),
            'total' => $purchases->total(),
            'currentPage' => $purchases->currentPage(),
            'lastPage' => $purchases->lastPage(),
        ]);
    }

    public function show($id)
    {
        $purchase = Purchase::with(['supplier', 'branch', 'purchaseItems.product', 'paymentAccount'])->findOrFail($id);
        return view('backend.pages.purchases.show', compact('purchase'));
    }

    public function edit($id)
    {
        $purchase = Purchase::with(['supplier', 'branch', 'purchaseItems.product'])->findOrFail($id);

        // Check if this is the latest purchase for the supplier
        $latestPurchase = Purchase::where('supplier_id', $purchase->supplier_id)
            ->latest()
            ->first();

        if ($latestPurchase->id !== $purchase->id) {
            return redirect()->route('backend.purchase.index')
                ->withErrors(['error' => 'Only the latest purchase for this supplier can be edited.']);
        }

        $branches = Branch::all();
        $suppliers = Supplier::where("id", $purchase->supplier_id)->get();
        

        $products = Product::where('is_active', true)->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')->get();
        
        
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();


        $brands = Brand::get();
        $categories = Category::get();
        $sizes = Size::get();

        return view('backend.pages.purchases.edit', compact('purchase', 'branches', 'suppliers', 'products', 'payment_accounts','brands','sizes','categories'));
    }

    public function update(Request $request, $id)
    {
        $purchase = Purchase::findOrFail($id);
        
        

        // Check if this is the latest purchase for the supplier
        $latestPurchase = Purchase::where('supplier_id', $purchase->supplier_id)
               ->latest()
            ->first();

        if ($latestPurchase->id !== $purchase->id) {
            return redirect()->route('backend.purchase.index')
                ->withErrors(['error' => 'Only the latest purchase for this supplier can be edited.']);
        }

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'purchase_date' => 'required|date',
            'reference_no' => 'nullable|unique:purchases,reference_no,' . $id,
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:0',
            'unit_cost.*' => 'required|numeric|min:0',
            'shipping_cost' => 'nullable|numeric|min:0',
            'total_paid' => 'nullable|numeric|min:0',
            'payment_account_id' => 'nullable|exists:accounts,id',
            'narration' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // Reverse previous stock and journal entries
            $oldPurchaseItems = PurchaseItem::where('purchase_id', $purchase->id)->get();
            foreach ($oldPurchaseItems as $item) {
                $branchProduct = BranchProduct::where('branch_id', $purchase->branch_id)
                    ->where('product_id', $item->product_id)
                    ->first();
                if ($branchProduct) {
                    $branchProduct->decrement('stock', $item->quantity);
                }

                StockLog::where('reference_id', $purchase->id)
                    ->where('product_id', $item->product_id)
                    ->where('transaction_type', 'purchase')
                    ->delete();
            }

            JournalEntry::where('transaction_id', $purchase->transaction_id)->delete();

            // Update transaction
            $transaction = Transaction::find($purchase->transaction_id);
            $subtotal = 0;
            foreach ($validated['quantity'] as $index => $quantity) {
                $subtotal += $quantity * $validated['unit_cost'][$index];
            }
            $purchase_amount = $subtotal + ($validated['shipping_cost'] ?? 0);
            $total_paid = $validated['total_paid'] ?? 0;

            $supplier_prev_due = Supplier::find($validated['supplier_id'])->due_amount;
            $current_due = $purchase_amount + $supplier_prev_due - $total_paid;

            $transaction->update([
                'reference_no' => $validated['reference_no'] ?? $transaction->reference_no,
                'transactable_id' => $validated['supplier_id'],
                'transaction_date' => $validated['purchase_date'],
                'gross_amount' => $purchase_amount,
                'net_amount' => $purchase_amount,
                'narration' => $validated['narration'],
                'branch_id' => $validated['branch_id'],
            ]);

            // Update purchase
            $purchase->update([
                'branch_id' => $validated['branch_id'],
                'supplier_id' => $validated['supplier_id'],
                'reference_no' => $transaction->reference_no,
                'purchase_date' => $validated['purchase_date'],
                'subtotal' => $subtotal,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                'total_payable' => $purchase_amount + $supplier_prev_due,
                'total_paid' => $total_paid,
                'current_due' => $current_due,
                'payment_account_id' => $validated['payment_account_id'] ?? null,
                'narration' => $validated['narration'],
            ]);

            // Delete old purchase items
            PurchaseItem::where('purchase_id', $purchase->id)->delete();

            // Create new purchase items and stock logs
            $productPurchases = [];
            foreach ($validated['product_id'] as $index => $product_id) {
                $quantity = $validated['quantity'][$index];
                $unit_cost = $validated['unit_cost'][$index];
                $total_cost = $quantity * $unit_cost;

                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'unit_cost' => $unit_cost,
                    'total_cost' => $total_cost,
                ]);

                $branchProduct = BranchProduct::firstOrCreate(
                    ['branch_id' => $validated['branch_id'], 'product_id' => $product_id],
                    ['stock' => 0]
                );
                $branchProduct->increment('stock', $quantity);

                StockLog::create([
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                    'stock_in' => $quantity,
                    'stock_out' => 0,
                    'transaction_date' => $validated['purchase_date'],
                    'transaction_type' => 'purchase',
                    'stocktable' => 'purchases',
                    'reference_id' => $purchase->id,
                    'transaction_id' => $transaction->id,
                    'narration' => "Stock updated via purchase {$purchase->reference_no}",
                ]);

                if (!isset($productPurchases[$product_id])) {
                    $productPurchases[$product_id] = ['total_quantity' => 0, 'total_cost' => 0];
                }
                $productPurchases[$product_id]['total_quantity'] += $quantity;
                $productPurchases[$product_id]['total_cost'] += $total_cost;
            }

            // Update journal entries
            $inventoryAccount = Account::where('account_code', '9001')->first();
            $accountsPayable = Account::where('account_code', '2009')->first();

            if (!$inventoryAccount || !$accountsPayable) {
                throw new \Exception("Required accounts (9001 or 2009) not found.");
            }

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $inventoryAccount->id,
                'debit' => $purchase_amount,
                'credit' => 0,
                'entry_date' => $validated['purchase_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
            ]);

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $accountsPayable->id,
                'debit' => 0,
                'credit' => $purchase_amount,
                'entry_date' => $validated['purchase_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Purchase',
                'reference_id' => $purchase->id,
            ]);

            if ($total_paid > 0 && $validated['payment_account_id']) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $accountsPayable->id,
                    'debit' => $total_paid,
                    'credit' => 0,
                    'entry_date' => $validated['purchase_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'Purchase',
                    'reference_id' => $purchase->id,
                ]);

                $paymentAccount = Account::find($validated['payment_account_id']);
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $paymentAccount->id,
                    'debit' => 0,
                    'credit' => $total_paid,
                    'entry_date' => $validated['purchase_date'],
                    'branch_id' => $validated['branch_id'],
                    'reference_type' => 'Purchase',
                    'reference_id' => $purchase->id,
                ]);
            }

            foreach ($productPurchases as $product_id => $data) {
                $totalPurchaseQuantity = $data['total_quantity'];
                $totalPurchaseCost = $data['total_cost'];
                $purchaseUnitCost = $totalPurchaseQuantity > 0 ? $totalPurchaseCost / $totalPurchaseQuantity : 0;

                $product = Product::find($product_id);
                $currentUnitCost = $product->unit_cost ?? $purchaseUnitCost;
                $totalCurrentStock = BranchProduct::where('product_id', $product_id)->sum('stock');
                $newStock = $totalCurrentStock + $totalPurchaseQuantity;

                $newUnitCost = $newStock > 0
                    ? (($totalCurrentStock * $currentUnitCost) + $totalPurchaseCost) / $newStock
                    : $purchaseUnitCost;

                $product->update([
                    'unit_cost' => round($newUnitCost, 4),
                ]);
            }
            

            DB::commit();
            return redirect()->route('backend.purchase.index')->with('success', 'Purchase updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update purchase: ' . $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        $purchase = Purchase::findOrFail($id);

        // Check if this is the latest purchase for the supplier
        $latestPurchase = Purchase::where('supplier_id', $purchase->supplier_id)
            ->latest()
            ->first();

        if ($latestPurchase->id !== $purchase->id) {
            return redirect()->route('backend.purchase.index')
                ->withErrors(['error' => 'Only the latest purchase for this supplier can be deleted.']);
        }

        DB::beginTransaction();
        try {
            // Reverse stock changes
            $purchaseItems = PurchaseItem::where('purchase_id', $purchase->id)->get();
            foreach ($purchaseItems as $item) {
                $branchProduct = BranchProduct::where('branch_id', $purchase->branch_id)
                    ->where('product_id', $item->product_id)
                    ->first();
                if ($branchProduct) {
                    $branchProduct->decrement('stock', $item->quantity);
                }

                StockLog::where('reference_id', $purchase->id)
                    ->where('product_id', $item->product_id)
                    ->where('transaction_type', 'purchase')
                    ->delete();
            }

            // Delete journal entries and transaction
            JournalEntry::where('transaction_id', $purchase->transaction_id)->delete();
            Transaction::find($purchase->transaction_id)->delete();

            // Delete purchase items and purchase
            PurchaseItem::where('purchase_id', $purchase->id)->delete();
            $purchase->delete();

            // Recalculate weighted average unit cost for affected products
            foreach ($purchaseItems as $item) {
                $product = Product::find($item->product_id);
                $totalCurrentStock = BranchProduct::where('product_id', $item->product_id)->sum('stock');
                $totalPurchaseCost = PurchaseItem::where('product_id', $item->product_id)
                    ->whereHas('purchase', function ($query) {
                        $query->where('status', 'completed');
                    })
                    ->sum('total_cost');

                $newUnitCost = $totalCurrentStock > 0
                    ? $totalPurchaseCost / $totalCurrentStock
                    : 0;

                $product->update([
                    'unit_cost' => round($newUnitCost, 4),
                ]);
            }

            DB::commit();
            return redirect()->route('backend.purchase.index')->with('success', 'Purchase deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('backend.purchase.index')->withErrors(['error' => 'Failed to delete purchase: ' . $e->getMessage()]);
        }
    }

    public function getSupplierDue(Request $request)
    {
        $supplierId = $request->query('supplier_id');
        $supplier = Supplier::find($supplierId);
        return response()->json(['previous_due' => $supplier ? $supplier->due_amount : 0]);
    }

    public function searchProducts(Request $request)
    {


            $categoryId = $request->query('category_id');
            $sizeId = $request->query('size_id');
            $branchId = $request->query('branch_id');
            $brand_id = $request->query('brand_id');



            $query = trim($request->query('query', ''));


         $productsQuery = Product::where('is_active', true);

            // Apply search query
            if ($query) {
                $productsQuery->where(function ($sub) use ($query) {
                    $sub->where('name', 'like', '%' . $query . '%')
                    ->orWhere('product_code', 'like', '%' . $query . '%')
                    ->orWhereHas('brand', function ($brandQuery) use ($query) {
                        $brandQuery->where('name', 'like', '%' . $query . '%');
                    });
                });
            }


            if ( $categoryId && $categoryId!="get_all") {
                $productsQuery->where('category_id', $categoryId);
            }


       
        
        $products = $productsQuery
            ->get()
            ->map(function ($product) {
                $conv = $product->uomConversions->first();
                return [
                    'id' => $product->id,
                    'name' => $product->name ." - ". ($product->brand ? $product->brand?->name . ' ' : ''),
                    'sku' => $product->product_code,
                    'conversion_factor' => $conv->conversion_factor ?? 1,
                    'where_factor' => $conv->where_factor ?? 1,
                    'base_conversion_factor' => $conv->base_conversion_factor ?? 1,
                    'base_uom' => $product->baseUom?->name ?? 'Unit',
                    'intermediate_uom' => $product->intermediateUom?->name ?? 'Unit',
                    'from_uom' => $conv?->fromUom?->name ?? 'Unit',
                    'unit_cost'=>$product->unit_cost,
                       'category'=>$product->category?->name
                ];
            });

        return response()->json($products);
    }


    public function invoice($id)
{
    $purchase = Purchase::with(['supplier', 'branch', 'purchaseItems.product', 'paymentAccount'])->findOrFail($id);
    $invoiceSetting = InvoiceSetting::first();
    return view('backend.pages.purchases.invoice', compact('purchase', 'invoiceSetting'));
}


public function import()
{
    $branches = Branch::all();
    $suppliers = Supplier::where("is_deleted", false)->get();
    $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();


    return view('backend.pages.purchases.import', compact('branches', 'suppliers','payment_accounts'));
}


public function downloadSample()
{
    $filename = "purchase_import_sample.csv";
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=$filename",
    ];

    $sampleData = [
        ['product_code', 'quantity', 'unit_cost', 'narration'],
        ['PROD-001', '10', '25.50', 'Sample product 1'],
        ['PROD-002', '5', '15.75', 'Sample product 2'],
        ['PROD-003', '8', '12.25', 'Sample product 3'],
        ['', '', '', ''],
        ['# Instructions:'],
        ['# product_code: Product code (must exist in system)'],
        ['# quantity: Purchase quantity (numeric, greater than 0)'],
        ['# unit_cost: Cost per unit (numeric, greater than or equal to 0)'],
        ['# narration: Optional description for the item'],
    ];

    $callback = function() use ($sampleData) {
        $file = fopen('php://output', 'w');
        foreach ($sampleData as $row) {
            fputcsv($file, $row);
        }
        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

public function importStore(Request $request)
{
    $validated = $request->validate([
        'branch_id' => 'required|exists:branches,id',
        'supplier_id' => 'required|exists:suppliers,id',
        'purchase_date' => 'required|date',
        'reference_no' => 'nullable|unique:purchases,reference_no',
        'shipping_cost' => 'nullable|numeric|min:0',
        'total_paid' => 'nullable|numeric|min:0',
        'payment_account_id' => 'nullable|exists:accounts,id',
        'narration' => 'nullable|string',
        'csv_file' => 'required|file|mimes:csv,txt|max:10240'
    ]);


    DB::beginTransaction();
    try {
        $file = $request->file('csv_file');
        $csvData = array_map('str_getcsv', file($file));
        $header = array_map('strtolower', array_map('trim', array_shift($csvData)));

        $successCount = 0;
        $errorRows = [];
        $productData = [];



        foreach ($csvData as $rowIndex => $row) {
            try {
                // Skip empty rows and comment rows
                if (empty($row) || count($row) < count($header) || str_starts_with(trim($row[0]), '#')) {
                    continue;
                }

                $data = array_combine($header, $row);

                // Validate required fields
                if (empty($data['product_code'])) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Product code is required";
                    continue;
                }

                // Find product by code
                $product = Product::where('product_code', trim($data['product_code']))->first();
                if (!$product) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Product not found with code - " . $data['product_code'];
                    continue;
                }

                // Validate quantity
                if (!isset($data['quantity']) || !is_numeric($data['quantity']) || $data['quantity'] <= 0) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Invalid quantity - " . ($data['quantity'] ?? 'empty');
                    continue;
                }

                // Validate unit cost
                if (!isset($data['unit_cost']) || !is_numeric($data['unit_cost']) || $data['unit_cost'] < 0) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Invalid unit cost - " . ($data['unit_cost'] ?? 'empty');
                    continue;
                }

                $productData[] = [
                    'product_id' => $product->id,
                    'quantity' => (float) $data['quantity'],
                    'unit_cost' => (float) $data['unit_cost'],
                    'item_narration' => $data['narration'] ?? ''
                ];

                $successCount++;

            } catch (\Exception $e) {
                $errorRows[] = "Row " . ($rowIndex + 2) . ": " . $e->getMessage();
            }
        }


        if (empty($productData)) {
            return back()->withErrors(['error' => 'No valid products found in CSV file.']);
        }

        // Create purchase using existing store logic
        $purchaseRequest = new Request(array_merge($validated, [
            'product_id' => array_column($productData, 'product_id'),
            'quantity' => array_column($productData, 'quantity'),
            'unit_cost' => array_column($productData, 'unit_cost'),
        ]));


        // Call your existing store method
        $this->store($purchaseRequest);





        $message = "Purchase imported successfully. Products: {$successCount}" .
                  (count($errorRows) > 0 ? ", Errors: " . count($errorRows) : "");

                if (!empty($errorRows)) {

                DB::rollBack();

                return $errorRows;

                    return back()->with('warning', $message)->with('errorRows', $errorRows);
                }
        DB::commit();

        return $message;
        return redirect()->route('backend.purchase.index')->with('success', $message);

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->withErrors(['error' => 'Import failed: ' . $e->getMessage()]);
    }

}


}
