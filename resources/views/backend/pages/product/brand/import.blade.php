@extends('layouts.main')
@section('title', 'Import Brands')
@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Import Brands</h3>
            <div>
                <a href="{{ route('admin.brand.download-sample') }}" class="btn btn-info">
                    <i class="fas fa-download"></i> Download Sample CSV
                </a>
                <a href="{{ route('admin.brand.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Brands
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
                    <li><strong>CSV Columns:</strong> name</li>
                    <li><strong>name:</strong> Brand name (required, must be unique)</li>
                    <li>Brand names will be checked for duplicates automatically</li>
                    <li>File should not exceed 10MB</li>
                </ul>
            </div>

            <form action="{{ route('admin.brand.import.store') }}" method="POST" enctype="multipart/form-data">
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
                        <i class="fas fa-upload"></i> Import Brands
                    </button>
                    <a href="{{ route('admin.brand.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-plus"></i> Add Single Brand
                    </a>
                </div>
            </form>

            <!-- Current Brands Preview -->
            <div class="mt-5">
                <h5>Current Brands ({{ $brands->count() }})</h5>
                <div class="alert alert-light">
                    @if ($brands->count() > 0)
                        <div class="row">
                            @foreach ($brands as $brand)
                                <div class="col-md-3 mb-2">
                                    <span class="badge bg-secondary">{{ $brand->name }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted mb-0">No brands found.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
