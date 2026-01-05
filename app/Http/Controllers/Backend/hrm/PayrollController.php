<?php

namespace App\Http\Controllers\Backend\hrm;

use App\Http\Controllers\Controller;
use App\Models\accounts\Account;
use App\Models\hrm\AdvancePayment;
use App\Models\hrm\Employee;
use App\Models\hrm\Payroll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class PayrollController extends Controller
{
    /**
     * Show list of all payrolls.
     */
    public function index()
    {
        $payrolls = Payroll::with(['employee', 'paymentAccount'])->latest()->paginate(20);
        $paymentAccounts = Account::whereNotNull('usage_type')->get(['id', 'account_code', 'name']);

        return view('backend.pages.hrm.payrolls.index', compact('payrolls', 'paymentAccounts'));
    }

    /**
     * Show the form for generating a new payroll.
     */
    public function create()
    {
        $employees = Employee::where('status', 'active')
            ->with('salaryComponents')
            ->get(['id', 'employee_id', 'name', 'basic_salary']);
        return view('backend.pages.hrm.payrolls.create', compact('employees'));
    }

    /**
     * Fetch employee data for payroll form (total_salary and advance_adjustment).
     */
    public function fetchEmployeeData(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'payroll_month' => 'required|date_format:Y-m',
        ]);

        $employee = Employee::with('salaryComponents')->findOrFail($validated['employee_id']);
        $payrollMonth = Carbon::parse($validated['payroll_month'])->firstOfMonth();

        // Check if payroll already exists
        if (Payroll::where('employee_id', $validated['employee_id'])
            ->where('payroll_month', $payrollMonth->toDateString())
            ->exists()) {
            return response()->json(['error' => 'Payroll for this employee and month already exists.'], 422);
        }

        // Calculate advance_adjustment from advance_payments.payment_month
        $advanceAdjustment = Schema::hasTable('advance_payments')
            ? AdvancePayment::where('employee_id', $validated['employee_id'])
                ->where('payment_month', $payrollMonth->toDateString())
                ->sum('amount')
            : 0;

        return response()->json([
            'total_salary' => $employee->total_salary,
            'advance_adjustment' => $advanceAdjustment,
        ]);
    }

    /**
     * Store a newly created payroll and create DUE accounting entry.
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'payroll_month' => 'required|date_format:Y-m',
            'gross_salary' => 'required|numeric|min:0',
        ]);

        $employee = Employee::with('salaryComponents')->findOrFail($validated['employee_id']);
        $payrollMonth = Carbon::parse($validated['payroll_month'])->firstOfMonth();

        // Validate gross_salary matches total_salary
        if (abs((float)$validated['gross_salary'] - (float)$employee->total_salary) > 0.01) {
            return back()->with('error', 'Gross Salary must match the employee\'s total salary (' . number_format($employee->total_salary, 2) . ').')->withInput();
        }

        // Validate unique payroll per employee per month
        if (Payroll::where('employee_id', $validated['employee_id'])
            ->where('payroll_month', $payrollMonth->toDateString())
            ->exists()) {
            return back()->with('error', 'Payroll for this employee and month already exists.')->withInput();
        }

        // Auto-calculate advance_adjustment from advance_payments.payment_month
        $advanceAdjustment = Schema::hasTable('advance_payments')
            ? AdvancePayment::where('employee_id', $validated['employee_id'])
                ->where('payment_month', $payrollMonth->toDateString())
                ->sum('amount')
            : 0;

        // Calculate final_net_pay
        $finalNetPay = $validated['gross_salary'] - $advanceAdjustment;

        // Validate final_net_pay
        if ($finalNetPay < 0) {
            return back()->with('error', 'Advance Adjustment (' . number_format($advanceAdjustment, 2) . ') cannot exceed Gross Salary (' . number_format($validated['gross_salary'], 2) . ').')->withInput();
        }

        $payrollData = [
            'employee_id' => $validated['employee_id'],
            'branch_id' => $employee->branch_id,
            'payroll_month' => $payrollMonth->toDateString(),
            'gross_salary' => $validated['gross_salary'],
            'advance_adjustment' => $advanceAdjustment,
            'final_net_pay' => $finalNetPay,
            'paid_amount' => 0,
            'payment_status' => 'Due',
        ];

        try {
            DB::beginTransaction();

            $payroll = Payroll::create($payrollData);
            $payroll->createDueTransaction();

            DB::commit();
            return redirect()->route('admin.hrm.payrolls.index')->with('success', 'Payroll generated for ' . $employee->name . '. Expense and Payable entries posted successfully. ✅');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payroll generation failed', [
                'error' => $e->getMessage(),
                'input' => $request->all(),
                'stack' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Error generating payroll: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Process a payment (full or partial) for a due or partially paid payroll.
     */
    public function pay(Request $request, Payroll $payroll)
    {
        if ($payroll->payment_status === 'Paid') {
            return back()->with('error', 'This payroll is already fully paid.');
        }

        $validated = $request->validate([
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'payment_account_id' => 'required|exists:accounts,id',
            'payment_amount' => 'required|numeric|min:0.01|max:' . $payroll->remaining_amount,
        ]);

        try {
            DB::beginTransaction();

            $payroll->createPaidTransaction(
                $validated['payment_amount'],
                Carbon::parse($validated['payment_date']),
                $validated['payment_account_id']
            );

            DB::commit();
            return back()->with('success', 'Payment of ' . number_format($validated['payment_amount'], 2) . ' for ' . $payroll->employee->name . ' processed successfully. ' . ($payroll->remaining_amount > 0 ? 'Remaining: ' . number_format($payroll->remaining_amount, 2) : 'Fully Paid') . ' 💰');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payroll payment failed', [
                'error' => $e->getMessage(),
                'payroll_id' => $payroll->id,
                'input' => $request->all(),
                'stack' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Error processing payment: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for recording an advance payment.
     */
    public function advanceCreate()
    {
        $employees = Employee::where('status', 'active')->get(['id', 'employee_id', 'name']);
        $paymentAccounts = Account::whereNotNull('usage_type')->get(['id', 'account_code', 'name']);
        return view('backend.pages.hrm.payrolls.advance_create', compact('employees', 'paymentAccounts'));
    }

    /**
     * Store an advance payment for an employee.
     */
    public function advanceStore(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_month' => 'required|date_format:Y-m',
            'payment_account_id' => 'required|exists:accounts,id',
            'narration' => 'nullable|string|max:255',
        ]);

        try {
            DB::beginTransaction();

            $advance = AdvancePayment::create([
                'employee_id' => $validated['employee_id'],
                'branch_id' => Employee::findOrFail($validated['employee_id'])->branch_id,
                'amount' => $validated['amount'],
                'payment_date' => today(),
                'payment_month' => Carbon::parse($validated['payment_month'])->firstOfMonth(),
                'payment_account_id' => $validated['payment_account_id'],
                'narration' => $validated['narration'],
            ]);

            $advance->createTransaction();

            DB::commit();
            return redirect()->route('admin.hrm.payrolls.index')->with('success', 'Advance payment of ' . number_format($validated['amount'], 2) . ' recorded successfully for ' . $advance->employee->name . '. ✅');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Advance payment failed', [
                'error' => $e->getMessage(),
                'input' => $request->all(),
                'stack' => $e->getTraceAsString(),
            ]);
            return back()->with('error', 'Error recording advance payment: ' . $e->getMessage())->withInput();
        }
    }
}
