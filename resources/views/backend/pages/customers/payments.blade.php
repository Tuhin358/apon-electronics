@extends('layouts.main')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Payments for Customer: {{ $customer->name }}</h3>
            <a href="{{ route('backend.customer_payments.create') . '?customer_id=' . $customer->id }}"
                class="btn btn-primary">Record New Payment</a>
        </div>
        <div class="card-body">
            @if ($payments->isEmpty())
                <div class="alert alert-info">No payments recorded for this customer yet.</div>
            @else
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reference No</th>
                                <th>Amount</th>
                                <th>Payment Method</th>
                                <th>Branch</th>
                                <th>Narration</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($payments as $payment)
                                <tr>
                                    <td>{{ $payment->payment_date }}</td>
                                    <td>{{ $payment->reference_no }}</td>
                                    <td>{{ number_format($payment->amount, 2) }}</td>
                                    <td>{{ $payment->paymentAccount->name ?? 'N/A' }}</td>
                                    <td>{{ $payment->branch->name ?? 'N/A' }}</td>
                                    <td>{{ $payment->narration ?? '-' }}</td>
                                    <td>
                                        {{-- New Print Invoice Link --}}
                                        <a href="{{ route('backend.customer_payments.print_invoice', $payment->id) }}"
                                            target="_blank" class="btn btn-sm btn-outline-secondary">
                                            🖨️ Print Receipt
                                        </a>
                                        {{-- Add View/Edit links for the payment itself if needed --}}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $payments->links() }}
            @endif
        </div>
    </div>
@endsection
