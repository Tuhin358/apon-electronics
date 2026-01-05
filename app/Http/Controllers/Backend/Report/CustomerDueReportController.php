<?php

namespace App\Http\Controllers\Backend\Report;

use App\Http\Controllers\Controller;
use App\Models\Customer; // আপনার কাস্টমার মডেলের সঠিক পাথ
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CustomerDueReportController extends Controller
{
    // Accounts Receivable এর কোড
    const ACCOUNTS_RECEIVABLE_CODE = '1005';

    public function index(Request $request)
    {
        // Get filter inputs
        // যদি নির্দিষ্ট কাস্টমার নির্বাচন করা হয়, তবে তার ID
        $selected_customer_id = $request->input('customer_id');

        // কাস্টমার মডেলের জন্য একটি বেস কোয়েরি
        $query = Customer::query();

        // যদি কোনো নির্দিষ্ট কাস্টমার নির্বাচন করা হয়, তাহলে শুধু তাকেই কোয়েরিতে যুক্ত করুন
        if ($selected_customer_id) {
            $query->where('id', $selected_customer_id);
        }

        // সমস্ত কাস্টমারদের টেনে আনুন
        // Eager loading ব্যবহার করা ভালো, যদি আপনার DueAmount ক্যালকুলেশনে আরও রিলেশন লাগে।
        // তবে, যেহেতু DueAmount একটি অ্যাক্সেসর (accessor), আমরা পরে ফিল্টারিং করব।
        $customers_with_due = $query->get();

        // 2. Due Amount Calculation and Filtering
        $report_data = $customers_with_due->map(function (Customer $customer) {

            // Customer মডেলের getDueAmountAttribute() ব্যবহার করা হলো।
            // Note: এটি অ্যাক্সেসর হলেও, লুপের মধ্যে ডাটাবেস কোয়েরি রান করবে (N+1 সমস্যা এড়াতে চাইলে
            // DueAmount logicটি সরাসরি কোয়েরিতে লিখতে হবে, যা তুলনামূলকভাবে কঠিন)।
            // রিপোর্টের জন্য সাধারণত এটি গ্রহণযোগ্য।
            $due_amount = $customer->dueAmount; // Customer মডেলের getDueAmountAttribute() ব্যবহার

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'due_amount' => round($due_amount, 2),
                'credit_limit' => $customer->credit_limit ? round($customer->credit_limit, 2) : 0,
            ];
        })
        // 3. Filtering: শুধুমাত্র যাদের Due Amount (বকেয়া) আছে, তাদের রাখুন।
        // Due amount > 0 মানেই গ্রাহকের কাছে আমাদের টাকা পাওনা।
        ->filter(function ($data) {
            // শুধুমাত্র পজিটিভ Due Amount আছে এমন কাস্টমারদের রাখুন (পজিটিভ মানেই পাওনা)।
            // abs() ব্যবহার করা উচিত নয়, কারণ নেগেটিভ মানে গ্রাহক বেশি টাকা দিয়েছে (Prepayment)।
            return $data['due_amount'] > 0;
        })
        ->sortByDesc('due_amount') // বকেয়ার পরিমাণ অনুযায়ী বড় থেকে ছোট সাজান
        ->values();

        // মোট বকেয়া গণনা
        $total_due = $report_data->sum('due_amount');

        // ভিউতে ব্যবহারের জন্য সমস্ত কাস্টমারদের তালিকা (ড্রপডাউনের জন্য)
        $all_customers = Customer::orderBy('name')->get(['id', 'name']);

        return view('backend.pages.reports.customer_due_report', compact(
            'report_data',
            'total_due',
            'all_customers',
            'selected_customer_id'
        ));
    }
}
