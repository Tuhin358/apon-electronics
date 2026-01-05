<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Payment Invoice</title>
    @php
        $previous_due = $payment->previous_due ?? 0;
        $paid_amount = $payment->amount ?? 0;
        $current_due = $payment->current_due ?? 0;

        $seal_text = $current_due > 0 ? 'DUE' : 'PAID';
    @endphp


    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            color: #000;
            margin: 10px;
            font-size: 13px;
        }

        .card {
            border: 1px solid #000;
            padding: 15px;
            border-radius: 8px;
            max-width: 800px;
            margin: 0 auto;
            position: relative;
        }

        .compact-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .compact-col {
            flex: 1;
        }

        .compact-col-right {
            text-align: right;
        }

        .fw-bold {
            font-weight: bold;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .mb-1 {
            margin-bottom: 0.25rem;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 12px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
        }

        thead th {
            background-color: #e9ecef;
            font-weight: bold;
        }

        .footer-table td {
            border: none;
            padding: 3px;
        }

        .note-box {
            border: 1px dashed #ccc;
            padding: 5px;
            min-height: 40px;
            font-size: 12px;
            margin-top: 10px;
        }

        .invoice-seal {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 5rem;
            font-weight: bold;
            opacity: 0.25;
            pointer-events: none;
            color: {{ $current_due > 0 ? '#dc3545' : '#198754' }};
            border: 6px solid {{ $current_due > 0 ? '#dc3545' : '#198754' }};
            padding: 8px 25px;
            border-radius: 8px;
            z-index: 10;
        }

        .buttons {
            margin-top: 15px;
            text-align: right;
        }

        .btn {
            display: inline-block;
            padding: 6px 12px;
            margin-left: 5px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
        }

        .btn-print {
            background-color: #007bff;
            color: #fff;
        }

        .btn-back {
            background-color: #6c757d;
            color: #fff;
        }

        @media print {

            .btn,
            .buttons {
                display: none !important;
            }

            body {
                margin: 0;
            }

            .card {
                border: none;
                padding: 0;
            }
        }
    </style>

</head>

<body>

    <div class="invoice-print-area">
        <div class="card">



            <div class="compact-row mb-3">
                <div class="compact-col">
                    @if (isset($invoiceSetting) && $invoiceSetting->logo)
                        <img src="{{ Storage::url($invoiceSetting->logo) }}" alt="Company Logo"
                            style="max-height: 80px;width:280px;">
                    @else

                           <h1 class="fw-bold" style="color: #6a0d0d; font-size: 1.2rem;">{{ $invoiceSetting->name ?? 'Company Name' }}</h1>
                    @endif
                </div>
                <div class="compact-col compact-col-right small">
                    <p class="mb-0"><span class="fw-bold">Contact:</span>
                        {{ $invoiceSetting->contact ?? '01953233336' }}</p>
                    <p class="mb-0"><span class="fw-bold">Email:</span>
                        {{ $invoiceSetting->email ?? 'redoyan99@gmail.com' }}</p>
                    <p class="mb-0"><span class="fw-bold">Address:</span>
                        {{ $invoiceSetting->address ?? 'খানা রোড, মকদুখালী, ফরিদপুর।' }}</p>
                </div>
            </div>

            <!-- Party Details -->
            <div class="compact-row mb-3">
                <div class="compact-col">
                    <h5 class="fw-bold mb-1">ACCOUNT DETAILS</h5>
                    <p class="mb-0"><strong>Name:</strong> {{ $payment->payable->name ?? 'N/A' }}</p>
                    <p class="mb-0"><strong>Type:</strong> {{ ucfirst($payment->payment_type) }}</p>
                    <p class="mb-0"><strong>Phone:</strong>
                        {{ $payment->payable->phone ?? ($payment->phones[0]->phone ?? 'N/A') }}
                    </p>
                </div>

                <div class="compact-col compact-col-right">
                    <h5 class="fw-bold mb-1">PAYMENT INFO</h5>
                    <p class="mb-0"><strong>Date:</strong>
                        {{ \Carbon\Carbon::parse($payment->payment_date)->format('d M, Y') }}</p>
                    <p class="mb-0"><strong>Reference:</strong> {{ $payment->reference_no }}</p>
                    <p class="mb-0"><strong>Payment Account:</strong> {{ $payment->paymentAccount->name ?? 'N/A' }}
                    </p>
                    <p class="mb-0"><strong>Transaction ID:</strong> {{ $payment->trx_id ?? 'N/A' }}</p>
                </div>
            </div>

            <!-- Summary -->
            <table class="footer-table">
                <tr>
                    <td><strong>Previous Due</strong></td>
                    <td class="text-end">{{ number_format($previous_due, 2) }} Tk</td>
                </tr>
                <tr>
                    <td><strong>Paid Amount</strong></td>
                    <td class="text-end">{{ number_format($paid_amount, 2) }} Tk</td>
                </tr>
                <tr>
                    <td><strong>Current Due</strong></td>
                    <td class="text-end">{{ number_format($current_due, 2) }} Tk</td>
                </tr>
            </table>

            <!-- Narration -->
            <div class="note-box">
                <strong>Narration:</strong> {{ $payment->narration ?? '-' }}
            </div>

            <!-- Seal -->
            <div class="invoice-seal">{{ $seal_text }}</div>

            <!-- Buttons -->
            <div class="buttons">
                <button class="btn btn-back" onclick="window.history.back()">← Back</button>
                <button class="btn btn-print" onclick="window.print()">🖨️ Print</button>
            </div>

        </div>
    </div>
</body>

</html>
