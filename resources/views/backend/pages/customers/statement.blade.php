@extends('layouts.main')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Customer Statement: {{ $customer->name }}</h3>


            <div class="mt-3">
                {{-- NEW LINK HERE --}}
                <a href="{{ route('backend.customers.statement.print', $customer->id) }}" target="_blank"
                    class="btn btn-secondary">
                    🖨️ Print Statement
                </a>
                <a href="{{ route('backend.customers.index') }}" class="btn btn-warning">Back to Customer List</a>
            </div>
        </div>
        <div class="card-body">
            <p><strong>Email:</strong> {{ $customer->email ?? 'N/A' }} | <strong>Phone:</strong>
                {{ $customer->phone ?? 'N/A' }} | <strong>Current Due:</strong> <span
                    class="{{ $customer->due_amount > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($customer->due_amount, 2) }}</span>
            </p>

            <hr>
            <h5 class="mb-3">Transaction Ledger</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Reference No.</th>
                            <th class="text-end">Debit (Invoice/Receivable)</th>
                            <th class="text-end">Credit (Payment/Adjustment)</th>
                            <th class="text-end">Balance (Dr/Cr)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($paginatedLedger as $entry)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($entry['date'])->format('Y-m-d') }}</td>
                                <td>{{ $entry['description'] }}</td>
                                <td>{{ $entry['reference_no'] }}</td>
                                <td class="text-end text-danger">{{ number_format($entry['debit'], 2) }}</td>
                                <td class="text-end text-success">{{ number_format($entry['credit'], 2) }}</td>
                                <td class="text-end fw-bold">
                                    @php
                                        // A positive balance means the customer owes us (Debit balance - Dr)
                                        // A negative balance means we owe the customer (Credit balance - Cr)
                                        $balance = $entry['balance'];
                                        $balanceText = number_format(abs($balance), 2);
                                        $balanceType = $balance >= 0 ? 'Dr' : 'Cr';
                                        $balanceClass = $balance >= 0 ? 'text-primary' : 'text-danger';
                                    @endphp
                                    <span class="{{ $balanceClass }}">{{ $balanceText }} ({{ $balanceType }})</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">No financial transactions found for this customer.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        @if ($paginatedLedger->isNotEmpty())
                            <tr>
                                <td colspan="5" class="text-end fw-bold">FINAL BALANCE:</td>
                                <td class="text-end fw-bold fs-5">
                                    @php
                                        // Get the balance from the last entry on the current page
                                        $lastEntry = $paginatedLedger->last();
                                        $finalBalance = $lastEntry['balance'];
                                        $finalBalanceText = number_format(abs($finalBalance), 2);
                                        $finalBalanceType = $finalBalance >= 0 ? 'Dr' : 'Cr';
                                        $finalBalanceClass = $finalBalance >= 0 ? 'text-primary' : 'text-danger';
                                    @endphp
                                    <span class="{{ $finalBalanceClass }}">{{ $finalBalanceText }}
                                        ({{ $finalBalanceType }})</span>
                                </td>
                            </tr>
                        @endif
                    </tfoot>
                </table>
            </div>

            {{-- Pagination Links --}}
            <div class="d-flex justify-content-center">
                {{ $paginatedLedger->links('pagination::bootstrap-5') }}
            </div>

        </div>
    </div>
@endsection
