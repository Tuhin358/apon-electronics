<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction;
use App\Models\Customer; // Assuming the Customer model path
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CustomerLedgerController extends Controller
{
    // Accounts Receivable এর কোড (From your Seeder)
    const ACCOUNTS_RECEIVABLE_CODE = '1005';

    public function index(Request $request)
    {
        // Get filter inputs
        $customer_id = $request->input('customer_id');
        $start_date = $request->input('start_date', now()->startOfYear()->toDateString());
        $end_date = $request->input('end_date', now()->endOfYear()->toDateString());

        $ledger_data = collect();
        $opening_balance = 0;
        $customer = null;
        $closing_balance = 0; // Initialize closing balance

        // Fetch all customers for the dropdown filter
        $customers = Customer::orderBy('name')->get(['id', 'name']);

        if ($customer_id) {
            $customer = $customers->firstWhere('id', $customer_id);

            if ($customer) {
                // 1. Find the Accounts Receivable Account
                $ar_account = Account::where('account_code', self::ACCOUNTS_RECEIVABLE_CODE)->first();

                if (!$ar_account) {
                    return back()->withErrors('Accounts Receivable account (1005) not found. Check your seeder/database.');
                }

                // Get the morph class name for the Customer model
                $customer_morph_type = $customer->getMorphClass();

                // 2. Base Query: Get all AR journal entries related to transactions
                //    where the 'transactable' is this specific Customer
                $base_query = JournalEntry::where('account_id', $ar_account->id)
                    ->whereHas('transaction', function ($query) use ($customer_id, $customer_morph_type) {
                        $query->where('transactable_type', $customer_morph_type)
                              ->where('transactable_id', $customer_id);
                    })
                    ->with(['transaction']);

                // 3. Calculate Opening Balance
                // Opening Balance = Transactions up to (start_date - 1 day)
                $opening_date_limit = Carbon::parse($start_date)->subDay()->toDateString();

                $opening_entries = (clone $base_query)
                    ->whereHas('transaction', function ($query) use ($opening_date_limit, $customer_id, $customer_morph_type) {
                        $query->where('transactable_type', $customer_morph_type)
                              ->where('transactable_id', $customer_id)
                              ->whereDate('transaction_date', '<=', $opening_date_limit);
                    })
                    ->get();

                // AR (Asset) is Debit-balanced. Debit increases, Credit decreases.
                $opening_balance = $opening_entries->sum(function ($entry) {
                    return $entry->debit - $entry->credit;
                });

                // 4. Get Ledger Data for the Reporting Period
                $period_entries = (clone $base_query)
                    ->whereHas('transaction', function ($query) use ($start_date, $end_date, $customer_id, $customer_morph_type) {
                        $query->where('transactable_type', $customer_morph_type)
                              ->where('transactable_id', $customer_id)
                              ->whereBetween('transaction_date', [$start_date, $end_date]);
                    })
                    ->orderBy('entry_date') // Use JournalEntry date if available, otherwise transaction_date
                    ->get()
                    ->sortBy(function($entry) {
                        // Sort by transaction date, then by JournalEntry ID to ensure correct running order
                        return $entry->transaction->transaction_date . ' ' . $entry->id;
                    });


                // 5. Process Ledger Data with Running Balance
                $running_balance = $opening_balance;

                foreach ($period_entries as $entry) {
                    $debit = $entry->debit; // Sales/Invoices (Increases Receivable)
                    $credit = $entry->credit; // Payments/Returns (Decreases Receivable)

                    $running_balance += ($debit - $credit);

                    $ledger_data->push([
                        'date' => $entry->transaction->transaction_date,
                        'narration' => $entry->transaction->narration ?? $entry->entry_narration, // Prefer Transaction narration
                        'ref_no' => $entry->transaction->reference_no ?? $entry->transaction->id,
                        'debit' => $debit,
                        'credit' => $credit,
                        'balance' => $running_balance,
                        'balance_type' => $running_balance >= 0 ? 'Dr' : 'Cr',
                    ]);
                }

                // Final/Closing Balance
                $closing_balance = $running_balance;
            }
        }

        return view('backend.pages.reports.customer_ledger', compact(
            'customers',
            'customer',
            'start_date',
            'end_date',
            'opening_balance',
            'closing_balance',
            'ledger_data'
        ));
    }
}
