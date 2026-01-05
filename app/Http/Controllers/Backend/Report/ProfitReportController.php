<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ProfitReportController extends Controller
{
    public function index(Request $request)
    {
        // Get filter inputs
        $start_date = $request->input('start_date', now()->startOfYear()->toDateString());
        $end_date = $request->input('end_date', now()->endOfYear()->toDateString());
        $group_by = $request->input('group_by', 'month'); // Default to month

        // Define account codes based on the seeder
        $sales_account_codes = ['4001', '4002', '4003', '4004', '4005']; // 4001: Sales, 4002: Sales Return (Contra), 4003: Sales Discount (Contra), 4004/4005: Other Income

        /* * গুরুত্বপূর্ণ পরিবর্তন:
         * COA অনুযায়ী, 5001-Purchase একটি Expense হিসেবে আছে।
         * Perpetual Inventory System-এ বিক্রিত পণ্যের খরচ শুধুমাত্র COGS (5004)-এ আসে।
         * 5001 (Purchase) কে বাদ দিয়ে শুধুমাত্র বিক্রয় সম্পর্কিত COGS এন্ট্রিগুলো (5002, 5003, 5004) বিবেচনা করা উচিত।
         * যদি 5001 কে COGS এ রাখতে চান, তবে নিশ্চিত করুন যেন Inventory System ডাবল কাউন্টিং না করে।
         * নিচে 5001-কে বাদ দিয়ে Perpetual System উপযোগী COGS অ্যারে ব্যবহার করা হলো।
         */
        $cogs_account_codes = ['5002', '5003', '5004']; // 5002: Purchase Return (Contra), 5003: Freight In, 5004: COGS

        $expense_account_codes = ['7001', '7002', '7003', '7004', '7005', '7006', '7007', '7008', '7009', '7010']; // Operating Expenses

        // Get accounts
        $sales_accounts = Account::whereIn('account_code', $sales_account_codes)->get();
        $cogs_accounts = Account::whereIn('account_code', $cogs_account_codes)->get();
        $expense_accounts = Account::whereIn('account_code', $expense_account_codes)->get();

        // Pluck codes for faster lookup inside the loop
        $sales_codes = $sales_accounts->pluck('account_code');
        $cogs_codes = $cogs_accounts->pluck('account_code');
        $expense_codes = $expense_accounts->pluck('account_code');

        // Get transactions within date range
        $transactions = Transaction::whereBetween('transaction_date', [$start_date, $end_date])
            ->with(['journalEntries.account'])
            ->get();

        // Group transactions by period (month or day)
        $grouped_data = $transactions->groupBy(function ($transaction) use ($group_by) {
            $date = Carbon::parse($transaction->transaction_date);
            return $group_by === 'month' ? $date->format('Y-m') : $date->format('Y-m-d');
        });

        // Calculate report data
        $report_data = $grouped_data->map(function ($transactions, $period) use ($sales_codes, $cogs_codes, $expense_codes) {
            $sales = 0;
            $cogs = 0;
            $expenses = 0;

            foreach ($transactions as $transaction) {
                foreach ($transaction->journalEntries as $entry) {
                    $account = $entry->account;
                    if (!$account) continue;

                    $account_code = $account->account_code;

                    if ($sales_codes->contains($account_code)) {
                        // SALES/INCOME (4000 Group): Normal balance is Credit.
                        // Net Effect: (Credit - Debit). এটি Sales (Credit) এবং Sales Return/Discount (Debit) উভয়ই সঠিকভাবে হ্যান্ডেল করে।
                        $sales_effect = $entry->credit - $entry->debit;
                        $sales += $sales_effect;

                    } elseif ($cogs_codes->contains($account_code)) {
                        // COGS Group (5000 Group, excluding 5001 Purchase): Normal balance is Debit.
                        // Net Effect: (Debit - Credit).
                        // ডেবিট COGS বাড়ায় (বিক্রির সময়), ক্রেডিট COGS কমায় (সেলস রিটার্নের সময় বা পারচেজ রিটার্নের জন্য)।
                        $cogs_effect = $entry->debit - $entry->credit;
                        $cogs += $cogs_effect;

                    } elseif ($expense_codes->contains($account_code)) {
                        // OPERATING EXPENSES (7000 Group): Normal balance is Debit.
                        // Net Effect: (Debit - Credit).
                        // ডেবিট খরচ বাড়ায়, ক্রেডিট (যদি থাকে, যেমন অ্যাডজাস্টমেন্ট) খরচ কমায়।
                        $expense_effect = $entry->debit - $entry->credit;
                        $expenses += $expense_effect;
                    }
                }
            }

            // Calculations are correct once the inputs (sales, cogs, expenses) are correct
            $gross_profit = $sales - $cogs;
            $net_profit = $gross_profit - $expenses;

            return [
                'period' => $period,
                'sales' => round($sales, 2),
                'cogs' => round($cogs, 2),
                'gross_profit' => round($gross_profit, 2),
                'expenses' => round($expenses, 2),
                'net_profit' => round($net_profit, 2),
            ];
        })->sortBy('period')->values();

        return view('backend.pages.reports.profit_loss', compact('report_data', 'start_date', 'end_date', 'group_by'));
    }
}
