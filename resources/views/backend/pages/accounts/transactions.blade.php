@extends('layouts.main')

@section('title', 'Account Transactions')

@section('content')
    <div class="py-4">
        <div class="card">
            <div class="card-header">
                <h4>Transactions for {{ $account->name }} ({{ $account->account_code }})</h4>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Transaction Date</th>
                            <th>Reference No</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Narration</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $entry)
                            <tr>
                                <td>{{ $entry->id }}</td>
                                <td>{{ $entry->entry_date }}</td>
                                <td>{{ $entry->transaction->reference_no }}</td>
                                <td>{{ number_format($entry->debit, 2) }}</td>
                                <td>{{ number_format($entry->credit, 2) }}</td>
                                <td>{{ $entry->entry_narration ?? $entry->transaction->narration }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $transactions->links() }}
            </div>
        </div>
    </div>
@endsection
