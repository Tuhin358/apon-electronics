@extends('layouts.main')
@section('title', 'Sales List')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Sales List</h3>
            <a href="{{ route('backend.sales.create') }}" class="btn btn-primary">Create Sale</a>
        </div>
        <div class="card-body">
            <!-- Search Bar -->
            <div class="mb-3">
                <form method="GET" action="{{ route('backend.sales.index') }}">
                    <div class="input-group">
                        <input type="text" class="form-control" id="search" name="search"
                            placeholder="Search by customer name, phone, email, or reference no..."
                            value="{{ request('search') }}">
                        <button type="submit" class="btn btn-primary">Search</button>
                    </div>
                </form>
            </div>

            <!-- Sales Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="sales_table">
                    <thead>
                        <tr>
                            <th>Reference No</th>
                            <th>Customer</th>
                            <th>Branch</th>
                            <th>Sale Date</th>
                            <th>Subtotal</th>
                            <th>Total Discount</th>
                            <th>VAT Amount</th>
                            <th>Grand Total</th>
                            <th>Previous Due</th>
                            <th>Total Payable</th>
                            <th>Total Paid</th>
                            <th>Current Due</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sales as $sale)
                            <tr>
                                <td>{{ $sale->reference_no ?? '-' }}</td>
                                <td>{{ $sale->customer ? $sale->customer->name : '-' }}</td>
                                <td>{{ $sale->branch ? $sale->branch->name : '-' }}</td>
                                <td>{{ $sale->sale_date }}</td>
                                <td>{{ number_format($sale->subtotal, 2) }}</td>
                                <td>{{ number_format($sale->total_discount, 2) }}</td>
                                <td>{{ number_format($sale->vat_amount, 2) }}</td>
                                <td>{{ number_format($sale->grand_total, 2) }}</td>
                                <td>{{ number_format($sale->previous_due, 2) }}</td>
                                <td>{{ number_format($sale->total_payable, 2) }}</td>
                                <td>{{ number_format($sale->total_paid, 2) }}</td>
                                <td>{{ number_format($sale->current_due, 2) }}</td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-secondary btn-sm dropdown-toggle" type="button"
                                            id="actionsDropdown{{ $sale->id }}" data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                            <i class="fas fa-print"></i> Action
                                        </button>
                                        <div class="dropdown-menu" aria-labelledby="actionsDropdown{{ $sale->id }}">
                                            <a class="dropdown-item" href="{{ route('backend.sales.show', $sale->id) }}">
                                                <i class="fas fa-eye me-2"></i> View Details
                                            </a>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item"
                                                href="{{ route('backend.sales.print.invoice', $sale->id) }}"
                                               >
                                                <i class="fas fa-file-invoice me-2"></i> Print Invoice
                                            </a>
                                            <a class="dropdown-item"
                                                href="{{ route('backend.sales.print.chalan', $sale->id) }}"
                                              >
                                                <i class="fas fa-truck me-2"></i> Print Chalan
                                            </a>
                                            @if (
                                                ($sale->customer && $sale->customer->email === 'walking@gmail.com') ||
                                                    \App\Models\Sale\Sale::where('customer_id', $sale->customer_id)->latest('id')->first()->id == $sale->id)
                                                <a class="dropdown-item"
                                                    href="{{ route('backend.sales.edit', $sale->id) }}">
                                                    <i class="fas fa-edit me-2"></i> Edit Sale
                                                </a>
                                                <form action="{{ route('backend.sales.destroy', $sale->id) }}"
                                                    method="POST" class="delete-sale-form" style="display: inline;">
                                                    @csrf

                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item delete-sale"
                                                        onclick="return confirm('Are you sure you want to delete this sale?')">
                                                        <i class="fas fa-trash me-2"></i> Delete Sale
                                                    </button>
                                                </form>
                                            @endif
                                            <a class="dropdown-item"
                                                href="{{ route('backend.sale_returns.create') }}?sale_id={{ $sale->id }}">
                                                <i class="fas fa-undo me-2"></i> Return Sale
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-3">
                {{ $sales->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection
