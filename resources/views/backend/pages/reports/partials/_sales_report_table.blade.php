{{-- _sales_report_table.blade.php --}}
<table class="table table-bordered table-striped">
    <thead>
        <tr class="bg-primary text-white">
            <th>SL</th>
            <th>Date</th>
            <th>Invoice No.</th>
            <th>Customer</th>
            <th>Previous Due</th>
            <th>Total Payable</th>
            <th>Total Paid</th>
            <th>Due</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        @php
            $total_amount = 0;
            $total_paid = 0;
            $total_due = 0;
        @endphp
        @forelse ($sales as $sale)
            @php
                $total_amount += $sale->grand_total;
                $total_paid += $sale->paid_amount;
                $total_due += $sale->due_amount;
            @endphp
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ \Carbon\Carbon::parse($sale->sale_date)->format('d M, Y') }}</td>
                <td>{{ $sale->invoice_no }}</td>
                <td>{{ $sale->customer->name ?? 'N/A' }}</td>
                <td>{{ number_format($sale->previous_due, 2) }}</td>
                <td>{{ number_format($sale->total_payable, 2) }}</td>
                <td>{{ number_format($sale->total_paid, 2) }}</td>
                <td>{{ number_format($sale->current_due, 2) }}</td>
                <td>
                    <a href="{{ route('backend.sales.show', $sale->id) }}" class="btn btn-sm btn-info">View</a>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="text-center">No sales records found for this period.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="bg-light fw-bold">
            <td colspan="4" class="text-end">Grand Total:</td>
            <td>{{ number_format($total_amount, 2) }}</td>
            <td>{{ number_format($total_paid, 2) }}</td>
            <td>{{ number_format($total_due, 2) }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>
