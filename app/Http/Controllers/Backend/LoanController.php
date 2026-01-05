<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Loan;
use App\Models\LoanRepayment; // New Model
use App\Models\People;
use App\Models\accounts\Account;
use App\Models\accounts\Transaction;
use App\Models\accounts\JournalEntry;
use App\Constants\AccountCodes;
use App\Models\branch\Branch;
use Illuminate\Support\Facades\Log;

class LoanController extends Controller
{
    // === Helper Methods (getFixedLoanAccounts, postInitialLoanEntries) should remain here ===



        /**
         * Updates the total_debit and total_credit fields for two specific accounts
         * using the faster Query Builder (DB::table).
         * @param int $debitAccountId The account ID to DEBIT.
         * @param int $creditAccountId The account ID to CREDIT.
         * @param float $amount The transaction amount.
         */
        private function updateAccountBalances(int $debitAccountId, int $creditAccountId, float $amount): void
        {
            // 1. Debit Account Update
            DB::table('accounts')
                ->where('id', $debitAccountId)
                ->increment('total_debit', $amount);

            // 2. Credit Account Update
            DB::table('accounts')
                ->where('id', $creditAccountId)
                ->increment('total_credit', $amount);
        }


    protected function getFixedLoanAccounts(string $loanType, string $term = 'short')
    {
        // ... (Existing implementation from previous response)
        $accounts = [];

        if ($loanType === 'given') {
            $principalCode = AccountCodes::LOAN_GIVEN_PRINCIPAL;
            $interestCode = AccountCodes::INTEREST_INCOME;
        } else {
            $principalCode = ($term === 'long')
                ? AccountCodes::LONG_TERM_PAYABLE
                : AccountCodes::SHORT_TERM_PAYABLE;

            $interestCode = AccountCodes::INTEREST_EXPENSE;
        }

        $accounts['principal_account_id'] = Account::where('account_code', $principalCode)->value('id');
        $accounts['interest_account_id'] = Account::where('account_code', $interestCode)->value('id');

        if (!$accounts['principal_account_id'] || !$accounts['interest_account_id']) {
            throw new \Exception("Required GL Accounts not found. Check COA Seeder.");
        }

        return $accounts;
    }
      /**
     * Show the form for creating a new resource. (Keep this method as is)
     */
    public function create()
    {
        $people = People::where('is_active', true)->get(['id', 'name']);
        $transactionalAccounts = Account::whereNotNull('usage_type')->get(['id', 'name', 'account_code', 'usage_type']);

        return view('backend.pages.loan.create', compact('people', 'transactionalAccounts'));
    }

    /**
     * Store a newly created loan in storage and post the initial transaction.
     * *** UPDATED WITH DB::transaction BLOCK ***
     */
    public function store(Request $request)
    {
        $request->validate([
            'person_id' => 'required|exists:people,id',
            'loan_type' => 'required|in:given,taken',
            'loan_amount' => 'required|numeric|min:1',
            'interest_rate' => 'nullable|numeric|min:0',
            'loan_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:loan_date',
            'payment_account_id' => 'required|exists:accounts,id',
            'loan_term' => 'required_if:loan_type,taken|in:short,long',
        ]);

        try {
            // 1. Start the Database Transaction
            DB::transaction(function () use ($request) {

                // 2. Resolve fixed GL accounts
                $fixedAccounts = $this->getFixedLoanAccounts($request->loan_type, $request->loan_term ?? 'short');

                // For simplicity, we assume interest is calculated/accrued at repayment
                $totalInterestAmount = 0;

                // 3. Create Loan Record
                $loan = Loan::create([
                    'person_id' => $request->person_id,
                    'loan_type' => $request->loan_type,
                    'loan_amount' => $request->loan_amount,
                    'total_interest_amount' => $totalInterestAmount,
                    'interest_rate' => $request->interest_rate,
                    'loan_date' => $request->loan_date,
                    'due_date' => $request->due_date,
                    'purpose' => $request->purpose,
                    'principal_account_id' => $fixedAccounts['principal_account_id'],
                    'interest_account_id' => $fixedAccounts['interest_account_id'],
                ]);

                // 4. Create GL Transaction

                $transaction = Transaction::create([
                    'reference_no' => 'LOAN-' . $loan->id.'-'.time(),
                    'transaction_date' => $request->loan_date,
                    'transaction_type' => $request->loan_type === 'given' ? 'Loan_Given' : 'Loan_Taken',
                    'gross_amount' => $request->loan_amount,
                    'net_amount' => $request->loan_amount,
                    'narration' => ($request->loan_type === 'given' ? 'Loan given to ' : 'Loan taken from ') . $loan->person->name,
                    'status' => 'completed',
                    'branch_id' => Branch::where("is_primary",true)->first()->id,

                    // **********************************
                    // *** REQUIRED POLYMORPHIC FIELDS ***
                    // **********************************
                    'transactable_id' => $loan->id,
                    'transactable_type' => Loan::class, // এটি নিশ্চিত করবে যে Transactionটি Loan মডেলের সাথে যুক্ত
                ]);

                // 5. Create Journal Entries (Double Entry)
                $this->postInitialLoanEntries($loan, $transaction, $request->payment_account_id);

            }); // End of DB::transaction

            return redirect()->route('backend.loans.index')->with('success', 'Loan created successfully and posted to ledger.');

        } catch (\Exception $e) {
            // Rollback is automatic if an exception is thrown inside DB::transaction

            return $e;
            Log::error("Loan Creation Failed: " . $e->getMessage());
            return back()->withInput()->with('error', 'Loan creation failed: ' . $e->getMessage());
        }
    }

    protected function postInitialLoanEntries(Loan $loan, Transaction $transaction, int $paymentAccountId)
    {
        // ... (Existing implementation from previous response)
        $amount = $loan->loan_amount;
        $paymentAccount = Account::find($paymentAccountId);
        $paymentAccountName = $paymentAccount ? $paymentAccount->name : 'N/A Account';
        if ($loan->loan_type === 'given') {
            // LOAN GIVEN: Asset (2002) increases (Debit), Cash (100x) decreases (Credit)

            // DEBIT Principal Account (Asset/Loan Given)
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $loan->principal_account_id,
                'debit' => $amount, 'credit' => 0,
                'entry_date' => $loan->loan_date,
                'entry_narration' => 'Loan Given Principal to ' . $loan->person->name,
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'reference_type' => Loan::class, 'reference_id' => $loan->id,
            ]);

            // CREDIT Payment Account (Cash/Bank)
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $paymentAccountId,
                'debit' => 0, 'credit' => $amount,
                'entry_date' => $loan->loan_date,
                'entry_narration' => $paymentAccountName . ' disbursed for Loan to ' . $loan->person->name,
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'reference_type' => Loan::class, 'reference_id' => $loan->id,
            ]);

        } else {
            // LOAN TAKEN: Cash (100x) increases (Debit), Liability (2001/2003) increases (Credit)

            // DEBIT Payment Account (Cash/Bank)
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $paymentAccountId,
                'debit' => $amount, 'credit' => 0,
                'entry_date' => $loan->loan_date,
                'entry_narration' => $paymentAccountName . ' received from Loan Taken from ' . $loan->person->name,
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'reference_type' => Loan::class, 'reference_id' => $loan->id,
            ]);

            // CREDIT Principal Account (Liability/Loan Payable)
            JournalEntry::create([
                'transaction_id' => $transaction->id,
                'account_id' => $loan->principal_account_id,
                'debit' => 0, 'credit' => $amount,
                'entry_date' => $loan->loan_date,
                'entry_narration' => 'Loan Taken Principal from ' . $loan->person->name . ' (Principal A/C)',
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'reference_type' => Loan::class, 'reference_id' => $loan->id,
            ]);
        }


          if ($loan->loan_type === 'given') {
              // LOAN GIVEN: DEBIT: Principal Account, CREDIT: Payment Account
             $this->updateAccountBalances($loan->principal_account_id, $paymentAccountId, $amount);

        } else {
            // LOAN TAKEN: DEBIT: Payment Account, CREDIT: Principal Account
            $this->updateAccountBalances($paymentAccountId, $loan->principal_account_id, $amount);
        }
    }

    // === CRUD Methods (index, create, store) should remain here ===

    public function index()
    {
        $loans = Loan::with('person', 'principalAccount')->latest()->get();
        // Pass transactional accounts for the repayment modal
        $transactionalAccounts = Account::whereNotNull('usage_type')->get(['id', 'name', 'account_code', 'usage_type']);
        return view('backend.pages.loan.index', compact('loans', 'transactionalAccounts'));
    }

    // ... (create and store methods are from previous response)

    // =================================================================
    // LOAN REPAYMENT (RECORD PAYMENT) LOGIC
    // =================================================================

    /**
     * Handles recording a principal and/or interest repayment and posts to GL.
     */
    public function repay(Request $request, Loan $loan)
    {
        $request->validate([
            'principal_paid' => 'required|numeric|min:0.01|max:' . ($loan->loan_amount - $loan->paid_amount),
            'interest_paid' => 'required|numeric|min:0',
            'payment_account_id' => 'required|exists:accounts,id',
            'payment_date' => 'required|date',
        ]);

        $principalPaid = $request->principal_paid;
        $interestPaid = $request->interest_paid;
        $totalPayment = $principalPaid + $interestPaid;

        if ($totalPayment <= 0) {
            return back()->with('error', 'Total payment must be greater than zero.');
        }

        DB::beginTransaction();

        try {
            // 1. Create GL Transaction
            $transaction = Transaction::create([
                'reference_no' => 'REPAY-' . $loan->id . '-' . now()->timestamp,
                'transaction_date' => $request->payment_date,
                'transaction_type' => $loan->loan_type === 'given' ? 'Loan_Received' : 'Loan_Paid',
                'gross_amount' => $totalPayment,
                'net_amount' => $totalPayment,
                'narration' => "Loan Repayment/Reception for Loan ID {$loan->id} by {$loan->person->name}",
                'status' => 'completed',
                'branch_id' => Branch::where("is_primary",true)->first()->id,
            ]);

            // 2. Create LoanRepayment Record
            $repayment = LoanRepayment::create([
                'loan_id' => $loan->id,
                'transaction_id' => $transaction->id,
                'payment_date' => $request->payment_date,
                'principal_paid' => $principalPaid,
                'interest_paid' => $interestPaid,
                'total_payment' => $totalPayment,
                'payment_account_id' => $request->payment_account_id,
            ]);

            $transaction->update([
                'transactable_id' => $repayment->id,
                'transactable_type' => LoanRepayment::class, // <-- The correct source model
            ]);

            // 3. Post Journal Entries
            $this->postRepaymentEntries($loan, $transaction, $repayment, $request->payment_account_id);

            // 4. Update Loan Totals and Status
            $loan->paid_amount += $principalPaid;
            $loan->interest_paid += $interestPaid;
            if ($loan->paid_amount >= $loan->loan_amount) {
                $loan->status = 'completed';
            }
            $loan->save();

            DB::commit();

            return back()->with('success', 'Repayment recorded successfully and posted to ledger.');

        } catch (\Exception $e) {
            DB::rollBack();


            return $e;
            Log::error("Loan Repayment Failed: " . $e->getMessage());
            return back()->with('error', 'Repayment failed: ' . $e->getMessage());
        }
    }

    /**
     * Handles the complex double-entry for loan repayment.
     */
    protected function postRepaymentEntries(Loan $loan, Transaction $transaction, LoanRepayment $repayment, int $paymentAccountId)
    {
        $principal = $repayment->principal_paid;
        $interest = $repayment->interest_paid;
        $total = $repayment->total_payment;
        $date = $repayment->payment_date;
        $paymentAccount = Account::find($paymentAccountId);
        $paymentAccountName = $paymentAccount ? $paymentAccount->name : 'N/A Account';

        $narrationBase = "Loan Repayment: Principal {$principal}, Interest {$interest}";


        if ($loan->loan_type === 'given') {
            // LOAN GIVEN REPAYMENT (We receive money)
            // DEBIT: Cash/Bank (100x) increases by total amount
            // CREDIT: Loan Given (Asset 2002) decreases by principal amount
            // CREDIT: Interest Income (Income 4004) increases by interest amount

            // DEBIT: Cash/Bank (Total Received)
            JournalEntry::create([
                'transaction_id' => $transaction->id, 'account_id' => $paymentAccountId,
                'debit' => $total, 'credit' => 0, 'entry_date' => $date,
                'entry_narration' => "DEBIT: {$paymentAccountName} (Received) for Loan ID {$loan->id}. {$narrationBase}",
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'reference_type' => LoanRepayment::class, 'reference_id' => $repayment->id,
            ]);

            // CREDIT: Principal Account (Asset Reduction)
            if ($principal > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id, 'account_id' => $loan->principal_account_id,
                    'debit' => 0, 'credit' => $principal, 'entry_date' => $date,
                    'entry_narration' => "CREDIT: Loan Given (Asset Reduction) for Loan ID {$loan->id}.",
                    'branch_id' => Branch::where("is_primary",true)->first()->id,
                    'reference_type' => LoanRepayment::class, 'reference_id' => $repayment->id,
                ]);
            }

            // CREDIT: Interest Income (P&L Income)
            if ($interest > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id, 'account_id' => $loan->interest_account_id,
                    'debit' => 0, 'credit' => $interest, 'entry_date' => $date,
                    'entry_narration' => "CREDIT: Interest Income for Loan ID {$loan->id}.",
                    'branch_id' => Branch::where("is_primary",true)->first()->id,
                    'reference_type' => LoanRepayment::class, 'reference_id' => $repayment->id,
                ]);
            }

        } else {
            // LOAN TAKEN REPAYMENT (We pay money)
            // DEBIT: Loan Payable (Liability 2001/2003) decreases by principal amount
            // DEBIT: Interest Expense (Expense 7007) increases by interest amount
            // CREDIT: Cash/Bank (100x) decreases by total amount

            // DEBIT: Principal Account (Liability Reduction)
            if ($principal > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id, 'account_id' => $loan->principal_account_id,
                    'debit' => $principal, 'credit' => 0, 'entry_date' => $date,
                    'entry_narration' => "DEBIT: Loan Taken (Liability Reduction) for Loan ID {$loan->id}.",
                    'branch_id' => Branch::where("is_primary",true)->first()->id,
                    'reference_type' => LoanRepayment::class, 'reference_id' => $repayment->id,
                ]);
            }

            // DEBIT: Interest Expense (P&L Expense)
            if ($interest > 0) {
                JournalEntry::create([
                    'transaction_id' => $transaction->id, 'account_id' => $loan->interest_account_id,
                    'debit' => $interest, 'credit' => 0, 'entry_date' => $date,
                    'entry_narration' => "DEBIT: Interest Expense for Loan ID {$loan->id}.",
                    'branch_id' => Branch::where("is_primary",true)->first()->id,
                    'reference_type' => LoanRepayment::class, 'reference_id' => $repayment->id,
                ]);
            }

            // CREDIT: Cash/Bank (Total Paid)
            JournalEntry::create([
                'transaction_id' => $transaction->id, 'account_id' => $paymentAccountId,
                'debit' => 0, 'credit' => $total, 'entry_date' => $date,
                'entry_narration' => "CREDIT: {$paymentAccountName} (Paid) for Loan ID {$loan->id}. {$narrationBase}",
                'branch_id' => Branch::where("is_primary",true)->first()->id,
                'reference_type' => LoanRepayment::class, 'reference_id' => $repayment->id,
            ]);
        }


         if ($loan->loan_type === 'given') {
            // LOAN GIVEN REPAYMENT (We receive money)

            // DEBIT: Cash/Bank (Total Received)
            DB::table('accounts')->where('id', $paymentAccountId)->increment('total_debit', $total);

            // CREDIT: Principal (Asset Reduction) + Interest Income
            if ($principal > 0) {
                DB::table('accounts')->where('id', $loan->principal_account_id)->increment('total_credit', $principal);
            }
            if ($interest > 0) {
                DB::table('accounts')->where('id', $loan->interest_account_id)->increment('total_credit', $interest);
            }

        } else {
            // LOAN TAKEN REPAYMENT (We pay money)

            // CREDIT: Cash/Bank (Total Paid)
            DB::table('accounts')->where('id', $paymentAccountId)->increment('total_credit', $total);

            // DEBIT: Principal (Liability Reduction) + Interest Expense
            if ($principal > 0) {
                DB::table('accounts')->where('id', $loan->principal_account_id)->increment('total_debit', $principal);
            }
            if ($interest > 0) {
                DB::table('accounts')->where('id', $loan->interest_account_id)->increment('total_debit', $interest);
            }
        }
    }


    // =================================================================
    // LOAN CANCEL / REVERSE (DESTROY) LOGIC
    // =================================================================

    /**
     * Reverses the initial loan transaction and soft-deletes the loan record.
     */
    public function destroy(Loan $loan)
    {

        if ($loan->repayments()->exists()) {

            return back()->with('error', 'Cannot delete/cancel loan. Repayments exist. Please delete all repayments first.');
        }

        DB::beginTransaction();

        try {
            // 1. Find the Transaction associated with the initial loan creation
            // We assume the initial JE has the loan as a reference. Find the unique transaction ID.
            $initialTransactionId = JournalEntry::where('reference_type', Loan::class)
                                            ->where('reference_id', $loan->id)
                                            ->pluck('transaction_id')
                                            ->first();

            if (!$initialTransactionId) {
                DB::rollBack();



                return back()->with('error', 'Could not find initial financial entries to reverse.');
            }


              $initialJournalEntries = JournalEntry::where('transaction_id', $initialTransactionId)->get();

                foreach ($initialJournalEntries as $entry) {

                    $reverseDebit = $entry->credit;
                    $reverseCredit = $entry->debit;
                    $accountId = $entry->account_id;

                    // ৩.১. নতুন রিভার্সাল জার্নাল এন্ট্রি তৈরি (অডিট ট্রেইল)
                    JournalEntry::create([
                        'transaction_id' => $entry->transaction_id,
                        'account_id' => $accountId,
                        'debit' => $reverseDebit,  // Swap: Old Credit becomes New Debit
                        'credit' => $reverseCredit, // Swap: Old Debit becomes New Credit
                        'entry_date' => now()->toDateString(),
                        'entry_narration' => 'REVERSAL of Loan ID ' . $loan->id . ' (Initial): ' . $entry->entry_narration,
                        'branch_id' => $entry->branch_id,
                        'reference_type' => Loan::class,
                        'reference_id' => $loan->id,
                    ]);

                    // ৩.২. Account Summary Balance আপডেট (সঠিক লজিক: নতুন ডেবিট/ক্রেডিট যোগ করা)
                    if ($reverseDebit > 0) {
                        DB::table('accounts')->where('id', $accountId)->increment('total_debit', $reverseDebit);
                    }
                    if ($reverseCredit > 0) {
                        DB::table('accounts')->where('id', $accountId)->increment('total_credit', $reverseCredit);
                    }
                }

            // 3. Soft Delete the Loan Record and mark status as cancelled
            $loan->status = 'cancelled';
            $loan->save();
            $loan->delete(); // Soft delete

            // 4. Mark the initial transaction as reversed (optional but recommended)
            Transaction::where('id', $initialTransactionId)->update([
            'status' => 'reversed',
            // *** মূল পরিবর্তন: reference_no পরিবর্তন করে unique করা ***
            // এটি নিশ্চিত করবে যে LOAN-3 আর ভবিষ্যতে ব্যবহার হবে না।
            'reference_no' => 'REVERSED-LOAN-' . $loan->id . '-' . time(),
        ]);


            DB::commit();

            return redirect()->route('backend.loans.index')->with('success', 'Loan transaction successfully CANCELLED and reversed in the ledger.');

        } catch (\Exception $e) {
            DB::rollBack();
                                 return $e;

            Log::error("Loan Reversal Failed: " . $e->getMessage());
            return back()->with('error', 'Failed to cancel loan: ' . $e->getMessage());
        }
    }


    // =================================================================
    // REPAYMENT REVERSAL (REPAY_DELETE) LOGIC
    // =================================================================

    /**
     * Reverses a specific loan repayment transaction and updates loan totals.
     */
    public function repay_delete(LoanRepayment $repayment)
    {
        $loan = $repayment->loan; // Get the parent loan

        DB::beginTransaction();

        try {
            $transactionId = $repayment->transaction_id;

            if (!$transactionId) {
                 DB::rollBack();

                return back()->with('error', 'Repayment transaction ID not found.');
            }

            // 1. Reverse all Journal Entries associated with this repayment transaction
               $repaymentJournalEntries = JournalEntry::where('transaction_id', $transactionId)->get();

            foreach ($repaymentJournalEntries as $entry) {

                $reverseDebit = $entry->credit;
                $reverseCredit = $entry->debit;
                $accountId = $entry->account_id;

                // ১.১. নতুন রিভার্সাল জার্নাল এন্ট্রি তৈরি (অডিট ট্রেইল)
                JournalEntry::create([
                    'transaction_id' => $transactionId,
                    'account_id' => $accountId,
                    'debit' => $reverseDebit,  // Swap: Old Credit becomes New Debit
                    'credit' => $reverseCredit, // Swap: Old Debit becomes New Credit
                    'entry_date' => now()->toDateString(),
                    'entry_narration' => 'REVERSAL of Repayment ID ' . $repayment->id . ': ' . $entry->entry_narration,
                    'branch_id' => $entry->branch_id,
                    'reference_type' => LoanRepayment::class,
                    'reference_id' => $repayment->id,
                ]);

                // ১.২. Account Summary Balance আপডেট (সঠিক লজিক: নতুন ডেবিট/ক্রেডিট যোগ করা)
                if ($reverseDebit > 0) {
                    DB::table('accounts')->where('id', $accountId)->increment('total_debit', $reverseDebit);
                }
                if ($reverseCredit > 0) {
                    DB::table('accounts')->where('id', $accountId)->increment('total_credit', $reverseCredit);
                }
            }

            // 2. Update Parent Loan Totals
            $loan->paid_amount -= $repayment->principal_paid;
            $loan->interest_paid -= $repayment->interest_paid;
            // Revert status if it was completed due to this payment
            if ($loan->status == 'completed') {
                $loan->status = 'ongoing';
            }
            $loan->save();

            // 3. Mark the original repayment transaction as reversed/cancelled
            Transaction::where('id', $transactionId)->update(['status' => 'reversed']);

            // 4. Delete the Repayment record (hard delete, as the reversal JEs provide the audit trail)
            $repayment->delete();

            DB::commit();

            return back()->with('success', 'Repayment successfully REVERSED and deleted.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Repayment Reversal Failed: " . $e->getMessage());
            return back()->with('error', 'Failed to reverse repayment: ' . $e->getMessage());
        }
    }


    public function show(Loan $loan)
{
    // Eager load relationships needed for the view
    $loan->load('person', 'repayments');

    return view('backend.pages.loan.show', compact('loan'));
}
}
