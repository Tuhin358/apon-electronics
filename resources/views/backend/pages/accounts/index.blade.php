@extends('layouts.main')

@section('title', 'Accounts')

@section('content')
    <div class="py-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Accounts</h4>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAccountModal">Add
                    Account</button>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="GET" action="{{ route('backend.accounts.index') }}">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <select name="branch_id" class="form-control selectpicker" data-live-search="true">
                                <option value="">Select Branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}"
                                        {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="type" class="form-control selectpicker">
                                <option value="">Select Type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}" {{ request('type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="usage_type" class="form-control selectpicker">
                                <option value="">Select Usage Type</option>
                                @foreach ($usage_types as $usage_type)
                                    <option value="{{ $usage_type }}"
                                        {{ request('usage_type') == $usage_type ? 'selected' : '' }}>
                                        {{ ucfirst($usage_type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="text" name="search" class="form-control"
                                placeholder="Search by name, code, or number" value="{{ request('search') }}">
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        {{-- Reset button --}}
                        <a href="{{ route('backend.accounts.index') }}" class="btn btn-outline-danger">
                            <i class="ti ti-refresh"></i> Reset
                        </a>

                        {{-- Filter button (submit form) --}}
                        <a href="#" onclick="this.closest('form').submit();" class="btn btn-outline-primary">
                            <i class="ti ti-filter"></i> Filter
                        </a>
                    </div>
                </form>

                <!-- Accounts Table -->
                <table class="table table-bordered table-striped mt-3">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Branch</th>
                            <th>Code</th>
                            <th>Number</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Usage Type</th>
                            <th>Balance</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td>{{ $account->id }}</td>
                                <td>{{ $account->branch->name ?? 'N/A' }}</td>
                                <td>{{ $account->account_code }}</td>
                                <td>{{ $account->account_number ?? 'N/A' }}</td>
                                <td>{{ $account->name }}</td>
                                <td>{{ ucfirst($account->type) }}</td>
                                <td>{{ ucfirst($account->usage_type) }}</td>
                                <td>{{ number_format($account->balance(), 2) }}</td>
                                <td>

                                    <a href="{{ route('backend.accounts.statement', $account->id) }}"
                                        class="btn btn-sm btn-info">Statement</a>
                                    @if (!$account->is_fixed)
                                        <button class="btn btn-sm btn-info edit-account" data-id="{{ $account->id }}">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger delete-account" data-id="{{ $account->id }}">
                                            <i class="ti ti-trash"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $accounts->links() }}
            </div>
        </div>

    </div>
    <!-- Create Account Modal -->
    <div class="modal fade" id="createAccountModal" tabindex="-1" aria-labelledby="createAccountModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createAccountModalLabel">Create Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="createAccountForm" action="{{ route('backend.accounts.store') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="branch_id" class="form-label">Branch</label>
                            <select name="branch_id" id="branch_id" class="form-control selectpicker" required>
                                <option value="">Select Branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="account_code" class="form-label">Account Code</label>
                            <input type="text" name="account_code" id="account_code" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="account_number" class="form-label">Account Number</label>
                            <input type="text" name="account_number" id="account_number" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" name="name" id="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="type" class="form-label">Type</label>
                            <select name="type" id="type" class="form-control selectpicker" required>
                                <option value="">Select Type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="usage_type" class="form-label">Usage Type</label>
                            <select name="usage_type" id="usage_type" class="form-control selectpicker" required>
                                <option value="">Select Usage Type</option>
                                @foreach ($usage_types as $usage_type)
                                    <option value="{{ $usage_type }}">{{ ucfirst($usage_type) }}</option>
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

    <!-- Edit Account Modal -->
    <div class="modal fade" id="editAccountModal" tabindex="-1" aria-labelledby="editAccountModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editAccountModalLabel">Edit Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editAccountForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_branch_id" class="form-label">Branch</label>
                            <select name="branch_id" id="edit_branch_id" class="form-control selectpicker" required>
                                <option value="">Select Branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_account_code" class="form-label">Account Code</label>
                            <input type="text" name="account_code" id="edit_account_code" class="form-control"
                                required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_account_number" class="form-label">Account Number</label>
                            <input type="text" name="account_number" id="edit_account_number" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_type" class="form-label">Type</label>
                            <select name="type" id="edit_type" class="form-control selectpicker" required>
                                <option value="">Select Type</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_usage_type" class="form-label">Usage Type</label>
                            <select name="usage_type" id="edit_usage_type" class="form-control selectpicker" required>
                                <option value="">Select Usage Type</option>
                                @foreach ($usage_types as $usage_type)
                                    <option value="{{ $usage_type }}">{{ ucfirst($usage_type) }}</option>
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


@endsection

@push('js')
    <script>
        $(document).ready(function() {
            // Initialize selectpicker for all selects on page load
            $('.selectpicker').selectpicker();

            // Create Account
            $('#createAccountForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: $(this).serialize(),
                    success: function(response) {
                        Swal.fire('Success', response.message, 'success').then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON.error || 'Something went wrong!',
                            'error');
                    }
                });
            });

            // Edit Account
            $('.edit-account').on('click', function() {
                let id = $(this).data('id');
                $.ajax({
                    url: '{{ route('backend.accounts.edit', ':id') }}'.replace(':id', id),
                    method: 'GET',
                    success: function(response) {
                        // Set hidden ID
                        $('#edit_id').val(response.account.id);

                        // Handle selectpicker for branch_id
                        $('#edit_branch_id').selectpicker(
                            'destroy'
                        ); // Destroy the existing selectpicker instance to prevent conflicts
                        $('#edit_branch_id').val(response.account
                            .branch_id
                        ); // Set the correct value for the native <select> element
                        $('#edit_branch_id')
                            .selectpicker(); // Re-initialize selectpicker with the correct value selected

                        // Handle text inputs
                        $('#edit_account_code').val(response.account.account_code);
                        $('#edit_account_number').val(response.account.account_number);
                        $('#edit_name').val(response.account.name);

                        // Handle selectpicker for type
                        $('#edit_type').selectpicker(
                            'destroy'
                        ); // Destroy the existing selectpicker instance to prevent conflicts
                        $('#edit_type').val(response.account
                            .type); // Set the correct value for the native <select> element
                        $('#edit_type')
                            .selectpicker(); // Re-initialize selectpicker with the correct value selected

                        // Handle selectpicker for usage_type
                        $('#edit_usage_type').selectpicker(
                            'destroy'
                        ); // Destroy the existing selectpicker instance to prevent conflicts
                        $('#edit_usage_type').val(response.account
                            .usage_type
                        ); // Set the correct value for the native <select> element
                        $('#edit_usage_type')
                            .selectpicker(); // Re-initialize selectpicker with the correct value selected

                        // Set form action
                        $('#editAccountForm').attr('action',
                            '{{ route('backend.accounts.update', ':id') }}'.replace(':id',
                                id));
                        $('#editAccountModal').modal('show');
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON.error || 'Something went wrong!',
                            'error');
                    }
                });
            });

            // Update Account
            $('#editAccountForm').on('submit', function(e) {
                e.preventDefault();
                $.ajax({
                    url: $(this).attr('action'),
                    method: 'PUT',
                    data: $(this).serialize(),
                    success: function(response) {
                        Swal.fire('Success', response.message, 'success').then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON.error || 'Something went wrong!',
                            'error');
                    }
                });
            });

            // Delete Account
            $('.delete-account').on('click', function() {
                let id = $(this).data('id');
                Swal.fire({
                    title: 'Are you sure?',
                    text: 'This action cannot be undone!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: '{{ route('backend.accounts.destroy', ':id') }}'.replace(
                                ':id', id),
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(response) {
                                Swal.fire('Success', response.message, 'success').then(
                                    () => {
                                        location.reload();
                                    });
                            },
                            error: function(xhr) {
                                Swal.fire('Error', xhr.responseJSON.error ||
                                    'Something went wrong!', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
