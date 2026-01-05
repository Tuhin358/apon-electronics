<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\accounts\Transaction;
use App\Models\expense\Expense;
use App\Models\Sale\SaleItem;
use App\Models\Sale\SaleReturnItem;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SummaryReportController extends Controller
{
    public function index(Request $request)
    {
        // Get filter inputs
        $start_date = $request->input('start_date', now()->startOfYear()->toDateString());
        $end_date = $request->input('end_date', now()->endOfYear()->toDateString());

        // Define account codes from seeder (Note: Only purchase codes are needed for the corrected logic below)
        $sales_account_codes = ['4001', '4002', '4003', '4004', '4005']; // Income accounts
        $purchase_account_codes = ['5001', '5002', '5003', '5004']; // Cost of Sales accounts
        $expense_account_codes = ['7001', '7002', '7003', '7004', '7005', '7006', '7007', '7008', '7009', '7010']; // Operating Expenses

        // Get COGS/Purchase accounts (used for the corrected purchase_cost logic)
        $purchase_accounts = \App\Models\accounts\Account::whereIn('account_code', $purchase_account_codes)->get();
        $cogs_codes = $purchase_accounts->pluck('account_code'); // Use this for efficient lookup

        //----------------------------------------------------------------------
        // 1. Calculate Sale Amount (from SaleItem, adjusted for SaleReturnItem)
        //----------------------------------------------------------------------
        $sales = SaleItem::whereHas('sale', function ($query) use ($start_date, $end_date) {
            // NOTE: It's better to check 'sale_date' or 'transaction_date' if available on the Sale model. Assuming 'created_at' for now.
            $query->whereBetween('created_at', [$start_date, Carbon::parse($end_date)->endOfDay()]);
        })->sum('sub_total');

        $sales_returns = SaleReturnItem::whereHas('saleReturn', function ($query) use ($start_date, $end_date) {
            $query->whereBetween('created_at', [$start_date, Carbon::parse($end_date)->endOfDay()]);
        })->sum('sub_total');

        $sale_amount = $sales - $sales_returns;

        //----------------------------------------------------------------------
        // 2. Calculate Purchase Cost (CORRECTED LOGIC)
        //----------------------------------------------------------------------
        $purchase_cost = Transaction::whereHas('journalEntries.account', function ($query) use ($purchase_account_codes) {
            $query->whereIn('account_code', $purchase_account_codes);
        })
        ->whereBetween('transaction_date', [$start_date, $end_date])
        ->with(['journalEntries.account'])
        ->get()
        ->sum(function ($transaction) use ($cogs_codes) {
            $net_cost = 0;

            // Loop through all journal entries in the transaction
            foreach ($transaction->journalEntries as $entry) {
                $account = $entry->account;
                if (!$account || !$cogs_codes->contains($account->account_code)) continue;

                // COGS/Purchases are Debit-balanced. Sum Debits (increases cost).
                $net_cost += $entry->debit;

                // If it's a Contra-Expense (like Purchase Return), subtract Credits (decreases cost).
                if ($account->type === 'contra_expense') {
                    $net_cost -= $entry->credit;
                }
            }
            return $net_cost;
        });

        //----------------------------------------------------------------------
        // 3. Calculate Expense (from Expense model)
        //----------------------------------------------------------------------
        $expense = Expense::whereBetween('date', [$start_date, $end_date])->sum('amount');

        //----------------------------------------------------------------------
        // 4. Calculate Sell Profit (from SaleItem)
        //----------------------------------------------------------------------
        $sell_profit = SaleItem::whereHas('sale', function ($query) use ($start_date, $end_date) {
            $query->whereBetween('created_at', [$start_date, Carbon::parse($end_date)->endOfDay()]);
        })->sum('profit');

        //----------------------------------------------------------------------
        // 5. Top Sale Product List
        //----------------------------------------------------------------------
        $top_sale_products = SaleItem::select('product_id')
            ->selectRaw('SUM(quantity) as total_quantity')
            ->selectRaw('SUM(sub_total) as total_amount')
            ->whereHas('sale', function ($query) use ($start_date, $end_date) {
                $query->whereBetween('created_at', [$start_date, Carbon::parse($end_date)->endOfDay()]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_amount')
            ->take(5)
            ->with('product')
            ->get();

        //----------------------------------------------------------------------
        // 6. Expense List
        //----------------------------------------------------------------------
        $expense_list = Expense::whereBetween('date', [$start_date, $end_date])
            ->with(['expenseHead', 'paymentAccount'])
            ->get();

        //----------------------------------------------------------------------
        // 7. Supplier and Customer Payments
        //----------------------------------------------------------------------
        $supplier_payments = Payment::where('payable_type', 'App\Models\Supplier\Supplier')
            ->whereBetween('payment_date', [$start_date, $end_date])
            ->with(['payable', 'paymentAccount'])
            ->get();

        $customer_payments = Payment::where('payable_type', 'App\Models\Customer\Customer')
            ->whereBetween('payment_date', [$start_date, $end_date])
            ->with(['payable', 'paymentAccount'])
            ->get();

        //----------------------------------------------------------------------
        // 8. Return View
        //----------------------------------------------------------------------
        return view('backend.pages.reports.summary', compact(
            'sale_amount', 'purchase_cost', 'expense', 'sell_profit',
            'top_sale_products', 'expense_list', 'supplier_payments', 'customer_payments',
            'start_date', 'end_date'
        ));
    }
}
