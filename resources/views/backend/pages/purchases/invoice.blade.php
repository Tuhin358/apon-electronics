<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice - Ref: {{ $purchase->reference_no }}</title>
    <style>
        /* Reuse the exact same CSS from the sale invoice */
        body {
            font-family: 'Segoe UI', sans-serif;
            color: #000;
            margin: 10px;
            font-size: 13px;
        }

        h1,
        h5 {
            margin: 0;
            color: #333;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .small {
            font-size: 0.85rem;
        }

        .mt-2 {
            margin-top: 0.5rem;
        }

        .mt-3 {
            margin-top: 1rem;
        }

        .mt-4 {
            margin-top: 1.5rem;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .mb-1 {
            margin-bottom: 0.25rem;
        }

        .mb-2 {
            margin-bottom: 0.5rem;
        }

        .mb-3 {
            margin-bottom: 1rem;
        }

        .card {
            border: 1px solid #000;
            padding: 15px;
            border-radius: 8px;
            position: relative;
            max-width: 800px;
            margin: 0 auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: middle;
        }

        thead th {
            background-color: #e9ecef;
            color: #333;
            font-weight: bold;
        }

        tfoot td {
            font-weight: bold;
            border: none;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .footer-table td {
            padding: 5px;
            vertical-align: top;
        }

        .footer-table .amount-col {
            text-align: right;
            width: 30%;
        }

        .footer-table .summary-col {
            width: 70%;
        }

        .invoice-print-area {
            position: relative;
        }

        .invoice-seal {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 6rem;
            font-weight: bold;
            opacity: 0.3;
            pointer-events: none;
            border: 6px solid;
            padding: 8px 20px;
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
            border: none;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-print {
            background-color: #007bff;
            color: #fff;
        }

        .btn-back {
            background-color: #6c757d;
            color: #fff;
        }

        .btn:hover {
            opacity: 0.8;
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

        .note-box {
            border: 1px dashed #ccc;
            padding: 5px;
            min-height: 40px;
            font-size: 12px;
            margin-top: 5px;
        }

        .footer-totals {
            border-top: 1px solid #000;
            padding-top: 5px;
        }
    </style>
</head>

<body>
    @php
        $has_current_due = $purchase->current_due > 0;
        $seal_text = $has_current_due ? 'DUE' : 'PAID';
        $totalQuantity = 0;
        $altQuantities = [];

        foreach ($purchase->purchaseItems as $item) {
            $totalQuantity += $item->quantity;
            $altStr = $item->product->toAlternativeUnit($item->quantity);
            if ($altStr) {
                $altQuantities[] = trim($altStr);
            }
        }

        $totals = [];
        $mainUnit = null;
        foreach ($altQuantities as $alt) {
            preg_match_all('/([\d.]+)\s*([^\d\s]+)/', $alt, $matches, PREG_SET_ORDER);
            foreach ($matches as $m) {
                $qty = (float) $m[1];
                $unit = $m[2];
                if ($mainUnit === null) {
                    $mainUnit = $unit;
                }
                if (!isset($totals[$unit])) {
                    $totals[$unit] = 0;
                }
                $totals[$unit] += $qty;
            }
        }

        $totalAlternativeQty = '';
        foreach ($totals as $unit => $val) {
            $totalAlternativeQty .= rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') . ' ' . $unit . ' ';
        }
        $totalAlternativeQty = trim($totalAlternativeQty);
    @endphp

    <div class="invoice-print-area">
        <div class="card">
            <!-- Header -->
                 <div class="compact-row mb-3">
                <div class="compact-col">
                    @if (isset($invoiceSetting) && $invoiceSetting->logo)
                        <img src="{{ Storage::url($invoiceSetting->logo) }}" alt="Company Logo"
                            style="max-height: 80px;width:280px;">
                    @else
                          <h1 class="fw-bold" style="color: #6a0d0d; font-size: 1.2rem;">{{ $invoiceSetting->name ?? 'Company Name' }}</h1>
                    @endif
                </div>

                @php
                    // Footer text কে + দিয়ে ভাগ করছি
                    $contact_lines = explode('+', $invoiceSetting->contact);
                        $address_lines = explode('+', $invoiceSetting->address);
                @endphp



                <div class="compact-col compact-col-right small">
                    <p class="mb-0"><span class="fw-bold">Contact:</span>

                     @foreach ($contact_lines as $line)
                    <span class="d-block">{{ trim($line) }}</span> <br>
                     @endforeach

                        </p>
                    <p class="mb-0"><span class="fw-bold">Email:</span>
                        {{ $invoiceSetting->email ?? 'redoyan99@gmail.com' }}</p>
                    <p class="mb-0"><span class="fw-bold">Address:</span>
                         @foreach ($address_lines as $line)
                    <span class="d-block">{{ trim($line) }}</span> <br>
                     @endforeach


                        </p>
                </div>
            </div>

            <!-- Supplier & Invoice Details -->
            <div class="compact-row mb-3">
                <div class="compact-col">
                    <h5 class="fw-bold mb-1">SUPPLIER DETAILS</h5>
                    <p class="mb-0"><strong>Name:</strong> {{ $purchase->supplier->name ?? 'N/A' }}</p>
                    <p class="mb-0"><strong>Phone:</strong> {{ $purchase->supplier->phone ?? 'N/A' }}</p>
                    <p class="mb-0"><strong>Address:</strong> {{ $purchase->supplier->address ?? 'N/A' }}</p>
                </div>
                <div class="compact-col compact-col-right">
                    <h5 class="fw-bold mb-1">INVOICE DETAILS</h5>
                    <p class="mb-0"><strong>Date:</strong>
                        {{ \Carbon\Carbon::parse($purchase->purchase_date)->format('d M, Y') }}</p>
                    <p class="mb-0"><strong>Invoice No:</strong> {{ $purchase->reference_no }}</p>
                    <img src="https://barcode.tec-it.com/barcode.ashx?data={{ $purchase->reference_no }}&code=Code128&dpi=96"
                        alt="Barcode" style="height: 35px;">
                </div>
            </div>

            <!-- Product Summary -->
            <h5 class="fw-bold mb-1">Product Summary</h5>
            <table>
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product</th>
                        <th>All. Qty</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Rate</th>
                        <th>Per</th>
                        <th class="text-end">Amount (Tk)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->purchaseItems->sortBy('id') as $index => $item)
                        @php
                            $p = $item->product;
                        @endphp
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $p->name }}</td>
                            <td class="text-center">{{ $p->toAlternativeUnit($item->quantity) }}</td>
                            <td class="text-end">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-end">{{ number_format($item->unit_cost, 2) }}</td>
                            <td class="text-center">{{ $p->baseUom->short_code ?? 'Sft' }}</td>
                            <td class="text-end">{{ number_format($item->total_cost, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Footer Information -->
            <table class="footer-table">
                <tr>
                    <td class="summary-col" style="vertical-align: top;">
                        <table style="width: 100%;">
                            <tr>
                                <td style="border: none; padding: 2px; width: 38%;"><strong>Total</strong></td>
                                <td style="border: none; padding: 2px; text-align: center; width: 15%;">
                                    {{ $totalAlternativeQty }}</td>
                                <td style="border: none; padding: 2px; text-align: right; width: 15%;">
                                    {{ number_format($totalQuantity, 2) }}
                                    {{ $purchase->purchaseItems[0]->product->baseUom->short_code ?? 'Sft' }}
                                </td>
                                <td style="border: none; padding: 2px; text-align: right; width: 15%;"></td>
                                <td style="border: none; padding: 2px; width: 10%;"></td>
                                <td style="border: none; padding: 2px; width: 15%;"></td>
                            </tr>
                        </table>
                        <div class="mt-2">
                            <p class="mb-1">
                                <strong>In Word:</strong> {{ Str::title(numberToWord($purchase->total_payable)) }} Tk
                                Only
                            </p>
                            <div style="position: relative; margin-top: 5px;">
                                <div class="note-box">
                                    <strong>Note:</strong> {{ $purchase->narration ?? '-' }}
                                </div>
                                <div
                                    style="
                                    position: absolute;
                                    top: 0;
                                    right:0;
                                    font-size: 2rem;
                                    font-weight: bold;
                                    color: {{ $has_current_due ? '#dc3545' : '#198754' }};
                                    border: 2px solid {{ $has_current_due ? '#dc3545' : '#198754' }};
                                    padding: 4px 10px;
                                    border-radius: 6px;
                                    opacity: 0.8;
                                    white-space: nowrap;">
                                    {{ $seal_text }}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="amount-col">
                        <table style="width: 100%; border: none;">
                            <tr>
                                <td style="border: none; padding: 2px; text-align: left;"><strong>Sub Total</strong>
                                </td>
                                <td style="border: none; padding: 2px; text-align: right;">
                                    {{ number_format($purchase->subtotal, 2) }} Tk</td>
                            </tr>
                            @if ($purchase->shipping_cost > 0)
                                <tr>
                                    <td style="border: none; padding: 2px; text-align: left;"><strong>Shipping
                                            Cost</strong></td>
                                    <td style="border: none; padding: 2px; text-align: right;">
                                        {{ number_format($purchase->shipping_cost, 2) }} Tk</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="border: none; padding: 2px; text-align: left;"><strong>Total Payable</strong>
                                </td>
                                <td style="border: none; padding: 2px; text-align: right;">
                                    {{ number_format($purchase->total_payable, 2) }} Tk</td>
                            </tr>
                            <tr>
                                <td style="border: none; padding: 2px; text-align: left;"><strong>Total Paid</strong>
                                </td>
                                <td style="border: none; padding: 2px; text-align: right;">
                                    {{ number_format($purchase->total_paid, 2) }} Tk</td>
                            </tr>
                            @if ($purchase->current_due > 0)
                                <tr class="footer-totals">
                                    <td style="border: none; padding: 2px; text-align: left;"><strong>Total Due</strong>
                                    </td>
                                    <td style="border: none; padding: 2px; text-align: right;">
                                        {{ number_format($purchase->current_due, 2) }} Tk</td>
                                </tr>
                            @endif
                        </table>
                    </td>
                </tr>
            </table>


            <hr style="border-top: 1px solid #000; margin: 10px 0;">
            <div class="buttons">
                <button class="btn btn-back" onclick="window.history.back()">← Back</button>
                <button class="btn btn-print" onclick="window.print()">🖨️ Print</button>
            </div>
        </div>
    </div>
</body>

</html>
