@extends('layouts.main')
@section('title', 'Generate Payroll')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title">Generate Payroll</h5>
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

                        <form method="POST" action="{{ route('admin.hrm.payrolls.generate') }}" id="payrollForm">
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
                                    <label for="payroll_month" class="form-label">Payroll Month <span
                                            class="text-danger">*</span></label>
                                    <input type="month" name="payroll_month" id="payroll_month"
                                        class="form-control @error('payroll_month') is-invalid @enderror"
                                        value="{{ old('payroll_month', now()->format('Y-m')) }}" required>
                                    @error('payroll_month')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="gross_salary" class="form-label">Gross Salary <span
                                            class="text-danger">*</span></label>
                                    <input type="number" step="0.01" name="gross_salary" id="gross_salary"
                                        class="form-control @error('gross_salary') is-invalid @enderror"
                                        value="{{ old('gross_salary') }}" required readonly>
                                    @error('gross_salary')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="advance_adjustment" class="form-label">Advance Adjustment</label>
                                    <input type="number" step="0.01" name="advance_adjustment" id="advance_adjustment"
                                        class="form-control" value="{{ old('advance_adjustment', 0) }}" readonly>
                                    <small class="form-text text-muted">Auto-calculated from advance payments for the
                                        selected month.</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="net_payable" class="form-label">Net Payable</label>
                                    <input type="number" step="0.01" id="net_payable" class="form-control"
                                        value="0.00" readonly>
                                    <small class="form-text text-muted">Gross Salary - Advance Adjustment</small>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Generate Payroll</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('js')
    <script>
        document.getElementById('employee_id').addEventListener('change', fetchEmployeeData);
        document.getElementById('payroll_month').addEventListener('change', fetchEmployeeData);

        function fetchEmployeeData() {
            const employeeId = document.getElementById('employee_id').value;
            const payrollMonth = document.getElementById('payroll_month').value;

            if (employeeId && payrollMonth) {
                fetch(`/admin/hrm/payrolls/fetch-employee-data?employee_id=${employeeId}&payroll_month=${payrollMonth}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            alert(data.error);
                            return;
                        }
                        document.getElementById('gross_salary').value = data.total_salary || 0;
                        document.getElementById('advance_adjustment').value = data.advance_adjustment || 0;
                        document.getElementById('net_payable').value = (data.total_salary - data.advance_adjustment)
                            .toFixed(2);
                    })
                    .catch(error => {
                        console.error('Error fetching employee data:', error);
                        alert('Failed to fetch employee data. Please try again.');
                    });
            } else {
                document.getElementById('gross_salary').value = '';
                document.getElementById('advance_adjustment').value = 0;
                document.getElementById('net_payable').value = 0;
            }
        }
    </script>
@endpush
