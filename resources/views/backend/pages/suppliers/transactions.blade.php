@extends('layouts.main')
@section('title', 'Supplier Transactions')



@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Ledger for {{ $supplier->name }}</h3>
            <a href="{{ route('backend.supplier.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            <h4>Transaction Ledger (Total Due: {{ $supplier->due_amount }})</h4>
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Reference No</th>
                            <th>Description</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($paginatedLedger as $entry)
                            <tr>
                                <td>{{ $entry['date'] }}</td>
                                <td>{{ $entry['reference_no'] }}</td>
                                <td>{{ $entry['description'] }}</td>
                                <td>{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '' }}</td>
                                <td>{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '' }}</td>
                                <td>{{ number_format($entry['balance'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $paginatedLedger->links() }}
        </div>
    </div>
@endsection
