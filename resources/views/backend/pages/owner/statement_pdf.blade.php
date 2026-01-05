<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $owner_name }} - Owner Statement</title>
    <style>
        body {
            font-family: 'nikosh', sans-serif;
            /* Use a font that supports Bengali if needed, or a common web font */
            font-size: 12px;
            margin: 0;
            padding: 0;
        }

        .container {
            width: 90%;
            margin: 0 auto;
            padding: 20px;
        }

        h1,
        h2,
        h3,
        h4 {
            text-align: center;
            margin-bottom: 5px;
        }

        .header-info {
            text-align: center;
            margin-bottom: 20px;
        }

        .header-info p {
            margin: 2px 0;
        }

        .owner-details,
        .summary {
            width: 100%;
            margin-bottom: 15px;
            border-collapse: collapse;
        }

        .owner-details td,
        .summary td {
            padding: 5px;
        }

        .owner-details td:first-child {
            width: 30%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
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

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .balance-summary {
            margin-top: 20px;
            font-size: 14px;
            text-align: right;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-success {
            color: #28a745;
        }
    </style>

    <style>
        @font-face {
            font-family: 'nikosh';
            src: url('{{ public_path('fonts/Nikosh.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        body {
            font-family: 'nikosh', sans-serif;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>{{ config('app.name') }}</h2>
        <h3>Detailed Owner Statement</h3> {{-- Changed text --}}
        <div class="header-info">
            <p><strong>Owner Name:</strong> {{ $owner_name }}</p> {{-- Changed text --}}
            <p><strong>Statement Date:</strong> {{ date('Y-m-d H:i:s') }}</p> {{-- Changed text --}}
        </div>

        <table class="owner-details">
            <tr>
                <td><strong>Email:</strong> {{ $owner_info->email ?? 'N/A' }}</td> {{-- Changed text --}}
                <td><strong>Phone:</strong> {{ $owner_info->phone ?? 'N/A' }}</td> {{-- Changed text --}}
            </tr>
            <tr>
                <td><strong>Address:</strong> {{ $owner_info->address ?? 'N/A' }}</td> {{-- Changed text --}}
                <td><strong>Share:</strong> {{ number_format($owner_info->share_percentage, 2) }}%</td>
                {{-- Changed text --}}
            </tr>
        </table>

        <div class="balance-summary">
            <p>Current Capital Balance: <strong class="{{ $current_balance < 0 ? 'text-danger' : 'text-success' }}">
                    {{-- Changed text --}}
                    {{ number_format($current_balance, 2) }} BDT
                </strong></p>
        </div>

        <table>
            <thead class="table-primary">
                <tr>
                    <th>Date</th> {{-- Changed text --}}
                    <th>Particular</th> {{-- Changed text --}}
                    <th>Medium</th> {{-- Added new column: Changed text --}}
                    <th class="text-end">Debit</th> {{-- Changed text --}}
                    <th class="text-end">Credit</th> {{-- Changed text --}}
                    <th class="text-end">Balance</th> {{-- Changed text --}}
                </tr>
            </thead>
            <tbody>
                @forelse ($statement as $entry)
                    <tr>
                        <td>{{ $entry['date'] }}</td>
                        <td>{{ $entry['particular'] }}</td>
                        <td>{{ $entry['cash_bank_account'] ?? 'N/A' }}</td> {{-- Display Cash/Bank Account Name --}}
                        <td class="text-end">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}</td>
                        <td class="text-end">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}</td>
                        <td class="text-end {{ $entry['balance'] < 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format($entry['balance'], 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">No statement entries found.</td> {{-- Changed text, colspan increased to 6 --}}
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top: 30px; text-align: center; font-size: 10px; color: #777;">
            Generated on {{ date('Y-m-d H:i:s') }}
        </div>
    </div>
</body>

</html>
