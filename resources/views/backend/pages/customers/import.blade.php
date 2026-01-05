@extends('layouts.main')
@section('title', 'Import Customers')
@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Import Customers</h3>
            <div>
                <a href="{{ route('backend.customers.download-sample') }}" class="btn btn-info">
                    <i class="fas fa-download"></i> Download Sample CSV
                </a>
                <a href="{{ route('backend.customers.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Customers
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
                    <li><strong>CSV Columns:</strong> name, email, phone, opening_due, balance_type, balance_date,
                        credit_limit</li>
                    <li><strong>name:</strong> Customer name (required)</li>
                    <li><strong>email:</strong> Email address (optional, must be unique)</li>
                    <li><strong>phone:</strong> Primary phone number (required, must be unique)</li>
                    <li><strong>opening_due:</strong> Opening due amount (numeric, default: 0)</li>
                    <li><strong>balance_type:</strong> receivable or payable (default: receivable)</li>
                    <li><strong>balance_date:</strong> Date in YYYY-MM-DD format (default: today)</li>
                    <li><strong>credit_limit:</strong> Credit limit amount (numeric, default: 1000000)</li>
                    <li>File should not exceed 10MB</li>
                </ul>
            </div>

            <form action="{{ route('backend.customers.import.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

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
                        <i class="fas fa-upload"></i> Import Customers
                    </button>
                    <a href="{{ route('backend.customers.create') }}" class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i> Add Single Customer
                    </a>
                </div>
            </form>

            <!-- Current Customers Count -->
            <div class="mt-5">
                <h5>Current Customers ({{ \App\Models\Customer::count() }})</h5>
                <div class="alert alert-light">
                    <p class="text-muted mb-0">
                        Total customers in system: {{ \App\Models\Customer::count() }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
