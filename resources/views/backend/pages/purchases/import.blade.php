@extends('layouts.main')
@section('title', 'Import Purchases')
@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Import Purchases</h3>
            <div>
                <a href="{{ route('backend.purchase.download-sample') }}" class="btn btn-info">
                    <i class="fas fa-download"></i> Download Sample CSV
                </a>
                <a href="{{ route('backend.purchase.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('errorRows'))
                <div class="alert alert-warning">
                    <h5>Import completed with errors:</h5>
                    <ul>
                        @foreach (session('errorRows') as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="alert alert-info">
                <h5><i class="fas fa-info-circle"></i> Import Instructions:</h5>
                <ul class="mb-0">
                    <li>Download the sample CSV file to see the required format</li>
                    <li><strong>CSV Columns:</strong> product_code, quantity, unit_cost, narration</li>
                    <li>Product codes must exist in the system</li>
                    <li>Quantity and unit cost should be numeric values</li>
                    <li>File should not exceed 10MB</li>
                </ul>
            </div>

            <form action="{{ route('backend.purchase.import.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <!-- Purchase Details -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control" id="branch_id" name="branch_id" required>
                            <option value="">Select Branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="supplier_id" class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="supplier_id" name="supplier_id"
                            data-live-search="true" required>
                            <option value="">Select Supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="purchase_date" class="form-label">Purchase Date <span
                                class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="purchase_date" name="purchase_date"
                            value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="reference_no" class="form-label">Reference No</label>
                        <input type="text" class="form-control" id="reference_no" name="reference_no"
                            value="{{ old('reference_no') }}" placeholder="Auto-generated if empty">
                    </div>
                </div>

                <!-- Financial Details -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <label for="shipping_cost" class="form-label">Shipping Cost</label>
                        <input type="number" class="form-control" id="shipping_cost" name="shipping_cost" step="0.01"
                            min="0" value="{{ old('shipping_cost', 0) }}">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="total_paid" class="form-label">Total Paid</label>
                        <input type="number" class="form-control" id="total_paid" name="total_paid" step="0.01"
                            min="0" value="{{ old('total_paid', 0) }}">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Method</label>
                        <select class="form-control" id="payment_account_id" name="payment_account_id">
                            <option value="">Select Payment Method</option>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control" id="narration" name="narration" rows="1">{{ old('narration') }}</textarea>
                    </div>
                </div>

                <!-- CSV File Upload -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="csv_file" class="form-label">CSV File <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="csv_file" name="csv_file" accept=".csv,.txt"
                                required>
                            <div class="form-text">Supported formats: CSV, TXT (Max: 10MB)</div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i> Import Purchases
                    </button>
                    <a href="{{ route('backend.purchase.create') }}" class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i> Create Single Purchase
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection



@push('js')
    <script>
        $(document).ready(function() {
            $('.selectpicker').selectpicker({
                liveSearch: true,
                liveSearchPlaceholder: 'Search supplier...',
                width: '100%'
            });
        });
    </script>
@endpush
