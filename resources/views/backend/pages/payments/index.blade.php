@extends('layouts.main')
@section('title', 'Payments')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Payments</h3>
            <a href="{{ route('backend.payments.create') }}" class="btn btn-primary">Create Payment</a>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <!-- Filter Form -->
            <form action="{{ route('backend.payments.index') }}" method="GET" class="mb-3">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                            value="{{ request('start_date') }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                            value="{{ request('end_date') }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="account_type" class="form-label">Account Type</label>
                        <select class="form-control" id="account_type" name="account_type">
                            <option value="">Select Account Type</option>
                            <option value="Customer"
                                {{ request('account_type') == 'App\Models\Customer' ? 'selected' : '' }}>Customer</option>
                            <option value="Supplier"
                                {{ request('account_type') == 'App\Models\Supplier\Supplier' ? 'selected' : '' }}>Supplier
                            </option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="account_id" class="form-label">Account</label>
                        <select class="form-control" id="account_id" name="account_id">
                            <option value="">Select Account</option>
                        </select>
                    </div>
                </div>
                <div class="mt-2">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="{{ route('backend.payments.index') }}" class="btn btn-secondary">Clear</a>
                </div>
            </form>

            <!-- No Results Message -->
            @if ($payments->isEmpty())
                <div class="alert alert-info">No payments found.</div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Reference No</th>
                            <th>Account</th>
                            <th>Type</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment Account</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ $payment->reference_no }}</td>
                                <td>{{ $payment->payable->name }}</td>
                                <td>{{ ucfirst($payment->payment_type) }}</td>
                                <td>{{ $payment->payment_date }}</td>
                                <td>{{ number_format($payment->amount, 2) }}</td>
                                <td>{{ $payment->paymentAccount ? $payment->paymentAccount->name : 'N/A' }}</td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-info dropdown-toggle" type="button"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item view-account-details" href="#"
                                                    data-name="{{ e($payment->payable->name) }}"
                                                    data-receivable="{{ $payment->payable_type === 'Customer' ? number_format($payment->payable->due_amount, 2) : '0.00' }}"
                                                    data-payable="{{ $payment->payable_type === 'Supplier' ? number_format($payment->payable->due_amount, 2) : '0.00' }}"
                                                    data-bs-toggle="modal" data-bs-target="#accountDetailsModal">
                                                    👁️ View Details
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.payments.edit', $payment->id) }}">✏️ Edit
                                                    Payment</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.payments.print', $payment->id) }}">🖨️ Print
                                                    Invoice</a>
                                            </li>
                                            <li>
                                                <form action="{{ route('backend.payments.destroy', $payment->id) }}"
                                                    method="POST" style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this payment?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">🗑️ Delete
                                                        Payment</button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination Links -->
            <div class="mt-3">
                {{ $payments->appends(request()->query())->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <!-- Account Details Modal -->
    <div class="modal fade" id="accountDetailsModal" tabindex="-1" aria-labelledby="accountDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="accountDetailsModalLabel">Account Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Name:</strong> <span id="modal-name"></span></p>
                    <p><strong>Total Receivable:</strong> <span id="modal-receivable"></span></p>
                    <p><strong>Total Payable:</strong> <span id="modal-payable"></span></p>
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
        document.addEventListener('DOMContentLoaded', function() {
            const viewButtons = document.querySelectorAll('.view-account-details');
            viewButtons.forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('modal-name').textContent = this.dataset.name;
                    document.getElementById('modal-receivable').textContent = this.dataset
                        .receivable;
                    document.getElementById('modal-payable').textContent = this.dataset.payable;
                });
            });

            const accountTypeSelect = document.getElementById('account_type');
            const accountIdSelect = document.getElementById('account_id');
            const customers = @json($customers);
            const suppliers = @json($suppliers);

            accountTypeSelect.addEventListener('change', function() {
                accountIdSelect.innerHTML = '<option value="">Select Account</option>';
                if (this.value === 'Customer') {
                    customers.forEach(customer => {
                        const option = document.createElement('option');
                        option.value = customer.id;
                        option.textContent = customer.name;
                        accountIdSelect.appendChild(option);
                    });
                } else if (this.value === 'Supplier') {
                    suppliers.forEach(supplier => {
                        const option = document.createElement('option');
                        option.value = supplier.id;
                        option.textContent = supplier.name;
                        accountIdSelect.appendChild(option);
                    });
                }
            });

            // Pre-select account if filter is applied
            @if (request('account_type') && request('account_id'))
                accountTypeSelect.value = "{{ request('account_type') }}";
                accountIdSelect.innerHTML = '<option value="">Select Account</option>';
                const accounts = "{{ request('account_type') }}" === 'Customer' ? customers :
                    suppliers;
                accounts.forEach(account => {
                    const option = document.createElement('option');
                    option.value = account.id;
                    option.textContent = account.name;
                    if (account.id == "{{ request('account_id') }}") {
                        option.selected = true;
                    }
                    accountIdSelect.appendChild(option);
                });
            @endif
        });
    </script>
@endpush
