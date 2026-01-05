<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Account Statement - {{ $account->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
        }
    </style>
</head>

<body>
    <h2>Account Statement: {{ $account->name }} ({{ $account->account_code }})</h2>
    <table>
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
            @php
                $balance = 0;
            @endphp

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

        </tbody>
    </table>
</body>

</html>
