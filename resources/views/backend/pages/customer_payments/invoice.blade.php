<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $payment->reference_no }}</title>
    <style>
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }

            body {
                margin: 0;
                padding: 0;
                font-family: "Courier New", monospace;
                font-size: 10pt;
                line-height: 1.2;
            }
        }

        body {
            font-family: "Courier New", monospace;
            width: 80mm;
            margin: 0 auto;
            padding: 5px;
            font-size: 10pt;
            color: #000;
        }

        .receipt-box {
            text-align: left;
        }

        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 5px;
            margin-bottom: 5px;
        }

        .header h3 {
            margin: 0;
            font-size: 12pt;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 2px 0;
            vertical-align: top;
        }

        .amount-row td {
            font-weight: bold;
            font-size: 11pt;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding-top: 5px;
            padding-bottom: 5px;
        }

        .text-right {
            text-align: right;
        }

        .narration {
            margin-top: 5px;
            font-size: 9pt;
        }

        .footer {
            margin-top: 15px;
            text-align: center;
            border-top: 1px dashed #000;
            padding-top: 5px;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            margin-top: 25px;
        }
    </style>
</head>

<body onload="window.print();">

    <div class="receipt-box">
        <div class="header">
            <h3>PAYMENT RECEIPT</h3>
            <small>{{ \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d H:i') }}</small>
        </div>

        <table>
            <tr>
                <td><strong>Receipt No:</strong></td>
                <td class="text-right">{{ $payment->reference_no }}</td>
            </tr>
            <tr>
                <td><strong>Customer:</strong></td>
                <td class="text-right">{{ $payment->customer->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Branch:</strong></td>
                <td class="text-right">{{ $payment->branch->name ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Method:</strong></td>
                <td class="text-right">{{ $payment->paymentAccount->name ?? 'N/A' }}</td>
            </tr>
            @if ($payment->sale)
                <tr>
                    <td><strong>Invoice:</strong></td>
                    <td class="text-right">{{ $payment->sale->reference_no }}</td>
                </tr>
            @endif
        </table>

        <table style="margin-top: 8px;">
            <tr class="amount-row">
                <td>Amount:</td>
                <td class="text-right">{{ number_format($payment->amount, 2) }}</td>
            </tr>
        </table>

        @if ($payment->narration)
            <div class="narration">
                <strong>Note:</strong> {{ $payment->narration }}
            </div>
        @endif

        <div class="footer">
            <p>Thank you for your business!</p>
            <div class="signatures">
                <span>Customer</span>
                <span>Authorized</span>
            </div>
        </div>
    </div>

</body>

</html>
