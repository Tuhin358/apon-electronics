{{-- resources/views/backend/pages/reports/partials/_expense_report_table.blade.php --}}
<table class="table table-bordered table-striped">
    <thead>
        <tr class="bg-primary text-white">
            <th>Date</th>
            <th>Transaction ID</th>
            <th>Account Head</th>
            <th>Description</th>
            <th>Debit (Expense)</th>
            <th>Credit (Reduction)</th>
        </tr>
    </thead>
    <tbody>
        @php $total_debit = 0; $total_credit = 0; @endphp
        @forelse ($data as $entry)
            @php
                $total_debit += $entry->debit;
                $total_credit += $entry->credit;
            @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($entry->entry_date)->format('d M, Y') }}</td>
                <td>{{ $entry->transaction->reference_no ?? $entry->transaction->id ?? 'N/A' }}</td>
                <td>{{ $entry->account->name ?? 'N/A' }} ({{ $entry->account->account_code ?? '' }})</td>
                <td>{{ $entry->narration }}</td>
                <td>{{ number_format($entry->debit, 2) }}</td>
                <td>{{ number_format($entry->credit, 2) }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center">No expense entries found for this period.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="bg-light fw-bold">
            <td colspan="4" class="text-end">Total Period Expense:</td>
            <td>{{ number_format($total_debit, 2) }}</td>
            <td>{{ number_format($total_credit, 2) }}</td>
        </tr>
        @php
            $net_expense = $total_debit - $total_credit;
        @endphp
        <tr class="bg-info text-white fw-bold">
            <td colspan="5" class="text-end">Net Expense for the Period:</td>
            <td colspan="1">{{ number_format($net_expense, 2) }}</td>
        </tr>
    </tfoot>
</table>
