<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\branch\Branch;
use App\Models\Sale\Sale;
use App\Models\CustomerPayment;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CustomerPaymentController extends Controller
{
    public function index()
    {
        return view('backend.pages.customer_payments.index');
    }

    public function getData(Request $request)
    {
        $query = CustomerPayment::with('customer', 'branch', 'sale','paymentAccount');

        if ($request->has('search') && $request->search != '') {
            $searchTerm = '%' . $request->search . '%';
            $query->whereHas('customer', function ($q) use ($searchTerm) {
                $q->where('name', 'like', $searchTerm);
            })->orWhere('reference_no', 'like', $searchTerm);
        }

        $payments = $query->latest()->paginate(10);

        return response()->json([
            'data' => $payments->items(),
            'links' => (string) $payments->links('pagination::bootstrap-5'),
            'total' => $payments->total(),
            'currentPage' => $payments->currentPage(),
            'lastPage' => $payments->lastPage(),
        ]);
    }

    public function create()
    {
        $branches = Branch::all();
        $customers = Customer::all();
        $sales = Sale::all();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        return view('backend.pages.customer_payments.create', compact('branches', 'customers', 'sales', 'payment_accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_id' => 'required|exists:customers,id',
            'sale_id' => 'nullable|exists:sales,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_account_id' => 'required|exists:accounts,id',
            'reference_no' => 'nullable|unique:customer_payments,reference_no',
            'narration' => 'nullable|string',
            'document' => 'nullable|file|mimes:pdf,jpg,png|max:2048',
        ]);

        DB::beginTransaction();


        try {
            // Log input for debugging
            Log::info('Customer Payment Store Input:', $request->all());
            $ref = $validated['reference_no'] ?? 'PAY-' . now()->format('Ymd') . '-' . rand(100, 999);
            $customer = Customer::find($validated['customer_id']);

            $from = $request->from;
            if ($validated['amount'] > $customer->due_amount) {

                $ref = $validated['reference_no'] ?? 'ADV-PAY-' . now()->format('Ymd') . '-' . rand(100, 999);
            }

            // Store document
            $document_path = null;
            if ($request->hasFile('document')) {
                $document_path = $request->file('document')->store('documents/payments', 'public');
            }

            // Create Transaction
            $transaction = Transaction::create([
                'reference_no' => $ref,
                'transactable_type' => Customer::class,
                'transactable_id' => $validated['customer_id'],
                'reference_type' => 'CustomerPayment',
                'transaction_date' => $validated['payment_date'],
                'transaction_type' => 'payment',
                'gross_amount' => $validated['amount'],
                'net_amount' => $validated['amount'],
                'narration' => $validated['narration'],
                'status' => 'completed',
                'branch_id' => $validated['branch_id'],
            ]);

            // Create Customer Payment
            $payment = CustomerPayment::create([
                'customer_id' => $validated['customer_id'],
                'branch_id' => $validated['branch_id'],
                'sale_id' => $validated['sale_id'] ?? null,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'payment_account_id' => $validated['payment_account_id'],
                'reference_no' => $transaction->reference_no,
                'narration' => $validated['narration'],
                'document' => $document_path,
                'transaction_id' => $transaction->id,
            ]);

            // Journal Entries
            $receivableAccount = Account::where('account_code', '1005')->first();
            $paymentAccount = Account::find($validated['payment_account_id']);

            if (!$receivableAccount || !$paymentAccount) {
                throw new \Exception("Required accounts (1005 or payment account) not found.");
            }

            // Debit Payment Account
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $paymentAccount->id,
                'debit' => $validated['amount'],
                'credit' => 0,
                'entry_date' => $validated['payment_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'CustomerPayment',
                'reference_id' => $payment->id,
            ]);

            // Credit Accounts Receivable
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $receivableAccount->id,
                'debit' => 0,
                'credit' => $validated['amount'],
                'entry_date' => $validated['payment_date'],
                'branch_id' => $validated['branch_id'],
                'reference_type' => 'CustomerPayment',
                'reference_id' => $payment->id,
            ]);

            DB::commit();

            if($from=="customer_list"){
                return redirect()->route('backend.customers.index')->with('success', 'Payment recorded successfully.');

            }
            return redirect()->route('backend.customer_payments.index')->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Payment Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to record payment: ' . $e->getMessage()]);
        }
    }



     public function printInvoice(CustomerPayment $payment)
    {
        // Eager load necessary relations for the print view
        $payment->load('customer', 'branch', 'paymentAccount', 'sale');

        // This view needs to be created, e.g., 'backend.pages.customer_payments.invoice'
        // It should contain the layout suitable for printing (minimal headers/footers)
        return view('backend.pages.customer_payments.invoice', compact('payment'));
    }



}
