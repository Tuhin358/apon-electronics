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
use App\Models\Sale\SaleReturn;
use App\Models\Sale\SaleReturnItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SaleReturnController extends Controller
{
    public function index()
    {
        $saleReturns = SaleReturn::with(['customer', 'branch'])->latest()->paginate(20);
        return view('backend.pages.sale_returns.index', compact('saleReturns'));
    }

    public function create(Request $request)
    {
        $sales = Sale::with('customer')->get();
        
         $customers  = Customer::all();
        $sale = null;
        $paymentAccounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        if ($request->has('sale_id')) {
            $sale = Sale::with([
                'saleItems.product' => function ($query) {
                    $query->with(['baseUom', 'intermediateUom', 'uomConversion.fromUom']);
                },
                'customer',
            ])->findOrFail($request->sale_id);
        }
        return view('backend.pages.sale_returns.create', compact('sales', 'sale', 'paymentAccounts','customers'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'original_sale_id' => 'required|exists:sales,id',
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'required|exists:customers,id',
            'sale_date' => 'required|date',
            'reference_no' => 'nullable|string|max:255',
            'subtotal' => 'required|numeric|min:'.PHP_INT_MAX * -1,
            'total_discount' => 'nullable|numeric|min:0',
            'vat_percentage' => 'nullable|numeric|min:0',
            'total_refunded' => 'required|numeric|min:0',
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:'.PHP_INT_MAX * -1,
            'unit_price.*' => 'required|numeric|min:0',
            'discount.*' => 'nullable|numeric|min:0',
            'total_after_discount.*' => 'required|numeric',
            'narration' => 'nullable|string',
            'document' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
            'account_id' => 'required_if:total_refunded,>,0|exists:accounts,id',
        ]);

        if ($request->total_refunded > 0 && !$request->account_id) {
            throw ValidationException::withMessages([
                'account_id' => ['Please select a Cash/Bank Account for the refund amount.'],
            ]);
        }

        $totalReturnItems = collect($request->quantity)->filter(fn($q) => $q < 0)->count();
        if ($totalReturnItems === 0) {
            return redirect()->back()->withInput()->with('error', 'Please return at least one item.');
        }

        $sale = Sale::with('saleItems')->findOrFail($request->original_sale_id);
        foreach ($request->product_id as $index => $productId) {
            $returnQty = (float) ($request->quantity[$index] ?? 0);
            if ($returnQty < 0) {
                $saleItem = $sale->saleItems->where('product_id', $productId)->first();
                if (!$saleItem || abs($returnQty) > $saleItem->quantity) {
                    throw ValidationException::withMessages([
                        "quantity.$index" => ["Return quantity for product ID $productId exceeds original sale quantity."],
                    ]);
                }
            }
        }

        DB::beginTransaction();
        try {
            $returnReferenceNo = $this->generateReturnReferenceNo();
            $branchId = $request->branch_id;
            $returnDate = $request->sale_date;
            $totalReturnValue = (float) $request->subtotal;
            $totalRefunded = (float) $request->total_refunded;
            $customerId = $request->customer_id;
            $narration = $request->narration;


            $accounts = Account::whereIn('account_code', ['1005', '4002', '9001', '5004'])
                ->pluck('id', 'account_code');
            $accountsReceivableId = $accounts['1005'] ?? null;
            $salesReturnsId = $accounts['4002'] ?? null;
            $inventoryAssetId = $accounts['9001'] ?? null;
            $cogsAccountId = $accounts['5004'] ?? null;
            $refundAccountId = $request->account_id;


            if (!$accountsReceivableId || !$salesReturnsId || !$inventoryAssetId || !$cogsAccountId) {
                throw new \Exception('Required fixed accounts not found in COA.');
            }

            $totalAfterDiscountSum = array_sum($request->total_after_discount);
            $vatAmount = $totalAfterDiscountSum * ($request->vat_percentage / 100);
            $grandTotal = $totalAfterDiscountSum + $vatAmount - ($request->total_discount ?? 0);



            $transaction = Transaction::create([
                'reference_no' => $returnReferenceNo,
                'transactable_id' => $customerId,
                'transactable_type' => Customer::class,
                'reference_type' => SaleReturn::class,
                'transaction_date' => $returnDate,
                'transaction_type' => 'Sale Return',
                'gross_amount' => abs($grandTotal),
                'net_amount' => abs($grandTotal),
                'narration' => $narration,
                'status' => 'completed',
                'branch_id' => $branchId,
            ]);



            $saleReturn = SaleReturn::create([
                'sale_id' => $request->original_sale_id,
                'transaction_id' => $transaction->id,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'return_date' => $returnDate,
                'reference_no' => $request->reference_no,
                'subtotal' => $totalReturnValue,
                'total_discount' => $request->total_discount ?? 0,
                'vat_percentage' => $request->vat_percentage ?? 0,
                'vat_amount' => $vatAmount,
                'grand_total' => $grandTotal,
                'total_refunded' => $totalRefunded,
                'account_id' => $refundAccountId,
                'credit_amount' => max(0, abs($grandTotal) - $totalRefunded),
                'narration' => $narration,
                'document' => $request->file('document') ? $request->file('document')->store('documents/sale_returns') : null,
            ]);

            $transaction->reference_id = $saleReturn->id;
            $transaction->save();

            $inventoryCost = 0;
            foreach ($request->product_id as $index => $productId) {
                $returnQuantity = (float) ($request->quantity[$index] ?? 0);
                $unitPrice = (float) ($request->unit_price[$index] ?? 0);
                $discount = (float) ($request->discount[$index] ?? 0);
                if ($returnQuantity < 0) {
                    $totalAfterDiscount = ($returnQuantity * $unitPrice) - $discount;
                    $product = Product::findOrFail($productId);
                    $unitCost = $product->unit_cost ?? 0;
                    $inventoryCost += abs($returnQuantity) * $unitCost;

                    $saleItem = $sale->saleItems->where('product_id', $productId)->first();

                    SaleReturnItem::create([
                        'sale_return_id' => $saleReturn->id,
                        'sale_item_id' => $saleItem->id,
                        'product_id' => $productId,
                        'quantity' => $returnQuantity,
                        'unit_price' => $unitPrice,
                        'discount' => $discount,
                        'sub_total' => $totalAfterDiscount,
                    ]);

                    StockLog::create([
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'stock_in' => abs($returnQuantity),
                        'stock_out' => 0.00,
                        'transaction_date' => $returnDate,
                        'transaction_type' => 'Sale Return',
                        'stocktable' => 'sale_returns',
                        'reference_id' => $saleReturn->id,
                        'narration' => 'Stock in due to Sale Return ' . $returnReferenceNo,
                        'transaction_id' => $transaction->id,
                    ]);

                    BranchProduct::where('branch_id', $branchId)
                        ->where('product_id', $productId)
                        ->increment('stock', abs($returnQuantity));
                }
            }




            // Journal Entries
            // 1. Debit Sales Returns and Allowances
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $salesReturnsId,
                'debit' => abs($totalAfterDiscountSum),
                'credit' => 0.00,
                'entry_date' => $returnDate,
                'entry_narration' => 'DEBIT: Sales Returns for Sale Return (Ref: ' . $returnReferenceNo . ')',
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);



            // 2. Credit Accounts Receivable
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $accountsReceivableId,
                'debit' => 0.00,
                'credit' => abs($grandTotal),
                'entry_date' => $returnDate,
                'entry_narration' => 'CREDIT: AR for Sale Return (Ref: ' . $returnReferenceNo . ')',
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);




            // 3. Debit Inventory
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $inventoryAssetId,
                'debit' => $inventoryCost,
                'credit' => 0.00,
                'entry_date' => $returnDate,
                'entry_narration' => 'DEBIT: Inventory for Sale Return (Cost: ' . number_format($inventoryCost, 2) . ') ' . $returnReferenceNo,
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);

            // 4. Credit COGS
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $cogsAccountId,
                'debit' => 0.00,
                'credit' => $inventoryCost,
                'entry_date' => $returnDate,
                'entry_narration' => 'CREDIT: COGS for Sale Return (Ref: ' . $returnReferenceNo . ')',
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);

            // 5. Refund (if applicable)
            if ($totalRefunded > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $refundAccountId,
                    'debit' => 0.00,
                    'credit' => $totalRefunded,
                    'entry_date' => $returnDate,
                    'entry_narration' => 'CREDIT: Cash/Bank for refund paid for Sale Return ' . $returnReferenceNo,
                    'branch_id' => $branchId,
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                ]);

                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $accountsReceivableId,
                    'debit' => $totalRefunded,
                    'credit' => 0.00,
                    'entry_date' => $returnDate,
                    'entry_narration' => 'DEBIT: AR - Refund Paid (Ref: ' . $returnReferenceNo . ')',
                    'branch_id' => $branchId,
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                ]);
            }



            DB::commit();
            return redirect()->route('backend.sale_returns.index')
                ->with('success', 'Sale Return ' . $returnReferenceNo . ' created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sale Return Failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Sale Return failed: ' . $e->getMessage());
        }
    }

    public function edit(SaleReturn $saleReturn)
    {
        $sales = Sale::with('customer')->get();
        $sale = Sale::with([
            'saleItems.product' => function ($query) {
                $query->with(['baseUom', 'intermediateUom', 'uomConversion.fromUom']);
            },
            'customer',
        ])->findOrFail($saleReturn->sale_id);
        $paymentAccounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        return view('backend.pages.sale_returns.edit', compact('saleReturn', 'sales', 'sale', 'paymentAccounts'));
    }

    public function update(Request $request, SaleReturn $saleReturn)
    {
        $request->validate([
            'original_sale_id' => 'required|exists:sales,id',
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'required|exists:customers,id',
            'sale_date' => 'required|date',
            'reference_no' => 'nullable|string|max:255',
            'subtotal' => 'required|numeric|min:'.PHP_INT_MAX * -1,
            'total_discount' => 'nullable|numeric|min:0',
            'vat_percentage' => 'nullable|numeric|min:0',
            'total_refunded' => 'required|numeric|min:0',
            'product_id.*' => 'required|exists:products,id',
            'quantity.*' => 'required|numeric|min:'.PHP_INT_MAX * -1,
            'unit_price.*' => 'required|numeric|min:0',
            'discount.*' => 'nullable|numeric|min:0',
            'total_after_discount.*' => 'required|numeric',
            'narration' => 'nullable|string',
            'document' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
            'account_id' => 'required_if:total_refunded,>,0|exists:accounts,id',
        ]);

        if ($request->total_refunded > 0 && !$request->account_id) {
            throw ValidationException::withMessages([
                'account_id' => ['Please select a Cash/Bank Account for the refund amount.'],
            ]);
        }

        $totalReturnItems = collect($request->quantity)->filter(fn($q) => $q < 0)->count();
        if ($totalReturnItems === 0) {
            return redirect()->back()->withInput()->with('error', 'Please return at least one item.');
        }

        $sale = Sale::with('saleItems')->findOrFail($request->original_sale_id);
        foreach ($request->product_id as $index => $productId) {
            $returnQty = (float) ($request->quantity[$index] ?? 0);
            if ($returnQty < 0) {
                $saleItem = $sale->saleItems->where('product_id', $productId)->first();
                if (!$saleItem || abs($returnQty) > $saleItem->quantity) {
                    throw ValidationException::withMessages([
                        "quantity.$index" => ["Return quantity for product ID $productId exceeds original sale quantity."],
                    ]);
                }
            }
        }

        DB::beginTransaction();
        try {
            JournalEntry::where('transaction_id', $saleReturn->transaction_id)->delete();
            StockLog::where('transaction_id', $saleReturn->transaction_id)->delete();
            foreach ($saleReturn->saleReturnItems as $item) {
                BranchProduct::where('branch_id', $saleReturn->branch_id)
                    ->where('product_id', $item->product_id)
                    ->decrement('stock', abs($item->quantity));
            }
            $saleReturn->saleReturnItems()->delete();

            $branchId = $request->branch_id;
            $returnDate = $request->sale_date;
            $totalReturnValue = (float) $request->subtotal;
            $totalRefunded = (float) $request->total_refunded;
            $customerId = $request->customer_id;
            $narration = $request->narration;

            $accounts = Account::whereIn('account_code', ['1005', '4002', '9001', '5004'])
                ->pluck('id', 'account_code');
            $accountsReceivableId = $accounts['1005'] ?? null;
            $salesReturnsId = $accounts['4002'] ?? null;
            $inventoryAssetId = $accounts['9001'] ?? null;
            $cogsAccountId = $accounts['5004'] ?? null;
            $refundAccountId = $request->account_id;

            if (!$accountsReceivableId || !$salesReturnsId || !$inventoryAssetId || !$cogsAccountId) {
                throw new \Exception('Required fixed accounts not found in COA.');
            }

            $totalAfterDiscountSum = array_sum($request->total_after_discount);
            $vatAmount = $totalAfterDiscountSum * ($request->vat_percentage / 100);
            $grandTotal = $totalAfterDiscountSum + $vatAmount - ($request->total_discount ?? 0);

            $transaction = Transaction::findOrFail($saleReturn->transaction_id);
            $transaction->update([
                'transactable_id' => $customerId,
                'transactable_type' => Customer::class,
                'transaction_date' => $returnDate,
                'gross_amount' => abs($grandTotal),
                'net_amount' => abs($grandTotal),
                'narration' => $narration,
                'status' => 'completed',
                'branch_id' => $branchId,
            ]);

            $saleReturn->update([
                'sale_id' => $request->original_sale_id,
                'branch_id' => $branchId,
                'customer_id' => $customerId,
                'return_date' => $returnDate,
                'reference_no' => $request->reference_no,
                'subtotal' => $totalReturnValue,
                'total_discount' => $request->total_discount ?? 0,
                'vat_percentage' => $request->vat_percentage ?? 0,
                'vat_amount' => $vatAmount,
                'grand_total' => $grandTotal,
                'total_refunded' => $totalRefunded,
                'account_id' => $refundAccountId,
                'credit_amount' => max(0, abs($grandTotal) - $totalRefunded),
                'narration' => $narration,
                'document' => $request->file('document') ? $request->file('document')->store('documents/sale_returns') : $saleReturn->document,
            ]);

            $inventoryCost = 0;
            foreach ($request->product_id as $index => $productId) {
                $returnQuantity = (float) ($request->quantity[$index] ?? 0);
                $unitPrice = (float) ($request->unit_price[$index] ?? 0);
                $discount = (float) ($request->discount[$index] ?? 0);
                if ($returnQuantity < 0) {
                    $totalAfterDiscount = ($returnQuantity * $unitPrice) - $discount;
                    $product = Product::findOrFail($productId);
                    $unitCost = $product->unit_cost ?? 0;
                    $inventoryCost += abs($returnQuantity) * $unitCost;

                    $saleItem = $sale->saleItems->where('product_id', $productId)->first();

                    SaleReturnItem::create([
                        'sale_return_id' => $saleReturn->id,
                        'sale_item_id' => $saleItem->id,
                        'product_id' => $productId,
                        'quantity' => $returnQuantity,
                        'unit_price' => $unitPrice,
                        'discount' => $discount,
                        'sub_total' => $totalAfterDiscount,
                    ]);

                    StockLog::create([
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'stock_in' => abs($returnQuantity),
                        'stock_out' => 0.00,
                        'transaction_date' => $returnDate,
                        'transaction_type' => 'Sale Return',
                        'stocktable' => 'sale_returns',
                        'reference_id' => $saleReturn->id,
                        'narration' => 'Stock in due to Sale Return ' . $saleReturn->reference_no,
                        'transaction_id' => $transaction->id,
                    ]);

                    BranchProduct::where('branch_id', $branchId)
                        ->where('product_id', $productId)
                        ->increment('stock', abs($returnQuantity));
                }
            }

            // Journal Entries
            // 1. Debit Sales Returns and Allowances
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $salesReturnsId,
                'debit' => abs($totalAfterDiscountSum),
                'credit' => 0.00,
                'entry_date' => $returnDate,
                'entry_narration' => 'DEBIT: Sales Returns for Sale Return (Ref: ' . $saleReturn->reference_no . ')',
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);

            // 2. Credit Accounts Receivable
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $accountsReceivableId,
                'debit' => 0.00,
                'credit' => abs($grandTotal),
                'entry_date' => $returnDate,
                'entry_narration' => 'CREDIT: AR for Sale Return (Ref: ' . $saleReturn->reference_no . ')',
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);

            // 3. Debit Inventory
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $inventoryAssetId,
                'debit' => $inventoryCost,
                'credit' => 0.00,
                'entry_date' => $returnDate,
                'entry_narration' => 'DEBIT: Inventory for Sale Return (Cost: ' . number_format($inventoryCost, 2) . ') ' . $saleReturn->reference_no,
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);

            // 4. Credit COGS
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $cogsAccountId,
                'debit' => 0.00,
                'credit' => $inventoryCost,
                'entry_date' => $returnDate,
                'entry_narration' => 'CREDIT: COGS for Sale Return (Ref: ' . $saleReturn->reference_no . ')',
                'branch_id' => $branchId,
                'reference_type' => SaleReturn::class,
                'reference_id' => $saleReturn->id,
            ]);

            // 5. Refund (if applicable)
            if ($totalRefunded > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $refundAccountId,
                    'debit' => 0.00,
                    'credit' => $totalRefunded,
                    'entry_date' => $returnDate,
                    'entry_narration' => 'CREDIT: Cash/Bank for refund paid for Sale Return ' . $saleReturn->reference_no,
                    'branch_id' => $branchId,
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                ]);

                JournalEntry::create([
                    'transaction_id' => $transaction->id,
                    'account_id' => $accountsReceivableId,
                    'debit' => $totalRefunded,
                    'credit' => 0.00,
                    'entry_date' => $returnDate,
                    'entry_narration' => 'DEBIT: AR - Refund Paid (Ref: ' . $saleReturn->reference_no . ')',
                    'branch_id' => $branchId,
                    'reference_type' => SaleReturn::class,
                    'reference_id' => $saleReturn->id,
                ]);
            }

            DB::commit();
            return redirect()->route('backend.sale_returns.index')
                ->with('success', 'Sale Return ' . $saleReturn->reference_no . ' updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sale Return Update Failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Sale Return update failed: ' . $e->getMessage());
        }
    }

    public function destroy(SaleReturn $saleReturn)
    {
        DB::beginTransaction();
        try {
            JournalEntry::where('transaction_id', $saleReturn->transaction_id)->delete();
            StockLog::where('transaction_id', $saleReturn->transaction_id)->delete();
            foreach ($saleReturn->saleReturnItems as $item) {
                BranchProduct::where('branch_id', $saleReturn->branch_id)
                    ->where('product_id', $item->product_id)
                    ->decrement('stock', abs($item->quantity));
            }
            $saleReturn->saleReturnItems()->delete();

            $saleReturn->delete();
            $saleReturn->transaction()->delete();


            DB::commit();
            return redirect()->route('backend.sale_returns.index')
                ->with('success', 'Sale Return deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Sale Return Deletion Failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->with('error', 'Sale Return deletion failed: ' . $e->getMessage());
        }
    }

    public function getSaleDetails(Request $request)
    {
        $request->validate([
            'reference_no' => 'required|string|exists:sales,reference_no',
        ]);

        try {
            $sale = Sale::with([
                'saleItems.product' => function ($query) {
                    $query->with(['baseUom', 'intermediateUom', 'uomConversion.fromUom']);
                },
                'customer',
            ])->where('reference_no', $request->reference_no)->firstOrFail();

            return response()->json([
                'sale' => $sale,
                'sale_items' => $sale->saleItems,
                'customer' => $sale->customer,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error fetching sale details: ' . $e->getMessage()], 500);
        }
    }

    private function generateReturnReferenceNo()
    {
        $count = SaleReturn::whereDate('created_at', now()->toDateString())->count() + 1;
        return 'SR-' . now()->format('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}

