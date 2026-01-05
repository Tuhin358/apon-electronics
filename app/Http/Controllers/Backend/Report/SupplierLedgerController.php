<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction;
use App\Models\Supplier\Supplier; // ধরে নিলাম আপনার সাপ্লাই মডেলের পাথের
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SupplierLedgerController extends Controller
{
    // Accounts Payable এর কোড (From your Seeder)
    const ACCOUNTS_PAYABLE_CODE = '2009'; // Liability Account

    public function index(Request $request)
    {
        // Get filter inputs
        $supplier_id = $request->input('supplier_id');
        $start_date = $request->input('start_date', now()->startOfYear()->toDateString());
        $end_date = $request->input('end_date', now()->endOfYear()->toDateString());

        $ledger_data = collect();
        $opening_balance = 0;
        $supplier = null;
        $closing_balance = 0; // Initialize closing balance

        // Fetch all suppliers for the dropdown filter
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        if ($supplier_id) {
            $supplier = $suppliers->firstWhere('id', $supplier_id);

            if ($supplier) {
                // 1. Find the Accounts Payable Account
                $ap_account = Account::where('account_code', self::ACCOUNTS_PAYABLE_CODE)->first();

                if (!$ap_account) {
                    return back()->withErrors('Accounts Payable account (2009) not found. Check your seeder/database.');
                }

                // Get the morph class name for the Supplier model
                $supplier_morph_type = $supplier->getMorphClass();

                // 2. Base Query: Get all AP journal entries related to transactions
                //    where the 'transactable' is this specific Supplier
                $base_query = JournalEntry::where('account_id', $ap_account->id)
                    ->whereHas('transaction', function ($query) use ($supplier_id, $supplier_morph_type) {
                        $query->where('transactable_type', $supplier_morph_type)
                              ->where('transactable_id', $supplier_id);
                    })
                    ->with(['transaction']);

                // 3. Calculate Opening Balance
                // Opening Balance = Transactions up to (start_date - 1 day)
                $opening_date_limit = Carbon::parse($start_date)->subDay()->toDateString();

                $opening_entries = (clone $base_query)
                    ->whereHas('transaction', function ($query) use ($opening_date_limit, $supplier_id, $supplier_morph_type) {
                        $query->where('transactable_type', $supplier_morph_type)
                              ->where('transactable_id', $supplier_id)
                              ->whereDate('transaction_date', '<=', $opening_date_limit);
                    })
                    ->get();

                // AP (Liability) is Credit-balanced. Credit increases, Debit decreases.
                $opening_balance = $opening_entries->sum(function ($entry) {
                    return $entry->credit - $entry->debit;
                });

                // 4. Get Ledger Data for the Reporting Period
                $period_entries = (clone $base_query)
                    ->whereHas('transaction', function ($query) use ($start_date, $end_date, $supplier_id, $supplier_morph_type) {
                        $query->where('transactable_type', $supplier_morph_type)
                              ->where('transactable_id', $supplier_id)
                              ->whereBetween('transaction_date', [$start_date, $end_date]);
                    })
                    ->orderBy('entry_date')
                    ->get()
                    ->sortBy(function($entry) {
                        // Sort by transaction date, then by JournalEntry ID to ensure correct running order
                        return $entry->transaction->transaction_date . ' ' . $entry->id;
                    });


                // 5. Process Ledger Data with Running Balance
                $running_balance = $opening_balance;

                foreach ($period_entries as $entry) {
                    $debit = $entry->debit; // Payments/Returns (Decreases Payable)
                    $credit = $entry->credit; // Purchases/Invoices (Increases Payable)

                    // Liability calculation: Credit - Debit
                    $running_balance += ($credit - $debit);

                    $ledger_data->push([
                        'date' => $entry->transaction->transaction_date,
                        'narration' => $entry->transaction->narration ?? $entry->entry_narration,
                        'ref_no' => $entry->transaction->reference_no ?? $entry->transaction->id,
                        'debit' => $debit,
                        'credit' => $credit,
                        'balance' => $running_balance,
                        // If positive, it's a Credit balance (Normal Payable). If negative, it's a Debit balance (Prepayment/Refund due).
                        'balance_type' => $running_balance >= 0 ? 'Cr' : 'Dr',
                    ]);
                }

                // Final/Closing Balance
                $closing_balance = $running_balance;
            }
        }

        return view('backend.pages.reports.supplier_ledger', compact(
            'suppliers',
            'supplier',
            'start_date',
            'end_date',
            'opening_balance',
            'closing_balance',
            'ledger_data'
        ));
    }
}
