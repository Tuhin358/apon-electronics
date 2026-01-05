{{-- resources/views/backend/pages/hrm/employees/index.blade.php --}}

@extends('layouts.main')

@section('title', 'Employee Management')

@section('content')
    <div class="mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Employee List</h5>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                            data-bs-target="#createEmployeeModal">
                            <i class="ti ti-plus"></i> Add New Employee
                        </button>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Type</th>
                                        <th>Dept/Branch</th>
                                        <th>Basic Salary</th>
                                        <th>Total Salary</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($employees as $employee)
                                        <tr>
                                            <td>{{ $employee->employee_id }}</td>
                                            <td>{{ $employee->name }}</td>
                                            <td><span
                                                    class="badge bg-{{ $employee->employee_type == 'permanent' ? 'success' : ($employee->employee_type == 'probationary' ? 'warning' : 'info') }}">{{ Str::title($employee->employee_type) }}</span>
                                            </td>
                                            <td>{{ $employee->department->name ?? 'N/A' }} /
                                                {{ $employee->branch->name ?? 'N/A' }}</td>
                                            <td>{{ number_format($employee->basic_salary, 2) }}</td>
                                            <td>{{ number_format($employee->total_salary, 2) }}</td>
                                            <td><span
                                                    class="badge bg-{{ $employee->status == 'active' ? 'success' : 'danger' }}">{{ Str::title($employee->status) }}</span>
                                            </td>
                                            <td class="text-nowrap">
                                                <button type="button" class="btn btn-sm btn-success p-1 assign-salary-btn"
                                                    data-bs-toggle="modal" data-bs-target="#assignSalaryModal"
                                                    data-employee-id="{{ $employee->id }}"
                                                    data-employee-name="{{ $employee->name }}"
                                                    data-basic-salary="{{ $employee->basic_salary }}"
                                                    data-assigned-components="{{ json_encode(
                                                        optional($employee->salaryComponents)->map(function ($component) {
                                                                return [
                                                                    'id' => $component->salary_component_id, // Use salary_component_id
                                                                    'amount' => $component->amount,
                                                                    'calculation_type' => $component->calculation_type,
                                                                ];
                                                            })->toArray(),
                                                    ) }}"
                                                    title="Manage Salary Components">
                                                    <i class="ti ti-cash"></i> Salary
                                                </button>
                                                <button type="button" class="btn btn-sm btn-info edit-btn p-1"
                                                    data-bs-toggle="modal" data-bs-target="#editEmployeeModal"
                                                    data-employee-data="{{ json_encode($employee) }}"
                                                    title="Edit Employee">
                                                    <i class="ti ti-pencil"></i> Edit
                                                </button>
                                                <form action="{{ route('admin.hrm.employees.destroy', $employee->id) }}"
                                                    method="POST" style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete {{ $employee->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger p-1"
                                                        title="Delete Employee">
                                                        <i class="ti ti-trash"></i> Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">No employee records found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Create Employee Modal --}}
    <div class="modal fade" id="createEmployeeModal" tabindex="-1" aria-labelledby="createEmployeeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createEmployeeModalLabel">Add New Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.hrm.employees.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="create_employee_id" class="form-label">Employee ID <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                    id="create_employee_id" name="employee_id" required value="{{ old('employee_id') }}">
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="create_name" class="form-label">Full Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="create_name" name="name" required value="{{ old('name') }}">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="create_department_id" class="form-label">Department <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('department_id') is-invalid @enderror"
                                    id="create_department_id" name="department_id" required>
                                    <option value="">Select Department</option>
                                    @foreach ($departments as $dept)
                                        <option value="{{ $dept->id }}"
                                            {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="create_branch_id" class="form-label">Branch <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('branch_id') is-invalid @enderror" id="create_branch_id"
                                    name="branch_id" required>
                                    <option value="">Select Branch</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}"
                                            {{ old('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="create_designation" class="form-label">Designation <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('designation') is-invalid @enderror"
                                    id="create_designation" name="designation" required
                                    value="{{ old('designation') }}">
                                @error('designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="create_employee_type" class="form-label">Employee Type <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('employee_type') is-invalid @enderror"
                                    id="create_employee_type" name="employee_type" required>
                                    @foreach ($employeeTypes as $type)
                                        <option value="{{ $type }}"
                                            {{ old('employee_type') == $type ? 'selected' : '' }}>{{ Str::title($type) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="create_date_of_joining" class="form-label">Date of Joining <span
                                        class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('date_of_joining') is-invalid @enderror"
                                    id="create_date_of_joining" name="date_of_joining" required
                                    value="{{ old('date_of_joining') }}">
                                @error('date_of_joining')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <hr>
                        <h6 class="text-primary">Salary & Bank Info</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="create_basic_salary" class="form-label">Basic Salary <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01"
                                    class="form-control @error('basic_salary') is-invalid @enderror"
                                    id="create_basic_salary" name="basic_salary" required
                                    value="{{ old('basic_salary') }}">
                                @error('basic_salary')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="create_bank_account_no" class="form-label">Employee Bank A/C No.
                                    (Optional)</label>
                                <input type="text" class="form-control @error('bank_account_no') is-invalid @enderror"
                                    id="create_bank_account_no" name="bank_account_no"
                                    value="{{ old('bank_account_no') }}">
                                @error('bank_account_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Employee Modal --}}
    <div class="modal fade" id="editEmployeeModal" tabindex="-1" aria-labelledby="editEmployeeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editEmployeeModalLabel">Edit Employee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editEmployeeForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_employee_id" class="form-label">Employee ID <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                    id="edit_employee_id" name="employee_id" required>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_name" class="form-label">Full Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                    id="edit_name" name="name" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_department_id" class="form-label">Department <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('department_id') is-invalid @enderror"
                                    id="edit_department_id" name="department_id" required>
                                    <option value="">Select Department</option>
                                    @foreach ($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_branch_id" class="form-label">Branch <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('branch_id') is-invalid @enderror" id="edit_branch_id"
                                    name="branch_id" required>
                                    <option value="">Select Branch</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="edit_designation" class="form-label">Designation <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('designation') is-invalid @enderror"
                                    id="edit_designation" name="designation" required>
                                @error('designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_employee_type" class="form-label">Employee Type <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('employee_type') is-invalid @enderror"
                                    id="edit_employee_type" name="employee_type" required>
                                    @foreach ($employeeTypes as $type)
                                        <option value="{{ $type }}">{{ Str::title($type) }}</option>
                                    @endforeach
                                </select>
                                @error('employee_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="edit_date_of_joining" class="form-label">Date of Joining <span
                                        class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('date_of_joining') is-invalid @enderror"
                                    id="edit_date_of_joining" name="date_of_joining" required>
                                @error('date_of_joining')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <hr>
                        <h6 class="text-primary">Salary & Bank Info</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_basic_salary" class="form-label">Basic Salary <span
                                        class="text-danger">*</span></label>
                                <input type="number" step="0.01"
                                    class="form-control @error('basic_salary') is-invalid @enderror"
                                    id="edit_basic_salary" name="basic_salary" required>
                                @error('basic_salary')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="edit_bank_account_no" class="form-label">Employee Bank A/C No.
                                    (Optional)</label>
                                <input type="text" class="form-control @error('bank_account_no') is-invalid @enderror"
                                    id="edit_bank_account_no" name="bank_account_no">
                                @error('bank_account_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="edit_status" class="form-label">Status <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" id="edit_status"
                                    name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-warning">Update Employee</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Assign Salary Component Modal --}}
    <div class="modal fade" id="assignSalaryModal" tabindex="-1" aria-labelledby="assignSalaryModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignSalaryModalLabel">Assign Components for: <span
                            id="employee_name_span" class="text-primary"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="assignSalaryForm" method="POST">
                    @csrf
                    <input type="hidden" name="employee_id" id="assign_employee_id_hidden">

                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Basic Salary (Read-Only)</label>
                            <input type="number" step="0.01" class="form-control" id="basic_salary_display"
                                value="" readonly>
                        </div>

                        <p class="text-muted">Select additional salary components and specify their amounts.</p>

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Select</th>
                                        <th>Component Name</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Calculation Type</th>
                                        <th>Preview</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($allComponents as $component)
                                        <tr>
                                            <td>
                                                <input class="form-check-input" type="checkbox" name="components[]"
                                                    value="{{ $component->id }}" id="comp_{{ $component->id }}">
                                            </td>
                                            <td>
                                                <label class="form-check-label" for="comp_{{ $component->id }}">
                                                    {{ $component->name }}
                                                </label>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge bg-{{ $component->type == 'earning' ? 'success' : 'danger' }}">
                                                    {{ Str::title($component->type) }}
                                                </span>
                                            </td>
                                            <td>
                                                <input type="number" step="0.01"
                                                    name="amounts[{{ $component->id }}]"
                                                    class="form-control @error('amounts.' . $component->id) is-invalid @enderror"
                                                    placeholder="Enter amount"
                                                    value="{{ old('amounts.' . $component->id) }}"
                                                    data-component-id="{{ $component->id }}">
                                                @error('amounts.' . $component->id)
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </td>
                                            <td>
                                                <select name="calculation_types[{{ $component->id }}]"
                                                    class="form-select @error('calculation_types.' . $component->id) is-invalid @enderror">
                                                    <option value="fixed"
                                                        {{ old('calculation_types.' . $component->id) == 'fixed' ? 'selected' : '' }}>
                                                        Fixed</option>
                                                    <option value="percentage"
                                                        {{ old('calculation_types.' . $component->id) == 'percentage' ? 'selected' : '' }}>
                                                        Percentage</option>
                                                </select>
                                                @error('calculation_types.' . $component->id)
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </td>
                                            <td>
                                                <small class="text-muted percentage-preview"
                                                    id="preview_{{ $component->id }}" style="display: none;"></small>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <small class="text-warning mt-3 d-block">Note: Basic Salary is managed in the employee profile.
                            Amounts for percentage-based components are calculated relative to Basic Salary.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary"><i class="ti ti-device-floppy"></i> Save
                            Components</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const updateRouteTemplate = "{{ route('admin.hrm.employees.update', ':id') }}";
            const salaryStoreRouteTemplate =
                "{{ route('admin.hrm.employees.salary.store', ['employee' => ':id']) }}";

            // Edit Modal Logic
            const editModal = document.getElementById('editEmployeeModal');
            const editEmployeeForm = document.getElementById('editEmployeeForm');

            editModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const employeeData = JSON.parse(button.getAttribute('data-employee-data'));

                editEmployeeForm.action = updateRouteTemplate.replace(':id', employeeData.id);
                editModal.querySelector('.modal-title').textContent = 'Edit Employee: ' + employeeData.name;

                document.getElementById('edit_employee_id').value = employeeData.employee_id;
                document.getElementById('edit_name').value = employeeData.name;
                document.getElementById('edit_designation').value = employeeData.designation;
                document.getElementById('edit_date_of_joining').value = employeeData.date_of_joining;
                document.getElementById('edit_basic_salary').value = employeeData.basic_salary;
                document.getElementById('edit_bank_account_no').value = employeeData.bank_account_no || '';
                document.getElementById('edit_department_id').value = employeeData.department_id || '';
                document.getElementById('edit_branch_id').value = employeeData.branch_id || '';
                document.getElementById('edit_employee_type').value = employeeData.employee_type;
                document.getElementById('edit_status').value = employeeData.status;
            });

            // Salary Assignment Modal Logic
            const assignSalaryModal = document.getElementById('assignSalaryModal');
            const assignSalaryForm = document.getElementById('assignSalaryForm');

            assignSalaryModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const employeeId = button.getAttribute('data-employee-id');
                const employeeName = button.getAttribute('data-employee-name');
                const basicSalary = button.getAttribute('data-basic-salary');
                const assignedComponents = JSON.parse(button.getAttribute('data-assigned-components') ||
                    '[]');

                document.getElementById('employee_name_span').textContent = employeeName;
                document.getElementById('assign_employee_id_hidden').value = employeeId;
                assignSalaryForm.action = salaryStoreRouteTemplate.replace(':id', employeeId);
                document.getElementById('basic_salary_display').value = basicSalary;

                // Reset fields
                document.querySelectorAll('#assignSalaryModal input[type="checkbox"]').forEach(checkbox => {
                    checkbox.checked = false;
                });
                document.querySelectorAll('#assignSalaryModal input[type="number"]').forEach(input => {
                    input.value = '';
                    input.disabled = true;
                });
                document.querySelectorAll('#assignSalaryModal select').forEach(select => {
                    select.value = 'fixed';
                    select.disabled = true;
                });

                // Populate assigned components
                assignedComponents.forEach(component => {
                    const checkbox = document.querySelector(
                        `input[name="components[]"][value="${component.id}"]`);
                    const amountInput = document.querySelector(
                        `input[name="amounts[${component.id}]"]`);
                    const calcTypeSelect = document.querySelector(
                        `select[name="calculation_types[${component.id}]"]`);
                    if (checkbox && amountInput && calcTypeSelect) {
                        checkbox.checked = true;
                        amountInput.value = component.amount || '';
                        amountInput.disabled = false;
                        calcTypeSelect.value = component.calculation_type || 'fixed';
                        calcTypeSelect.disabled = false;
                    }
                });

                // Enable/disable inputs based on checkbox
                document.querySelectorAll('#assignSalaryModal input[type="checkbox"]').forEach(checkbox => {
                    const componentId = checkbox.value;
                    const amountInput = document.querySelector(
                        `input[name="amounts[${componentId}]"]`);
                    const calcTypeSelect = document.querySelector(
                        `select[name="calculation_types[${componentId}]"]`);
                    checkbox.addEventListener('change', function() {
                        amountInput.disabled = !checkbox.checked;
                        calcTypeSelect.disabled = !checkbox.checked;
                        updatePreview(componentId);
                    });
                    updatePreview(componentId);
                });

                // Update percentage preview
                function updatePreview(componentId) {
                    const checkbox = document.querySelector(
                        `input[name="components[]"][value="${componentId}"]`);
                    const amountInput = document.querySelector(`input[name="amounts[${componentId}]"]`);
                    const calcTypeSelect = document.querySelector(
                        `select[name="calculation_types[${componentId}]"]`);
                    const preview = document.querySelector(`#preview_${componentId}`);
                    if (checkbox.checked && calcTypeSelect.value === 'percentage' && amountInput.value) {
                        const calculated = (parseFloat(amountInput.value) / 100) * parseFloat(basicSalary);
                        preview.textContent = `= ${calculated.toFixed(2)} (based on Basic Salary)`;
                        preview.style.display = 'block';
                    } else {
                        preview.style.display = 'none';
                    }
                }

                document.querySelectorAll(
                    '#assignSalaryModal input[type="number"], #assignSalaryModal select').forEach(
                    input => {
                        input.addEventListener('change', function() {
                            const componentId = this.dataset.componentId || this.name.match(
                                /\d+/)[0];
                            updatePreview(componentId);
                        });
                    });
            });

            // Form submission with SweetAlert2
            assignSalaryForm.addEventListener('submit', function(event) {
                event.preventDefault();
                const checkedComponents = document.querySelectorAll(
                    '#assignSalaryModal input[name="components[]"]:checked');
                for (let checkbox of checkedComponents) {
                    const componentId = checkbox.value;
                    const amountInput = document.querySelector(`input[name="amounts[${componentId}]"]`);
                    if (!amountInput.value || parseFloat(amountInput.value) < 0) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Validation Error',
                            text: `Please provide a valid amount (≥ 0) for ${checkbox.nextElementSibling.textContent.trim()}.`,
                        });
                        return;
                    }
                }

                const form = event.target;
                const formData = new FormData(form);
                fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                .getAttribute('content')
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        Swal.fire({
                            icon: data.success ? 'success' : 'error',
                            title: data.success ? 'Success' : 'Error',
                            text: data.message,
                            timer: 2000
                        });
                        if (data.success) {
                            bootstrap.Modal.getInstance(assignSalaryModal).hide();
                            setTimeout(() => location.reload(), 2000);
                        }
                    })
                    .catch(error => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An unexpected error occurred: ' + error.message,
                            timer: 2000
                        });
                        console.error('Error:', error);
                    });
            });

            // Validation error re-open logic
            @if ($errors->any() && !old('_method') && request()->routeIs('admin.hrm.employees.store'))
                var createModal = new bootstrap.Modal(document.getElementById('createEmployeeModal'));
                createModal.show();
            @endif

            @if ($errors->any() && old('_method') === 'PUT')
                var editModalInstance = new bootstrap.Modal(document.getElementById('editEmployeeModal'));
                editModalInstance.show();
            @endif

            @if ($errors->any() && request()->routeIs('admin.hrm.employees.salary.store'))
                var assignModalInstance = new bootstrap.Modal(document.getElementById('assignSalaryModal'));
                assignModalInstance.show();
                @foreach ($allComponents as $component)
                    @if (old('components') && in_array($component->id, old('components', [])))
                        document.querySelector(`input[name="components[]"][value="{{ $component->id }}"]`)
                            .checked = true;
                        document.querySelector(`input[name="amounts[{{ $component->id }}]"]`).value =
                            "{{ old('amounts.' . $component->id) }}";
                        document.querySelector(`select[name="calculation_types[{{ $component->id }}]"]`).value =
                            "{{ old('calculation_types.' . $component->id) }}";
                        document.querySelector(`input[name="amounts[{{ $component->id }}]"]`).disabled = false;
                        document.querySelector(`select[name="calculation_types[{{ $component->id }}]"]`).disabled =
                            false;
                    @endif
                @endforeach
            @endif
        });
    </script>
@endpush
