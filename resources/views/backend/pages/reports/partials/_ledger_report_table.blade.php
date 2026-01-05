{{-- resources/views/backend/pages/reports/partials/_ledger_report_table.blade.php --}}
<table class="table table-bordered table-striped">
    <thead>
        <tr class="bg-info text-white">
            <th>Date</th>
            <th>Transaction ID</th>
            <th>Description</th>
            <th>Debit (Dr)</th>
            <th>Credit (Cr)</th>
            <th>Running Balance</th>
        </tr>
    </thead>
    <tbody>
        @php
            $current_balance = 0;
            $total_debit = 0;
            $total_credit = 0;
            $account = $ledger_data->first()->account ?? null;
            $is_debit_normal_balance = in_array($account->type ?? 'asset', ['asset', 'expense', 'contra_liability', 'contra_equity', 'contra_income']);
        @endphp

        @forelse ($ledger_data as $entry)
            @php
                $debit = $entry->debit;
                $credit = $entry->credit;

                // Handle Opening Balance Row
                if (isset($entry->is_opening) && $entry->is_opening) {
                    $current_balance = $is_debit_normal_balance ? ($debit - $credit) : ($credit - $debit);
                    $row_class = 'bg-warning-light fw-bold';
                    $row_colspan = 4;
                    $row_desc = 'Opening Balance';
                } else {
                    $total_debit += $debit;
                    $total_credit += $credit;

                    // Update Running Balance
                    if ($is_debit_normal_balance) {
                        $current_balance += ($debit - $credit);
                    } else {
                        $current_balance += ($credit - $debit);
                    }
                    $row_class = '';
                    $row_colspan = 0;
                    $row_desc = $entry->narration;
                }
            @endphp

            <tr class="{{ $row_class }}">
                <td>{{ \Carbon\Carbon::parse($entry->entry_date)->format('d M, Y') }}</td>
                @if (isset($entry->is_opening) && $entry->is_opening)
                    <td colspan="4">{{ $row_desc }}</td>
                @else
                    <td>{{ $entry->transaction->reference_no ?? $entry->transaction->id ?? 'N/A' }}</td>
                    <td>{{ $row_desc }}</td>
                    <td>{{ number_format($debit, 2) }}</td>
                    <td>{{ number_format($credit, 2) }}</td>
                @endif

                <td class="{{ $current_balance < 0 ? 'text-danger' : '' }}">{{ number_format(abs($current_balance), 2) }} {{ $current_balance >= 0 ? ($is_debit_normal_balance ? 'Dr' : 'Cr') : ($is_debit_normal_balance ? 'Cr' : 'Dr') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center">No ledger entries found for this period.</td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr class="bg-light fw-bold">
            <td colspan="3" class="text-end">Total Transactions in Period:</td>
            <td>{{ number_format($total_debit, 2) }}</td>
            <td>{{ number_format($total_credit, 2) }}</td>
            <td></td>
        </tr>
        {{-- CLOSING BALANCE ROW --}}
        <tr class="bg-success text-white fw-bold">
            <td colspan="5" class="text-end">Closing Balance ({{ \Carbon\Carbon::parse($end_date_for_form)->format('d M, Y') }}):</td>
            <td>{{ number_format(abs($current_balance), 2) }} {{ $current_balance >= 0 ? ($is_debit_normal_balance ? 'Dr' : 'Cr') : ($is_debit_normal_balance ? 'Cr' : 'Dr') }}</td>
        </tr>
    </tfoot>
</table>
