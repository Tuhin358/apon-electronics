@extends('layouts.main')
@section('title', 'Purchase Details')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Purchase Details</h3>
            <a href="{{ route('backend.purchase.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <h4>Purchase Information</h4>
            <div class="row mb-3">
                <div class="col-md-3">
                    <strong>Reference No:</strong> {{ $purchase->reference_no }}
                </div>
                <div class="col-md-3">
                    <strong>Supplier:</strong> {{ $purchase->supplier->name }}
                </div>
                <div class="col-md-3">
                    <strong>Branch:</strong> {{ $purchase->branch->name }}
                </div>
                <div class="col-md-3">
                    <strong>Purchase Date:</strong> {{ $purchase->purchase_date }}
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-3">
                    <strong>Subtotal:</strong> {{ $purchase->subtotal }}
                </div>
                <div class="col-md-3">
                    <strong>Shipping Cost:</strong> {{ $purchase->shipping_cost }}
                </div>
                <div class="col-md-3">
                    <strong>Total Payable:</strong> {{ $purchase->total_payable }}
                </div>
                <div class="col-md-3">
                    <strong>Total Paid:</strong> {{ $purchase->total_paid }}
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-3">
                    <strong>Current Due:</strong> {{ $purchase->current_due }}
                </div>
                <div class="col-md-3">
                    <strong>Payment Method:</strong> {{ $purchase->paymentAccount->name ?? 'N/A' }}
                </div>
                <div class="col-md-6">
                    <strong>Narration:</strong> {{ $purchase->narration ?? 'N/A' }}
                </div>
            </div>

            <hr>
            <h4>Purchase Items</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Product</th>
                             <th>Category</th>
                            <th>Quantity</th>
                            <th>Unit Cost</th>
                            <th>Total Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->purchaseItems->sortBy('id') as $item)
                            <tr>
                                <td>{{ $item->product->name }}</td>
                                  <td>{{ $item->product->category?->name ?? "N/A" }}</td>
                                <td>{{ $item->quantity }} {{ $item->product->baseUom->name ?? 'Unit' }}</td>
                                <td>{{ $item->unit_cost }}</td>
                                <td>{{ $item->total_cost }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
