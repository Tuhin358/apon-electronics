<?php
// app/Http/Controllers/Backend/DirectSaleReturnController.php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\branch\Branch;
use App\Models\Product\Product;
use App\Models\Sale\Sale;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\Product\BranchProduct;
use App\Models\Stock\StockLog;
use App\Models\Sale\DirectSaleReturn;
use App\Models\Sale\DirectSaleReturnItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Product\Category;


class DirectSaleReturnController extends Controller
{
    public function index()
    {
        $returns = DirectSaleReturn::with(['customer', 'branch'])->latest()->paginate(20);
        return view('backend.pages.direct_sale_returns.index', compact('returns'));
    }

    public function create()
    {
        $customers = Customer::orderBy('name')->get();
        $paymentAccounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
                $categories = Category::get();

        return view('backend.pages.direct_sale_returns.create', compact('customers', 'paymentAccounts','categories'));
    }

    public function getCustomerSales(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'sale_ids'    => 'nullable|array',
            'sale_ids.*'  => 'exists:sales,id',
            'all_sales'   => 'nullable|in:1,0'
        ]);

        $customer = Customer::findOrFail($request->customer_id);
        $query = Sale::with(['saleItems.product' => function ($q) {
            $q->with(['baseUom', 'intermediateUom', 'uomConversion.fromUom']);
        }])->where('customer_id', $customer->id);

        $sale_data =  $query->get();
        $sales = $request->all_sales
            ? $query->get()
            : $query->whereIn('id', $request->sale_ids ?? [])->get();

        return response()->json([
            'customer'    => $customer,
            'sales'       => $sale_data,
            'sale_items'  => $sales->pluck('saleItems')->flatten()
        ]);
    }

    public function store(Request $request)
    {
        // ====================== VALIDATION ======================
        $request->validate([
            'customer_id'     => 'required|exists:customers,id',
            'branch_id'       => 'required|exists:branches,id',
            'return_date'     => 'required|date',
            'reference_no'    => 'nullable|string|max:255',
            'subtotal'        => 'required|numeric',
            'total_discount'  => 'nullable|numeric|min:0',
            'vat_percentage'  => 'nullable|numeric|min:0',
            'total_refunded'  => 'required|numeric|min:0',

            'product_id.*'           => 'required|exists:products,id',
            'quantity.*'             => 'required|numeric|lte:0', // negative or zero
            'unit_price.*'           => 'required|numeric|min:0',
            'discount.*'             => 'nullable|numeric|min:0',
            'total_after_discount.*' => 'required|numeric',

            'narration'  => 'nullable|string',
            'document'   => 'nullable|file|mimes:pdf,jpg,png|max:2048',

            'account_id' => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->total_refunded > 0 && !$value) {
                        $fail('Refund account is required when refund amount is greater than 0.');
                    }
                },
            ],
        ]);
        // Dynamic: Refund cannot exceed Grand Total
        $totalAfterDiscountSum = collect($request->total_after_discount)->sum(fn($v) => abs($v));
        $vatAmount = $totalAfterDiscountSum * ($request->vat_percentage / 100);
        $grandTotal = $totalAfterDiscountSum + $vatAmount - ($request->total_discount ?? 0);
        $absGrandTotal = abs($grandTotal);


        if ($request->total_refunded > $absGrandTotal) {
            throw ValidationException::withMessages([
                'total_refunded' => "Refund cannot exceed return total: $absGrandTotal"
            ]);
        }

        // ====================== TRANSACTION ======================
        DB::beginTransaction();
        try {
            $referenceNo   = $this->generateReferenceNo();
            $branchId      = $request->branch_id;
            $returnDate    = $request->return_date;
            $customerId    = $request->customer_id;
            $narration     = $request->narration;

            // Required Accounts
            $accounts = Account::whereIn('account_code', ['1005', '4002', '9001', '5004'])
                ->pluck('id', 'account_code');

            $accountsReceivableId = $accounts['1005'] ?? null; // AR
            $salesReturnsId       = $accounts['4002'] ?? null; // Sales Return
            $inventoryAssetId     = $accounts['9001'] ?? null; // Inventory
            $cogsAccountId        = $accounts['5004'] ?? null; // COGS
            $refundAccountId      = $request->account_id;

            if (!$accountsReceivableId || !$salesReturnsId || !$inventoryAssetId || !$cogsAccountId) {
                throw new \Exception('Required accounts not found.');
            }

            // Transaction
            $transaction = Transaction::create([
                'reference_no'       => $referenceNo,
                'transactable_id'    => $customerId,
                'transactable_type'  => Customer::class,
                'reference_type'     => DirectSaleReturn::class,
                'transaction_date'   => $returnDate,
                'transaction_type'   => 'Direct Sale Return',
                'gross_amount'       => $absGrandTotal,
                'net_amount'         => $absGrandTotal,
                'narration'          => $narration,
                'status'             => 'completed',
                'branch_id'          => $branchId,
            ]);

            // Direct Sale Return
            $directReturn = DirectSaleReturn::create([
                'transaction_id'   => $transaction->id,
                'branch_id'        => $branchId,
                'customer_id'      => $customerId,
                'return_date'      => $returnDate,
                'reference_no'     => $referenceNo,
                'subtotal'         => abs($request->subtotal),
                'total_discount'   => $request->total_discount ?? 0,
                'vat_percentage'   => $request->vat_percentage ?? 0,
                'vat_amount'       => $vatAmount,
                'grand_total'      => $grandTotal,
                'total_refunded'   => $request->total_refunded,
                'account_id'       => $refundAccountId,
                'credit_amount'    => max(0, $absGrandTotal - $request->total_refunded),
                'narration'        => $narration,
                'document'         => $request->file('document')
                    ? $request->file('document')->store('documents/direct_returns')
                    : null,
            ]);

            $transaction->reference_id = $directReturn->id;
            $transaction->save();

            // ====================== ITEMS & STOCK ======================
            $inventoryCost = 0;

            foreach ($request->product_id as $index => $productId) {
                $returnQty = abs($request->quantity[$index]);

                // Skip zero return
                if ($returnQty <= 0) {
                    continue;
                }

                $unitPrice = $request->unit_price[$index];
                $discount  = $request->discount[$index] ?? 0;
                $rowTotal  = ($returnQty * $unitPrice) - $discount;

                $product   = Product::findOrFail($productId);
                $unitCost  = $product->unit_cost ?? 0;
                $inventoryCost += $returnQty * $unitCost;

                // Return Item
                DirectSaleReturnItem::create([
                    'direct_sale_return_id' => $directReturn->id,
                    'product_id'            => $productId,
                    'quantity'              => -$returnQty,
                    'unit_price'            => $unitPrice,
                    'discount'              => $discount,
                    'sub_total'             => -$rowTotal,
                ]);

                // Stock Log
                StockLog::create([
                    'branch_id'         => $branchId,
                    'product_id'        => $productId,
                    'stock_in'          => $returnQty,
                    'stock_out'         => 0,
                    'transaction_date'  => $returnDate,
                    'transaction_type'  => 'Direct Sale Return',
                    'stocktable'        => 'direct_sale_returns',
                    'reference_id'      => $directReturn->id,
                    'narration'         => 'Direct Return: ' . $referenceNo,
                    'transaction_id'    => $transaction->id,
                ]);

                // Update Branch Stock
                BranchProduct::where('branch_id', $branchId)
                    ->where('product_id', $productId)
                    ->increment('stock', $returnQty);
            }

            // ====================== JOURNAL ENTRIES ======================
            $entryDate = $returnDate;
            $ref = "Direct Sale Return (Ref: {$referenceNo})";

            // 1. Debit: Sales Returns
            JournalEntry::create([
                'transaction_id'    => $transaction->id,
                'account_id'        => $salesReturnsId,
                'debit'             => $totalAfterDiscountSum,
                'credit'            => 0,
                'entry_date'        => $entryDate,
                'entry_narration'   => "DEBIT: Sales Returns & Allowances - {$ref}",
                'branch_id'         => $branchId,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $directReturn->id,
            ]);

            // 2. Credit: Accounts Receivable
            JournalEntry::create([
                'transaction_id'    => $transaction->id,
                'account_id'        => $accountsReceivableId,
                'debit'             => 0,
                'credit'            => $absGrandTotal,
                'entry_date'        => $entryDate,
                'entry_narration'   => "CREDIT: Accounts Receivable - {$ref}",
                'branch_id'         => $branchId,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $directReturn->id,
            ]);

            // 3. Debit: Inventory Asset
            JournalEntry::create([
                'transaction_id'    => $transaction->id,
                'account_id'        => $inventoryAssetId,
                'debit'             => $inventoryCost,
                'credit'            => 0,
                'entry_date'        => $entryDate,
                'entry_narration'   => "DEBIT: Inventory Asset (Cost: " . number_format($inventoryCost, 2) . ") - {$ref}",
                'branch_id'         => $branchId,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $directReturn->id,
            ]);

            // 4. Credit: COGS
            JournalEntry::create([
                'transaction_id'    => $transaction->id,
                'account_id'        => $cogsAccountId,
                'debit'             => 0,
                'credit'            => $inventoryCost,
                'entry_date'        => $entryDate,
                'entry_narration'   => "CREDIT: COGS - {$ref}",
                'branch_id'         => $branchId,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $directReturn->id,
            ]);

            // 5. Refund Paid (if any)
            if ($request->total_refunded > 0) {
                $refundAcc = Account::find($refundAccountId);

                // Credit: Refund Account
                JournalEntry::create([
                    'transaction_id'    => $transaction->id,
                    'account_id'        => $refundAccountId,
                    'debit'             => 0,
                    'credit'            => $request->total_refunded,
                    'entry_date'        => $entryDate,
                    'entry_narration'   => "CREDIT: Refund Paid via {$refundAcc->name} - {$ref}",
                    'branch_id'         => $branchId,
                    'reference_type'    => DirectSaleReturn::class,
                    'reference_id'      => $directReturn->id,
                ]);

                // Debit: AR (reduce receivable)
                JournalEntry::create([
                    'transaction_id'    => $transaction->id,
                    'account_id'        => $accountsReceivableId,
                    'debit'             => $request->total_refunded,
                    'credit'            => 0,
                    'entry_date'        => $entryDate,
                    'entry_narration'   => "DEBIT: AR - Refund Adjusted - {$ref}",
                    'branch_id'         => $branchId,
                    'reference_type'    => DirectSaleReturn::class,
                    'reference_id'      => $directReturn->id,
                ]);
            }

            DB::commit();

            return redirect()
                ->route('backend.direct_sale_returns.index')
                ->with('success', "Direct Return {$referenceNo} created successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            
            return $e;
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }


    public function edit($id)
    {
        $return = DirectSaleReturn::with(['items.product'])->findOrFail($id);
        $customers = Customer::orderBy('name')->get();
        $paymentAccounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        $branches = \App\Models\branch\Branch::all();

        return view('backend.pages.direct_sale_returns.edit', compact('return', 'customers', 'paymentAccounts', 'branches'));
    }
 public function update(Request $request, $id)
    {
        $return = DirectSaleReturn::findOrFail($id);

        $request->validate([
            'branch_id'       => 'required|exists:branches,id',
            'return_date'     => 'required|date',
            'reference_no'    => 'nullable|string|max:255',
            'subtotal'        => 'required|numeric',
            'total_discount'  => 'nullable|numeric|min:0',
            'vat_percentage'  => 'nullable|numeric|min:0',
            'total_refunded'  => 'required|numeric|min:0',
            'product_id.*'           => 'required|exists:products,id',
            'quantity.*'             => 'required|numeric|lte:0',
            'unit_price.*'           => 'required|numeric|min:0',
            'discount.*'             => 'nullable|numeric|min:0',
            'total_after_discount.*' => 'required|numeric',
            'narration'  => 'nullable|string',
            'document'   => 'nullable|file|mimes:pdf,jpg,png|max:2048',
            'account_id' => [
                'nullable', 'exists:accounts,id',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->total_refunded > 0 && !$value) {
                        $fail('Refund account is required when refund amount > 0.');
                    }
                },
            ],
        ]);

        $totalAfterDiscountSum = collect($request->total_after_discount)->sum(fn($v) => abs((float)$v));
        $vatAmount = $totalAfterDiscountSum * ($request->vat_percentage / 100);
        $grandTotal = $totalAfterDiscountSum + $vatAmount - ($request->total_discount ?? 0);
        $absGrandTotal = abs($grandTotal);

        if ($request->total_refunded > $absGrandTotal) {
            throw ValidationException::withMessages(['total_refunded' => "Refund cannot exceed: $absGrandTotal"]);
        }

        DB::beginTransaction();
        try {
            // Reverse old stock
            foreach ($return->items as $oldItem) {
                $oldQty = abs($oldItem->quantity);
                BranchProduct::where('branch_id', $return->branch_id)
                    ->where('product_id', $oldItem->product_id)
                    ->decrement('stock', $oldQty);
            }

            // Delete old items and journals
            $return->items()->delete();
            JournalEntry::where('transaction_id', $return->transaction_id)->delete();

            // Update main return
            $return->update([
                'branch_id'       => $request->branch_id,
                'return_date'     => $request->return_date,
                'subtotal'        => abs($request->subtotal),
                'total_discount'  => $request->total_discount ?? 0,
                'vat_percentage'  => $request->vat_percentage ?? 0,
                'vat_amount'      => $vatAmount,
                'grand_total'     => $grandTotal,
                'total_refunded'  => $request->total_refunded,
                'account_id'      => $request->account_id,
                'credit_amount'   => max(0, $absGrandTotal - $request->total_refunded),
                'narration'       => $request->narration,
                'document'        => $request->file('document')
                    ? $request->file('document')->store('documents/direct_returns')
                    : $return->document,
            ]);

            $inventoryCost = 0;
            foreach ($request->product_id as $index => $productId) {
                $returnQty = abs($request->quantity[$index]);
                if ($returnQty <= 0) continue;

                $unitPrice = $request->unit_price[$index];
                $discount = $request->discount[$index] ?? 0;
                $rowTotal = ($returnQty * $unitPrice) - $discount;

                $product = Product::findOrFail($productId);
                $unitCost = $product->unit_cost ?? 0;
                $inventoryCost += $returnQty * $unitCost;

                DirectSaleReturnItem::create([
                    'direct_sale_return_id' => $return->id,
                    'product_id'            => $productId,
                    'quantity'              => -$returnQty,
                    'unit_price'            => $unitPrice,
                    'discount'              => $discount,
                    'sub_total'             => -$rowTotal,
                ]);

                StockLog::create([
                    'branch_id'         => $request->branch_id,
                    'product_id'        => $productId,
                    'stock_in'          => $returnQty,
                    'stock_out'         => 0,
                    'transaction_date'  => $request->return_date,
                    'transaction_type'  => 'Direct Sale Return Update',
                    'stocktable'        => 'direct_sale_returns',
                    'reference_id'      => $return->id,
                    'narration'         => 'Direct Return Update: ' . $return->reference_no,
                    'transaction_id'    => $return->transaction_id,
                ]);

                BranchProduct::where('branch_id', $request->branch_id)
                    ->where('product_id', $productId)
                    ->increment('stock', $returnQty);
            }

            $entryDate = $request->return_date;
            $ref = "Direct Sale Return Update (Ref: {$return->reference_no})";

            $accounts = Account::whereIn('account_code', ['1005', '4002', '9001', '5004'])
                ->pluck('id', 'account_code');
            $accountsReceivableId = $accounts['1005'] ?? null;
            $salesReturnsId = $accounts['4002'] ?? null;
            $inventoryAssetId = $accounts['9001'] ?? null;
            $cogsAccountId = $accounts['5004'] ?? null;
            $refundAccountId = $request->account_id;

            JournalEntry::create([
                'transaction_id'    => $return->transaction_id,
                'account_id'        => $salesReturnsId,
                'debit'             => $totalAfterDiscountSum,
                'credit'            => 0,
                'entry_date'        => $entryDate,
                'entry_narration'   => "DEBIT: Sales Returns & Allowances - {$ref}",
                'branch_id'         => $request->branch_id,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $return->id,
            ]);

            JournalEntry::create([
                'transaction_id'    => $return->transaction_id,
                'account_id'        => $accountsReceivableId,
                'debit'             => 0,
                'credit'            => $absGrandTotal,
                'entry_date'        => $entryDate,
                'entry_narration'   => "CREDIT: Accounts Receivable - {$ref}",
                'branch_id'         => $request->branch_id,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $return->id,
            ]);

            JournalEntry::create([
                'transaction_id'    => $return->transaction_id,
                'account_id'        => $inventoryAssetId,
                'debit'             => $inventoryCost,
                'credit'            => 0,
                'entry_date'        => $entryDate,
                'entry_narration'   => "DEBIT: Inventory Asset (Cost: " . number_format($inventoryCost, 2) . ") - {$ref}",
                'branch_id'         => $request->branch_id,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $return->id,
            ]);

            JournalEntry::create([
                'transaction_id'    => $return->transaction_id,
                'account_id'        => $cogsAccountId,
                'debit'             => 0,
                'credit'            => $inventoryCost,
                'entry_date'        => $entryDate,
                'entry_narration'   => "CREDIT: COGS - {$ref}",
                'branch_id'         => $request->branch_id,
                'reference_type'    => DirectSaleReturn::class,
                'reference_id'      => $return->id,
            ]);

            if ($request->total_refunded > 0) {
                $refundAcc = Account::find($refundAccountId);
                JournalEntry::create([
                    'transaction_id'    => $return->transaction_id,
                    'account_id'        => $refundAccountId,
                    'debit'             => 0,
                    'credit'            => $request->total_refunded,
                    'entry_date'        => $entryDate,
                    'entry_narration'   => "CREDIT: Refund Paid via {$refundAcc->name} - {$ref}",
                    'branch_id'         => $request->branch_id,
                    'reference_type'    => DirectSaleReturn::class,
                    'reference_id'      => $return->id,
                ]);

                JournalEntry::create([
                    'transaction_id'    => $return->transaction_id,
                    'account_id'        => $accountsReceivableId,
                    'debit'             => $request->total_refunded,
                    'credit'            => 0,
                    'entry_date'        => $entryDate,
                    'entry_narration'   => "DEBIT: AR - Refund Adjusted - {$ref}",
                    'branch_id'         => $request->branch_id,
                    'reference_type'    => DirectSaleReturn::class,
                    'reference_id'      => $return->id,
                ]);
            }

            DB::commit();
            return redirect()->route('backend.direct_sale_returns.index')
                ->with('success', "Return {$return->reference_no} updated successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
    public function destroy($id)
    {
        $return = DirectSaleReturn::findOrFail($id);

        DB::beginTransaction();
        try {
            // Reverse Stock
            foreach ($return->items as $item) {
                $qty = abs($item->quantity);
                BranchProduct::where('branch_id', $return->branch_id)
                    ->where('product_id', $item->product_id)
                    ->decrement('stock', $qty);
            }

            // Delete related records
            $return->items()->delete();
            $return->transaction()->delete();
            $return->delete();

            DB::commit();
            return response()->json(['message' => 'Return deleted successfully.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function generateReferenceNo()
    {
        $count = DirectSaleReturn::whereDate('created_at', now()->toDateString())->count() + 1;
        return 'DSR-' . now()->format('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}
