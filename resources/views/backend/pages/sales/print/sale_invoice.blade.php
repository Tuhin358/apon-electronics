<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice - Ref: {{ $sale->reference_no }}</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            color: #000;
            font-size: 11px;
            margin: 0;
            padding: 0;
     
        }
        
        .invoice_wrapper{
             font-family: 'Segoe UI', sans-serif;
            color: #000;
            font-size: 11px;
            margin: 0 auto; 
            padding: 0;
            width: 80mm;
        }

        .invoice {
            padding: 5px;
            width: 100%;
        }

        h1, h5, p {
            margin: 0;
            padding: 0;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
        }

        th, td {
            padding: 3px 2px;
            border-bottom: 1px dashed #000;
            vertical-align: middle;
        }

        thead th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            text-align: left;
        }

        tfoot td {
            border: none;
        }

        .totals td {
            padding: 3px 2px;
        }

        .bold {
            font-weight: bold;
        }

        .mt-1 {
            margin-top: 5px;
        }

        .mt-2 {
            margin-top: 10px;
        }

        .note {
            border: 1px dashed #ccc;
            padding: 3px;
            font-size: 10px;
            min-height: 25px;
        }

        hr {
            border: none;
            border-top: 1px dashed #000;
            margin: 4px 0;
        }

        /* Hide buttons on print */
        @media print {
            .no-print {
                display: none;
            }

            body {
                margin: 0;
                padding: 0;
            }

            @page {
                size: 80mm auto;
                margin: 0;
            }
        }
    </style>
</head>

<body>
    <div class="invoice_wrapper">
    <div class="invoice">
        <div class="text-center">
            @if (isset($invoiceSetting) && $invoiceSetting->logo)
                <img src="{{ Storage::url($invoiceSetting->logo) }}" style="max-width: 100%; height: 40px;">
            @else
                <p class="bold" style="font-size:20px">{{ $invoiceSetting->name ?? 'Bashundhara Tiles' }}</p>
            @endif
            <small>{{ $invoiceSetting->address ?? '' }}</small><br>
            <small>Phone: {{ $invoiceSetting->contact ?? '' }}</small>
            <hr>
        </div>

        <p><strong>Date:</strong> {{ \Carbon\Carbon::parse($sale->sale_date)->format('d M, Y') }}</p>
        <p><strong>Invoice No:</strong> {{ $sale->reference_no }}</p>
        <p><strong>Customer:</strong> {{ $sale->customer->name ?? 'Walk-in Customer' }}</p>
        <hr>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Price</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sale->saleItems as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->product->name }} {{ $item->product->category?->name }}  {{ $item->product->brand?->name }} </td>
                        <td class="text-right">{{ number_format($item->quantity, 2) }}</td>
                        <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-right">{{ number_format($item->sub_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <hr>
        <table class="totals">
            <tr>
                <td class="bold">Subtotal</td>
                <td class="text-right">{{ number_format($sale->subtotal, 2) }}</td>
            </tr>
            @if ($sale->total_discount > 0)
                <tr>
                    <td>Discount</td>
                    <td class="text-right">{{ number_format($sale->total_discount, 2) }}</td>
                </tr>
            @endif
            @if ($sale->vat_amount > 0)
                <tr>
                    <td>VAT ({{ $sale->vat_percentage }}%)</td>
                    <td class="text-right">{{ number_format($sale->vat_amount, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td class="bold">Grand Total</td>
                <td class="text-right bold">{{ number_format($sale->grand_total, 2) }}</td>
            </tr>
            @if ($sale->previous_due != 0)
                <tr>
                    <td>Previous Due</td>
                    <td class="text-right">{{ number_format($sale->previous_due, 2) }}</td>
                </tr>
                <tr>
                    <td>Total Payable</td>
                    <td class="text-right">{{ number_format($sale->total_payable, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td>Total Paid</td>
                <td class="text-right">{{ number_format($sale->total_paid, 2) }}</td>
            </tr>
            @if ($sale->current_due > 0)
                <tr>
                    <td class="bold">Due</td>
                    <td class="text-right bold">{{ number_format($sale->current_due, 2) }}</td>
                </tr>
            @endif
        </table>

        <p class="mt-1"><strong>In Word:</strong> {{ Str::title(numberToWord($sale->grand_total)) }} Tk Only</p>

        @if ($sale->narration)
            <div class="note mt-1">
                <strong>Note:</strong> {{ $sale->narration }}
            </div>
        @endif

        <div class="text-center mt-2">
            <small>Thank you for your purchase!</small><br>
            <small>{{ $invoiceSetting->invoice_footer ?? '' }}</small>
        </div>

        <div class="no-print text-center mt-2">
            <button onclick="window.print()" style="padding:5px 10px;">🖨️ Print</button>
            <button onclick="window.history.back()" style="padding:5px 10px;">← Back</button>
        </div>
    </div>
</div>
</body>

</html>
