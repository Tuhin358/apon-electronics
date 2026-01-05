<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OpeningBalance;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\CustomerPayment;
use App\Models\Sale\Sale;
use App\Models\CustomerPhone;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CustomerController extends Controller
{
   public function index(Request $request)
{
    $search = $request->query('search', '');
    $query = Customer::with('openingBalance', 'phones');

    if (!empty($search)) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'LIKE', '%' . $search . '%')
              ->orWhere('phone', 'LIKE', '%' . $search . '%')
              ->orWhereHas('phones', function ($q) use ($search) {
                  $q->where('phone', 'LIKE', '%' . $search . '%');
              });
        });
    }

    // 🧩 নতুন কাস্টমারগুলো সামনে দেখানোর জন্য
    $customers = $query->latest()->paginate(10);

    return view('backend.pages.customers.index', compact('customers', 'search'));
}


    public function create()
    {
        return view('backend.pages.customers.create');
    }

    public function store(Request $request,$ajax_request=false)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|unique:customers,email',
            'phone' => 'required|max:20',
            'phones' => 'nullable|array',
            'phones.*' => 'nullable|string|max:20|distinct|unique:customer_phones,phone',
            'address' => 'nullable|string',
            'credit_limit' => 'required|numeric|min:0',
            'opening_due' => 'nullable|numeric|min:0',
            'balance_type' => 'nullable|in:payable,receivable',
            'balance_date' => 'nullable|date',
        ]);

      

     
        DB::beginTransaction();
        try {
            // Create Customer
            $customer = Customer::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'credit_limit' => $validated['credit_limit'],
            ]);

            // Store additional phone numbers
            if (!empty($validated['phones'])) {
                foreach ($validated['phones'] as $phone) {
                    if ($phone) {
                        CustomerPhone::create([
                            'customer_id' => $customer->id,
                            'phone' => $phone,
                        ]);
                    }
                }
            }

            if ($validated['opening_due'] && $validated['opening_due'] > 0) {
                // Create Transaction
                $transaction = Transaction::create([
                    'reference_no' => 'CUST-OPEN-' . now()->format('Ymd') . '-' . rand(100, 999),
                    'transactable_type' => Customer::class,
                    'transactable_id' => $customer->id,
                    'reference_type' => 'OpeningBalance',
                    'transaction_date' => $validated['balance_date'],
                    'transaction_type' => 'opening_balance',
                    'gross_amount' => $validated['opening_due'],
                    'net_amount' => $validated['opening_due'],
                    'narration' => "Opening balance for customer {$customer->name}",
                    'status' => 'completed',
                    'branch_id' => 1,
                ]);

                // Create OpeningBalance
                OpeningBalance::create([
                    'entity_type' => Customer::class,
                    'entity_id' => $customer->id,
                    'type' => $validated['balance_type'],
                    'amount' => $validated['opening_due'],
                    'balance_date' => $validated['balance_date'],
                    'transaction_id' => $transaction ? $transaction->id : null,
                ]);

                // Journal Entries
                $receivableAccount = Account::where('account_code', '1005')->first();
                $payableAccount = Account::where('account_code', '2009')->first();
                $adjustmentAccount = Account::where('account_code', '3010')->first();

                if (!$receivableAccount || !$payableAccount || !$adjustmentAccount) {
                    throw new \Exception("Required accounts (1005, 2009, or 3010) not found.");
                }

                if ($validated['balance_type'] === 'receivable') {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $receivableAccount->id,
                        'debit' => $validated['opening_due'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $adjustmentAccount->id,
                        'debit' => 0,
                        'credit' => $validated['opening_due'],
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                } else {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $adjustmentAccount->id,
                        'debit' => $validated['opening_due'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $payableAccount->id,
                        'debit' => 0,
                        'credit' => $validated['opening_due'],
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                }
            }

            DB::commit();
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Customer created successfully.',
                    'customer' => [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'due_amount' => $customer->due_amount ?? 0,
                        'credit_limit' => $customer->credit_limit ?? 0,
                    ]
                ]);
            }
            if($ajax_request){
                return response()->json([
                    'success' => true,
                    'message' => 'Customer created successfully.',
                    'customer' => [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'due_amount' => $customer->due_amount ?? 0,
                        'credit_limit' => $customer->credit_limit ?? 0,
                    ]
                ]);
            }
            return redirect()->route('backend.customers.index')->with('success', 'Customer created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Creation Error: ' . $e);
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create customer : ' . $e
                ], 500);
            }

             if ($ajax_request) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create customer : ' . $e
                ], 500);
            }
            return back()->withErrors(['error' => 'Failed to create customer: ' . $e]);
        }
    }

    public function edit($id)
    {
        $customer = Customer::with('openingBalance', 'phones')->findOrFail($id);
        return view('backend.pages.customers.edit', compact('customer'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
            'phones' => 'nullable|array',
            'phones.*' => 'nullable|string|max:20|distinct|unique:customer_phones,phone',
            'address' => 'nullable|string',
            'credit_limit' => 'required|numeric|min:0',
            'opening_due' => 'required|numeric|min:0',
            'balance_type' => 'required|in:payable,receivable',
            'balance_date' => 'required|date',
        ]);

        DB::beginTransaction();
        try {
            $customer = Customer::findOrFail($id);
            $openingBalance = $customer->openingBalance;

            // Update customer details
            $customer->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'credit_limit' => $validated['credit_limit'],
            ]);

            // Delete existing additional phone numbers
            CustomerPhone::where('customer_id', $customer->id)->delete();

            // Store new additional phone numbers
            if (!empty($validated['phones'])) {
                foreach ($validated['phones'] as $phone) {
                    if ($phone) {
                        CustomerPhone::create([
                            'customer_id' => $customer->id,
                            'phone' => $phone,
                        ]);
                    }
                }
            }

            // Reverse old opening balance transaction (if exists)
            if ($openingBalance && $openingBalance->transaction_id) {
                JournalEntry::where('transaction_id', $openingBalance->transaction_id)->delete();
                Transaction::where('id', $openingBalance->transaction_id)->delete();
                $openingBalance->delete();
            }

            // Create new opening balance and transaction (if opening_due > 0)
            if ($validated['opening_due'] > 0) {
                $transaction = Transaction::create([
                    'reference_no' => 'CUST-OPEN-' . now()->format('Ymd') . '-' . rand(100, 999),
                    'transactable_type' => Customer::class,
                    'transactable_id' => $customer->id,
                    'reference_type' => 'OpeningBalance',
                    'transaction_date' => $validated['balance_date'],
                    'transaction_type' => 'opening_balance',
                    'gross_amount' => $validated['opening_due'],
                    'net_amount' => $validated['opening_due'],
                    'narration' => "Updated opening balance for customer {$customer->name}",
                    'status' => 'completed',
                    'branch_id' => 1,
                ]);

                OpeningBalance::create([
                    'entity_type' => Customer::class,
                    'entity_id' => $customer->id,
                    'type' => $validated['balance_type'],
                    'amount' => $validated['opening_due'],
                    'balance_date' => $validated['balance_date'],
                    'transaction_id' => $transaction ? $transaction->id : null,
                ]);

                // Journal Entries
                $receivableAccount = Account::where('account_code', '1005')->first();
                $payableAccount = Account::where('account_code', '2009')->first();
                $adjustmentAccount = Account::where('account_code', '3010')->first();

                if (!$receivableAccount || !$payableAccount || !$adjustmentAccount) {
                    throw new \Exception("Required accounts (1005, 2009, or 3010) not found.");
                }

                if ($validated['balance_type'] === 'receivable') {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $receivableAccount->id,
                        'debit' => $validated['opening_due'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $adjustmentAccount->id,
                        'debit' => 0,
                        'credit' => $validated['opening_due'],
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                } else {
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $adjustmentAccount->id,
                        'debit' => $validated['opening_due'],
                        'credit' => 0,
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                    JournalEntry::create([
                        'transaction_id' => $transaction->id,
                        'account_id' => $payableAccount->id,
                        'debit' => 0,
                        'credit' => $validated['opening_due'],
                        'entry_date' => $validated['balance_date'],
                        'branch_id' => 1,
                        'reference_type' => 'OpeningBalance',
                        'reference_id' => $customer->id,
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('backend.customers.index')->with('success', 'Customer updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Update Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to update customer: ' . $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();
        try {
            $customer = Customer::findOrFail($id);
            $openingBalance = $customer->openingBalance;

            if ($openingBalance && $openingBalance->transaction_id) {
                JournalEntry::where('transaction_id', $openingBalance->transaction_id)->delete();
                Transaction::where('id', $openingBalance->transaction_id)->delete();
                $openingBalance->delete();
            }

            // Delete additional phone numbers
            CustomerPhone::where('customer_id', $customer->id)->delete();

            $customer->delete();

            DB::commit();
            return redirect()->route('backend.customers.index')->with('success', 'Customer deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Customer Deletion Error: ' . $e->getMessage());
            return back()->withErrors(['error' => 'Failed to delete customer: ' . $e->getMessage()]);
        }
    }

    public function showPayments(Customer $customer)
    {
        $payments = CustomerPayment::where('customer_id', $customer->id)
                                   ->with('branch', 'paymentAccount')
                                   ->latest()
                                   ->paginate(15);

        return view('backend.pages.customers.payments', compact('customer', 'payments'));
    }

    public function showStatement(Customer $customer)
    {
        $accountsReceivable = Account::where('account_code', '1005')->first();
        if (!$accountsReceivable) {
            return back()->withErrors(['error' => 'Accounts Receivable account (1005) not found.']);
        }

        $journalEntries = JournalEntry::where('account_id', $accountsReceivable->id)
            ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
            ->where('transactions.transactable_type', Customer::class)
            ->where('transactions.transactable_id', $customer->id)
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
            $description = '';
            $reference = $entry->reference_no;

            if ($entry->reference_type === 'Sale') {
                $sale = Sale::find($entry->reference_id);
                $description = 'Sale Invoice' . ($sale ? ' (' . $sale->reference_no . ')' : '');
                $runningBalance += $entry->debit - $entry->credit;
            } elseif ($entry->reference_type === 'CustomerPayment') {
                $payment = CustomerPayment::find($entry->reference_id);
                $description = 'Payment Received' . ($payment ? ' (' . $payment->reference_no . ')' : '');
                $runningBalance += $entry->debit - $entry->credit;
            } elseif ($entry->reference_type === 'OpeningBalance') {
                $description = 'Opening Balance';
                $runningBalance += $entry->debit - $entry->credit;
            } else {
                $description = $entry->reference_type;
                $runningBalance += $entry->debit - $entry->credit;
            }

            return [
                'date' => $entry->entry_date,
                'reference_no' => $reference,
                'description' => $description,
                'debit' => $entry->debit,
                'credit' => $entry->credit,
                'balance' => $runningBalance,
            ];
        });

        $perPage = 15;
        $page = request()->input('page', 1);
        $items = $ledger->slice(($page - 1) * $perPage, $perPage)->all();

        $paginatedLedger = new LengthAwarePaginator(
            $items,
            $ledger->count(),
            $perPage,
            $page,
            ['path' => route('backend.customers.statement', $customer)]
        );

        return view('backend.pages.customers.statement', compact('customer', 'paginatedLedger'));
    }

    public function printStatement(Customer $customer)
    {
        $accountsReceivable = Account::where('account_code', '1005')->first();
        if (!$accountsReceivable) {
            return back()->withErrors(['error' => 'Accounts Receivable account (1005) not found.']);
        }

        $journalEntries = JournalEntry::where('account_id', $accountsReceivable->id)
            ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
            ->where('transactions.transactable_type', Customer::class)
            ->where('transactions.transactable_id', $customer->id)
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
            $description = $entry->reference_type === 'Sale' ? 'Sale Invoice' : ($entry->reference_type === 'CustomerPayment' ? 'Payment Received' : $entry->reference_type);
            $runningBalance += $entry->debit - $entry->credit;

            return [
                'date' => $entry->entry_date,
                'reference_no' => $entry->reference_no,
                'description' => $description,
                'debit' => $entry->debit,
                'credit' => $entry->credit,
                'balance' => $runningBalance,
            ];
        });

        $finalBalance = $ledger->isEmpty() ? 0 : $ledger->last()['balance'];

        return view('backend.pages.customers.print_statement', compact('customer', 'ledger', 'finalBalance'));
    }
    public function getCustomerSales($customerId)
{
    $sales = Sale::where('customer_id', $customerId)->get(['id', 'reference_no','current_due']);
    return response()->json($sales);
}



// CustomerController.php

public function import()
{
    return view('backend.pages.customers.import');
}

public function downloadSample()
{
    $filename = "customer_import_sample.csv";
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=$filename",
    ];

    $sampleData = [
        ['name', 'email', 'phone', 'opening_due', 'balance_type', 'balance_date', 'credit_limit'],
        ['John Doe', 'john@example.com', '01712345678', '5000.00', 'receivable', '2024-01-01', '100000'],
        ['Jane Smith', 'jane@example.com', '01812345678', '0.00', 'payable', '2024-01-01', '50000'],
        ['Mike Johnson', 'mike@example.com', '01912345678', '2500.50', 'receivable', '2024-01-01', '75000'],
        ['Sarah Wilson', 'sarah@example.com', '01612345678', '0.00', 'receivable', '2024-01-01', '200000'],
        ['', '', '', '', '', '', ''],
        ['# Instructions:'],
        ['# name: Customer name (required)'],
        ['# email: Email address (optional, must be unique)'],
        ['# phone: Primary phone number (required, must be unique)'],
        ['# opening_due: Opening due amount (numeric, default: 0)'],
        ['# balance_type: receivable or payable (default: receivable)'],
        ['# balance_date: Date in YYYY-MM-DD format (default: today)'],
        ['# credit_limit: Credit limit amount (numeric, default: 1000000)'],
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
    $request->validate([
        'csv_file' => 'required|file|mimes:csv,txt|max:10240'
    ]);

    DB::beginTransaction();
    try {
        $file = $request->file('csv_file');
        $csvData = array_map('str_getcsv', file($file));
        $header = array_map('strtolower', array_map('trim', array_shift($csvData)));

        $successCount = 0;
        $errorRows = [];
        $createdCustomers = [];
        foreach ($csvData as $rowIndex => $row) {
            try {
                // Skip empty rows and comment rows
                if (empty($row) || count($row) < count($header) || str_starts_with(trim($row[0]), '#') || $row=="") {
                    continue;
                }

                $data = array_combine($header, $row);

                // Validate required fields
                if (empty(trim($data['name']))) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Customer name is required";
                    continue;
                }

                if (empty(trim($data['phone']))) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Phone number is required";
                    continue;
                }

                $customerName = trim($data['name']);
                $email = !empty(trim($data['email'] ?? '')) ? trim($data['email']) : null;
                $phone = trim($data['phone']);
                $openingDue = isset($data['opening_due']) && is_numeric($data['opening_due']) ? (float)$data['opening_due'] : 0;
                $balanceType = in_array(strtolower(trim($data['balance_type'] ?? '')), ['receivable', 'payable']) ? strtolower(trim($data['balance_type'])) : 'receivable';
                $balanceDate = !empty(trim(convertDateFormat($data['balance_date']) ?? '')) ? trim(convertDateFormat($data['balance_date'])) : now()->format('Y-m-d');
                $creditLimit = isset($data['credit_limit']) && is_numeric($data['credit_limit']) ? (float)$data['credit_limit'] : 1000000;

                // Validate email uniqueness
                if ($email) {
                    $existingEmail = Customer::where('email', $email)->first();
                    if ($existingEmail) {
                        $errorRows[] = "Row " . ($rowIndex + 2) . ": Email already exists - " . $email;
                        continue;
                    }
                }

                // Validate phone uniqueness
                $existingPhone = Customer::where('phone', $phone)->first();
            

                // Validate balance date format
                if (!strtotime($balanceDate)) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Invalid balance date format - " . $balanceDate;
                    continue;
                }

                // Validate numeric values
                if ($openingDue < 0) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Opening due cannot be negative";
                    continue;
                }

                if ($creditLimit < 0) {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Credit limit cannot be negative";
                    continue;
                }

                // Create customer using existing store logic
                $customerRequest = new Request([
                    'name' => $customerName,
                    'email' => $email,
                    'phone' => $phone,
                    'phones' => [], // No additional phones in CSV
                    'address' => '', // No address in CSV
                    'credit_limit' => $creditLimit,
                    'opening_due' => $openingDue,
                    'balance_type' => $balanceType,
                    'balance_date' => $balanceDate,
                ]);

                // Call your existing store method

                $response = $this->store($customerRequest,true);


                // Check if store was successful
                if ($response->getStatusCode() === 200) {
                    $responseData = json_decode($response->getContent(), true);
                    if ($responseData['success']) {
                        $successCount++;
                        $createdCustomers[] = $responseData['customer']['id'];
                    } else {
                        $errorRows[] = "Row " . ($rowIndex + 2) . ": " . $responseData['message'];
                    }
                } else {
                    $errorRows[] = "Row " . ($rowIndex + 2) . ": Failed to create customer";
                }

            } catch (\Exception $e) {
                $errorRows[] = "Row " . ($rowIndex + 2) . ": " . $e;
            }
        }


        $message = "Customers imported successfully. Created: {$successCount}" .
                  (count($errorRows) > 0 ? ", Errors: " . count($errorRows) : "");

        if (!empty($errorRows)) {

            DB::rollBack();

            return back()->with('warning', $message)->with('errorRows', $errorRows);
        }


               DB::commit();


        return redirect()->route('backend.customers.index')->with('success', $message);

    } catch (\Exception $e) {
        DB::rollBack();



        return back()->withErrors(['error' => 'Import failed: ' . $e->getMessage()]);
    }
}
}
