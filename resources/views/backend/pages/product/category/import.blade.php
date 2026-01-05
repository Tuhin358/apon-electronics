@extends('layouts.main')
@section('title', 'Import Categories')
@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Import Categories</h3>
            <div>
                <a href="{{ route('admin.category.download-sample') }}" class="btn btn-info">
                    <i class="fas fa-download"></i> Download Sample CSV
                </a>
                <a href="{{ route('admin.category.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Categories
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
                    <li><strong>CSV Columns:</strong> name, parent_name, order</li>
                    <li><strong>name:</strong> Category name (required, must be unique)</li>
                    <li><strong>parent_name:</strong> Parent category name (leave empty for root categories)</li>
                    <li><strong>order:</strong> Display order (numeric, optional)</li>
                    <li>Parent categories must be created before their children</li>
                    <li>File should not exceed 10MB</li>
                </ul>
            </div>

            <form action="{{ route('admin.category.import.store') }}" method="POST" enctype="multipart/form-data">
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
                        <i class="fas fa-upload"></i> Import Categories
                    </button>
                    <a href="{{ route('admin.category.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-list"></i> Manage Categories
                    </a>
                </div>
            </form>

            <!-- Current Categories Preview -->
            <div class="mt-5">
                <h5>Current Categories Structure</h5>
                <div class="alert alert-light">
                    <small>
                        @foreach ($categories->whereNull('is_parent') as $category)
                            <div class="mb-2">
                                <strong>{{ $category->name }}</strong>
                                @if ($category->subcategories->count() > 0)
                                    <ul class="mb-0">
                                        @foreach ($category->subcategories as $subcategory)
                                            <li>{{ $subcategory->name }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </small>
                </div>
            </div>
        </div>
    </div>
@endsection
