<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\branch\Branch;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $query = Account::query();

        // Filtering
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('usage_type')) {
            $query->where('usage_type', $request->usage_type);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('account_code', 'like', '%' . $request->search . '%')
                  ->orWhere('account_number', 'like', '%' . $request->search . '%');
            });
        }

        $accounts = $query->latest()->paginate(10);
        $branches = Branch::all();
        $types = ['asset', 'liability', 'equity', 'income', 'contra_income', 'expense', 'contra_expense'];
        $usage_types = ['cash', 'bank', 'mobile_bank', 'card'];

        return view('backend.pages.accounts.index', compact('accounts', 'branches', 'types', 'usage_types'));
    }

    public function create()
    {
        $branches = Branch::all();
        $types = ['asset', 'liability', 'equity', 'income', 'contra_income', 'expense', 'contra_expense'];
        $usage_types = ['cash', 'bank', 'mobile_bank', 'card'];

        return view('backend.pages.accounts.create', compact('branches', 'types', 'usage_types'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'account_code' => 'required|unique:accounts,account_code',
            'account_number' => 'nullable|unique:accounts,account_number',
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,income,contra_income,expense,contra_expense',
            'usage_type' => 'required|in:cash,bank,mobile_bank,card',
        ]);

        Account::create([
            'branch_id' => $request->branch_id,
            'account_code' => $request->account_code,
            'account_number' => $request->account_number,
            'name' => $request->name,
            'type' => $request->type,
            'usage_type' => $request->usage_type,
            'is_fixed' => false, // Always false
        ]);

        return response()->json(['message' => 'Account created successfully!']);
    }

    public function edit(Account $account)
    {
        if ($account->is_fixed) {
            return response()->json(['error' => 'Fixed accounts cannot be edited!'], 403);
        }

        $branches = Branch::all();
        $types = ['asset', 'liability', 'equity', 'income', 'contra_income', 'expense', 'contra_expense'];
        $usage_types = ['cash', 'bank', 'mobile_bank', 'card'];

        return response()->json([
            'account' => $account,
            'branches' => $branches,
            'types' => $types,
            'usage_types' => $usage_types
        ]);
    }

    public function update(Request $request, Account $account)
    {
        if ($account->is_fixed) {
            return response()->json(['error' => 'Fixed accounts cannot be updated!'], 403);
        }

        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'account_code' => 'required|unique:accounts,account_code,' . $account->id,
            'account_number' => 'nullable|unique:accounts,account_number,' . $account->id,
            'name' => 'required|string|max:255',
            'type' => 'required|in:asset,liability,equity,income,contra_income,expense,contra_expense',
            'usage_type' => 'required|in:cash,bank,mobile_bank,card',
        ]);

        $account->update([
            'branch_id' => $request->branch_id,
            'account_code' => $request->account_code,
            'account_number' => $request->account_number,
            'name' => $request->name,
            'type' => $request->type,
            'usage_type' => $request->usage_type,
        ]);

        return response()->json(['message' => 'Account updated successfully!']);
    }

    public function destroy(Account $account)
    {
        if ($account->is_fixed) {
            return response()->json(['error' => 'Fixed accounts cannot be deleted!'], 403);
        }

        $account->delete();
        return response()->json(['message' => 'Account deleted successfully!']);
    }

    public function transactions(Account $account)
    {
        $transactions = $account->journalEntries()->with('transaction')->latest()->paginate(10);
        return view('backend.pages.accounts.transactions', compact('account', 'transactions'));
    }

public function statement(Request $request, Account $account)
{
    // Default: last 1 month
    $startDate = $request->filled('start_date') ? $request->start_date : Carbon::now()->subMonth()->startOfDay()->toDateString();
    $endDate   = $request->filled('end_date') ? $request->end_date : Carbon::now()->endOfDay()->toDateString();

    $journalEntries = $account->journalEntries()
        ->where('entry_date', '>=', $startDate)
        ->where('entry_date', '<=', $endDate)
        ->when($request->filled('usage_type'), function ($query) use ($request) {
            $query->whereHas('account', function ($q) use ($request) {
                $q->where('usage_type', $request->usage_type);
            });
        })
        ->orderBy('id', 'asc')
        ->get();

    // Opening balance calculation
    $openingBalance = $account->journalEntries()
        ->where('entry_date', '<', $startDate)
        ->sum(DB::raw("CASE
            WHEN '{$account->type}' IN ('asset','expense','contra_liability','contra_equity','contra_income')
            THEN debit - credit
            ELSE credit - debit
        END"));

    return view('backend.pages.accounts.statement', compact('account', 'journalEntries', 'openingBalance', 'startDate', 'endDate'));
}

    public function statementPdf(Request $request, Account $account)
    {
        $journalEntries = $account->journalEntries()
            ->when($request->filled('start_date'), function ($query) use ($request) {
                $query->where('entry_date', '>=', $request->start_date);
            })
            ->when($request->filled('end_date'), function ($query) use ($request) {
                $query->where('entry_date', '<=', $request->end_date);
            })
            ->when($request->filled('usage_type'), function ($query) use ($request, $account) {
                $query->whereHas('account', function ($q) use ($request) {
                    $q->where('usage_type', $request->usage_type);
                });
            })
                 ->orderBy('id', 'asc')
            ->get();

        $pdf = Pdf::loadView('backend.pages.accounts.statement_pdf', compact('account', 'journalEntries'));
        return $pdf->download('account_statement_' . $account->account_code . '.pdf');
    }
}
