<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\branch\Branch;
use App\Models\expense\ExpenseHead;
use Illuminate\Http\Request;

class ExpenseHeadController extends Controller
{
   public function index(Request $request)
    {
        $activeExpenseHeads = ExpenseHead::with(['branch', 'account'])->get();
        $trashedExpenseHeads = ExpenseHead::onlyTrashed()->with(['branch', 'account'])->get();

        // 🚀 CRITICAL: Load only accounts with type 'expense' for linking
        $expenseAccounts = Account::where('type', 'expense')->get();

        $branches = Branch::all();

        return view('backend.pages.expense-heads.index',
            compact('activeExpenseHeads', 'trashedExpenseHeads', 'branches', 'expenseAccounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:expense_heads,name',
            'branch_id' => 'nullable|exists:branches,id',
            'account_id' => 'required|exists:accounts,id', // 🚀 REQUIRED: Account ID for posting
        ]);

        ExpenseHead::create([
            'name' => $request->name,
            'branch_id' => $request->branch_id,
            'account_id' => $request->account_id,
        ]);

        return response()->json(['message' => 'Expense Head created successfully!']);
    }

    // REMOVED: public function edit(ExpenseHead $expenseHead) - No longer needed due to Data Attributes

    public function update(Request $request, ExpenseHead $expenseHead)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:expense_heads,name,' . $expenseHead->id,
            'branch_id' => 'nullable|exists:branches,id',
            'account_id' => 'required|exists:accounts,id', // 🚀 REQUIRED: Account ID for posting
        ]);

        $expenseHead->update([
            'name' => $request->name,
            'branch_id' => $request->branch_id,
            'account_id' => $request->account_id,
        ]);

        return response()->json(['message' => 'Expense Head updated successfully!']);
    }
    public function destroy(ExpenseHead $expenseHead)
    {
        $expenseHead->delete();
        return response()->json(['message' => 'Expense Head moved to trash successfully!']);
    }

    public function restore($id)
    {
        $expenseHead = ExpenseHead::onlyTrashed()->findOrFail($id);
        $expenseHead->restore();
        return response()->json(['message' => 'Expense Head restored successfully!']);
    }

    public function forceDelete($id)
    {
        $expenseHead = ExpenseHead::onlyTrashed()->findOrFail($id);
        $expenseHead->forceDelete();
        return response()->json(['message' => 'Expense Head permanently deleted!']);
    }
}
