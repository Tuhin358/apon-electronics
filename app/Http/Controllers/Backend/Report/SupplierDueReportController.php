<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\Supplier\Supplier; // Assuming the Supplier model path
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use Illuminate\Http\Request;

class SupplierDueReportController extends Controller
{
    // Accounts Payable এর কোড (From your Seeder)
    const ACCOUNTS_PAYABLE_CODE = '2009'; // Liability Account

    public function index(Request $request)
    {
        // Get filter input
        $selected_supplier_id = $request->input('supplier_id');

        // Get the Accounts Payable Account once
        $accountsPayable = Account::where('account_code', self::ACCOUNTS_PAYABLE_CODE)->first();

        if (!$accountsPayable) {
            return back()->withErrors('Accounts Payable account (2009) not found. Check your seeder/database.');
        }

        // Base Query for Suppliers
        $query = Supplier::query();

        // Filter by specific supplier if requested
        if ($selected_supplier_id) {
            $query->where('id', $selected_supplier_id);
        }

        $suppliers = $query->get();

        // 2. Due Amount Calculation and Filtering
        $report_data = $suppliers->map(function (Supplier $supplier) use ($accountsPayable) {

            // Get the morph class name
            $supplier_morph_type = $supplier->getMorphClass();

            // Calculate the total balance for this supplier in the Accounts Payable account (2009)
            // Liability Balance = Credit - Debit

            $query = JournalEntry::where('account_id', $accountsPayable->id)
                ->join('transactions', 'journal_entries.transaction_id', '=', 'transactions.id')
                ->where('transactions.transactable_type', $supplier_morph_type)
                ->where('transactions.transactable_id', $supplier->id);

            $debit = $query->sum('journal_entries.debit');
            $credit = $query->sum('journal_entries.credit');

            // Payable Due = Credit (Invoices) - Debit (Payments/Returns)
            $due_amount = $credit - $debit;

            return [
                'id' => $supplier->id,
                'name' => $supplier->name,
                'phone' => $supplier->phone, // Assuming phone field exists
                'email' => $supplier->email, // Assuming email field exists
                'due_amount' => round($due_amount, 2),
            ];
        })
        // 3. Filtering: Only keep suppliers where Due Amount > 0 (meaning we owe them money)
        ->filter(function ($data) {
            return $data['due_amount'] > 0;
        })
        ->sortByDesc('due_amount')
        ->values();

        // Total Due calculation
        $total_due = $report_data->sum('due_amount');

        // Fetch all suppliers for the dropdown filter
        $all_suppliers = Supplier::orderBy('name')->get(['id', 'name']);

        return view('backend.pages.reports.supplier_due_report', compact(
            'report_data',
            'total_due',
            'all_suppliers',
            'selected_supplier_id'
        ));
    }
}
