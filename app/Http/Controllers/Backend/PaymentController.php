<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Sale\Sale;
use App\Models\Payment;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\branch\Branch;
use App\Models\Settings\InvoiceSetting;
use App\Models\Supplier\Supplier;
use App\Models\Supplier\SupplierBank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::with(['payable', 'branch', 'paymentAccount', 'sale', 'supplierBank']);

        if ($request->has('start_date') && $request->start_date) {
            $query->where('payment_date', '>=', $request->start_date);
        }
        if ($request->has('end_date') && $request->end_date) {
            $query->where('payment_date', '<=', $request->end_date);
        }
        if ($request->has('account_type') && $request->account_type && $request->has('account_id') && $request->account_id) {

            if($request->account_type == "Customer"){
                $query->where('payable_type', Customer::class)
                  ->where('payable_id', $request->account_id);
            }else{
                 $query->where('payable_type', Supplier::class)
                  ->where('payable_id', $request->account_id);
            }

        }

        $payments = $query->latest()->paginate(10);
        $customers = Customer::all();
        $suppliers = Supplier::all();

        return view('backend.pages.payments.index', compact('payments', 'customers', 'suppliers'));
    }

    public function create()
    {
        $branches = Branch::all();
        $customers = Customer::latest('id')->get();
        $suppliers = Supplier::latest('id')->get();
        $sales = Sale::all();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        return view('backend.pages.payments.create', compact('branches', 'customers', 'suppliers', 'sales', 'payment_accounts'));
    }

    public function store(Request $request)
    {


        $validated = $request->validate([
            'payment_type' => 'required|in:pay,receive',
            'account_type' => 'required|in:Customer,Supplier',
            'account_id' => 'required|numeric',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_account_id' => 'required|exists:accounts,id',
            'trx_id' => 'nullable|string|max:255',
            'narration' => 'nullable|string',
            'sale_id' => 'nullable|exists:sales,id',
            'supplier_bank_id' => 'nullable|exists:supplier_banks,id',
        ]);

        DB::beginTransaction();
        try {
            $payableModel = $validated['account_type'] === 'Customer' ? Customer::class : Supplier::class;
            $payable = $payableModel::findOrFail($validated['account_id']);
            $isAdvance = false;



            $previous_due = $payable->due_amount;
            if($payableModel === Customer::class){
              if($validated['payment_type'] === 'receive'){
                  $current_due = $payable->due_amount - $validated['amount'];
              }else{
                  $current_due = $payable->due_amount + $validated['amount'];
              }

            }else{
                if($validated['payment_type'] === 'pay'){
                    $current_due = $payable->due_amount - $validated['amount'];
                }else{
                    $current_due = $payable->due_amount + $validated['amount'];
                }
            }

                if($current_due <0){
                     $isAdvance = true;
                }

            $last_payment = Payment::latest('id')
                    ->first();

                // যদি আগের কোনো পেমেন্ট থাকে, তাহলে তার আইডি নাও, না থাকলে 0 ধরা হবে
                $next_id = $last_payment ? $last_payment->id + 1 : 1;

                // এখন রেফারেন্স তৈরি করো
                $ref = $isAdvance
                    ? 'ADV-PAY-' . str_pad($next_id, 2, '0', STR_PAD_LEFT)
                    : 'PAY-' . str_pad($next_id, 2, '0', STR_PAD_LEFT);


            // Create Transaction
            $transaction = Transaction::create([
                'reference_no' => $ref,
                'transactable_type' => $payableModel,
                'transactable_id' => $validated['account_id'],
                'reference_type' => 'Payment',
                'transaction_date' => $validated['payment_date'],
                'transaction_type' => $isAdvance ? 'advance_payment' : 'payment',
                'gross_amount' => $validated['amount'],
                'net_amount' => $validated['amount'],
                'narration' => $validated['narration'] ?? ($isAdvance ? 'Advance payment for ' . $payable->name : 'Payment for ' . $payable->name),
                'status' => 'completed',
                'branch_id' => Branch::where("is_primary",true)->first()->id,
            ]);

            // Create Payment
            $payment = Payment::create([
                'payable_type' => $payableModel,
                'payable_id' => $validated['account_id'],
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'payment_type' => $validated['payment_type'],
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'payment_account_id' => $validated['payment_account_id'],
                'reference_no' => $transaction->reference_no,
                'trx_id' => $validated['trx_id'],
                'narration' => $validated['narration'],
                'transaction_id' => $transaction->id,
                'sale_id' => $validated['sale_id'] ?? null,
                'supplier_bank_id' => $validated['supplier_bank_id'] ?? null,
                'previous_due' => $previous_due,
                'current_due' => $current_due,
            ]);

            // Journal Entries
            $accountCode = $payableModel === Customer::class ? '1005' : '2009'; // Receivable for customers, Payable for suppliers
            $mainAccount = Account::where('account_code', $accountCode)->first();
            $paymentAccount = Account::find($validated['payment_account_id']);

            if (!$mainAccount || !$paymentAccount) {
                throw new \Exception("Required accounts ($accountCode or payment account) not found.");
            }

            if ($payableModel === Customer::class) {
                if ($validated['payment_type'] === 'receive') {
                    // Customer pays us: Debit Payment Account (Cash/Bank), Credit Accounts Receivable
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                } else {
                    // We pay customer (refund/advance): Debit Accounts Receivable, Credit Payment Account
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                }
            } else {
                if ($validated['payment_type'] === 'pay') {
                    // We pay supplier: Debit Accounts Payable, Credit Payment Account
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                } else {
                    // Supplier pays us (refund/advance): Debit Payment Account, Credit Accounts Payable
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('backend.payments.index')->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to record payment: ' . $e->getMessage()]);
        }
    }

    public function edit(Payment $payment)
    {
        $branches = Branch::all();
        $customers = Customer::all();
        $suppliers = Supplier::all();
        $sales = Sale::all();
        $payment_accounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
        return view('backend.pages.payments.edit', compact('payment', 'branches', 'customers', 'suppliers', 'sales', 'payment_accounts'));
    }


     public function update(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'payment_type' => 'required|in:pay,receive',
            'account_type' => 'required|in:Customer,Supplier',
            'account_id' => 'required|numeric',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_account_id' => 'required|exists:accounts,id',
            'trx_id' => 'nullable|string|max:255',
            'narration' => 'nullable|string',
            'sale_id' => 'nullable|exists:sales,id',
            'supplier_bank_id' => 'nullable|exists:supplier_banks,id',
        ]);

        DB::beginTransaction();
        try {
            $payableModel = $validated['account_type'] === 'Customer' ? Customer::class : Supplier::class;
            $payable = $payableModel::findOrFail($validated['account_id']);
            $isAdvance = false;

            $previous_due = $payment->previous_due;
            if($payableModel === Customer::class){
              if($validated['payment_type'] === 'receive'){
                  $current_due = $previous_due - $validated['amount'];
              }else{
                  $current_due = $previous_due + $validated['amount'];
              }

            }else{
                if($validated['payment_type'] === 'pay'){
                    $current_due = $previous_due - $validated['amount'];
                }else{
                    $current_due =$previous_due + $validated['amount'];
                }
            }

                if($current_due <0){
                     $isAdvance = true;
                }


            $ref = $payment->reference_no;

            // Delete old journal entries and transaction
            if ($payment->transaction_id) {
                JournalEntry::where('transaction_id', $payment->transaction_id)->delete();
                Transaction::where('id', $payment->transaction_id)->delete();
            }

            // Create new transaction


            $transaction = Transaction::create([
                'reference_no' => $ref,
                'transactable_type' => $payableModel,
                'transactable_id' => $validated['account_id'],
                'reference_type' => 'Payment',
                'transaction_date' => $validated['payment_date'],
                'transaction_type' => $isAdvance ? 'advance_payment' : 'payment',
                'gross_amount' => $validated['amount'],
                'net_amount' => $validated['amount'],
                'narration' => $validated['narration'] ?? ($isAdvance ? 'Advance payment for ' . $payable->name : 'Payment for ' . $payable->name),
                'status' => 'completed',
                'branch_id' => Branch::where("is_primary",true)->first()->id,
            ]);



            // Update Payment
            $payment->update([
                'payable_type' => $payableModel,
                'payable_id' => $validated['account_id'],
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'payment_type' => $validated['payment_type'],
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'payment_account_id' => $validated['payment_account_id'],
                'reference_no' => $transaction->reference_no,
                'trx_id' => $validated['trx_id'],
                'narration' => $validated['narration'],
                'transaction_id' => $transaction->id,
                'sale_id' => $validated['sale_id'] ?? null,
                'supplier_bank_id' => $validated['supplier_bank_id'] ?? null,
                'current_due'=>$current_due
            ]);

            // Journal Entries
            $accountCode = $payableModel === Customer::class ? '1005' : '2009';
            $mainAccount = Account::where('account_code', $accountCode)->first();
            $paymentAccount = Account::find($validated['payment_account_id']);

            if (!$mainAccount || !$paymentAccount) {
                throw new \Exception("Required accounts ($accountCode or payment account) not found.");
            }

            if ($payableModel === Customer::class) {
                if ($validated['payment_type'] === 'receive') {
                    // Customer pays us: Debit Payment Account, Credit Accounts Receivable
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                } else {
                    // We pay customer: Debit Accounts Receivable, Credit Payment Account
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                }
            } else {
                if ($validated['payment_type'] === 'pay') {
                    // We pay supplier: Debit Accounts Payable, Credit Payment Account
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                } else {
                    // Supplier pays us: Debit Payment Account, Credit Accounts Payable
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $paymentAccount->id,
                        'debit' => $validated['amount'],
                        'credit' => 0,
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $mainAccount->id,
                        'debit' => 0,
                        'credit' => $validated['amount'],
                        'entry_date' => $validated['payment_date'],
                        'branch_id' => Branch::where("is_primary",true)->first()->id,
                        'reference_type' => 'Payment',
                        'reference_id' => $payment->id,
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('backend.payments.index')->with('success', 'Payment updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return $e;
            Log::error('Payment Update Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update payment: ' . $e->getMessage()]);
        }
    }



    public function destroy(Payment $payment)
    {
        DB::beginTransaction();
        try {
            if ($payment->transaction_id) {
                JournalEntry::where('transaction_id', $payment->transaction_id)->delete();
                Transaction::where('id', $payment->transaction_id)->delete();
            }
            $payment->delete();

            DB::commit();
            return redirect()->route('backend.payments.index')->with('success', 'Payment deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment Deletion Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to delete payment: ' . $e->getMessage()]);
        }
    }

    public function printInvoice(Payment $payment)
    {
        $payment->load('payable', 'branch', 'paymentAccount', 'sale', 'supplierBank');
        $invoiceSetting = InvoiceSetting::first();
        return view('backend.pages.payments.invoice', compact('payment', 'invoiceSetting'));
    }

    public function getAccountDetails(Request $request)
    {
        $validated = $request->validate([
            'account_type' => 'required|in:Customer,App\Models\Supplier',
            'account_id' => 'required|numeric',
        ]);

        $model = $validated['account_type'];
        $account = $model::findOrFail($validated['account_id']);
        $dueAmount = $account->due_amount;

        return response()->json([
            'name' => $account->name,
            'due_amount' => number_format($dueAmount, 2),
            'is_receivable' => $model === Customer::class ? ($dueAmount > 0 ? true : false) : false,
            'is_payable' => $model === Supplier::class ? ($dueAmount > 0 ? true : false) : false,
        ]);
    }
}
