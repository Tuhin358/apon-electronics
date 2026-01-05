<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\branch\Branch;
use App\Models\Product\Product;
use App\Models\Sale\Sale;
use App\Models\Sale\SaleItem;
use App\Models\Stock\StockLog;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\Product\BranchProduct;
use App\Models\Product\Brand;
use App\Models\Product\Category;
use App\Models\Product\Size;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SaleController extends Controller
{
    public function index(Request $request)
{
    $query = Sale::with('customer', 'branch');

    if ($request->has('search') && $request->search != '') {
        $searchTerm = '%' . $request->search . '%';
        $query->where(function ($q) use ($searchTerm) {
            $q->whereHas('customer', function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm)
                  ->orWhere('phone', 'like', $searchTerm)
                  ->orWhere('email', 'like', $searchTerm);
            })->orWhere('reference_no', 'like', $searchTerm);
        });
    }

    $sales = $query->latest()->paginate(10)->appends(['search' => $request->search]);

    return view('backend.pages.sales.index', compact('sales'));
}

public function show(Sale $sale)
{
    $sale->load('customer', 'branch', 'saleItems.product');


        $invoiceSetting = \App\Models\Settings\InvoiceSetting::first();

        return view('backend.pages.sales.show', compact('sale', 'invoiceSetting'));
}

        public function getData(Request $request)
        {
            $query = Sale::with('customer', 'branch');

            if ($request->has('search') && $request->search != '') {
                $searchTerm = '%' . $request->search . '%';
                $query->whereHas('customer', function ($q) use ($searchTerm) {
                    $q->where('name', 'like', $searchTerm);
                })->orWhere('reference_no', 'like', $searchTerm);
            }

            $sales = $query->latest()->paginate(10);

            return response()->json([
                'data' => $sales->items(),
                'links' => (string) $sales->links('pagination::bootstrap-5'),
                'total' => $sales->total(),
                'currentPage' => $sales->currentPage(),
                'lastPage' => $sales->lastPage(),
            ]);
        }

    public function create()
    {
        $branches = Branch::all();
        $customers = Customer::latest()->get();
        $products = Product::where('is_active', true)->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')->get();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();


        $brands = Brand::get();
        $categories = Category::get();
        $sizes = Size::get();
        return view('backend.pages.sales.create', compact('branches', 'customers', 'products', 'payment_accounts','brands','categories','sizes'));
    }


        public function pos()
    {
        // $branches = Branch::all();
        // $customers = Customer::latest()->get();
        // $products = Product::where('is_active', true)->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')->get();
        // $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        // $categories = Category::all();
        // $sizes = Size::all();
        // return view('backend.pages.sales.pos', compact('branches', 'customers', 'products', 'payment_accounts', 'categories', 'sizes'));
        
        
        
             $branches = Branch::all();
        $customers = Customer::latest()->get();
        $products = Product::where('is_active', true)->with('uomConversions.fromUom', 'uomConversions.toUom', 'baseUom', 'intermediateUom')->get();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();


        $brands = Brand::get();
        $categories = Category::get();
        $sizes = Size::get();
        return view('backend.pages.sales.create', compact('branches', 'customers', 'products', 'payment_accounts','brands','categories','sizes'));
    }




public function store(Request $request)
{
    $validated = $request->validate([
        'branch_id' => 'required|exists:branches,id',
        'customer_id' => 'required|exists:customers,id',
        'sale_date' => 'required|date',
        'reference_no' => 'nullable|unique:sales,reference_no',
        'product_id.*' => 'required|exists:products,id',
        'quantity.*' => 'required|numeric|min:0',
        'unit_price.*' => 'required|numeric|min:0',
        'discount.*' => 'nullable|numeric|min:0',
        'total_discount' => 'nullable|numeric|min:0',
        'vat_percentage' => 'nullable|numeric|min:0',
        'total_paid' => 'nullable|numeric|min:0',
        'payment_account_id' => 'nullable|exists:accounts,id',
        'narration' => 'nullable|string',
        'document' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
    ]);


    DB::beginTransaction();
    try {
        // Log input for debugging
        Log::info('Sale Store Input:', $request->all());

        $customer = Customer::find($validated['customer_id']);
        $previous_due = ceil($customer->due_amount ?? 0); // Round up to whole number

        // Calculate subtotal, per-product discounts, and profit
        $subtotal = 0;
        $total_profit = 0;
        $total_qty = 0;

        foreach ($validated['quantity'] as $index => $quantity) {
            $total_qty += $quantity;
        }

        $total_discount = ceil($validated['total_discount'] ?? 0); // Round up to whole number
        $avg_discount = $total_qty > 0 ? ceil($total_discount / $total_qty) : 0; // Round up to whole number

        foreach ($validated['quantity'] as $index => $quantity) {
            $unit_price = $validated['unit_price'][$index]; // Round up to whole number
            $product = Product::find($validated['product_id'][$index]);
            $item_subtotal =$quantity * $unit_price; // Round up to whole number
            $subtotal += $item_subtotal;
            $total_profit += $quantity * ($unit_price - $product->unit_cost) - $avg_discount; // Round up to whole number
        }

        $subtotal = ceil($subtotal); // Round up to whole number
        $vat_amount = ($validated['vat_percentage'] ?? 0) > 0
            ? ceil(($subtotal - $total_discount) * ($validated['vat_percentage'] / 100)) // Round up to whole number
            : 0;
        $grand_total = ceil($subtotal - $total_discount + $vat_amount); // Round up to whole number
        $total_paid = ceil($validated['total_paid'] ?? 0); // Round up to whole number
        $total_payable = ceil($previous_due + $grand_total); // Round up to whole number

        // Tolerance check for current_due
        $tolerance = 5; // Define tolerance threshold (±5)
        $current_due = abs($total_payable - $total_paid) <= $tolerance
            ? 0
            : ceil($total_payable - $total_paid); // Round up to whole number

        // Credit limit check
        if ($current_due > $customer->credit_limit + 5) {
            throw new \Exception("Total payable ($total_payable) exceeds customer's credit limit ({$customer->credit_limit}) plus current due ({$customer->due_amount}).");
        }

        // Store document
        $document_path = null;
        if ($request->hasFile('document')) {
            $document_path = $request->file('document')->store('documents/sales', 'public');
        }

        $lastSale = Sale::latest('id')->first();
        $nextId = $lastSale ? $lastSale->id + 1 : 1;
        $formattedId = str_pad($nextId, 2, '0', STR_PAD_LEFT);
        $reference_no = 'SALE-' . $formattedId;

        // Create Transaction
        $transaction = Transaction::create([
            'reference_no' => $validated['reference_no'] ?? $reference_no,
            'transactable_type' => Customer::class,
            'transactable_id' => $validated['customer_id'],
            'reference_type' => 'Sale',
            'transaction_date' => $validated['sale_date'],
            'transaction_type' => 'sale',
            'gross_amount' => $grand_total,
            'net_amount' => $grand_total,
            'narration' => $validated['narration'],
            'status' => 'completed',
            'branch_id' => $validated['branch_id'],
        ]);

        // Create Sale
        $sale = Sale::create([
            'branch_id' => $validated['branch_id'],
            'customer_id' => $validated['customer_id'],
            'reference_no' => $transaction->reference_no,
            'sale_date' => $validated['sale_date'],
            'previous_due' => $previous_due,
            'subtotal' => $subtotal,
            'total_discount' => $total_discount,
            'vat_amount' => $vat_amount,
            'grand_total' => $grand_total,
            'total_payable' => $total_payable,
            'total_paid' => $total_paid,
            'current_due' => $current_due,
            'payment_account_id' => $validated['payment_account_id'] ?? null,
            'narration' => $validated['narration'],
            'document' => $document_path,
            'transaction_id' => $transaction->id,
            'total_profit' => $total_profit,
        ]);

        // Create Sale Items and Stock Logs
        $cogs = 0;
        foreach ($validated['product_id'] as $index => $product_id) {
            $quantity = $validated['quantity'][$index];
            $unit_price = $validated['unit_price'][$index] ?? 0; // Round up to whole number
            $discount = $avg_discount; // Round up to whole number
            $product = Product::find($product_id);
            $item_subtotal = $quantity * $unit_price; // Round up to whole number
            $sub_total = $item_subtotal;
            $profit = $quantity * ($unit_price - $product->unit_cost) - $discount; // Round up to whole number

            $saleItem = SaleItem::create([
                'sale_id' => $sale->id,
                'branch_id' => $validated['branch_id'],
                'product_id' => $product_id,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'discount' => $discount,
                'sub_total' => $sub_total,
                'profit' => $profit,
            ]);

            // Update stock
            $branchProduct = BranchProduct::firstOrCreate(
                [
                    'branch_id' => $validated['branch_id'],
                    'product_id' => $product_id,
                ],
                [
                    'stock' => 0,
                ]
            );

            $branchProduct->decrement('stock', $quantity);

            // Create StockLog
            StockLog::create([
                'branch_id' => $validated['branch_id'],
                'product_id' => $product_id,
                'stock_in' => 0,
                'stock_out' => $quantity,
                'transaction_date' => $validated['sale_date'],
                'transaction_type' => 'sale',
                'stocktable' => 'sales',
                'reference_id' => $sale->id,
                'transaction_id' => $transaction->id,
                'narration' => "Stock removed via sale {$sale->reference_no}",
            ]);

            $cogs += ceil($quantity * $product->unit_cost); // Round up to whole number
        }

        // Journal Entries
        $receivableAccount = Account::where('account_code', '1005')->first();
        $salesRevenueAccount = Account::where('account_code', '4001')->first();
        $salesDiscountAccount = Account::where('account_code', '4003')->first();
        $taxesPayableAccount = Account::where('account_code', '2010')->first();
        $cogsAccount = Account::where('account_code', '5004')->first();
        $inventoryAccount = Account::where('account_code', '9001')->first();

        if (!$receivableAccount || !$salesRevenueAccount || !$cogsAccount || !$inventoryAccount) {
            throw new \Exception("Required accounts (1005, 4001, 5004, 9001) not found.");
        }

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $receivableAccount->id,
            'debit' => $grand_total,
            'credit' => 0,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $salesRevenueAccount->id,
            'debit' => 0,
            'credit' => $subtotal - $total_discount,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        if ($vat_amount > 0) {
            if (!$taxesPayableAccount) {
                throw new \Exception("Taxes Payable account (2010) not found.");
            }
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $taxesPayableAccount->id,
                'debit' => 0,
                'credit' => $vat_amount,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);
        }

        if ($total_discount > 0) {
            if (!$salesDiscountAccount) {
                throw new \Exception("Sales Discount account (4003) not found.");
            }
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $salesDiscountAccount->id,
                'debit' => 0,
                'credit' => $total_discount,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);
        }

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $cogsAccount->id,
            'debit' => $cogs,
            'credit' => 0,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $inventoryAccount->id,
            'debit' => 0,
            'credit' => $cogs,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        if ($total_paid > 0 && $validated['payment_account_id']) {
            $paymentAccount = Account::find($validated['payment_account_id']);
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $paymentAccount->id,
                'debit' => $total_paid,
                'credit' => 0,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $receivableAccount->id,
                'debit' => 0,
                'credit' => $total_paid,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);
        }

        DB::commit();
        $invoiceSetting = \App\Models\Settings\InvoiceSetting::first();
        if ($invoiceSetting && $invoiceSetting->print_invoice_after_saving) {
            return redirect()->route('backend.sales.show', $sale->id)->with('success', 'Sale created successfully.');
        }
        return redirect()->route('backend.sales.index')->with('success', 'Sale created successfully.');
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Sale Creation Error: ' . $e->getMessage());
        return back()->withErrors(['error' => 'Failed to create sale: ' . $e->getMessage()]);
    }
}




    public function getCustomerDue(Request $request)
{
    $customerId = $request->query('customer_id');
    $customer = Customer::find($customerId);
    $latestSale = Sale::where('customer_id', $customerId)->latest('sale_date')->first();
    return response()->json([
        'previous_due' => $customer ? $customer->due_amount : 0,
        'credit_limit' => $customer ? $customer->credit_limit : 0,
        'latest_sale_id' => $latestSale ? $latestSale->id : null,
    ]);
}

    public function edit($id)
    {
        $sale = Sale::with(['customer', 'saleItems.product.uomConversions.fromUom', 'saleItems.product.baseUom', 'saleItems.product.intermediateUom'])->findOrFail($id);
        $branches = Branch::all();
        $customers = Customer::all();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();

        // Check if the sale can be edited
        $latestSale = Sale::where('customer_id', $sale->customer_id)->latest('id')->first();



        $brands = Brand::get();
        $categories = Category::get();
        $sizes = Size::get();


        if ($sale->customer->email !== 'walking@gmail.com' && $latestSale->id !== $sale->id) {
            return redirect()->route('backend.sales.index')->with('error', 'Only the latest sale for this customer can be edited.');
        }

        return view('backend.pages.sales.edit', compact('sale', 'branches', 'customers', 'payment_accounts','categories','sizes','brands'));
    }





   public function update(Request $request, Sale $sale)
{
    $validated = $request->validate([
        'branch_id' => 'required|exists:branches,id',
        'customer_id' => 'required|exists:customers,id',
        'sale_date' => 'required|date',
        'reference_no' => 'nullable|unique:sales,reference_no,' . $sale->id,
        'product_id.*' => 'required|exists:products,id',
        'quantity.*' => 'required|numeric|min:0',
        'unit_price.*' => 'required|numeric|min:0',
        'discount.*' => 'nullable|numeric|min:0',
        'total_discount' => 'nullable|numeric|min:0',
        'vat_percentage' => 'nullable|numeric|min:0',
        'total_paid' => 'nullable|numeric|min:0',
        'payment_account_id' => 'nullable|exists:accounts,id',
        'narration' => 'nullable|string',
        'document' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
    ]);

    // Check if the sale can be edited
    $latestSale = Sale::where('customer_id', $validated['customer_id'])->latest('id')->first();
    // $customer = Customer::find($validated['customer_id']);
    // if ($customer->email !== 'walking@gmail.com' && $latestSale->id !== $sale->id) {
    //     return back()->withErrors(['error' => 'Only the latest sale for this customer can be edited.']);
    // }
    // Check if the sale can be edited
$customer = Customer::find($validated['customer_id']);
if (!$customer) {
    return back()->withErrors(['error' => 'Customer not found.']);
}

$latestSale = Sale::where('customer_id', $validated['customer_id'])
                    ->orderByDesc('id')
                    ->first();

if ($customer->email !== 'walking@gmail.com') {
    if ($latestSale && $latestSale->id !== $sale->id) {
        return back()->withErrors([
            'error' => 'Only the latest sale for this customer can be edited.'
        ]);
    }
}


    DB::beginTransaction();
    try {
        // Log input for debugging
        Log::info('Sale Update Input:', $request->all());

        $previous_due = $sale->previous_due; // Round up to whole number

        // Calculate subtotal, per-product discounts, and profit
        $subtotal = 0;
        $total_profit = 0;
        $total_qty = 0;

        foreach ($validated['quantity'] as $index => $quantity) {
            $total_qty += $quantity;
        }

        $total_discount = ceil($validated['total_discount'] ?? 0); // Round up to whole number
        $avg_discount = $total_qty > 0 ? ceil($total_discount / $total_qty) : 0; // Round up to whole number

        foreach ($validated['quantity'] as $index => $quantity) {
            $unit_price = $validated['unit_price'][$index]; // Round up to whole number
            $product = Product::find($validated['product_id'][$index]);
            $item_subtotal = (float)$quantity *(float) $unit_price; // Round up to whole number
            $subtotal += $item_subtotal;
            $total_profit += $quantity * ($unit_price - $product->unit_cost) - $avg_discount; // Round up to whole number
        }


        $subtotal = ceil($subtotal); // Round up to whole number


        $vat_amount = ($validated['vat_percentage'] ?? 0) > 0
            ? ceil(($subtotal - $total_discount) * ($validated['vat_percentage'] / 100)) // Round up to whole number
            : 0;
        $grand_total = ceil($subtotal - $total_discount + $vat_amount); // Round up to whole number
        $total_paid = ceil($validated['total_paid'] ?? 0); // Round up to whole number
        $total_payable = ceil($previous_due + $grand_total); // Round up to whole number

        // Tolerance check for current_due
        $tolerance = 5; // Define tolerance threshold (±5)
        $current_due = abs($total_payable - $total_paid) <= $tolerance
            ? 0
            : ceil($total_payable - $total_paid); // Round up to whole number

        // Credit limit check
        if ($current_due > $customer->credit_limit + 5) {
            throw new \Exception("Total due ($current_due) exceeds customer's credit limit ({$customer->credit_limit}).");
        }

        // Validate stock
        foreach ($validated['product_id'] as $index => $product_id) {
            $quantity = $validated['quantity'][$index];
            $originalSaleItem = $sale->saleItems->where('product_id', $product_id)->first();
            $originalQuantity = $originalSaleItem ? $originalSaleItem->quantity : 0;
            $additionalQuantity = $quantity - $originalQuantity;

            if ($additionalQuantity > 0) {
                $branchProduct = BranchProduct::where('branch_id', $validated['branch_id'])
                    ->where('product_id', $product_id)
                    ->first();
                if (!$branchProduct || $branchProduct->stock < $additionalQuantity) {
                    $product = Product::find($product_id);
                    throw new \Exception("Insufficient stock for product {$product->name}. Available: " . ($branchProduct ? $branchProduct->stock : 0));
                }
            }
        }

        // Restore original stock
        foreach ($sale->saleItems as $item) {
            $branchProduct = BranchProduct::where('branch_id', $sale->branch_id)
                ->where('product_id', $item->product_id)
                ->first();
            if ($branchProduct) {
                $branchProduct->increment('stock', $item->quantity);
            }
        }

        // Delete existing sale items and stock logs
        StockLog::where('reference_id', $sale->id)->where('transaction_type', 'sale')->delete();
        $sale->saleItems()->delete();

        // Update or store new document
        $document_path = $sale->document;
        if ($request->hasFile('document')) {
            if ($sale->document) {
                Storage::disk('public')->delete($sale->document);
            }
            $document_path = $request->file('document')->store('documents/sales', 'public');
        }

        // Update Transaction
        $transaction = Transaction::findOrFail($sale->transaction_id);
        $transaction->update([
            'reference_no' => $validated['reference_no'] ?? $transaction->reference_no,
            'transactable_type' => Customer::class,
            'transactable_id' => $validated['customer_id'],
            'transaction_date' => $validated['sale_date'],
            'gross_amount' => $grand_total,
            'net_amount' => $grand_total,
            'narration' => $validated['narration'],
            'branch_id' => $validated['branch_id'],
        ]);


      JournalEntry::where("transaction_id",$transaction->id)->delete();


        // Update Sale
        $sale->update([
            'branch_id' => $validated['branch_id'],
            'customer_id' => $validated['customer_id'],
            'reference_no' => $transaction->reference_no,
            'sale_date' => $validated['sale_date'],
            'previous_due' => $previous_due,
            'subtotal' => $subtotal,
            'total_discount' => $total_discount,
            'vat_amount' => $vat_amount,
            'grand_total' => $grand_total,
            'total_payable' => $total_payable,
            'total_paid' => $total_paid,
            'current_due' => $current_due,
            'payment_account_id' => $validated['payment_account_id'] ?? null,
            'narration' => $validated['narration'],
            'document' => $document_path,
            'total_profit' => $total_profit,
        ]);

        // Create new Sale Items and Stock Logs
        $cogs = 0;
        foreach ($validated['product_id'] as $index => $product_id) {
            $quantity = $validated['quantity'][$index];
            $unit_price = $validated['unit_price'][$index] ?? 0; // Round up to whole number
            $discount = $avg_discount; // Round up to whole number
            $product = Product::find($product_id);
            $item_subtotal = $quantity * $unit_price; // Round up to whole number
            $sub_total = $item_subtotal;
            $profit = $quantity * ($unit_price - $product->unit_cost) - $discount; // Round up to whole number

            $saleItem = SaleItem::create([
                'sale_id' => $sale->id,
                'branch_id' => $validated['branch_id'],
                'product_id' => $product_id,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'discount' => $discount,
                'sub_total' => $sub_total,
                'profit' => $profit,
            ]);

            // Update stock
            $branchProduct = BranchProduct::where('branch_id', $validated['branch_id'])
                ->where('product_id', $product_id)
                ->first();
            $branchProduct->decrement('stock', $quantity);

            // Create StockLog
            StockLog::create([
                'branch_id' => $validated['branch_id'],
                'product_id' => $product_id,
                'stock_in' => 0,
                'stock_out' => $quantity,
                'transaction_date' => $validated['sale_date'],
                'transaction_type' => 'sale',
                'stocktable' => 'sales',
                'reference_id' => $sale->id,
                'transaction_id' => $transaction->id,
                'narration' => "Stock removed via sale {$sale->reference_no}",
            ]);

            $cogs += ceil($quantity * $product->unit_cost); // Round up to whole number
        }

        // Create new Journal Entries
        $receivableAccount = Account::where('account_code', '1005')->first();
        $salesRevenueAccount = Account::where('account_code', '4001')->first();
        $salesDiscountAccount = Account::where('account_code', '4003')->first();
        $taxesPayableAccount = Account::where('account_code', '2010')->first();
        $cogsAccount = Account::where('account_code', '5004')->first();
        $inventoryAccount = Account::where('account_code', '9001')->first();

        if (!$receivableAccount || !$salesRevenueAccount || !$cogsAccount || !$inventoryAccount) {
            throw new \Exception("Required accounts (1005, 4001, 5004, 9001) not found.");
        }

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $receivableAccount->id,
            'debit' => $grand_total,
            'credit' => 0,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $salesRevenueAccount->id,
            'debit' => 0,
            'credit' => $subtotal - $total_discount,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        if ($vat_amount > 0) {
            if (!$taxesPayableAccount) {
                throw new \Exception("Taxes Payable account (2010) not found.");
            }
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $taxesPayableAccount->id,
                'debit' => 0,
                'credit' => $vat_amount,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);
        }

        if ($total_discount > 0) {
            if (!$salesDiscountAccount) {
                throw new \Exception("Sales Discount account (4003) not found.");
            }
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $salesDiscountAccount->id,
                'debit' => 0,
                'credit' => $total_discount,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);
        }

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $cogsAccount->id,
            'debit' => $cogs,
            'credit' => 0,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        JournalEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $inventoryAccount->id,
            'debit' => 0,
            'credit' => $cogs,
            'entry_date' => $validated['sale_date'],
            'branch_id' => $validated['branch_id'],
            'reference_type' => 'Sale',
            'reference_id' => $sale->id,
        ]);

        if ($total_paid > 0 && $validated['payment_account_id']) {
            $paymentAccount = Account::find($validated['payment_account_id']);
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $paymentAccount->id,
                'debit' => $total_paid,
                'credit' => 0,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $receivableAccount->id,
                'debit' => 0,
                'credit' => $total_paid,
                'entry_date' => $validated['sale_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
            ]);
        }

        DB::commit();
        return redirect()->route('backend.sales.index')->with('success', 'Sale updated successfully.');
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Sale Update Error: ' . $e->getMessage());
        return back()->withErrors(['error' => 'Failed to update sale: ' . $e->getMessage()]);
    }
}


   public function destroy(Sale $sale)
{
    try {
        DB::beginTransaction();


        // Delete related sale items and restore stock
        foreach ($sale->saleItems as $item) {
            $product = Product::find($item->product_id);
            if ($product) {


                BranchProduct::where('branch_id', $sale->branch->id)
                        ->where('product_id', $product->id)
                        ->increment('stock', abs($item->quantity));
            }
        }



         $transaction = Transaction::find($sale->transaction_id);


        $sale_id = $sale->id;
        // Delete the sale
        $sale->delete();


        $transaction->delete();

        $stock_log = StockLog::where("reference_id",$sale_id)->first();
        $stock_log->delete();
        DB::commit();

        return redirect()->route('backend.sales.index')->with('success', 'Sale and associated transaction deleted successfully.');
    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->route('backend.sales.index')->with('error', 'Failed to delete sale: ' . $e->getMessage());
    }
}


public function searchProducts(Request $request)
{
    $query = trim($request->query('query', ''));
    $categoryId = $request->query('category_id');
    $sizeId = $request->query('size_id');
    $branchId = $request->query('branch_id');
    $brand_id = $request->query('brand_id');
    $withPagination = $request->query('with_pagination', false);
    $page = $request->query('page', 1);
    $perPage = $request->query('per_page', 12);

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


    // Apply category filter
    if ($categoryId && $categoryId != "get_all") {
        $productsQuery->where('category_id', $categoryId);
    }

    // Apply size filter
    if ($sizeId && $sizeId != "get_all") {
        $productsQuery->where('size_id', $sizeId);
    }

    // Apply brand filter
    if ($brand_id && $brand_id != "get_all") {
        $productsQuery->where('brand_id', $brand_id);
    }

    // Check if pagination is requested
    if ($withPagination) {
        $products = $productsQuery
            ->with(['baseUom', 'intermediateUom', 'size', 'uomConversions.fromUom', 'brand','category'])
            ->get() // first get all
            ->filter(function ($product) use ($branchId) {
                // Skip if no stock
                $stock = $product->stockForBranch($branchId ?? Branch::first()->id);
                return $stock > 0;
            })
            ->map(function ($product) use ($branchId) {
                $conv = $product->uomConversions->first();
                return [
                    'id' => $product->id,
                    'name' => $product->name . " - " . $product->brand?->name,
                    'sku' => $product->product_code,
                    'selling_price' => $product->unit_price ?? 0,
                    'conversion_factor' => $conv->conversion_factor ?? 1,
                    'where_factor' => $conv->where_factor ?? 1,
                    'base_conversion_factor' => $conv->base_conversion_factor ?? 1,
                    'base_uom' => $product->baseUom->name ?? 'Unit',
                    'intermediate_uom' => $product->intermediateUom->name ?? 'Unit',
                    'from_uom' => $conv?->fromUom?->name ?? 'Unit',
                    'image' => $product->image,
                      'category'=>$product->category->name,
                    'available_stock' => $product->stockForBranch($branchId ?? Branch::first()->id),
                ];
            })
            ->values(); // reindex collection

        // manually paginate filtered result
        $paginated = $products->forPage($page, $perPage);
        return response()->json([
            'success' => true,
            'data' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $products->count(),
                'last_page' => ceil($products->count() / $perPage),
                'data' => $paginated->values()
            ]
        ]);
    } else {
        // Non-paginated
        $products = $productsQuery
            ->with(['baseUom', 'intermediateUom', 'size', 'uomConversions.fromUom', 'brand','category'])
            ->get()
            ->filter(function ($product) use ($branchId) {
                $stock = $product->stockForBranch($branchId ?? Branch::first()->id);
                return $stock > 0;
            })
            ->map(function ($product) use ($branchId) {
                $conv = $product->uomConversions->first();
                return [
                    'id' => $product->id,
                    'name' => $product->name . " - " . $product->brand?->name,
                    'sku' => $product->product_code,
                    'selling_price' => $product->unit_price ?? 0,
                    'unit_cost' => $product->unit_cost ?? 0,
                    'conversion_factor' => $conv->conversion_factor ?? 1,
                    'where_factor' => $conv->where_factor ?? 1,
                    'base_conversion_factor' => $conv->base_conversion_factor ?? 1,
                    'base_uom' => $product->baseUom->name ?? 'Unit',
                    'intermediate_uom' => $product->intermediateUom->name ?? 'Unit',
                    'from_uom' => $conv?->fromUom?->name ?? 'Unit',
                    'image' => $product->image,
                    'category'=>$product->category->name,
                    'available_stock' => floor($product->stockForBranch($branchId ?? Branch::first()->id)),
                ];
            })
            ->values();

        if ($products->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No products found.',
                'data' => []
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }
}




    public function printInvoice($id)
    {
        $sale = Sale::with(['customer', 'branch', 'saleItems.product', 'paymentAccount'])->findOrFail($id);

        // Ensure necessary models are loaded for access in the view
        $customer = $sale->customer;
        $branch = $sale->branch;

        $invoiceSetting = \App\Models\Settings\InvoiceSetting::first();

        // Pass the loaded data to the invoice view
        return view('backend.pages.sales.print.sale_invoice', compact('sale', 'customer', 'branch','invoiceSetting'));
    }


    public function printChalan($id)
    {
        $sale = Sale::with(['customer', 'branch', 'saleItems.product'])->findOrFail($id);

        // Ensure necessary models are loaded for access in the view
        $customer = $sale->customer;
        $branch = $sale->branch;
                $invoiceSetting = \App\Models\Settings\InvoiceSetting::first();


        // The challan view typically excludes pricing, focusing on quantity and product description.
        return view('backend.pages.sales.print.delivery_chalan', compact('sale', 'customer', 'branch', 'invoiceSetting'));
    }


    public function printInvoiceWithChalan($id)
    {
        $sale = Sale::with(['customer', 'branch', 'saleItems.product'])->findOrFail($id);

        // Ensure necessary models are loaded for access in the view
        $customer = $sale->customer;
        $branch = $sale->branch;
                $invoiceSetting = \App\Models\Settings\InvoiceSetting::first();


        // The challan view typically excludes pricing, focusing on quantity and product description.
        return view('backend.pages.sales.print.invoice_with_calan', compact('sale', 'customer', 'branch', 'invoiceSetting'));
    }


}
