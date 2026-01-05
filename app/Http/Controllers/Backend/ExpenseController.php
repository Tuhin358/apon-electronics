<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\accounts\JournalEntry;
use App\Models\accounts\Transaction;
use App\Models\branch\Branch;
use App\Models\expense\Expense;
use App\Models\expense\ExpenseHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str; // For generating reference_no

class ExpenseController extends Controller
{



    // public function index()
    // {
    //     $expenses = Expense::with(['expenseHead', 'paymentAccount', 'branch'])->get();
    //     $expenseHeads = ExpenseHead::all();
    //     // Load accounts suitable for payments (Cash, Bank, Mobile Bank, Card)
    //     $paymentAccounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
    //     $branches = Branch::all();

    //     return view('backend.pages.expenses.index', compact('expenses', 'expenseHeads', 'paymentAccounts', 'branches'));
    // }
    
    public function index(Request $request)
{
    $query = Expense::with(['expenseHead', 'paymentAccount', 'branch']);

    // Apply date filter if selected
    if ($request->start_date && $request->end_date) {
        $query->whereBetween('date', [
            $request->start_date,
            $request->end_date
        ]);
    }

    $expenses = $query->latest()->get();

    // Total Expense for selected range
    $totalExpense = $query->sum('amount');

    // Keep your existing loads
    $expenseHeads = ExpenseHead::all();
    $paymentAccounts = Account::whereIn('usage_type', ['cash', 'bank', 'mobile_bank', 'card'])->get();
    $branches = Branch::all();

    return view('backend.pages.expenses.index', compact(
        'expenses',
        'expenseHeads',
        'paymentAccounts',
        'branches',
        'totalExpense'
    ));
}


    //-------------------------------------------------------------------------
    //  STORE METHOD
    //-------------------------------------------------------------------------
    public function store(Request $request)
    {

        $request->validate([
            'expense_head_id' => 'required|exists:expense_heads,id',
            'branch_id' => 'nullable|exists:branches,id',
            'amount' => 'required|numeric|min:1',
            'account_id' => 'required|exists:accounts,id', // Payment account (Credit)
            'date' => 'required|date', // 🚀 Date validation added back
            'note' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            // 1. Determine Accounts and Transaction Date
            $expenseHead = ExpenseHead::find($request->expense_head_id);
            if (!$expenseHead || !$expenseHead->account_id) {
                 throw new \Exception('Linked expense account not found for the selected expense head.');
            }

            $debitAccountId = $expenseHead->account_id; // Expense Account (Debit)
            $creditAccountId = $request->account_id; // Payment Account (Credit)
            $transactionDate = $request->date; // 🚀 Using user input date

            // 2. Create the Expense record
            $expense = Expense::create([
                'expense_head_id' => $request->expense_head_id,
                'branch_id' => $request->branch_id,
                'amount' => $request->amount,
                'payment_account_id' => $creditAccountId,
                'date' => $transactionDate, // 🚀 Saving the date
                'note' => $request->note,
            ]);

            // 3. Create the Transaction record
            $transaction = Transaction::create([
                'reference_no' => 'EXP-' . time() . '-' . Str::random(5),
                'transactable_type' => Expense::class,
                'transactable_id' => $expense->id,
                'transaction_date' => $transactionDate, // Using transaction date
                'transaction_type' => 'Expense',
                'gross_amount' => $request->amount,
                'net_amount' => $request->amount,
                'narration' => $request->note ?? 'Recorded expense: ' . ($expenseHead->name ?? 'N/A'),
                'branch_id' => $request->branch_id,
                'status' => 'completed',
            ]);

            // 4. Create Journal Entries
            // Debit: Expense Account
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $debitAccountId,
                'debit' => $request->amount,
                'credit' => 0,
                'entry_date' => $transactionDate, // Using transaction date
                'entry_narration' => 'Expense Debit: ' . ($expenseHead->name ?? 'N/A'),
                'branch_id' => $request->branch_id,
            ]);

            // Credit: Payment Account
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $creditAccountId,
                'debit' => 0,
                'credit' => $request->amount,
                'entry_date' => $transactionDate, // Using transaction date
                'entry_narration' => 'Expense Credit (Payment)',
                'branch_id' => $request->branch_id,
            ]);

            // 5. Update account balances
            Account::find($debitAccountId)->increment('total_debit', $request->amount);
            Account::find($creditAccountId)->increment('total_credit', $request->amount);

            DB::commit();
            return response()->json(['message' => 'Expense recorded successfully!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error recording expense: ' . $e->getMessage()], 500);
        }
    }

    //-------------------------------------------------------------------------
    //  UPDATE METHOD
    //-------------------------------------------------------------------------
  public function update(Request $request, $id)
{

    $expense = Expense::find($id);


    $request->validate([
        'expense_head_id' => 'required|exists:expense_heads,id',
        'branch_id' => 'nullable|exists:branches,id',
        'amount' => 'required|numeric|min:1',
        'account_id' => 'required|exists:accounts,id', // New payment account (Credit)
        'date' => 'required|date',
        'note' => 'nullable|string',
    ]);



    DB::beginTransaction();
    try {
        $transactionDate = $request->date;

        // 1. DETERMINE OLD VALUES FOR REVERSAL
        $oldAmount = $expense->amount;
        $oldPaymentAccountId = $expense->payment_account_id; // Old Credit Account

        $oldExpenseHead = ExpenseHead::find($expense->expense_head_id);
        $oldDebitAccountId = $oldExpenseHead ? $oldExpenseHead->account_id : null; // Old Debit Account

        // Determine new values
        $newExpenseHead = ExpenseHead::find($request->expense_head_id);
        if (!$newExpenseHead || !$newExpenseHead->account_id) {
             throw new \Exception('Linked expense account not found for the selected new expense head.');
        }
        $newDebitAccountId = $newExpenseHead->account_id; // New Debit Account
        $newCreditAccountId = $request->account_id; // New Credit Account
        $newAmount = $request->amount;

        // 2. REVERT OLD BALANCES
        // 🛑 CRITICAL FIX: Decrement the old amounts from the old accounts
        if ($oldDebitAccountId) {
            Account::find($oldDebitAccountId)->decrement('total_debit', $oldAmount);
        }
        if ($oldPaymentAccountId) {
            // payment_account_id is the Credit side for Expense
            Account::find($oldPaymentAccountId)->decrement('total_credit', $oldAmount);
        }

        // 3. Update Expense record
        $expense->update([
            'expense_head_id' => $request->expense_head_id,
            'branch_id' => $request->branch_id,
            'amount' => $newAmount,
            'payment_account_id' => $newCreditAccountId,
            'date' => $transactionDate,
            'note' => $request->note,
        ]);

        // 4. Update Transaction record and Journal Entries
        $transaction = $expense->transaction;
        if ($transaction) {
            $transaction->update([
                'transaction_date' => $transactionDate,
                'gross_amount' => $newAmount,
                'net_amount' => $newAmount,
                'narration' => $request->note ?? 'Updated expense: ' . ($newExpenseHead->name ?? 'N/A'),
                'branch_id' => $request->branch_id,
            ]);

            // Delete old Journal Entries
            JournalEntry::where('transaction_id', $transaction->id)->delete();

            // Create NEW Journal Entries
            // Debit: NEW Expense Account
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $newDebitAccountId,
                'debit' => $newAmount,
                'credit' => 0,
                'entry_date' => $transactionDate,
                'entry_narration' => 'Expense Debit (Update): ' . ($newExpenseHead->name ?? 'N/A'),
                'branch_id' => $request->branch_id,
            ]);

            // Credit: NEW Payment Account
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $newCreditAccountId,
                'debit' => 0,
                'credit' => $newAmount,
                'entry_date' => $transactionDate,
                'entry_narration' => 'Expense Credit (Payment Update)',
                'branch_id' => $request->branch_id,
            ]);
        }

        // 5. POST NEW BALANCES
        // 🚀 Add the new amounts to the new accounts
        Account::find($newDebitAccountId)->increment('total_debit', $newAmount);
        Account::find($newCreditAccountId)->increment('total_credit', $newAmount);

        DB::commit();
        return response()->json(['message' => 'Expense updated successfully!']);
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['message' => 'Error updating expense: ' . $e->getMessage()], 500);
    }
}
    //-------------------------------------------------------------------------
    //  DESTROY METHOD (for Reversal/Deletion)
    //-------------------------------------------------------------------------
    public function destroy($id)
    {

            $expense = Expense::find($id);

        DB::beginTransaction();
        try {
            $amount = $expense->amount;
            $paymentAccountId = $expense->payment_account_id;
            $expenseHead = ExpenseHead::find($expense->expense_head_id);
            $debitAccountId = $expenseHead ? $expenseHead->account_id : null;

            if ($debitAccountId) {
                // Revert Balances
                Account::find($debitAccountId)->decrement('total_debit', $amount);
                Account::find($paymentAccountId)->decrement('total_credit', $amount);
            }

            // Mark transaction as reversed/cancelled and delete journal entries
            if ($expense->transaction) {
                 $expense->transaction->update(['status' => 'reversed']);
                 $expense->transaction->journalEntries()->delete();
            }

            $expense->delete();

            DB::commit();
            return response()->json(['message' => 'Expense successfully reversed and deleted!']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error deleting expense: ' . $e->getMessage()], 500);
        }
    }
}
