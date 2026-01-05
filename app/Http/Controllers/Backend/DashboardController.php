<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

// Models used for KPI calculations
use App\Models\Sale\Sale;
use App\Models\expense\Expense; // Retaining this if you use it for other simple expense data
use App\Models\Customer; // Corrected path: use App\Models\Customer;
use App\Models\Supplier\Supplier;
use App\Models\Product\Product;
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction; // Transaction Model for report details

class DashboardController extends Controller
{
    /**
     * ড্যাশবোর্ড ভিউ লোড করা এবং KPI ডেটা সরবরাহ করা।
     * View Path: backend.pages.dashboard.index
     */
    public function index()
    {


        $today = now()->toDateString();
        $this_month_start = now()->startOfMonth()->toDateString();
        $today_end = now()->endOfDay()->toDateTimeString();

        // ----------------------------------------------------
        // A. Expense & Asset Calculation (Using Account Model Helper)
        // ----------------------------------------------------

        $asset_account_ids = Account::whereIn('type', ['asset', 'contra_asset'])
                                    ->pluck('id')
                                    ->toArray();

        $expense_account_ids = Account::whereIn('type', ['expense', 'contra_expense'])
                                    ->pluck('id')
                                    ->toArray();

        // 1. Total (Lifetime) Expense & Asset
        $total_expense_all_time = $this->calculateMultipleAccountBalances($expense_account_ids);
        $total_asset = $this->calculateMultipleAccountBalances($asset_account_ids);


        // 2. Today Expense (Filtered Journal Entries)
        $today_expense = $this->calculateFilteredExpense($expense_account_ids, $today, $today_end);

        // 3. Monthly Expense (Filtered Journal Entries)
        $monthly_expense = $this->calculateFilteredExpense($expense_account_ids, $this_month_start, $today_end);


        // ----------------------------------------------------
        // B. Sales, Receivable/Payable, & Counts
        // ----------------------------------------------------

        // Sales KPIs (Assuming Sale Model is used)
        $total_sales_all_time = Sale::sum('grand_total');
        $today_sales = Sale::whereDate('sale_date', $today)->sum('grand_total');
        $monthly_sales = Sale::whereBetween('sale_date', [$this_month_start, $today_end])->sum('grand_total');

        // Receivable/Payable (Using specific Account codes)
        $receivable_account = Account::where('account_code', '1005')->first();
        $payable_account = Account::where('account_code', '2009')->first();

        $total_receivable = $receivable_account ? $this->calculateSingleAccountBalance($receivable_account->id) : 0;
        $total_payable = $payable_account ? $this->calculateSingleAccountBalance($payable_account->id) : 0;

        // Counts
        $total_customer = Customer::count();
        $total_supplier = Supplier::count();
        $total_sale_invoice = Sale::count();
        $total_product = Product::count();

        // Charts Data (Last 6 Months Revenue)
        $chart_data = $this->getMonthlyRevenueData(6);


        return view('backend.pages.dashboard.index', compact(
            'today_sales', 'monthly_sales', 'total_sales_all_time',
            'today_expense', 'monthly_expense', 'total_expense_all_time',
            'total_receivable', 'total_payable', 'total_asset',
            'total_customer', 'total_supplier', 'total_sale_invoice', 'total_product',
            'chart_data'
        ));
    }

    // ------------------------------------
    //  HELPER FUNCTIONS (Core Accounting Logic)
    // ------------------------------------

    /**
     * একাধিক অ্যাকাউন্টের মোট ব্যালেন্স গণনা করা (প্রতিটি অ্যাকাউন্টের balance() ব্যবহার করে)।
     * (Lifetime Total Asset/Expense এর জন্য ব্যবহৃত)
     */
    private function calculateMultipleAccountBalances(array $accountIds)
    {
        if (empty($accountIds)) return 0;

        // Eager load journal entries relationship for N+1 optimization
        $accounts = Account::whereIn('id', $accountIds)->with('journalEntries')->get();

        $total_balance = 0;

        foreach ($accounts as $account) {
            // প্রতিটি অ্যাকাউন্টের জন্য Model Helper (balance()) কল করা
            $total_balance += $account->balance();
        }

        return $total_balance;
    }

    /**
     * একটি নির্দিষ্ট অ্যাকাউন্টের ব্যালেন্স গণনা করা (Model Helper ব্যবহার করে)।
     */
    private function calculateSingleAccountBalance($accountId)
    {
        $account = Account::find($accountId);
        if (!$account) return 0;

        return $account->balance();
    }

    /**
     * নির্দিষ্ট সময়সীমার মধ্যে Expense/COGS অ্যাকাউন্টের মোট খরচ গণনা করা।
     * (Today/Monthly Expense এর জন্য ব্যবহৃত)
     */
    private function calculateFilteredExpense(array $accountIds, $startDate, $endDate)
    {
        if (empty($accountIds)) return 0;

        // Fetch accounts with their type for correct debit/credit handling
        $accounts = Account::whereIn('id', $accountIds)->get(['id', 'type']);
        $accountTypes = $accounts->pluck('type', 'id');

        $journals = JournalEntry::whereIn('account_id', $accountIds)
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->get();

        $net_expense = 0;

        foreach ($journals as $entry) {
            $account_type = $accountTypes[$entry->account_id] ?? 'expense';

            if (in_array($account_type, ['asset', 'expense', 'contra_liability', 'contra_equity', 'contra_income'])) {
                // Normal Debit balance accounts (Expense/Asset): Debit increases balance, Credit decreases it
                $net_expense += ($entry->debit - $entry->credit);
            } else {
                // Normal Credit balance accounts (Contra-Expense/Liability): Credit increases balance, Debit decreases it
                $net_expense += ($entry->credit - $entry->debit);
            }
        }

        return $net_expense;
    }


    // ------------------------------------
    //  REPORT DETAIL HELPER FUNCTIONS
    // ------------------------------------

    /**
     * ড্যাশবোর্ডের KPI-তে ক্লিক করলে ডিটেইল রিপোর্ট পেজ দেখানো।
     */
    public function dashboardReportDetails(Request $request, $report_key)
    {
        $start_date_input = $request->input('start_date');
        $end_date_input = $request->input('end_date');
        $date_range = $request->input('date_range', 'month');

        [$default_start, $default_end] = $this->getDateRangeForReport($date_range);

        $start_date = $start_date_input ?? $default_start;
        $end_date = $end_date_input ? Carbon::parse($end_date_input)->endOfDay()->toDateTimeString() : $default_end;

        if ($date_range !== 'custom') {
            [$start_date, $end_date] = $this->getDateRangeForReport($date_range);
        } else {
             $start_date = $start_date_input;
             $end_date = $end_date_input ? Carbon::parse($end_date_input)->endOfDay()->toDateTimeString() : $start_date;
        }


        $data = [];
        $report_title = '';

        switch ($report_key) {
            case 'sales':
                $report_title = 'Sales Report';
                $data = Sale::whereBetween('sale_date', [$start_date, $end_date])->with(['customer', 'branch'])->get();
                break;
            case 'expense':
                $report_title = 'Expense Statement';
                // Fetch expense journal entries for the period
                $expense_account_ids = Account::whereIn('type', ['expense', 'contra_expense'])->pluck('id')->toArray();
                $data = JournalEntry::whereIn('account_id', $expense_account_ids)
                                ->whereBetween('entry_date', [$start_date, $end_date])
                                ->with(['account', 'transaction'])
                                ->orderBy('entry_date')
                                ->get();
                break;
            case 'receivable':
                $report_title = 'Accounts Receivable Ledger';
                $data = $this->getReceivablePayableStatement('1005', $start_date, $end_date); // A/R Code
                break;
            case 'payable':
                $report_title = 'Accounts Payable Ledger';
                $data = $this->getReceivablePayableStatement('2009', $start_date, $end_date); // A/P Code
                break;
            default:
                $report_title = 'Detail Report';
                break;
        }

        $start_date_for_form = Carbon::parse($start_date)->toDateString();
        $end_date_for_form = Carbon::parse($end_date)->toDateString();

        return view('backend.pages.reports.dashboard_report_details', compact(
            'data', 'report_title', 'report_key', 'start_date_for_form', 'end_date_for_form', 'date_range'
        ));
    }

    /**
     * A/R বা A/P লেজারের জন্য জার্নাল এন্ট্রি এবং ওপেনিং ব্যালেন্স গণনা করা।
     */
    private function getReceivablePayableStatement($account_code, $start_date, $end_date)
    {
        $account = Account::where('account_code', $account_code)->first();
        if (!$account) return new Collection();

        $opening_balance = $this->getOpeningBalance($account->id, $start_date);

        $entries = JournalEntry::where('account_id', $account->id)
            ->whereBetween('entry_date', [$start_date, $end_date])
            ->with(['transaction'])
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        // Add opening balance to the data collection
        $entries->prepend((object) [
            'entry_date' => Carbon::parse($start_date)->subSecond()->toDateTimeString(),
            'transaction' => (object)['ref_no' => 'OB'],
            'narration' => 'Opening Balance',
            'debit' => $opening_balance > 0 ? abs($opening_balance) : 0,
            'credit' => $opening_balance < 0 ? abs($opening_balance) : 0,
            'is_opening' => true,
            'account' => $account
        ]);

        return $entries;
    }

    /**
     * নির্দিষ্ট তারিখের পূর্বের মোট ব্যালেন্স (ওপেনিং ব্যালেন্স) গণনা করা।
     */
    private function getOpeningBalance($accountId, $startDate)
    {
        $account = Account::find($accountId);
        if (!$account) return 0;

        $previous_entries = JournalEntry::where('account_id', $accountId)
                                        ->where('entry_date', '<', $startDate)
                                        ->select(DB::raw('SUM(debit) as total_debit'), DB::raw('SUM(credit) as total_credit'))
                                        ->first();

        $debits = $previous_entries->total_debit ?? 0;
        $credits = $previous_entries->total_credit ?? 0;

        // Apply Normal Balance Rule for Opening Balance
        switch ($account->type) {
            case 'liability':
            case 'equity':
            case 'income':
            case 'contra_asset':
            case 'contra_expense':
                // Normal balance = Credit side
                return $credits - $debits;

            case 'asset':
            case 'expense':
            case 'contra_liability':
            case 'contra_equity':
            case 'contra_income':
            default:
                // Normal balance = Debit side
                return $debits - $credits;
        }
    }


    /**
     * চার্ট ডেটার জন্য মাসিক রেভিনিউ এবং খরচ গণনা করা।
     */
    private function getMonthlyRevenueData($months)
    {
        $data = ['labels' => [], 'sales' => [], 'purchase_cost' => []];
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $start = $date->startOfMonth()->toDateString();
            $end = $date->endOfMonth()->endOfDay()->toDateTimeString();
            $month_label = $date->format('M Y');

            $sales = Sale::whereBetween('sale_date', [$start, $end])->sum('grand_total');

            $purchase_cost = DB::table('purchase_items')
                                ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                                ->whereBetween('purchases.purchase_date', [$start, $end])
                                ->sum('purchase_items.total_cost');

            $data['labels'][] = $month_label;
            $data['sales'][] = round($sales, 0);
            $data['purchase_cost'][] = round($purchase_cost, 0);
        }
        return $data;
    }

    /**
     * তারিখের রেঞ্জ নির্ধারণ করা।
     */
    private function getDateRangeForReport($range)
    {
        $start = Carbon::now()->startOfDay();
        $end = Carbon::now()->endOfDay();

        switch ($range) {
            case 'day': $start = Carbon::now()->startOfDay(); break;
            case 'week': $start = Carbon::now()->startOfWeek(); break;
            case 'month': $start = Carbon::now()->startOfMonth(); break;
            case 'year': $start = Carbon::now()->startOfYear(); break;
            case 'all': $start = Carbon::parse('2000-01-01')->startOfDay(); $end = Carbon::now()->endOfDay(); break;
            default: $start = Carbon::now()->startOfMonth(); break;
        }

        return [$start->toDateTimeString(), $end->toDateTimeString()];
    }
}
