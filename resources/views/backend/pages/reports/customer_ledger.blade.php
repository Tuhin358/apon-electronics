@extends('layouts.main') {{-- আপনার মেইন লেআউট --}}

@section('title', 'Customer Ledger')

@section('content')
<div class="card mt-4">
    <div class="card-header">
        <h4>Customer Ledger Report {{ $customer ? 'for: ' . $customer->name : '' }}</h4>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.customer_ledger') }}">
            <div class="row mb-4 align-items-end">
                <div class="col-md-4">
                    <label for="customer_id" class="form-label">Select Customer</label>
                    <select name="customer_id" id="customer_id" class="form-control" required>
                        <option value="">-- Choose Customer --</option>
                        @foreach ($customers as $c)
                            <option value="{{ $c->id }}" {{ $customer && $customer->id == $c->id ? 'selected' : '' }}>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $start_date }}" required>
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $end_date }}" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Generate</button>
                </div>
            </div>
        </form>

        @if ($customer)
        <hr>

        <div class="row mb-3">
            <div class="col-md-6">
                <h5>Customer: <strong>{{ $customer->name }}</strong></h5>
            </div>
            <div class="col-md-6 text-end">
                <p class="mb-0">Report Period: <strong>{{ \Carbon\Carbon::parse($start_date)->format('d M, Y') }}</strong> to <strong>{{ \Carbon\Carbon::parse($end_date)->format('d M, Y') }}</strong></p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm">
                <thead>
                    <tr class="table-dark">
                        <th>Date</th>
                        <th>Ref/Narration</th>
                        <th class="text-end">Debit (Invoice)</th>
                        <th class="text-end">Credit (Payment/Return)</th>
                        <th class="text-end">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Opening Balance Row --}}
                    <tr>
                        <td colspan="4"><strong>OPENING BALANCE (as of {{ \Carbon\Carbon::parse($start_date)->subDay()->format('d M, Y') }})</strong></td>
                        <td class="text-end">
                            <strong>{{ number_format(abs($opening_balance), 2) }} {{ $opening_balance >= 0 ? 'Dr' : 'Cr' }}</strong>
                        </td>
                    </tr>

                    {{-- Transaction Rows --}}
                    @forelse ($ledger_data as $data)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($data['date'])->format('d M Y') }}</td>
                            <td>{{ $data['narration'] }} (Ref: {{ $data['ref_no'] }})</td>
                            <td class="text-end">{{ $data['debit'] > 0 ? number_format($data['debit'], 2) : '' }}</td>
                            <td class="text-end">{{ $data['credit'] > 0 ? number_format($data['credit'], 2) : '' }}</td>
                            <td class="text-end">{{ number_format(abs($data['balance']), 2) }} {{ $data['balance_type'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">No transactions found for this customer in the selected period.</td>
                        </tr>
                    @endforelse

                    {{-- Closing Balance Row --}}
                    <tr class="table-info">
                        <td colspan="4"><strong>CLOSING BALANCE (as of {{ \Carbon\Carbon::parse($end_date)->format('d M, Y') }})</strong></td>
                        <td class="text-end">
                            <strong>{{ number_format(abs($closing_balance), 2) }} {{ $closing_balance >= 0 ? 'Dr' : 'Cr' }}</strong>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        @else
            <div class="alert alert-info">
                Please select a customer and date range to generate the ledger report.
            </div>
        @endif
    </div>
</div>
@endsection
