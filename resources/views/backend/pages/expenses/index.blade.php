@extends('layouts.main')
@section('title', 'Manage Expenses')
@section('content')

    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Expense List</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createExpenseModal">Record
                    Expense</button>
            </div>
            
            <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
            </div>
        
            <div class="col-md-3">
                <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
            </div>
        
            <div class="col-md-3">
                <button class="btn btn-primary">Search</button>
                <a href="{{ route('backend.expenses.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        
            <div class="col-md-3 text-end">
                <h5 class="text-success mt-2">
                    Total: {{ number_format($totalExpense,2) }}
                </h5>
            </div>
        </form>


            <div class="card-body">
                <table class="table table-bordered table-striped mt-3">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Branch</th>
                            <th>Head</th>
                            <th>Amount</th>
                            <th>Payment Account</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($expenses as $expense)
                            <tr>
                                <td>{{ $expense->id }}</td>
                                <td>{{ $expense->date }}</td>
                                <td>{{ $expense->branch->name ?? 'N/A' }}</td>
                                <td>{{ $expense->expenseHead->name ?? 'N/A' }}</td>
                                <td>{{ number_format($expense->amount, 2) }}</td>
                                <td>{{ $expense->paymentAccount->name ?? 'N/A' }}</td>
                                <td>
                                    <button class="btn btn-sm btn-info edit-expense" data-id="{{ $expense->id }}"
                                        data-date="{{ $expense->date }}" data-head-id="{{ $expense->expense_head_id }}"
                                        data-branch-id="{{ $expense->branch_id ?? '' }}"
                                        data-amount="{{ $expense->amount }}"
                                        data-payment-account-id="{{ $expense->payment_account_id }}"
                                        data-note="{{ $expense->note }}">

                                        <i class="ti ti-edit"></i>
                                    </button>

                                    <button class="btn btn-sm btn-danger delete-expense" data-id="{{ $expense->id }}">

                                        <i class="ti ti-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    
                     <tfoot>
                        <tr class="table-success fw-bold">
                            <td colspan="4" class="text-end">Total</td>
                            <td>{{ number_format($totalExpense, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    
                </table>
            </div>
        </div>
    </div>

    {{-- Create Expense Modal --}}
    <div class="modal fade" id="createExpenseModal" tabindex="-1" aria-labelledby="createExpenseModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createExpenseModalLabel">Record New Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createExpenseForm" action="{{ route('backend.expenses.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">

                        <div class="mb-3">
                            <label for="create_date" class="form-label">Date</label>
                            <input type="date" name="date" id="create_date" class="form-control"
                                value="{{ date('Y-m-d') }}" required>
                        </div>

                        {{-- Branch Selection (Create) --}}
                        <div class="mb-3">
                            <label for="create_branch_id" class="form-label">Branch</label>
                            <select name="branch_id" id="create_branch_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Branch">
                                <option value="">(None/System Default)</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Expense Head Selection (Create) --}}
                        <div class="mb-3">
                            <label for="create_expense_head_id" class="form-label">Expense Head</label>
                            <select name="expense_head_id" id="create_expense_head_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Head" required>
                                <option value="" disabled selected>Select Head</option>
                                @foreach ($expenseHeads as $head)
                                    <option value="{{ $head->id }}">{{ $head->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="create_amount" class="form-label">Amount</label>
                            <input type="number" name="amount" id="create_amount" class="form-control" step="0.01"
                                min="1" required>
                        </div>

                        {{-- Payment Account Selection (Create) --}}
                        <div class="mb-3">
                            <label for="create_account_id" class="form-label">Payment Account (Credit)</label>
                            <select name="account_id" id="create_account_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Payment Account" required>
                                <option value="" disabled selected>Select Cash/Bank</option>
                                @foreach ($paymentAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}
                                        ({{ $account->account_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="create_note" class="form-label">Note</label>
                            <input type="text" name="note" id="create_note" class="form-control">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Expense Modal --}}
    <div class="modal fade" id="editExpenseModal" tabindex="-1" aria-labelledby="editExpenseModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editExpenseModalLabel">Edit Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editExpenseForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">

                        <div class="mb-3">
                            <label for="edit_date" class="form-label">Date</label>
                            <input type="date" name="date" id="edit_date" class="form-control" required>
                        </div>

                        {{-- Branch Selection (Edit) --}}
                        <div class="mb-3">
                            <label for="edit_branch_id" class="form-label">Branch</label>
                            <select name="branch_id" id="edit_branch_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Branch">
                                <option value="">(None/System Default)</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Expense Head Selection (Edit) --}}
                        <div class="mb-3">
                            <label for="edit_expense_head_id" class="form-label">Expense Head</label>
                            <select name="expense_head_id" id="edit_expense_head_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Head" required>
                                <option value="" disabled selected>Select Head</option>
                                @foreach ($expenseHeads as $head)
                                    <option value="{{ $head->id }}">{{ $head->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="edit_amount" class="form-label">Amount</label>
                            <input type="number" name="amount" id="edit_amount" class="form-control" step="0.01"
                                min="1" required>
                        </div>

                        {{-- Payment Account Selection (Edit) --}}
                        <div class="mb-3">
                            <label for="edit_account_id" class="form-label">Payment Account (Credit)</label>
                            <select name="account_id" id="edit_account_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Payment Account" required>
                                <option value="" disabled selected>Select Cash/Bank</option>
                                @foreach ($paymentAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}
                                        ({{ $account->account_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="edit_note" class="form-label">Note</label>
                            <input type="text" name="note" id="edit_note" class="form-control">
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update Expense</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection


@push('js')
    <script>
        $(document).ready(function() {
            // Initialize selectpicker on load for create modal and ensure all selectpickers exist
            // NOTE: The .selectpicker() initialization call must be run on the raw select element.
            $('.selectpicker').selectpicker();


            $('.edit-expense').on('click', function() {
                let id = $(this).data('id');
                let date = $(this).data('date');
                let headId = $(this).data('head-id');
                let branchId = $(this).data('branch-id') || '';
                let amount = $(this).data('amount');
                let paymentAccountId = $(this).data('payment-account-id');
                let note = $(this).data('note') || '';

                // Debug logs যোগ করো (ব্রাউজার console এ দেখবে)
                console.log('Debug - Values from data attributes:');
                console.log('headId:', headId, 'type:', typeof headId);
                console.log('paymentAccountId:', paymentAccountId, 'type:', typeof paymentAccountId);
                console.log('branchId:', branchId, 'type:', typeof branchId);

                // --- Simple inputs ---
                $('#edit_id').val(id);
                $('#edit_date').val(date);
                $('#edit_amount').val(amount);
                $('#edit_note').val(note);

                // --- Destroy previous selectpicker instances ---
                ['#edit_branch_id', '#edit_expense_head_id', '#edit_account_id'].forEach(function(sel) {
                    if ($(sel).hasClass('selectpicker')) {
                        $(sel).selectpicker('destroy');
                    }
                });

                // --- Re-initialize selectpicker FIRST (with proper placeholder handling) ---
                $('#edit_branch_id').selectpicker({
                    liveSearch: true,
                    noneSelectedText: 'Select Branch'
                });
                $('#edit_expense_head_id').selectpicker({
                    liveSearch: true,
                    noneSelectedText: 'Select Head'
                });
                $('#edit_account_id').selectpicker({
                    liveSearch: true,
                    noneSelectedText: 'Select Payment Account'
                });

                // --- Set values using selectpicker's own method (convert to string) ---
                let branchVal = String(branchId || '');
                let headVal = String(headId || '');
                let accountVal = String(paymentAccountId || '');

                console.log('Debug - Values being set:');
                console.log('branchVal:', branchVal);
                console.log('headVal:', headVal);
                console.log('accountVal:', accountVal);

                $('#edit_branch_id').selectpicker('val', branchVal);
                $('#edit_expense_head_id').selectpicker('val', headVal);
                $('#edit_account_id').selectpicker('val', accountVal);

                // --- Refresh to update UI ---
                $('#edit_branch_id').selectpicker('render');
                $('#edit_expense_head_id').selectpicker('render');
                $('#edit_account_id').selectpicker('render');

                // --- Set form action ---
                $('#editExpenseForm').attr('action', '{{ route('backend.expenses.update', ':id') }}'
                    .replace(':id', id));

                // --- Show modal ---
                $('#editExpenseModal').modal('show');

                // Debug: Modal show হওয়ার পর selected values check করো
                setTimeout(function() {
                    console.log('Debug - After modal show:');
                    console.log('Branch selected:', $('#edit_branch_id').selectpicker('val'));
                    console.log('Head selected:', $('#edit_expense_head_id').selectpicker('val'));
                    console.log('Account selected:', $('#edit_account_id').selectpicker('val'));
                }, 500);
            });




            // --- Common AJAX Handler (Unchanged) ---
            function sendAjaxRequest(url, method, data, successMessage) {
                $.ajax({
                    url: url,
                    method: method,
                    data: data,
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        Swal.fire('Success', response.message || successMessage, 'success').then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        let errorMsg = xhr.responseJSON.message || xhr.responseJSON.error ||
                            'Something went wrong!';
                        if (xhr.status === 422) {
                            errorMsg = 'Validation Error: ' + Object.values(xhr.responseJSON.errors)
                                .flat().join(', ');
                        }
                        Swal.fire('Error', errorMsg, 'error');
                    }
                });
            }

            // --- Create/Update/Delete handlers (Unchanged) ---
            $('#createExpenseForm').on('submit', function(e) {
                e.preventDefault();
                sendAjaxRequest(
                    $(this).attr('action'),
                    'POST',
                    $(this).serialize(),
                    'Expense recorded successfully!'
                );
            });

            $('#editExpenseForm').on('submit', function(e) {
                e.preventDefault();
                let formData = $(this).serialize();
                // Send as POST with _method('PUT') to simulate PUT/PATCH for Laravel forms
                sendAjaxRequest(
                    $(this).attr('action'),
                    'POST',
                    formData,
                    'Expense updated successfully!'
                );
            });

            $('.delete-expense').on('click', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This expense will be permanently deleted and entries reversed!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        sendAjaxRequest(
                            '{{ route('backend.expenses.destroy', ':id') }}'.replace(':id',
                                id),
                            'DELETE', {},
                            'Expense deleted successfully!'
                        );
                    }
                });
            });
        });
    </script>
@endpush
