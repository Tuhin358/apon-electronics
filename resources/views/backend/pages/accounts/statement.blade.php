@extends('layouts.main')

@section('title', 'Account Statement')

@section('content')
    <div class="py-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Statement for {{ $account->name }} ({{ $account->account_code }})</h4>
                <a href="{{ route('backend.accounts.statement.pdf', $account->id) }}" class="btn btn-success">Download PDF</a>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="GET" action="{{ route('backend.accounts.statement', $account->id) }}">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <input type="date" name="start_date" class="form-control"
                                value="{{ $startDate  }}">
                        </div>
                        <div class="col-md-3">
                            <input type="date" name="end_date" class="form-control" value="{{ $endDate }}">
                        </div>

                        <div class="col-md-3">
                            <button type="submit" class="btn btn-secondary">Filter</button>
                        </div>
                    </div>
                </form>

                @php
                    $balance = $openingBalance;
                @endphp

                <table class="table table-bordered table-striped">
                    <thead class="table-primary">
                        <tr>
                            <th>Date</th>
                            <th>Reference No</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Balance</th>
                            <th>Narration</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Opening Balance --}}
                        <tr class="table-info">
                            <td colspan="4"><strong>Opening Balance</strong></td>
                            <td><strong>{{ number_format($balance, 2) }}</strong></td>
                            <td></td>
                        </tr>

                        {{-- Journal Entries --}}
                        @foreach ($journalEntries as $entry)
                            @php
                                if (
                                    in_array($account->type, [
                                        'asset',
                                        'expense',
                                        'contra_liability',
                                        'contra_equity',
                                        'contra_income',
                                    ])
                                ) {
                                    $balance += $entry->debit - $entry->credit;
                                } else {
                                    $balance += $entry->credit - $entry->debit;
                                }
                            @endphp

                            <tr>
                                <td>{{ $entry->entry_date }}</td>
                                <td>{{ $entry->transaction->reference_no ?? '-' }}</td>
                                <td>{{ number_format($entry->debit, 2) }}</td>
                                <td>{{ number_format($entry->credit, 2) }}</td>
                                <td>{{ number_format($balance, 2) }}</td>
                                <td>{{ $entry->entry_narration ?? ($entry->transaction->narration ?? '-') }}</td>
                            </tr>
                        @endforeach

                        {{-- Closing Balance --}}
                        <tr class="table-success">
                            <td colspan="4"><strong>Closing Balance</strong></td>
                            <td><strong>{{ number_format($balance, 2) }}</strong></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>

            </div>
        </div>
    </div>

    @push('js')
        <script>
            $(document).ready(function() {
                $('.selectpicker').selectpicker();
            });
        </script>
    @endpush
@endsection
