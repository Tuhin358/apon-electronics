@extends('layouts.main')
@section('title', 'Customers')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Customers</h3>
            <div>
                <a href="{{ route('backend.customers.import') }}" class="btn btn-info me-2">
                    <i class="fas fa-file-import"></i> Import CSV
                </a>
                <a href="{{ route('backend.customers.create') }}" class="btn btn-primary">Add Customer</a>
            </div>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <!-- Search Form -->
            <div class="mb-3">
                <form action="{{ route('backend.customers.index') }}" method="GET" class="d-flex align-items-center">
                    <div class="input-group me-2">
                        <input type="text" name="search" class="form-control" placeholder="Search by name or phone"
                            value="{{ $search ?? '' }}">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                    @if (!empty($search))
                        <a href="{{ route('backend.customers.index') }}" class="btn btn-secondary">Clear</a>
                    @endif
                </form>
            </div>

            <!-- No Results Message -->
            @if ($customers->isEmpty())
                <div class="alert alert-info">
                    No customers found{{ !empty($search) ? ' for "' . $search . '"' : '' }}.
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Current Due</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Credit Limit</th>
                            <th>Opening Due</th>
                            <th>Type</th>
                            <th>Balance Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td>{{ $customer->name }}</td>
                                <td>{{ number_format($customer->due_amount, 2) }}</td>
                                <td>{{ $customer->email ?? 'N/A' }}</td>
                                <td>
                                    {{ $customer->phone ?? 'N/A' }}
                                    @if ($customer->phones->isNotEmpty())
                                        <br>
                                        <small>Additional: {{ $customer->phones->pluck('phone')->join(', ') }}</small>
                                    @endif
                                </td>
                                <td>{{ number_format($customer->credit_limit, 2) }}</td>
                                <td>
                                    {{ $customer->openingBalance ? number_format($customer->openingBalance->amount, 2) : '0.00' }}
                                </td>
                                <td>
                                    {{ $customer->openingBalance ? ucfirst($customer->openingBalance->type) : 'N/A' }}
                                </td>
                                <td>
                                    {{ $customer->openingBalance ? $customer->openingBalance->balance_date : 'N/A' }}
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-info dropdown-toggle" type="button"
                                            data-bs-toggle="dropdown" aria-expanded="false">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item view-customer-details" href="#"
                                                    data-id="{{ $customer->id }}" data-name="{{ e($customer->name) }}"
                                                    data-email="{{ e($customer->email) ?? 'N/A' }}"
                                                    data-phone="{{ e($customer->phone) ?? 'N/A' }}"
                                                    data-additional-phones="{{ e($customer->phones->pluck('phone')->join(', ')) }}"
                                                    data-address="{{ e($customer->address) ?? 'N/A' }}"
                                                    data-credit-limit="{{ number_format($customer->credit_limit, 2) }}"
                                                    data-opening-due="{{ $customer->openingBalance ? number_format($customer->openingBalance->amount, 2) : '0.00' }}"
                                                    data-balance-type="{{ $customer->openingBalance ? ucfirst($customer->openingBalance->type) : 'N/A' }}"
                                                    data-balance-date="{{ $customer->openingBalance ? $customer->openingBalance->balance_date : 'N/A' }}"
                                                    data-due-amount="{{ number_format($customer->due_amount, 2) }}"
                                                    data-bs-toggle="modal" data-bs-target="#customerDetailsModal">
                                                    👁️ View Details
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.customers.edit', $customer->id) }}">✏️ Edit
                                                    Customer</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.payments.create') . '?account_type=Customer&account_id=' . $customer->id }}">💰
                                                    Add Payment</a>
                                            </li>

                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.payments.index') . '?account_type=Customer&account_id=' . $customer->id }}">🧾
                                                    View Payments</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.customers.statement', $customer->id) }}">📊
                                                    View Statement</a>
                                            </li>
                                            <li>
                                                <hr class="dropdown-divider">
                                            </li>
                                            <li>
                                                <form action="{{ route('backend.customers.destroy', $customer->id) }}"
                                                    method="POST" style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this customer?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">🗑️ Delete
                                                        Customer</button>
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
                {{ $customers->appends(['search' => $search])->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>

    <!-- Customer Details Modal -->
    <div class="modal fade" id="customerDetailsModal" tabindex="-1" aria-labelledby="customerDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="customerDetailsModalLabel">Customer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Name:</strong> <span id="modal-name"></span></p>
                    <p><strong>Email:</strong> <span id="modal-email"></span></p>
                    <p><strong>Primary Phone:</strong> <span id="modal-phone"></span></p>
                    <p><strong>Additional Phones:</strong> <span id="modal-additional-phones"></span></p>
                    <p><strong>Address:</strong> <span id="modal-address"></span></p>
                    <p><strong>Credit Limit:</strong> <span id="modal-credit-limit"></span></p>
                    <p><strong>Current Due:</strong> <span id="modal-due-amount"></span></p>
                    <p><strong>Opening Due:</strong> <span id="modal-opening-due"></span></p>
                    <p><strong>Balance Type:</strong> <span id="modal-balance-type"></span></p>
                    <p><strong>Balance Date:</strong> <span id="modal-balance-date"></span></p>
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
            const viewButtons = document.querySelectorAll('.view-customer-details');

            viewButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Populate modal with data from data-* attributes
                    document.getElementById('modal-name').textContent = this.dataset.name;
                    document.getElementById('modal-email').textContent = this.dataset.email;
                    document.getElementById('modal-phone').textContent = this.dataset.phone;
                    document.getElementById('modal-additional-phones').textContent = this.dataset
                        .additionalPhones || 'None';
                    document.getElementById('modal-address').textContent = this.dataset.address;
                    document.getElementById('modal-credit-limit').textContent = this.dataset
                        .creditLimit;
                    document.getElementById('modal-due-amount').textContent = this.dataset
                        .dueAmount;
                    document.getElementById('modal-opening-due').textContent = this.dataset
                        .openingDue;
                    document.getElementById('modal-balance-type').textContent = this.dataset
                        .balanceType;
                    document.getElementById('modal-balance-date').textContent = this.dataset
                        .balanceDate;
                });
            });
        });
    </script>
@endpush
