@extends('layouts.main')
    @section('title', 'Stock Adjustments')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Stock Adjustments</h3>
            <a href="{{ route('backend.stock-adjustments.create') }}" class="btn btn-primary">Create Adjustment</a>
        </div>
        <div class="card-body">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Reference No</th>
                            <th>Branch</th>
                            <th>Date</th>
                            <th>Narration</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adjustments as $adjustment)
                            <tr>
                                <td>{{ $adjustment->reference_no }}</td>
                                <td>{{ $adjustment->branch->name ?? 'N/A' }}</td>
                                <td>{{ $adjustment->adjustment_date }}</td>
                                <td>{{ $adjustment->narration ?? 'N/A' }}</td>
                                <td>
                                    <a href="{{ route('backend.stock-adjustments.show', $adjustment->id) }}"
                                        class="btn btn-sm btn-info">View</a>
                                    <a href="{{ route('backend.stock-adjustments.edit', $adjustment->id) }}"
                                        class="btn btn-sm btn-warning">Edit</a>
                                    <form action="{{ route('backend.stock-adjustments.destroy', $adjustment->id) }}"
                                        method="POST" style="display:inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this stock adjustment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
