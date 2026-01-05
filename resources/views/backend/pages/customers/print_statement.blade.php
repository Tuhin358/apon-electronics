<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Statement Print - {{ $customer->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            font-size: 11pt;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
        }

        .statement-details {
            margin-bottom: 15px;
            border: 1px solid #ccc;
            padding: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10pt;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
            text-align: left;
        }

        .text-end {
            text-align: right;
        }

        @media print {

            /* Hide unnecessary elements if any */
            body {
                margin: 0;
            }
        }
    </style>
</head>

<body onload="window.print();">

    <div class="header">
        <h2>Customer Account Statement</h2>
    </div>

    <div class="statement-details">
        <p><strong>Customer Name:</strong> {{ $customer->name }}</p>
        <p><strong>Phone:</strong> {{ $customer->phone ?? 'N/A' }} | <strong>Email:</strong>
            {{ $customer->email ?? 'N/A' }}</p>
        <p><strong>Statement Date:</strong> {{ now()->format('Y-m-d H:i:s') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th>Reference No.</th>
                <th class="text-end">Debit (Invoice)</th>
                <th class="text-end">Credit (Payment)</th>
                <th class="text-end">Balance (Dr/Cr)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ledger as $entry)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($entry['date'])->format('Y-m-d') }}</td>
                    <td>{{ $entry['description'] }}</td>
                    <td>{{ $entry['reference_no'] }}</td>
                    <td class="text-end">{{ number_format($entry['debit'], 2) }}</td>
                    <td class="text-end">{{ number_format($entry['credit'], 2) }}</td>
                    <td class="text-end">
                        @php
                            $balance = $entry['balance'];
                            $balanceText = number_format(abs($balance), 2);
                            $balanceType = $balance >= 0 ? 'Dr' : 'Cr';
                        @endphp
                        {{ $balanceText }} ({{ $balanceType }})
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">No financial transactions found for this customer.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-end"><strong>FINAL BALANCE DUE:</strong></td>
                <td class="text-end">
                    @php
                        $finalBalanceText = number_format(abs($finalBalance), 2);
                        $finalBalanceType = $finalBalance >= 0 ? 'Dr' : 'Cr';
                    @endphp
                    <strong>{{ $finalBalanceText }} ({{ $finalBalanceType }})</strong>
                </td>
            </tr>
        </tfoot>
    </table>

    <div style="margin-top: 50px;">
        <p>Signature: __________________________</p>
    </div>

</body>

</html>
