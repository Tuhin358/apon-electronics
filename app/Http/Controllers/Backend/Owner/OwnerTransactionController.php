<?php

namespace App\Http\Controllers\Backend\Owner;

use App\Http\Controllers\Controller;
use App\Models\Owner;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OwnerTransactionController extends Controller
{
    /**
     * মালিকের জমা বা উত্তোলনের লেনদেন রেকর্ড করে। (STORE)
     * Owner Capital Account Code '3001' ব্যবহার করা হয়েছে।
     */
    public function store(Request $request)
    {
        // 1. ভ্যালিডেশন
        $validated = $request->validate([
            'owner_id' => 'required|exists:owners,id',
            'type' => 'required|in:deposit,withdrawal',
            'amount' => 'required|numeric|min:1',
            'date' => 'required|date',
            'cash_bank_id' => 'required|exists:accounts,id',
            'narration' => 'nullable|string|max:255',
        ]);

        try {
            // 2. প্রয়োজনীয় অ্যাকাউন্ট খুঁজে বের করা
            $cashBankAccount = Account::findOrFail($validated['cash_bank_id']);
            // Fixed Capital Account (3001)
            $ownerCapitalAccount = Account::where('account_code', '3001')->firstOrFail();
            $owner = Owner::findOrFail($validated['owner_id']);

            // 3. ডাবল-এন্ট্রি লজিক নির্ধারণ
            $isDeposit = ($validated['type'] == 'deposit');

            // ডেবিট ও ক্রেডিট অ্যাকাউন্ট সেট করা
            $debitAccount = $isDeposit ? $cashBankAccount : $ownerCapitalAccount;
            $creditAccount = $isDeposit ? $ownerCapitalAccount : $cashBankAccount;
            $transactionType = $isDeposit ? 'Owner Deposit' : 'Owner Withdrawal';
            $amount = $validated['amount'];

            // 4. ডেটাবেস ট্রানজেকশন শুরু করা
            DB::beginTransaction();

            // A. Master Transaction রেকর্ড করা
            $transaction = Transaction::create([
                'reference_no' => 'CAP-' . time() . '-' . $owner->id,
                'transactable_id' => $owner->id,
                'transactable_type' => Owner::class,
                'transaction_date' => $validated['date'],
                'transaction_type' => $transactionType,
                'gross_amount' => $amount,
                'net_amount' => $amount,
                'narration' => $validated['narration'] ?? $transactionType . ' by ' . $owner->name,
                'status' => 'completed',
                'branch_id' => $request->user()->branch_id ?? null,
            ]);

            // B. Journal Entries তৈরি করা (Debit and Credit)
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $debitAccount->id,
                'debit' => $amount, 'credit' => 0, 'entry_date' => $validated['date'],
                'entry_narration' => 'DEBIT: ' . $transactionType,
                'reference_type' => Owner::class, 'reference_id' => $owner->id, 'branch_id' => $transaction->branch_id,
            ]);

            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $creditAccount->id,
                'debit' => 0, 'credit' => $amount, 'entry_date' => $validated['date'],
                'entry_narration' => 'CREDIT: ' . $transactionType,
                'reference_type' => Owner::class, 'reference_id' => $owner->id, 'branch_id' => $transaction->branch_id,
            ]);

            // C. সংশ্লিষ্ট Account ব্যালেন্স আপডেট করা
            $debitAccount->total_debit += $amount;
            $debitAccount->save();

            $creditAccount->total_credit += $amount;
            $creditAccount->save();

            DB::commit();

            return response()->json([
                'message' => 'Owner transaction recorded successfully!',
                'transaction_id' => $transaction->id
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            Log::error("Owner Transaction Store Failed: " . $e->getMessage());
            return response()->json(['error' => 'Transaction failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * লেনদেন মুছে ফেলে এবং অ্যাকাউন্টিং এন্ট্রিগুলি উল্টে দেয়। (DESTROY)
     */
    public function destroy($id)
    {
        $transaction = Transaction::findOrFail($id);

        if ($transaction->transactable_type !== Owner::class) {
            return response()->json(['error' => 'Invalid transaction type for this route.'], 403);
        }

        DB::beginTransaction();

        try {
            // A. অ্যাকাউন্টের ব্যালেন্স আপডেট রিভার্স করা
            foreach ($transaction->journalEntries as $entry) {
                $account = $entry->account;
                if ($account) {
                    $account->total_debit -= $entry->debit;
                    $account->total_credit -= $entry->credit;
                    $account->save();
                }
            }

            // B. Journal Entries এবং Master Transaction মুছে ফেলা
            $transaction->journalEntries()->delete();
            $transaction->delete();

            DB::commit();

            return response()->json(['message' => 'Owner Transaction deleted successfully, and entries reversed!']);

        } catch (\Exception $e) {
            DB::rollback();
            Log::error("Failed to delete owner transaction: {$e->getMessage()}");
            return response()->json(['error' => 'An error occurred during transaction reversal: ' . $e->getMessage()], 500);
        }
    }

    /**
     * মালিকের জন্য সমস্ত মূলধন লেনদেন প্রদর্শন করে।
     */
    public function getOwnerTransactions($ownerId)
    {
        $owner = Owner::findOrFail($ownerId);
        $transactions = $owner->transactions()->with(['journalEntries.account'])->orderBy('transaction_date', 'desc')->get();

        return response()->json($transactions);
    }

    /**
     * মালিকের জন্য বিস্তারিত স্টেটমেন্ট (লেজার) প্রদর্শন করে।
     */



    protected function prepareOwnerStatementData($ownerId)
    {
        $owner = Owner::findOrFail($ownerId);
        $ownerCapitalAccount = Account::where('account_code', '3001')->firstOrFail();

        // Fetch journal entries related only to the owner's capital account.
        // The statement will display the activity of this specific account.
        $journalEntries = JournalEntry::where('account_id', $ownerCapitalAccount->id)
            ->where('reference_type', Owner::class)
            ->where('reference_id', $owner->id)
            ->with('transaction') // Load transaction details
            ->orderBy('entry_date', 'asc')
            ->orderBy('id', 'asc') // Ensure consistency for entries on the same date
            ->get();

        $statement = [];
        $runningBalance = 0;

        foreach ($journalEntries as $entry) {
            $particular = $entry->transaction ? $entry->transaction->narration : $entry->entry_narration; // Use transaction narration if available
            $debitAmount = $entry->debit;
            $creditAmount = $entry->credit;

            // Balance calculation: Credit adds, Debit subtracts
            $runningBalance += $creditAmount;
            $runningBalance -= $debitAmount;

            $cashBankAccountName = 'N/A'; // Default value

            // Find the associated cash/bank account for this transaction
            if ($entry->transaction) {
                // Fetch other journal entries for the same transaction
                $relatedJournalEntries = JournalEntry::where('transaction_id', $entry->transaction->id)
                                                    ->where('id', '!=', $entry->id) // Exclude the current capital entry
                                                    ->with('account') // Eager load the account to get its name
                                                    ->get();

                foreach ($relatedJournalEntries as $relatedEntry) {
                    // Check if the related account is a Cash (1000) or Bank (1001) account
                    // Adjust account codes as per your chart of accounts
                    if ($relatedEntry->account && $relatedEntry->account->usage_type != null) {
                        $cashBankAccountName = $relatedEntry->account->name;
                        break; // Found the cash/bank account, no need to check further
                    }
                }
            }


            $statement[] = [
                'date' => $entry->entry_date,
                'particular' => $particular,
                'cash_bank_account' => $cashBankAccountName, // Added Cash/Bank Account Name here
                'debit' => $debitAmount,
                'credit' => $creditAmount,
                'balance' => $runningBalance,
                'transaction_type' => $entry->transaction->transaction_type ?? 'N/A',
                'reference_no' => $entry->transaction->reference_no ?? 'N/A',
            ];
        }

        return [
            'owner_name' => $owner->name,
            'owner_info' => $owner,
            'statement' => $statement,
            'current_balance' => $owner->capitalBalance(),
        ];
    }

    /**
     * মালিকের জন্য বিস্তারিত স্টেটমেন্ট ভিউ প্রদর্শন করে।
     * New method to render the statement in a dedicated view.
     */
    public function showOwnerStatement($ownerId)
    {
        $data = $this->prepareOwnerStatementData($ownerId);

        return view('backend.pages.owner.statement', $data);
    }

    /**
     * মালিকের স্টেটমেন্ট PDF হিসাবে ডাউনলোড করে।
     * New method to download the statement as PDF.
     */
    public function downloadOwnerStatementPdf($ownerId)
    {
        $data = $this->prepareOwnerStatementData($ownerId);

        $pdf = Pdf::loadView('backend.pages.owner.statement_pdf', $data); // Use a separate PDF specific view if needed, or the same one
        return $pdf->download("owner-statement-{$data['owner_name']}-" . date('Ymd') . ".pdf");
    }
}
