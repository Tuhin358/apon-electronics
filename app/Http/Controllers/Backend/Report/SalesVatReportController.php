<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Account;
use App\Models\Sale\SaleItem;
use App\Models\Sale\SaleReturnItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SalesVatReportController extends Controller
{
    public function index(Request $request)
    {
        // Get filter inputs
        $start_date = $request->input('start_date', now()->startOfYear()->toDateString());
        $end_date = $request->input('end_date', now()->endOfYear()->toDateString());
        $group_by = $request->input('group_by', 'month'); // Default to month

        // Define account codes from seeder
        $sales_account_codes = ['4001', '4002', '4003']; // Sales Revenue, Sales Return, Sales Discount, etc.
        $vat_account_code = '2010'; // Taxes Payable for VAT collected on sales

        // For efficient lookup inside the loop
        $sales_codes = collect($sales_account_codes);

        // Calculate Sales and VAT
        $transactions = Transaction::whereHas('journalEntries.account', function ($query) use ($sales_account_codes, $vat_account_code) {
            $query->whereIn('account_code', array_merge($sales_account_codes, [$vat_account_code]));
        })
            ->whereBetween('transaction_date', [$start_date, $end_date])
            ->with(['journalEntries.account'])
            ->get();

        // Group transactions by period (month or day)
        $grouped_data = $transactions->groupBy(function ($transaction) use ($group_by) {
            $date = Carbon::parse($transaction->transaction_date);
            return $group_by === 'month' ? $date->format('Y-m') : $date->format('Y-m-d');
        });

        // Process report data
        $report_data = $grouped_data->map(function ($transactions, $period) use ($sales_codes, $vat_account_code) {
            $sales = 0;
            $vat_collected = 0;

            foreach ($transactions as $transaction) {
                foreach ($transaction->journalEntries as $entry) {
                    $account = $entry->account;
                    if (!$account) continue;

                    if ($sales_codes->contains($account->account_code)) {
                        // SALES/INCOME: Normal balance is Credit. Revenue is calculated as: Credit - Debit.
                        // This correctly sums credits (revenue) and subtracts debits (returns/discounts).
                        $sales_effect = $entry->credit - $entry->debit;
                        $sales += $sales_effect;

                    } elseif ($account->account_code === $vat_account_code) {
                        // VAT PAYABLE (Liability): Normal balance is Credit.
                        // VAT collected (increase liability) is the Credit amount.
                        // VAT paid/adjusted (decrease liability) is the Debit amount.
                        // Net VAT effect is: Credit - Debit.
                        $vat_effect = $entry->credit - $entry->debit;
                        $vat_collected += $vat_effect;
                    }
                }
            }

            // VAT collected should typically be a positive liability figure.
            // If sales returns/refunds result in a negative number for a period, that is correct.

            // Net Sales is typically 'Gross Sales' (all income accounts) plus/minus VAT effects,
            // but in the context of VAT reporting, it often means Sales excluding VAT.
            // Assuming Net Sales = Sales (from revenue accounts) - VAT (collected/payable)
            // NOTE: If you are calculating Gross Sales including VAT, the formula would change.
            $net_sales = $sales; // The 'sales' variable already represents net sales (Sales Revenue - Returns/Discounts)

            return [
                'period' => $period,
                'sales' => round($sales, 2),            // Sales Revenue (net of returns/discounts)
                'vat_collected' => round($vat_collected, 2), // VAT Liability (Credit - Debit)
                // The term 'net_sales' is often ambiguous. Here, we calculate sales net of VAT.
                'sales_excl_vat' => round($sales, 2),
                'sales_incl_vat' => round($sales + $vat_collected, 2),
            ];
        })->sortBy('period')->values();

        // Adjusting 'net_sales' and 'totals' to be more explicit (sales_excl_vat, sales_incl_vat)

        // Calculate totals
        $totals = [
            'total_sales_excl_vat' => round($report_data->sum('sales_excl_vat'), 2),
            'total_vat_collected' => round($report_data->sum('vat_collected'), 2),
            'total_sales_incl_vat' => round($report_data->sum('sales_incl_vat'), 2),
        ];

        // Rename the variable in the return statement for clarity
        return view('backend.pages.reports.sales_vat', compact('report_data', 'totals', 'start_date', 'end_date', 'group_by'));
    }
}
