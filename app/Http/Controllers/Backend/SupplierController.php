<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use App\Models\Product\Product;
use App\Models\Purchase\Purchase;
use App\Models\Supplier\Supplier;
use App\Models\Supplier\SupplierBank;
use App\Models\Payment;
use App\Models\OpeningBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index()
    {
        return view('backend.pages.suppliers.index');
    }

    public function getData(Request $request)
    {
        $query = Supplier::query();

        if ($request->has('search') && $request->search != '') {
            $searchTerm = '%' . $request->search . '%';
            $query->where('name', 'like', $searchTerm)
                  ->orWhere('email', 'like', $searchTerm)
                  ->orWhere('phone', 'like', $searchTerm)
                  ->orWhere('company_name', 'like', $searchTerm);
        }

        $query->where("is_deleted",false);
        $suppliers = $query->latest()->paginate(10);

        return response()->json([
            'data' => $suppliers->items(),
            'links' => (string) $suppliers->links('pagination::bootstrap-5'),
            'total' => $suppliers->total(),
            'currentPage' => $suppliers->currentPage(),
            'lastPage' => $suppliers->lastPage(),
        ]);
    }

    public function create()
    {
        return view('backend.pages.suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:suppliers,email',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'note' => 'nullable|string',
            'bank_name.*' => 'nullable|string|max:255',
            'branch.*' => 'nullable|string|max:255',
            'account_number.*' => 'nullable|string|max:255',
            'routing_number.*' => 'nullable|string|max:255',
            'opening_balance' => 'nullable|numeric|min:0',
            'balance_type' => 'nullable|in:payable,receivable',
            'balance_date' => 'nullable|date|required_with:opening_balance,balance_type',
        ]);

        DB::beginTransaction();
        try {
            $supplier = Supplier::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'company_name' => $validated['company_name'],
                'website' => $validated['website'],
                'note' => $validated['note'],
            ]);

            if (isset($validated['bank_name'])) {
                foreach ($validated['bank_name'] as $key => $bank_name) {
                    if (!empty($bank_name) || !empty($validated['account_number'][$key])) {
                        $supplier->banks()->create([
                            'bank_name' => $bank_name,
                            'branch' => $validated['branch'][$key] ?? null,
                            'account_number' => $validated['account_number'][$key] ?? null,
                            'routing_number' => $validated['routing_number'][$key] ?? null,
                        ]);
                    }
                }
            }

            if (isset($validated['opening_balance']) && $validated['opening_balance'] > 0 && isset($validated['balance_type'])) {
                $transaction = Transaction::create([
                    'reference_no' => 'OB-SUP-' . now()->format('Ymd') . '-' . rand(100, 999),
                    'transactable_type' => Supplier::class,
                    'transactable_id' => $supplier->id,
                    'reference_type' => 'OpeningBalance',
                    'transaction_date' => $validated['balance_date'],
                    'transaction_type' => 'opening_balance',
                    'gross_amount' => $validated['opening_balance'],
                    'net_amount' => $validated['opening_balance'],
                    'narration' => 'Opening balance for supplier: ' . $supplier->name,
                    'status' => 'completed',
                ]);

                $openingBalance = OpeningBalance::create([
                    'entity_type' => Supplier::class,
                    'entity_id' => $supplier->id,
                    'type' => $validated['balance_type'],
                    'amount' => $validated['opening_balance'],
                    'balance_date' => $validated['balance_date'],
                    'transaction_id' => $transaction->id,
                ]);

                $accountsPayable = Account::where('account_code', '2009')->first();
                $retainedEarnings = Account::where('account_code', '3001')->first();

                if (!$accountsPayable || !$retainedEarnings) {
                    throw new \Exception('Required accounts (2009 or 3001) not found.');
                }

                if ($validated['balance_type'] === 'payable') {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $retainedEarnings->id,
                        'debit' => $validated['opening_balance'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $accountsPayable->id,
                        'debit' => 0,
                        'credit' => $validated['opening_balance'],
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                } else {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $accountsPayable->id,
                        'debit' => $validated['opening_balance'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $retainedEarnings->id,
                        'debit' => 0,
                        'credit' => $validated['opening_balance'],
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('backend.supplier.index')->with('success', 'Supplier created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create supplier: ' . $e->getMessage()]);
        }
    }

    public function show(Supplier $supplier)
    {
        $supplier->load('banks');
        return response()->json($supplier);
    }

    public function edit(Supplier $supplier)
    {
        $supplier->load('banks', 'openingBalance');
        return view('backend.pages.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['nullable', 'email', Rule::unique('suppliers')->ignore($supplier->id)],
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'note' => 'nullable|string',
            'bank_name.*' => 'nullable|string|max:255',
            'branch.*' => 'nullable|string|max:255',
            'account_number.*' => 'nullable|string|max:255',
            'routing_number.*' => 'nullable|string|max:255',
            'bank_id.*' => 'nullable|exists:supplier_banks,id',
            'opening_balance' => 'nullable|numeric|min:0',
            'balance_type' => 'nullable|in:payable,receivable',
            'balance_date' => 'nullable|date|required_with:opening_balance,balance_type',
        ]);

        DB::beginTransaction();
        try {
            $supplier->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'company_name' => $validated['company_name'],
                'website' => $validated['website'],
                'note' => $validated['note'],
            ]);

            $existingBankIds = [];
            if (isset($validated['bank_id'])) {
                foreach ($validated['bank_id'] as $key => $bankId) {
                    if (!empty($bankId)) {
                        SupplierBank::where('id', $bankId)->update([
                            'bank_name' => $validated['bank_name'][$key] ?? null,
                            'branch' => $validated['branch'][$key] ?? null,
                            'account_number' => $validated['account_number'][$key] ?? null,
                            'routing_number' => $validated['routing_number'][$key] ?? null,
                        ]);
                        $existingBankIds[] = $bankId;
                    } elseif (!empty($validated['bank_name'][$key]) || !empty($validated['account_number'][$key])) {
                        $newBank = $supplier->banks()->create([
                            'bank_name' => $validated['bank_name'][$key] ?? null,
                            'branch' => $validated['branch'][$key] ?? null,
                            'account_number' => $validated['account_number'][$key] ?? null,
                            'routing_number' => $validated['routing_number'][$key] ?? null,
                        ]);
                        $existingBankIds[] = $newBank->id;
                    }
                }
            } else {
                if (isset($validated['bank_name'])) {
                    foreach ($validated['bank_name'] as $key => $bank_name) {
                        if (!empty($bank_name) || !empty($validated['account_number'][$key])) {
                            $newBank = $supplier->banks()->create([
                                'bank_name' => $bank_name,
                                'branch' => $validated['branch'][$key] ?? null,
                                'account_number' => $validated['account_number'][$key] ?? null,
                                'routing_number' => $validated['routing_number'][$key] ?? null,
                            ]);
                            $existingBankIds[] = $newBank->id;
                        }
                    }
                }
            }
            $supplier->banks()->whereNotIn('id', $existingBankIds)->delete();

            if (isset($validated['opening_balance']) && $validated['opening_balance'] > 0 && isset($validated['balance_type'])) {
                if ($supplier->openingBalance) {
                    if ($supplier->openingBalance->transaction_id) {
                        JournalEntry::where('transaction_id', $supplier->openingBalance->transaction_id)->delete();
                        Transaction::where('id', $supplier->openingBalance->transaction_id)->delete();
                    }
                    $supplier->openingBalance->delete();
                }

                $transaction = Transaction::create([
                    'reference_no' => 'OB-SUP-' . now()->format('Ymd') . '-' . rand(100, 999),
                    'transactable_type' => Supplier::class,
                    'transactable_id' => $supplier->id,
                    'reference_type' => 'OpeningBalance',
                    'transaction_date' => $validated['balance_date'],
                    'transaction_type' => 'opening_balance',
                    'gross_amount' => $validated['opening_balance'],
                    'net_amount' => $validated['opening_balance'],
                    'narration' => 'Opening balance for supplier: ' . $supplier->name,
                    'status' => 'completed',
                ]);

                $openingBalance = OpeningBalance::create([
                    'entity_type' => Supplier::class,
                    'entity_id' => $supplier->id,
                    'type' => $validated['balance_type'],
                    'amount' => $validated['opening_balance'],
                    'balance_date' => $validated['balance_date'],
                    'transaction_id' => $transaction->id,
                ]);

                $accountsPayable = Account::where('account_code', '2009')->first();
                $retainedEarnings = Account::where('account_code', '3001')->first();

                if (!$accountsPayable || !$retainedEarnings) {
                    throw new \Exception('Required accounts (2009 or 3001) not found.');
                }

                if ($validated['balance_type'] === 'payable') {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $retainedEarnings->id,
                        'debit' => $validated['opening_balance'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $accountsPayable->id,
                        'debit' => 0,
                        'credit' => $validated['opening_balance'],
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                } else {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $accountsPayable->id,
                        'debit' => $validated['opening_balance'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $retainedEarnings->id,
                        'debit' => 0,
                        'credit' => $validated['opening_balance'],
                        'entry_date' => $validated['balance_date'],
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $openingBalance->id,
                    ]);
                }
            } else {
                if ($supplier->openingBalance) {
                    if ($supplier->openingBalance->transaction_id) {
                        JournalEntry::where('transaction_id', $supplier->openingBalance->transaction_id)->delete();
                        Transaction::where('id', $supplier->openingBalance->transaction_id)->delete();
                    }
                    $supplier->openingBalance->delete();
                }
            }

            DB::commit();
            return redirect()->route('backend.supplier.index')->with('success', 'Supplier updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update supplier: ' . $e->getMessage()]);
        }
    }

    public function bindProductsForm(Supplier $supplier)
    {
        $supplier->load('products');
        $boundProducts = $supplier->products->pluck('id')->toArray();
        return view('backend.pages.suppliers.bind_products', compact('supplier', 'boundProducts'));
    }

    public function syncProducts(Request $request, Supplier $supplier)
    {
        $request->validate([
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
        ]);

        $productIds = $request->input('product_ids', []);
        $supplier->products()->sync($productIds);

        return redirect()->route('backend.supplier.bindProducts.form', $supplier->id)
                        ->with('success', 'Products synced successfully.');
    }

    public function searchProducts(Request $request)
    {
        $query = $request->input('query');
        $products = [];

        if ($query) {
            $products = Product::where('name', 'like', '%' . $query . '%')
                               ->with(['brand', 'category', 'size'])
                               ->select('id', 'name', 'product_code', 'unit_price', 'image', 'brand_id', 'category_id')
                               ->limit(10)
                               ->get();
        }

        $formattedProducts = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->product_code,
                'general_price' => $product->unit_price,
                'image' => $product->image ? asset('storage/' . $product->image) : asset('path/to/default/image.jpg'),
                'brand_name' => $product->brand ? $product->brand->name : 'N/A',
                'category_name' => $product->category ? $product->category->name : 'N/A',
            ];
        });

        return response()->json($formattedProducts);
    }

    public function getSuppliersData(Request $request)
    {
        $query = Supplier::query();

        if ($request->has('search') && $request->input('search') != '') {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%')
                  ->orWhere('company_name', 'like', '%' . $search . '%');
            });
        }

        $query->where("is_deleted",false);

        $perPage = 10;
        $suppliers = $query->paginate($perPage);

        $paginationLinks = $suppliers->links('pagination::bootstrap-5')->toHtml();

        $data = $suppliers->map(function ($supplier) {
            return [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'email' => $supplier->email,
                'phone' => $supplier->phone,
                'company_name' => $supplier->company_name,
                'due_amount' => $supplier->due_amount,
            ];
        });

        return response()->json([
            'data' => $data,
            'links' => $paginationLinks,
            'total' => $suppliers->total(),
            'per_page' => $suppliers->perPage(),
            'current_page' => $suppliers->currentPage(),
            'last_page' => $suppliers->lastPage(),
        ]);
    }

    public function showSupplierDetails(Supplier $supplier)
    {
        $supplier->load('banks');
        return response()->json($supplier);
    }

    public function getSupplierBanks(Supplier $supplier)
    {
        return response()->json($supplier->banks);
    }

    public function viewTransactions(Supplier $supplier)
    {
        $accountsPayable = Account::where('account_code', '2009')->first();
        if (!$accountsPayable) {
            return back()->withErrors(['error' => 'Accounts Payable account not found.']);
        }

        $journalEntries = JournalEntry::where('account_id', $accountsPayable->id)
            ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
            ->where('transactions.transactable_type', Supplier::class)
            ->where('transactions.transactable_id', $supplier->id)
            ->select(
                'journal_entries.id',
                'journal_entries.transaction_id',
                'journal_entries.debit',
                'journal_entries.credit',
                'journal_entries.entry_date',
                'journal_entries.reference_type',
                'journal_entries.reference_id',
                'transactions.reference_no'
            )
            ->orderBy('journal_entries.entry_date', 'asc')
            ->orderBy('journal_entries.created_at', 'asc')
            ->get();

        $runningBalance = 0;
        $ledger = $journalEntries->map(function ($entry) use (&$runningBalance) {
            $description = $entry->reference_type === 'Purchase' ? 'Purchase' : ($entry->reference_type === 'OpeningBalance' ? 'Opening Balance' : 'Payment');
            if ($entry->reference_type === 'Purchase') {
                $purchase = Purchase::find($entry->reference_id);
                $description .= $purchase ? ' (' . $purchase->reference_no . ')' : '';
            } elseif ($entry->reference_type === 'Payment') {
                $payment = Payment::find($entry->reference_id);
                $description .= $payment ? ' (' . $payment->reference_no . ')' : '';
            } elseif ($entry->reference_type === 'OpeningBalance') {
                $openingBalance = OpeningBalance::find($entry->reference_id);
                $description .= $openingBalance ? ' (' . $openingBalance->type . ')' : '';
            }

            $debit = $entry->debit;
            $credit = $entry->credit;
            $runningBalance += $credit - $debit;

            return [
                'date' => $entry->entry_date,
                'reference_no' => $entry->reference_no,
                'description' => $description,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $runningBalance,
            ];
        });

        $perPage = 10;
        $page = request()->input('page', 1);
        $paginatedLedger = new \Illuminate\Pagination\LengthAwarePaginator(
            $ledger->forPage($page, $perPage),
            $ledger->count(),
            $perPage,
            $page,
            ['path' => route('backend.supplier.transactions', $supplier)]
        );

        return view('backend.pages.suppliers.transactions', compact('supplier', 'ledger', 'paginatedLedger'));
    }

    public function destroy(Supplier $supplier){
        $supplier->is_deleted = true;
        $supplier->save();

        return redirect()->route('backend.supplier.index')->with('success', 'Supplier deleted successfully.');

    }
}
