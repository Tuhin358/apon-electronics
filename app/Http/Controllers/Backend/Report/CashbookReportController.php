<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Sale\Sale;
use App\Models\Sale\SaleReturn;
use App\Models\Sale\DirectSaleReturn;
use App\Models\Purchase\Purchase;
use App\Models\Purchase\PurchaseReturn;
use App\Models\expense\Expense;
use App\Models\Payment;
use App\Models\OpeningBalance;
use App\Models\accounts\Transaction;
use App\Models\Customer;
use App\Models\Supplier\Supplier;
use App\Models\accounts\Account;

class CashbookReportController extends Controller
{
    const CASH_ACCOUNT_PREFIX = '100';

    public function index(Request $request)
    {
        // --- ১. ফিল্টার সেটআপ ---
        $range = $request->input('range', 'month');
        $start_date_str = $request->input('start_date');
        $end_date_str = $request->input('end_date');

        [$start_date, $end_date] = $this->getDateRange($range, $start_date_str, $end_date_str);

        // --- ২. ওপেনিং ব্যালেন্স (প্রকৃত নগদ ব্যালেন্স) ---
        $opening_balance = $this->calculateCashOpeningBalance($start_date);

        // --- ৩. ক্যাশ ইনফ্লো (ডেবিট সাইড) ---
        $cash_inflows = [
            'total_sale_cash' => $this->getCashSales($start_date, $end_date),
            'total_payment_received' => $this->getPaymentsReceived($start_date, $end_date),
            'total_sale_return_refund' => $this->getSaleReturnRefunds($start_date, $end_date),
            'total_purchase_return_refund' => $this->getPurchaseReturnRefunds($start_date, $end_date),
            // Opening Balance থেকে ক্যাশ ইনফ্লো
            'customer_opening_receivable_cash' => $this->getCustomerOpeningReceivableCash($start_date, $end_date),
            'supplier_opening_payable_cash' => $this->getSupplierOpeningPayableCash($start_date, $end_date),
        ];

        $total_debit = array_sum($cash_inflows);

        // --- ৪. ক্যাশ আউটফ্লো (ক্রেডিট সাইড) ---
        $cash_outflows = [
            'total_sale_return_cash' => $this->getSaleReturnCash($start_date, $end_date),
            'total_payment_paid' => $this->getPaymentsPaid($start_date, $end_date),
            'total_purchase_cash' => $this->getCashPurchases($start_date, $end_date),
            'total_purchase_return' => $this->getPurchaseReturns($start_date, $end_date),
            'total_expense' => $this->getExpenses($start_date, $end_date),
            // Opening Balance থেকে ক্যাশ আউটফ্লো
            'customer_opening_payable_cash' => $this->getCustomerOpeningPayableCash($start_date, $end_date),
            'supplier_opening_receivable_cash' => $this->getSupplierOpeningReceivableCash($start_date, $end_date),
        ];

        $total_credit = array_sum($cash_outflows);

        // --- ৫. নেট ক্যাশ ফ্লো এবং ক্লোজিং ব্যালেন্স ---
        $net_cash_flow = $total_debit - $total_credit;
        $closing_balance = $opening_balance + $net_cash_flow;

        // --- ৬. অতিরিক্ত তথ্য (শুধু তথ্যের জন্য) ---
        $additional_info = [
            'total_sale_all' => $this->getTotalSales($start_date, $end_date),
            'total_purchase_all' => $this->getTotalPurchases($start_date, $end_date),
            'customer_opening_receivable_total' => $this->getCustomerOpeningReceivableTotal($start_date),
            'customer_opening_payable_total' => $this->getCustomerOpeningPayableTotal($start_date),
            'supplier_opening_receivable_total' => $this->getSupplierOpeningReceivableTotal($start_date),
            'supplier_opening_payable_total' => $this->getSupplierOpeningPayableTotal($start_date),
            'customer_current_due' => $this->getCustomerCurrentDue($end_date),
            'supplier_current_due' => $this->getSupplierCurrentDue($end_date),
        ];

        // --- ৭. ভিউতে ডেটা পাঠানো ---
        return view('backend.pages.reports.cashbook_report', compact(
            'opening_balance',
            'closing_balance',
            'cash_inflows',
            'cash_outflows',
            'total_debit',
            'total_credit',
            'net_cash_flow',
            'additional_info',
            'start_date',
            'end_date',
            'range'
        ));
    }

    // --- সাহায্যকারী ফাংশন: তারিখ রেঞ্জ ---
    private function getDateRange(string $range, ?string $start_date_str, ?string $end_date_str): array
    {
         $start = null;
         $end = Carbon::now()->endOfDay();

         if ($start_date_str && $end_date_str && $range === 'custom') {
             $start = Carbon::parse($start_date_str)->startOfDay();
             $end = Carbon::parse($end_date_str)->endOfDay();
         } else {
             switch ($range) {
                 case 'today': $start = Carbon::now()->startOfDay(); break;
                 case 'week': $start = Carbon::now()->startOfWeek(); break;
                 case 'month': $start = Carbon::now()->startOfMonth(); break;
                 case 'year': $start = Carbon::now()->startOfYear(); break;
                 default: $start = Carbon::now()->startOfMonth(); break;
             }
         }

         return [
             $start instanceof Carbon ? $start : Carbon::parse($start)->startOfDay(),
             $end instanceof Carbon ? $end : Carbon::parse($end)->endOfDay()
         ];
    }

    // --- প্রকৃত নগদ ব্যালেন্স গণনা ---
    private function calculateCashOpeningBalance(Carbon $start_date): float
    {
        // ক্যাশ একাউন্ট থেকে ব্যালেন্স
        $cashAccountIds = Account::where('account_code', 'LIKE', self::CASH_ACCOUNT_PREFIX . '%')
            ->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])
            ->pluck('id');

        if ($cashAccountIds->isEmpty()) {
            return 0.00;
        }

        $balance = DB::table('journal_entries')
            ->whereIn('account_id', $cashAccountIds)
            ->where('entry_date', '<', $start_date->toDateString())
            ->select(
                DB::raw('SUM(debit - credit) as balance')
            )
            ->first();

        return $balance->balance ?? 0.00;
    }

    // ============================================================
    // ক্যাশ ইনফ্লো ফাংশনসমূহ (ডেবিট সাইড)
    // ============================================================

    // ১. ক্যাশ সেল (নগদ বিক্রয়)
    private function getCashSales(Carbon $start_date, Carbon $end_date): float
    {
        return Sale::whereBetween('sale_date', [$start_date, $end_date])
            ->whereHas('paymentAccount', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('total_paid');
    }

    // ২. প্রাপ্ত পেমেন্ট (নগদ পেমেন্ট রিসিভ)
    private function getPaymentsReceived(Carbon $start_date, Carbon $end_date): float
    {
        return Payment::whereBetween('payment_date', [$start_date, $end_date])
            ->where('payment_type', 'receive')
            ->whereHas('paymentAccount', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('amount');
    }

    // ৩. সেল রিটার্ন রিফান্ড (নগদে ফেরত)
    private function getSaleReturnRefunds(Carbon $start_date, Carbon $end_date): float
    {
        return SaleReturn::whereBetween('return_date', [$start_date, $end_date])
            ->whereHas('account', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('total_refunded');
    }

    // ৪. পারচেজ রিটার্ন রিফান্ড (নগদে ফেরত)
    private function getPurchaseReturnRefunds(Carbon $start_date, Carbon $end_date): float
    {
        return PurchaseReturn::whereBetween('return_date', [$start_date, $end_date])
            ->whereHas('account', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('total_refunded');
    }

    // ৫. কাস্টমার Opening Balance থেকে ক্যাশ ইন (Receivable - আমরা পাবো)
    private function getCustomerOpeningReceivableCash(Carbon $start_date, Carbon $end_date): float
    {
        // Opening Balance থেকে ক্যাশ ট্রানজেকশন যেখানে কাস্টমারকে নগদ দিয়েছি (আমাদের পাওনা ছিল)
        $obTransactions = OpeningBalance::where('entity_type', Customer::class)
            ->where('type', 'receivable') // আমাদের পাওনা
            ->whereBetween('balance_date', [$start_date, $end_date])
            ->whereHas('transaction', function ($query) {
                $query->whereHas('journalEntries', function ($q) {
                    $q->whereHas('account', function ($accQuery) {
                        $accQuery->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                    });
                });
            })
            ->get();

        $total = 0;
        foreach ($obTransactions as $ob) {
            // ট্রানজেকশন থেকে নগদ প্রবাহ
            $total += $ob->transaction->journalEntries()
                ->whereHas('account', function ($query) {
                    $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                })
                ->sum('debit');
        }

        return $total;
    }

    // ৬. সাপ্লায়ার Opening Balance থেকে ক্যাশ ইন (Payable - আমরা দিবো)
    private function getSupplierOpeningPayableCash(Carbon $start_date, Carbon $end_date): float
    {
        // Opening Balance থেকে ক্যাশ ট্রানজেকশন যেখানে সাপ্লায়ারকে নগদ দিয়েছি (আমাদের দেয়)
        $obTransactions = OpeningBalance::where('entity_type', Supplier::class)
            ->where('type', 'payable') // আমাদের দেয়
            ->whereBetween('balance_date', [$start_date, $end_date])
            ->whereHas('transaction', function ($query) {
                $query->whereHas('journalEntries', function ($q) {
                    $q->whereHas('account', function ($accQuery) {
                        $accQuery->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                    });
                });
            })
            ->get();

        $total = 0;
        foreach ($obTransactions as $ob) {
            // ট্রানজেকশন থেকে নগদ আউটফ্লো (এখানে ইনফ্লো হবে কারণ আমরা দিয়ে দিলাম)
            $total += $ob->transaction->journalEntries()
                ->whereHas('account', function ($query) {
                    $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                })
                ->sum('credit');
        }

        return $total;
    }

    // ============================================================
    // ক্যাশ আউটফ্লো ফাংশনসমূহ (ক্রেডিট সাইড)
    // ============================================================

    // ৭. সেল রিটার্ন নগদ (ক্রেতাকে নগদ ফেরত)
    private function getSaleReturnCash(Carbon $start_date, Carbon $end_date): float
    {
        $directReturns = DirectSaleReturn::whereBetween('return_date', [$start_date, $end_date])
            ->whereHas('account', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('total_refunded');

        return $directReturns;
    }

    // ৮. প্রদত্ত পেমেন্ট (নগদ পেমেন্ট পেইড)
    private function getPaymentsPaid(Carbon $start_date, Carbon $end_date): float
    {
        return Payment::whereBetween('payment_date', [$start_date, $end_date])
            ->where('payment_type', 'pay')
            ->whereHas('paymentAccount', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('amount');
    }

    // ৯. নগদে ক্রয় (ক্যাশ পারচেজ)
    private function getCashPurchases(Carbon $start_date, Carbon $end_date): float
    {
        return Purchase::whereBetween('purchase_date', [$start_date, $end_date])
            ->whereHas('paymentAccount', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('total_paid');
    }

    // ১০. পারচেজ রিটার্ন (সাপ্লায়ারকে পণ্য ফেরত)
    private function getPurchaseReturns(Carbon $start_date, Carbon $end_date): float
    {
        return PurchaseReturn::whereBetween('return_date', [$start_date, $end_date])
            ->whereHas('account', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('total_refunded');
    }

    // ১১. ব্যয় (নগদে খরচ)
    private function getExpenses(Carbon $start_date, Carbon $end_date): float
    {
        return Expense::whereBetween('date', [$start_date, $end_date])
            ->whereHas('paymentAccount', function ($query) {
                $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
            })
            ->sum('amount');
    }

    // ১২. কাস্টমার Opening Balance থেকে ক্যাশ আউট (Payable - আমরা দিবো)
    private function getCustomerOpeningPayableCash(Carbon $start_date, Carbon $end_date): float
    {
        // Opening Balance থেকে ক্যাশ ট্রানজেকশন যেখানে কাস্টমারকে নগদ দিয়েছি (আমাদের দেয়)
        $obTransactions = OpeningBalance::where('entity_type', Customer::class)
            ->where('type', 'payable') // আমাদের দেয়
            ->whereBetween('balance_date', [$start_date, $end_date])
            ->whereHas('transaction', function ($query) {
                $query->whereHas('journalEntries', function ($q) {
                    $q->whereHas('account', function ($accQuery) {
                        $accQuery->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                    });
                });
            })
            ->get();

        $total = 0;
        foreach ($obTransactions as $ob) {
            // ট্রানজেকশন থেকে নগদ আউটফ্লো
            $total += $ob->transaction->journalEntries()
                ->whereHas('account', function ($query) {
                    $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                })
                ->sum('credit');
        }

        return $total;
    }

    // ১৩. সাপ্লায়ার Opening Balance থেকে ক্যাশ আউট (Receivable - আমরা পাবো)
    private function getSupplierOpeningReceivableCash(Carbon $start_date, Carbon $end_date): float
    {
        // Opening Balance থেকে ক্যাশ ট্রানজেকশন যেখানে সাপ্লায়ার থেকে নগদ পেয়েছি (আমাদের পাওনা)
        $obTransactions = OpeningBalance::where('entity_type', Supplier::class)
            ->where('type', 'receivable') // আমাদের পাওনা
            ->whereBetween('balance_date', [$start_date, $end_date])
            ->whereHas('transaction', function ($query) {
                $query->whereHas('journalEntries', function ($q) {
                    $q->whereHas('account', function ($accQuery) {
                        $accQuery->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                    });
                });
            })
            ->get();

        $total = 0;
        foreach ($obTransactions as $ob) {
            // ট্রানজেকশন থেকে নগদ ইনফ্লো (এখানে আউটফ্লো হবে কারণ আমরা পেয়ে গেলাম)
            $total += $ob->transaction->journalEntries()
                ->whereHas('account', function ($query) {
                    $query->whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card']);
                })
                ->sum('debit');
        }

        return $total;
    }

    // ============================================================
    // অতিরিক্ত তথ্য ফাংশনসমূহ
    // ============================================================

    // মোট বিক্রয় (সব ধরনের)
    private function getTotalSales(Carbon $start_date, Carbon $end_date): float
    {
        return Sale::whereBetween('sale_date', [$start_date, $end_date])
            ->sum('grand_total');
    }

    // মোট ক্রয় (সব ধরনের)
    private function getTotalPurchases(Carbon $start_date, Carbon $end_date): float
    {
        return Purchase::whereBetween('purchase_date', [$start_date, $end_date])
            ->sum('total_payable');
    }

    // কাস্টমার ওপেনিং ব্যালেন্স (Receivable)
    private function getCustomerOpeningReceivableTotal(Carbon $start_date): float
    {
        return OpeningBalance::where('entity_type', Customer::class)
            ->where('type', 'receivable')
            ->where('balance_date', '<', $start_date->toDateString())
            ->sum('amount');
    }

    // কাস্টমার ওপেনিং ব্যালেন্স (Payable)
    private function getCustomerOpeningPayableTotal(Carbon $start_date): float
    {
        return OpeningBalance::where('entity_type', Customer::class)
            ->where('type', 'payable')
            ->where('balance_date', '<', $start_date->toDateString())
            ->sum('amount');
    }

    // সাপ্লায়ার ওপেনিং ব্যালেন্স (Receivable)
    private function getSupplierOpeningReceivableTotal(Carbon $start_date): float
    {
        return OpeningBalance::where('entity_type', Supplier::class)
            ->where('type', 'receivable')
            ->where('balance_date', '<', $start_date->toDateString())
            ->sum('amount');
    }

    // সাপ্লায়ার ওপেনিং ব্যালেন্স (Payable)
    private function getSupplierOpeningPayableTotal(Carbon $start_date): float
    {
        return OpeningBalance::where('entity_type', Supplier::class)
            ->where('type', 'payable')
            ->where('balance_date', '<', $start_date->toDateString())
            ->sum('amount');
    }

    // কাস্টমার বর্তমান বকেয়া
    private function getCustomerCurrentDue(Carbon $end_date): float
    {
        return Sale::where('sale_date', '<=', $end_date)
            ->sum('current_due');
    }

    // সাপ্লায়ার বর্তমান বকেয়া
    private function getSupplierCurrentDue(Carbon $end_date): float
    {
        return Purchase::where('purchase_date', '<=', $end_date)
            ->sum('current_due');
    }
}