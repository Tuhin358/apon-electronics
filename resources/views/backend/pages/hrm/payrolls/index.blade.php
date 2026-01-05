@extends('layouts.main')
@section('title', 'Paroll History')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Payroll History</h5>
                        <div>
                            <a href="{{ route('admin.hrm.payrolls.create') }}" class="btn btn-primary">
                                <i class="ti ti-plus"></i> Generate New Payroll
                            </a>
                            <a href="{{ route('admin.hrm.payrolls.advance.create') }}" class="btn btn-secondary">
                                <i class="ti ti-wallet"></i> Record Advance Payment
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Month</th>
                                        <th>Gross Salary</th>
                                        <th>Advance Adjustment</th>
                                        <th>Net Payable</th>
                                        <th>Paid Amount</th>
                                        <th>Remaining</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payrolls as $payroll)
                                        <tr>
                                            <td>{{ $payroll->employee->name }} ({{ $payroll->employee->employee_id }})</td>
                                            <td>{{ $payroll->payroll_month->format('F Y') }}</td>
                                            <td>{{ number_format($payroll->gross_salary, 2) }}</td>
                                            <td>{{ number_format($payroll->advance_adjustment, 2) }}</td>
                                            <td>{{ number_format($payroll->final_net_pay, 2) }}</td>
                                            <td>{{ number_format($payroll->paid_amount, 2) }}</td>
                                            <td>{{ number_format($payroll->remaining_amount, 2) }}</td>
                                            <td>
                                                <span class="badge bg-{{ $payroll->payment_status == 'Due' ? 'danger' : ($payroll->payment_status == 'Partially Paid' ? 'warning' : 'success') }}">
                                                    {{ $payroll->payment_status }}
                                                </span>
                                            </td>
                                            <td>
                                                @if ($payroll->payment_status != 'Paid')
                                                    <form action="{{ route('admin.hrm.payrolls.pay', $payroll) }}" method="POST" style="display:inline;">
                                                        @csrf
                                                        <div class="input-group input-group-sm">
                                                            <input type="date" name="payment_date" class="form-control"
                                                                   value="{{ now()->toDateString() }}" required>
                                                            <select name="payment_account_id" class="form-select" required>
                                                                <option value="">Pay From...</option>
                                                                @foreach ($paymentAccounts as $account)
                                                                    <option value="{{ $account->id }}">
                                                                        {{ $account->name }} ({{ $account->account_code }})
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                            <input type="number" name="payment_amount" class="form-control"
                                                                   step="0.01" min="0.01" max="{{ $payroll->remaining_amount }}"
                                                                   value="{{ $payroll->remaining_amount }}" required
                                                                   placeholder="Amount">
                                                            <input type="hidden" name="payment_method" value="Bank Transfer">
                                                            <button type="submit" class="btn btn-primary"
                                                                    onclick="return confirm('Confirm payment of ' + document.querySelector('input[name=payment_amount]').value + ' for {{ $payroll->employee->name }}?')">
                                                                Pay Now
                                                            </button>
                                                        </div>
                                                    </form>
                                                @else
                                                    Paid via {{ $payroll->paymentAccount->name ?? 'N/A' }} on {{ $payroll->paid_at->format('d M Y') }}
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="9" class="text-center">No payroll records found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        {{ $payrolls->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
