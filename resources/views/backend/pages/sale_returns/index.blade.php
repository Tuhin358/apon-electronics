@extends('layouts.main')

@section('title', 'Sale Returns')

@push('css')
    <style>
        .table td, .table th {
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <div class="card mt-4">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
            <h4 class="card-title">Sale Returns</h4>
            <a href="{{ route('backend.sale_returns.create') }}" class="btn btn-success btn-sm">Create New Return</a>
        </div>

        <div class="card-body">
            @include('backend.layouts.partials.message')

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>Reference No</th>
                            <th>Customer</th>
                            <th>Branch</th>
                            <th>Return Date</th>
                            <th>Subtotal</th>
                            <th>VAT Amount</th>
                            <th>Discount</th>
                            <th>Grand Total</th>
                            <th>Refunded</th>
                            <th>Credit</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($saleReturns as $return)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $return->reference_no }}</td>
                                <td>{{ $return->customer->name }}</td>
                                <td>{{ $return->branch->name }}</td>
                                <td>{{ $return->return_date->format('Y-m-d') }}</td>
                                <td>{{ number_format($return->subtotal, 2) }}</td>
                                <td>{{ number_format($return->vat_amount, 2) }}</td>
                                <td>{{ number_format($return->total_discount, 2) }}</td>
                                <td>{{ number_format($return->grand_total, 2) }}</td>
                                <td>{{ number_format($return->total_refunded, 2) }}</td>
                                <td>{{ number_format($return->credit_amount, 2) }}</td>
                                <td>
                                    <a href="{{ route('backend.sale_returns.edit', $return->id) }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <form action="{{ route('backend.sale_returns.destroy', $return->id) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this return?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $saleReturns->links() }}
        </div>
    </div>
@endsection

