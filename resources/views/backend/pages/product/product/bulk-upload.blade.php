@extends('layouts.main')
@section('title', 'Bulk Upload Products')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header">
                <h3>Bulk Upload Products</h3>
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

                <div class="alert alert-info">
                    <p>Download the CSV template to ensure the correct format for bulk upload.</p>
                    <a href="{{ route('admin.product.download-template') }}" class="btn btn-primary">Download Template</a>
                </div>

                <form action="{{ route('admin.product.bulk-upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="file" class="form-label">Upload CSV File</label>
                        <input type="file" name="file" id="file" class="form-control" accept=".csv,.txt" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Upload</button>
                    <a href="{{ route('admin.product.index') }}" class="btn btn-secondary">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection
