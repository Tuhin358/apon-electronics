@extends('layouts.main')
@section('title', 'Advance Payment Creation')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title">Record Advance Payment</h5>
                        <a href="{{ route('admin.hrm.payrolls.index') }}" class="btn btn-secondary">
                            <i class="ti ti-arrow-left"></i> Back to Payrolls
                        </a>
                    </div>
                    <div class="card-body">
                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.hrm.payrolls.advance.store') }}">
                            @csrf

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="employee_id" class="form-label">Employee <span
                                            class="text-danger">*</span></label>
                                    <select name="employee_id" id="employee_id"
                                        class="form-select @error('employee_id') is-invalid @enderror" required>
                                        <option value="">Select Employee</option>
                                        @foreach ($employees as $employee)
                                            <option value="{{ $employee->id }}"
                                                {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->employee_id }} - {{ $employee->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('employee_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="payment_month" class="form-label">Payment Date <span
                                            class="text-danger">*</span></label>
                                    <input type="month" name="payment_month" id="payment_month"
                                        class="form-control @error('payment_month') is-invalid @enderror"
                                        value="{{ old('payment_month', now()->format('Y-m')) }}" required>
                                    @error('payment_month')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="amount" class="form-label">Amount <span
                                            class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="amount" id="amount"
                                        class="form-control @error('amount') is-invalid @enderror"
                                        value="{{ old('amount') }}" required>
                                    @error('amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="payment_account_id" class="form-label">Payment Account <span
                                            class="text-danger">*</span></label>
                                    <select name="payment_account_id" id="payment_account_id"
                                        class="form-select @error('payment_account_id') is-invalid @enderror" required>
                                        <option value="">Select Account</option>
                                        @foreach ($paymentAccounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ old('payment_account_id') == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }} ({{ $account->account_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12 mb-3">
                                    <label for="narration" class="form-label">Narration (Optional)</label>
                                    <textarea name="narration" id="narration" class="form-control @error('narration') is-invalid @enderror">{{ old('narration') }}</textarea>
                                    @error('narration')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Record Advance Payment</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
