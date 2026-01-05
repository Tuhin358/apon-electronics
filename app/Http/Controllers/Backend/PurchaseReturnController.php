<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Purchase\Purchase;
use App\Models\branch\Branch;
use App\Models\Supplier\Supplier;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\Stock\StockLog;
use App\Models\Purchase\PurchaseReturn;
use App\Models\Purchase\PurchaseReturnItem;
use App\Models\Product\BranchProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
{
    /**
     * Display a listing of the resource (Purchase Returns).
     */
    public function index()
    {
        $returns = PurchaseReturn::with(['supplier', 'branch'])->latest()->paginate(20);
        return view('backend.pages.purchase_return.index', compact('returns'));
    }

    /**
     * Show the single page purchase return form.
     */
    public function create(Request $request)
    {
        $branches = Branch::all();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        
        $selected_purchase = null;
        $purchase_items = [];
        $supplier = null;
        
        // If purchase ID is provided via GET, load that purchase
        if ($request->has('purchase_id')) {
            $selected_purchase = Purchase::with(['purchaseItems.product' => function($query) {
                $query->with(['baseUom', 'intermediateUom', 'uomConversion.fromUom']);
            }, 'supplier'])
            ->find($request->purchase_id);
            
            if ($selected_purchase) {
                $purchase_items = $selected_purchase->purchaseItems;
                $supplier = $selected_purchase->supplier;
            }
        }
        
        return view('backend.purchase.return_initial', compact(
            'branches',
            'payment_accounts',
            'selected_purchase',
            'purchase_items',
            'supplier'
        ));
    }

    /**
     * Get purchases for Select2 dropdown.
     */
    public function getPurchases(Request $request)
    {
        $search = $request->get('search');
        
        $purchases = Purchase::with('supplier')
            ->when($search, function($query) use ($search) {
                return $query->where('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            })
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();
            
        return response()->json([
            'results' => $purchases->map(function($purchase) {
                return [
                    'id' => $purchase->id,
                    'text' => $purchase->reference_no . ' - ' . $purchase->supplier->name . ' (' . date('d/m/Y', strtotime($purchase->purchase_date)) . ')'
                ];
            })
        ]);
    }

    /**
     * Get purchase items for selected purchase.
     */
    public function getPurchaseItems($id)
    {
        $purchase = Purchase::with(['purchaseItems.product' => function($query) {
            $query->with(['baseUom', 'intermediateUom', 'uomConversion.fromUom']);
        }, 'supplier'])->findOrFail($id);
        
        $items = [];
        foreach ($purchase->purchaseItems as $item) {
            $product = $item->product;
            $conv = $product->uomConversion;
            
            $baseUomName = $product->baseUom->name ?? 'UNIT';
            $intermediateUomName = $product->intermediateUom->name ?? 'PCS';
            $fromUomName = $conv->from_uom->name ?? 'BOX';
            
            // Calculate alternative display for purchased quantity
            $baseQty = $item->quantity;
            $cf = $conv->conversion_factor ?? 1;
            $wf = $conv->where_factor ?? 1;
            $bcf = $conv->base_conversion_factor ?? 1;
            
            $alt_display = number_format($baseQty, 4) . ' ' . $baseUomName;
            
            if ($cf && $wf && $bcf && $cf > 0) {
                $intermediateQuantity = ($baseQty * $wf) / $bcf;
                $fromUomCount = floor($intermediateQuantity / $cf);
                $toUomCount = round(fmod($intermediateQuantity, $cf), 2);
                
                $alt_parts = [];
                if ($fromUomCount > 0) {
                    $alt_parts[] = "{$fromUomCount} {$fromUomName}";
                }
                if ($toUomCount > 0 || count($alt_parts) === 0) {
                    $formatted_to_uom_count = $toUomCount == floor($toUomCount) ? (int) $toUomCount : number_format($toUomCount, 2);
                    $alt_parts[] = "{$formatted_to_uom_count} {$intermediateUomName}";
                }
                $alt_display = implode(' ', $alt_parts);
            }
            
            $items[] = [
                'id' => $item->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'purchased_qty' => number_format($item->quantity, 4),
                'purchased_qty_display' => $alt_display,
                'unit_cost' => number_format($item->unit_cost, 4),
                'base_uom' => $baseUomName,
                'from_uom' => $fromUomName,
                'intermediate_uom' => $intermediateUomName,
                'conversion_factor' => $cf ?? 1,
                'where_factor' => $wf ?? 1,
                'base_conversion_factor' => $bcf ?? 1,
                'max_return_qty' => $item->quantity - $item->returned_qty, // Assuming you have returned_qty column
            ];
        }
        
        return response()->json([
            'purchase' => [
                'id' => $purchase->id,
                'reference_no' => $purchase->reference_no,
                'supplier_id' => $purchase->supplier_id,
                'supplier_name' => $purchase->supplier->name,
                'branch_id' => $purchase->branch_id,
            ],
            'items' => $items
        ]);
    }

    /**
     * Store the Purchase Return Transaction.
     */
    public function store(Request $request)
    {
        // Validation
        $request->validate([
            'original_purchase_id' => 'required|exists:purchases,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'branch_id' => 'required|exists:branches,id',
            'return_date' => 'required|date',
            'subtotal' => 'required|numeric|min:0',
            'total_refunded' => 'required|numeric|min:0|lte:subtotal',
            'credit_amount' => 'required|numeric|min:0',
            'quantity.*' => 'numeric|min:0',
            'unit_cost.*' => 'required|numeric|min:0',
        ]);

        if ($request->input('total_refunded') > 0 && !$request->has('account_id')) {
            throw ValidationException::withMessages([
                'account_id' => ['Please select a Cash/Bank Account for the received refund amount.'],
            ]);
        }

        $totalReturnItems = collect($request->input('quantity'))->filter(fn($q) => $q > 0)->count();
        if ($totalReturnItems === 0) {
            return redirect()->back()->withInput()->with('error', 'Please return at least one item.');
        }

        try {
            DB::beginTransaction();

            $returnReferenceNo = $this->generateReturnReferenceNo();
            $branchId = $request->input('branch_id');
            $returnDate = $request->input('return_date');
            $totalReturnValue = (float) $request->input('subtotal');
            $totalRefunded = (float) $request->input('total_refunded');
            $supplierId = $request->input('supplier_id');
            $narration = $request->input('narration');

            // Fetch Required Fixed Account IDs
            $accounts = Account::whereIn('account_code', ['2009', '9001', '4005'])
                               ->pluck('id', 'account_code');
            $accountsPayableId = $accounts['2009'] ?? null;
            $inventoryAssetId = $accounts['9001'] ?? null;
            $gainLossAccountId = $accounts['4005'] ?? null;
            $refundAccountId = $request->input('account_id');

            if (!$accountsPayableId || !$inventoryAssetId || !$gainLossAccountId) {
                throw new \Exception("Required fixed accounts not found in COA.");
            }

            // 1. Create Master Transaction
            $masterTransaction = Transaction::create([
                'reference_no' => $returnReferenceNo,
                'transactable_id' => $supplierId,
                'transactable_type' => Supplier::class,
                'reference_type' => PurchaseReturn::class,
                'transaction_date' => $returnDate,
                'transaction_type' => 'Purchase Return',
                'gross_amount' => $totalReturnValue,
                'net_amount' => $totalReturnValue,
                'narration' => $narration,
                'status' => 'completed',
                'branch_id' => $branchId,
            ]);

            // 2. Create Purchase Return Entry
            $purchaseReturn = PurchaseReturn::create([
                'reference_no' => $returnReferenceNo,
                'branch_id' => $branchId,
                'supplier_id' => $supplierId,
                'original_purchase_id' => $request->input('original_purchase_id'),
                'transaction_id' => $masterTransaction->id,
                'return_date' => $returnDate,
                'subtotal' => $totalReturnValue,
                'total_refunded' => $totalRefunded,
                'account_id' => $refundAccountId,
                'credit_amount' => (float) $request->input('credit_amount'),
                'narration' => $narration,
            ]);

            $masterTransaction->reference_id = $purchaseReturn->id;
            $masterTransaction->save();

            // 3. Add Items and Create StockLog
            $inventoryCost = 0;
            $productIds = $request->input('product_id');
            $quantities = $request->input('quantity');
            $unitCosts = $request->input('unit_cost');

            foreach ($productIds as $index => $productId) {
                $returnQuantityBaseUom = (float) ($quantities[$index] ?? 0);
                $unitCost = (float) ($unitCosts[$index] ?? 0);

                if ($returnQuantityBaseUom > 0) {
                    $totalCost = $returnQuantityBaseUom * $unitCost;
                    $inventoryCost += $totalCost;

                    // 3.1. Create Purchase Return Item
                    PurchaseReturnItem::create([
                        'purchase_return_id' => $purchaseReturn->id,
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'quantity' => $returnQuantityBaseUom,
                        'unit_cost' => $unitCost,
                        'total_cost' => $totalCost,
                    ]);

                    // 3.2. Create StockLog Entry (Stock OUT)
                    StockLog::create([
                        'branch_id' => $branchId,
                        'product_id' => $productId,
                        'stock_in' => 0.00,
                        'stock_out' => $returnQuantityBaseUom,
                        'transaction_date' => $returnDate,
                        'transaction_type' => 'Purchase Return',
                        'stocktable' => 'purchase_returns',
                        'reference_id' => $purchaseReturn->id,
                        'narration' => 'Stock out due to Purchase Return ' . $returnReferenceNo,
                        'transaction_id' => $masterTransaction->id,
                    ]);

                    // 3.3. Update BranchProduct Stock (DECREMENT)
                    BranchProduct::where('branch_id', $branchId)
                        ->where('product_id', $productId)
                        ->decrement('stock', $returnQuantityBaseUom);
                }
            }

            // 4. Create Journal Entries
            // DEBIT: Accounts Payable
            JournalEntry::create([
                'transaction_id' => $masterTransaction->id,
                'account_id' => $accountsPayableId,
                'debit' => $totalReturnValue,
                'credit' => 0.00,
                'entry_date' => $returnDate,
                'entry_narration' => 'DEBIT: AP for Purchase Return (Ref: ' . $returnReferenceNo . ')',
                'branch_id' => $branchId,
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $purchaseReturn->id,
            ]);

            // CREDIT: Inventory
            JournalEntry::create([
                'transaction_id' => $masterTransaction->id,
                'account_id' => $inventoryAssetId,
                'debit' => 0.00,
                'credit' => $inventoryCost,
                'entry_date' => $returnDate,
                'entry_narration' => 'CREDIT: Inventory for return ' . $returnReferenceNo,
                'branch_id' => $branchId,
                'reference_type' => PurchaseReturn::class,
                'reference_id' => $purchaseReturn->id,
            ]);

            // Refund entries if any
            if ($totalRefunded > 0) {
                JournalEntry::create([
                    'transaction_id' => $masterTransaction->id,
                    'account_id' => $refundAccountId,
                    'debit' => $totalRefunded,
                    'credit' => 0.00,
                    'entry_date' => $returnDate,
                    'entry_narration' => 'DEBIT: Cash/Bank for refund ' . $returnReferenceNo,
                    'branch_id' => $branchId,
                    'reference_type' => PurchaseReturn::class,
                    'reference_id' => $purchaseReturn->id,
                ]);

                JournalEntry::create([
                    'transaction_id' => $masterTransaction->id,
                    'account_id' => $accountsPayableId,
                    'debit' => 0.00,
                    'credit' => $totalRefunded,
                    'entry_date' => $returnDate,
                    'entry_narration' => 'CREDIT: AP - Settlement by Refund ' . $returnReferenceNo,
                    'branch_id' => $branchId,
                    'reference_type' => PurchaseReturn::class,
                    'reference_id' => $purchaseReturn->id,
                ]);
            }

            // Gain/Loss entry
            $totalDebit = $totalReturnValue + $totalRefunded;
            $totalCredit = $inventoryCost + $totalRefunded;
            $requiredBalance = $totalDebit - $totalCredit;

            if (abs($requiredBalance) > 0.01) {
                if ($requiredBalance > 0) {
                    // CREDIT Gain
                    JournalEntry::create([
                        'transaction_id' => $masterTransaction->id,
                        'account_id' => $gainLossAccountId,
                        'debit' => 0.00,
                        'credit' => $requiredBalance,
                        'entry_date' => $returnDate,
                        'entry_narration' => 'CREDIT: Gain on Purchase Return ' . $returnReferenceNo,
                        'branch_id' => $branchId,
                        'reference_type' => PurchaseReturn::class,
                        'reference_id' => $purchaseReturn->id,
                    ]);
                } else {
                    // DEBIT Loss
                    JournalEntry::create([
                        'transaction_id' => $masterTransaction->id,
                        'account_id' => $gainLossAccountId,
                        'debit' => abs($requiredBalance),
                        'credit' => 0.00,
                        'entry_date' => $returnDate,
                        'entry_narration' => 'DEBIT: Loss on Purchase Return ' . $returnReferenceNo,
                        'branch_id' => $branchId,
                        'reference_type' => PurchaseReturn::class,
                        'reference_id' => $purchaseReturn->id,
                    ]);
                }
            }

            DB::commit();

            return redirect()->route('backend.purchase.return.index')
                ->with('success', 'Purchase Return ' . $returnReferenceNo . ' created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Purchase Return Failed: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->back()
                ->withInput()
                ->with('error', 'Purchase Return failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate unique return reference number.
     */
    private function generateReturnReferenceNo()
    {
        $count = PurchaseReturn::whereDate('created_at', now()->toDateString())->count() + 1;
        return 'PR-' . now()->format('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }
}