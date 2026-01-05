@extends('layouts.main')

@section('title', 'Owner Management')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Owner List</h4>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEditOwnerModal"
                    id="addNewOwnerBtn">
                    + Add New Owner
                </button>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table id="owners_table" class="table table-bordered table-striped table-striped">
                        <thead class="table-primary">
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Share (%)</th>
                                <th>Capital</th>
                                <th width="25%">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($owners as $owner)
                                <tr data-id="{{ $owner->id }}" data-owner="{{ json_encode($owner) }}">
                                    <td>{{ $owner->name }}</td>
                                    <td>{{ $owner->email ?? 'N/A' }}</td>
                                    <td>{{ $owner->phone ?? 'N/A' }}</td>
                                    <td>{{ number_format($owner->share_percentage, 2) }}%</td>
                                    <td>
                                        <span class="text-bold text-success">
                                            {{-- Assuming capitalBalance() method exists on Owner model --}}
                                            {{ number_format($owner->capitalBalance(), 2) }} BDT
                                        </span>
                                    </td>


                                    <td>
                                        <button class="btn btn-sm btn-info edit-owner" data-id="{{ $owner->id }}"
                                            title="Edit">
                                            <i class="ti ti-edit"></i>
                                        </button>

                                        <button class="btn btn-sm btn-danger delete-owner" data-id="{{ $owner->id }}"
                                            title="Delete">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info transact-owner" data-id="{{ $owner->id }}"
                                            data-name="{{ $owner->name }}" title="Capital Transaction">
                                            Add transaction
                                        </button>
                                        <button class="btn btn-sm btn-info view-transactions" data-id="{{ $owner->id }}"
                                            data-name="{{ $owner->name }}" title="View Transactions">
                                            View Transactions
                                        </button>
                                        <a href="{{ route('backend.owners.show_statement', $owner->id) }}"
                                            class="btn btn-sm btn-dark" title="View Statement">
                                            <i class="ti ti-file-text"></i>
                                        </a>

                                    </td>


                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Add/Edit Owner Modal --}}
    <div class="modal fade" id="addEditOwnerModal" tabindex="-1" role="dialog" aria-labelledby="addEditOwnerModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add New Owner</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="ownerForm" method="POST">
                    @csrf
                    <input type="hidden" name="_method" id="methodField" value="POST">
                    <input type="hidden" name="owner_id" id="ownerId">

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name *</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="text" name="phone" id="phone" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="share_percentage" class="form-label">Share (%) *</label>
                            <input type="number" name="share_percentage" id="share_percentage" class="form-control"
                                min="0" max="100" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea name="address" id="address" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveOwnerBtn">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Capital Transaction Modal --}}
    <div class="modal fade" id="capitalTransactionModal" tabindex="-1" role="dialog"
        aria-labelledby="capitalTransactionModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Capital Transaction: <span id="transactOwnerName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="transactionForm">
                    @csrf
                    <input type="hidden" name="owner_id" id="transactOwnerId">

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="type" class="form-label">Transaction Type *</label>
                            <select name="type" id="type" class="form-control" required>
                                <option value="deposit">Deposit</option>
                                <option value="withdrawal">Withdrawal</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="amount" class="form-label">Amount *</label>
                            <input type="number" name="amount" id="amount" class="form-control" min="1"
                                required>
                        </div>
                        <div class="mb-3">
                            <label for="date" class="form-label">Date *</label>
                            <input type="date" name="date" id="date" class="form-control"
                                value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="cash_bank_id" class="form-label">Medium (Cash/Bank) *</label>
                            <select name="cash_bank_id" id="cash_bank_id" class="form-control" required>
                                <option value="">Select Medium</option>
                                @foreach ($cashBankAccounts as $account)
                                    <option value="{{ $account->id }}">{{ $account->name }}
                                        ({{ $account->account_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="narration" class="form-label">Narration</label>
                            <textarea name="narration" id="narration" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Save Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Owner's Transaction List Modal --}}
    <div class="modal fade" id="ownerTransactionsModal" tabindex="-1" role="dialog"
        aria-labelledby="ownerTransactionsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Transaction List: <span id="transactionsOwnerName"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table id="transactions_table" class="table table-bordered table-striped table-striped">
                            <thead class="table-primary">
                                <tr>
                                    <th>Date</th>
                                    <th>Reference</th>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Narration</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="transactionsTableBody">
                                {{-- Transactions will be loaded here via AJAX --}}
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // 1. Modal Reset for Add New
            $('#addNewOwnerBtn').on('click', function() {
                $('#modalTitle').text('Add New Owner'); // Changed text
                $('#ownerForm').trigger("reset").attr('action', '{{ route('backend.owners.store') }}');
                $('#methodField').val('POST');
                $('#ownerId').val('');
                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').remove();
            });

            // 2. Edit Button Click
            $('#owners_table').on('click', '.edit-owner', function() {
                const ownerData = $(this).closest('tr').data('owner');

                $('#modalTitle').text('Edit Owner'); // Changed text
                $('#ownerForm').attr('action', '{{ url('admin/owners') }}/' + ownerData.id);
                $('#methodField').val('PUT');
                $('#ownerId').val(ownerData.id);

                $('#name').val(ownerData.name);
                $('#email').val(ownerData.email);
                $('#phone').val(ownerData.phone);
                $('#share_percentage').val(ownerData.share_percentage);
                $('#address').val(ownerData.address);

                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').remove();

                $('#addEditOwnerModal').modal('show');
            });

            // 3. Save/Update Owner (Form Submission)
            $('#ownerForm').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const url = form.attr('action');
                const method = $('#methodField').val();

                $('.is-invalid').removeClass('is-invalid');
                $('.invalid-feedback').remove();

                $.ajax({
                    url: url,
                    method: method,
                    data: form.serialize(),
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            $('#addEditOwnerModal').modal('hide');
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON.errors;
                        if (errors) {
                            $.each(errors, function(key, value) {
                                $('#' + key).addClass('is-invalid').after(
                                    '<div class="invalid-feedback">' + value[0] +
                                    '</div>');
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error!',
                                text: 'Please check the form for errors.',
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON.error || 'An error occurred.',
                            });
                        }
                    }
                });
            });

            // 4. Delete Owner
            $('#owners_table').on('click', '.delete-owner', function() {
                const ownerId = $(this).data('id');
                const deleteUrl = '{{ url('admin/owners') }}/' + ownerId;

                Swal.fire({
                    title: 'Are you sure?', // Changed text
                    text: 'Do you want to delete this owner? (Cannot delete if related transactions exist)', // Changed text
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!', // Changed text
                    cancelButtonText: 'No, cancel' // Changed text
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: deleteUrl,
                            method: 'DELETE',
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message,
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then(() => {
                                    window.location.reload();
                                });
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: xhr.responseJSON.error ||
                                        'Failed to delete owner.', // Changed text
                                });
                            }
                        });
                    }
                });
            });

            // ===================================
            // Capital Transaction Logic
            // ===================================

            // 1. Transaction Button Click
            $('#owners_table').on('click', '.transact-owner', function() {
                const ownerId = $(this).data('id');
                const ownerName = $(this).data('name');

                $('#transactOwnerId').val(ownerId);
                $('#transactOwnerName').text(ownerName);
                $('#transactionForm').trigger('reset');
                $('#date').val('{{ date('Y-m-d') }}');
                $('#transactionForm .is-invalid').removeClass('is-invalid');
                $('#transactionForm .invalid-feedback').remove();

                $('#capitalTransactionModal').modal('show');
            });

            // 2. Transaction Form Submission
            $('#transactionForm').on('submit', function(e) {
                e.preventDefault();

                const form = $(this);
                const url = '{{ route('backend.owners.transact') }}';

                $('#transactionForm .is-invalid').removeClass('is-invalid');
                $('#transactionForm .invalid-feedback').remove();

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            $('#capitalTransactionModal').modal('hide');
                            window.location.reload();
                        });
                    },
                    error: function(xhr) {
                        let errors = xhr.responseJSON.errors;
                        if (errors) {
                            $.each(errors, function(key, value) {
                                $('#' + key).addClass('is-invalid').after(
                                    '<div class="invalid-feedback">' + value[0] +
                                    '</div>');
                            });
                            Swal.fire({
                                icon: 'error',
                                title: 'Validation Error!',
                                text: 'Please check the transaction form for errors.', // Changed text
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: xhr.responseJSON.error ||
                                    'An unexpected error occurred.', // Changed text
                            });
                        }
                    }
                });
            });

            // ===================================
            // Owner's Transaction List Logic
            // ===================================
            $('#owners_table').on('click', '.view-transactions', function() {
                const ownerId = $(this).data('id');
                const ownerName = $(this).data('name');
                const url = '{{ url('admin/owners') }}/' + ownerId + '/transactions';

                $('#transactionsOwnerName').text(ownerName);
                $('#transactionsTableBody').empty();

                $.ajax({
                    url: url,
                    method: 'GET',
                    success: function(transactions) {
                        if (transactions.length > 0) {
                            $.each(transactions, function(index, transaction) {
                                let row = `
                                    <tr data-transaction-id="${transaction.id}">
                                        <td>${transaction.transaction_date}</td>
                                        <td>${transaction.reference_no}</td>
                                        <td>${transaction.transaction_type}</td>
                                        <td>${parseFloat(transaction.net_amount).toFixed(2)}</td>
                                        <td>${transaction.narration || 'N/A'}</td>
                                        <td>
                                            <button class="btn btn-sm btn-danger delete-owner-transaction"
                                                data-id="${transaction.id}" title="Delete Transaction">
                                                <i class="fa fa-trash"></i> Delete
                                            </button>
                                        </td>
                                    </tr>
                                `;
                                $('#transactionsTableBody').append(row);
                            });
                        } else {
                            $('#transactionsTableBody').append(
                                '<tr><td colspan="6" class="text-center">No transactions found.</td></tr>' // Changed text
                            );
                        }
                        $('#ownerTransactionsModal').modal('show');
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: xhr.responseJSON.error ||
                                'Failed to load transaction list.', // Changed text
                        });
                    }
                });
            });

            // Delete an individual transaction from the transactions modal
            $('#transactionsTableBody').on('click', '.delete-owner-transaction', function() {
                const transactionId = $(this).data('id');
                const deleteUrl = '{{ url('admin/owners/transactions') }}/' + transactionId;

                Swal.fire({
                    title: 'Are you sure?', // Changed text
                    text: 'Do you want to delete this transaction?', // Changed text
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!', // Changed text
                    cancelButtonText: 'No, cancel' // Changed text
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: deleteUrl,
                            method: 'DELETE',
                            success: function(response) {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Success!',
                                    text: response.message,
                                    showConfirmButton: false,
                                    timer: 1500
                                }).then(() => {
                                    // Remove the row from the table
                                    $(`tr[data-transaction-id="${transactionId}"]`)
                                        .remove();
                                    // Optionally, reload the main page to update capital balance
                                    window.location.reload();
                                });
                            },
                            error: function(xhr) {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: xhr.responseJSON.error ||
                                        'Failed to delete transaction.', // Changed text
                                });
                            }
                        });
                    }
                });
            });

            // (The Statement logic for AJAX and modal is removed from here
            // as it's now a full page view)
        });
    </script>
@endpush
