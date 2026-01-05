{{-- resources/views/backend/damage/index.blade.php --}}
@extends('layouts.main')
@section('title', 'Damage Records')

@section('content')
    <div class="card mt-4">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Product Damage Records</h3>
            <a href="{{ route('backend.damage.create') }}" class="btn btn-primary">Record New Damage</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Ref No.</th>
                            <th>Date</th>
                            <th>Branch</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Unit Cost</th>
                            <th>Total Cost (Loss)</th>
                            <th>Narration</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($damages as $damage)
                            <tr>
                                <td>{{ $damage->reference_no }}</td>
                                <td>{{ $damage->damage_date }}</td>
                                <td>{{ $damage->branch->name ?? 'N/A' }}</td>
                                <td>{{ $damage->product->name ?? 'N/A' }}</td>
                                <td>{{ number_format($damage->quantity, 2) }}</td>
                                <td>{{ number_format($damage->unit_cost, 2) }}</td>
                                <td>{{ number_format($damage->total_cost, 2) }}</td>
                                <td>{{ $damage->narration }}</td>
                                <td>
                                    <a href="{{ route('backend.damage.edit', $damage->id) }}" class="btn btn-sm btn-info">Edit</a>
                                    <form action="{{ route('backend.damage.destroy', $damage->id) }}" method="POST" style="display:inline-block;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this record? This will reverse all accounting and stock effects.')">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center">No damage records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center">
                {{ $damages->links() }}
            </div>
        </div>
    </div>
@endsection
