@extends('layouts.main')
@section('title', 'Expense Heads')
@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Expense Heads</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createExpenseHeadModal">Add Expense
                    Head</button>
            </div>

            <div class="card-body">

                <ul class="nav nav-tabs" id="expenseHeadTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="active-tab" data-bs-toggle="tab" data-bs-target="#active"
                            type="button" role="tab" aria-controls="active" aria-selected="true">Active</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="trashed-tab" data-bs-toggle="tab" data-bs-target="#trashed"
                            type="button" role="tab" aria-controls="trashed" aria-selected="false">Trashed</button>
                    </li>
                </ul>

                <div class="tab-content" id="expenseHeadTabContent">
                    <div class="tab-pane fade show active" id="active" role="tabpanel" aria-labelledby="active-tab">
                        <table class="table table-bordered table-striped mt-3">
                            <thead class="table-primary">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Branch</th>
                                    <th>Expense Account</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($activeExpenseHeads as $expenseHead)
                                    <tr>
                                        <td>{{ $expenseHead->id }}</td>
                                        <td>{{ $expenseHead->name }}</td>
                                        <td>{{ $expenseHead->branch->name ?? 'N/A' }}</td>
                                        <td>{{ $expenseHead->account->name ?? 'Unlinked' }}</td>
                                        <td>
                                            <button class="btn btn-sm btn-info edit-expense-head"
                                                data-id="{{ $expenseHead->id }}" data-name="{{ $expenseHead->name }}"
                                                data-branch-id="{{ $expenseHead->branch_id ?? '' }}"
                                                data-account-id="{{ $expenseHead->account_id ?? '' }}">

                                                <i class="ti ti-edit"></i>
                                            </button>

                                            <button class="btn btn-sm btn-danger delete-expense-head"
                                                data-id="{{ $expenseHead->id }}">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="tab-pane fade" id="trashed" role="tabpanel" aria-labelledby="trashed-tab">
                        <table class="table table-bordered table-striped mt-3">
                            <thead class="table-primary">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Branch</th>
                                    <th>Deleted At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($trashedExpenseHeads as $expenseHead)
                                    <tr>
                                        <td>{{ $expenseHead->id }}</td>
                                        <td>{{ $expenseHead->name }}</td>
                                        <td>{{ $expenseHead->branch->name ?? 'N/A' }}</td>
                                        <td>{{ $expenseHead->deleted_at->format('Y-m-d H:i') }}</td>
                                        <td>
                                            <button class="btn btn-sm btn-success restore-expense-head"
                                                data-id="{{ $expenseHead->id }}">Restore</button>
                                            <button class="btn btn-sm btn-danger force-delete-expense-head"
                                                data-id="{{ $expenseHead->id }}">Permanently Delete</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="createExpenseHeadModal" tabindex="-1" aria-labelledby="createExpenseHeadModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createExpenseHeadModalLabel">Create Expense Head</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createExpenseHeadForm" action="{{ route('backend.expense-heads.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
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
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>

                        {{-- Expense Account Selection --}}
                        <div class="mb-3">
                            <label for="create_account_id" class="form-label">Link to Expense Account</label>
                            <select name="account_id" id="create_account_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Expense Account" required>
                                <option value="" disabled selected>Select an Expense Account</option>
                                @foreach ($expenseAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}
                                        ({{ $account->account_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editExpenseHeadModal" tabindex="-1" aria-labelledby="editExpenseHeadModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editExpenseHeadModalLabel">Edit Expense Head</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editExpenseHeadForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">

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
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>

                        {{-- Expense Account Selection --}}
                        <div class="mb-3">
                            <label for="edit_account_id" class="form-label">Link to Expense Account</label>
                            <select name="account_id" id="edit_account_id" class="form-control selectpicker"
                                data-live-search="true" title="Select Expense Account" required>
                                <option value="" disabled selected>Select an Expense Account</option>
                                @foreach ($expenseAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}
                                        ({{ $account->account_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('js')
        <script>
            $(document).ready(function() {
                // Initialize selectpicker on load
                $('.selectpicker').selectpicker();

                // --- Common AJAX Handler ---
                function sendAjaxRequest(url, method, data, successMessage) {
                    $.ajax({
                        url: url,
                        method: method,
                        data: method === 'DELETE' ? data : new URLSearchParams(data)
                            .toString(), // Serialize data for PUT/POST, use object for DELETE
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            Swal.fire('Success', response.message || successMessage, 'success').then(() => {
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON.message || xhr.responseJSON.error ||
                                'Something went wrong!', 'error');
                        }
                    });
                }

                // --- Create Expense Head ---
                $('#createExpenseHeadForm').on('submit', function(e) {
                    e.preventDefault();
                    sendAjaxRequest(
                        $(this).attr('action'),
                        'POST',
                        $(this).serialize(),
                        'Expense Head created successfully!'
                    );
                });
                $('.edit-expense-head').on('click', function() {
                    let id = $(this).data('id');
                    let name = $(this).data('name');
                    let branchId = $(this).data('branch-id') || '';
                    let accountId = $(this).data('account-id') || '';

                    // Debug logs to verify data attributes
                    console.log('Debug - Values from data attributes:');
                    console.log('id:', id, 'type:', typeof id);
                    console.log('name:', name, 'type:', typeof name);
                    console.log('branchId:', branchId, 'type:', typeof branchId);
                    console.log('accountId:', accountId, 'type:', typeof accountId);

                    // --- Set simple input values ---
                    $('#edit_id').val(id);
                    $('#edit_name').val(name);

                    // --- Destroy existing selectpicker instances ---
                    $('#edit_branch_id').selectpicker('destroy');
                    $('#edit_account_id').selectpicker('destroy');

                    // --- Re-initialize selectpicker ---
                    $('#edit_branch_id').selectpicker({
                        liveSearch: true,
                        noneSelectedText: 'Select Branch'
                    });
                    $('#edit_account_id').selectpicker({
                        liveSearch: true,
                        noneSelectedText: 'Select Expense Account'
                    });

                    // --- Set values using selectpicker's own method (convert to string) ---
                    let branchVal = String(branchId || '');
                    let accountVal = String(accountId || '');

                    console.log('Debug - Values being set:');
                    console.log('branchVal:', branchVal);
                    console.log('accountVal:', accountVal);

                    $('#edit_branch_id').selectpicker('val', branchVal);
                    $('#edit_account_id').selectpicker('val', accountVal);

                    // --- Refresh to update UI ---
                    $('#edit_branch_id').selectpicker('render');
                    $('#edit_account_id').selectpicker('render');

                    // --- Set form action ---
                    $('#editExpenseHeadForm').attr('action',
                        '{{ route('backend.expense-heads.update', ':id') }}'.replace(':id', id));

                    // --- Show modal ---
                    $('#editExpenseHeadModal').modal('show');

                    // Debug: Check selected values after modal is shown
                    setTimeout(function() {
                        console.log('Debug - After modal show:');
                        console.log('Branch selected:', $('#edit_branch_id').selectpicker('val'));
                        console.log('Account selected:', $('#edit_account_id').selectpicker('val'));
                    }, 500);
                });

                // --- Update Expense Head ---
                $('#editExpenseHeadForm').on('submit', function(e) {
                    e.preventDefault();
                    sendAjaxRequest(
                        $(this).attr('action'),
                        'PUT',
                        $(this).serialize(),
                        'Expense Head updated successfully!'
                    );
                });

                // --- Move to Trash ---
                $('.delete-expense-head').on('click', function() {
                    let id = $(this).data('id');
                    Swal.fire({
                        title: 'Are you sure?',
                        text: "This will move the item to trash!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, move it!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            sendAjaxRequest(
                                '{{ route('backend.expense-heads.destroy', ':id') }}'.replace(
                                    ':id', id),
                                'DELETE', {},
                                'Expense Head moved to trash!'
                            );
                        }
                    });
                });

                // --- Restore ---
                $('.restore-expense-head').on('click', function() {
                    let id = $(this).data('id');
                    sendAjaxRequest(
                        '{{ route('backend.expense-heads.restore', ':id') }}'.replace(':id', id),
                        'POST', {
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        'Expense Head restored successfully!'
                    );
                });

                // --- Permanently Delete ---
                $('.force-delete-expense-head').on('click', function() {
                    let id = $(this).data('id');
                    Swal.fire({
                        title: 'Are you absolutely sure?',
                        text: "You won't be able to revert this!",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete it permanently!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            sendAjaxRequest(
                                '{{ route('backend.expense-heads.force-delete', ':id') }}'.replace(
                                    ':id', id),
                                'DELETE', {
                                    force: true
                                },
                                'Expense Head permanently deleted!'
                            );
                        }
                    });
                });
            });
        </script>
    @endpush
@endsection
