<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Invoice - Ref: {{ $sale->reference_no }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', sans-serif;
            color: #000;
            font-size: 12px;
            padding: 10px;
        }

        h1 {
            font-size: 20px;
            color: #333;
        }

        h5 {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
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
            font-size: 11px;
        }

        .mb-0 {
            margin-bottom: 0;
        }

        .mb-1 {
            margin-bottom: 3px;
        }

        .mb-2 {
            margin-bottom: 8px;
        }

        .mb-3 {
            margin-bottom: 10px;
        }

        .mt-2 {
            margin-top: 8px;
        }

        /* Card */
        .card {
            border: 1px solid #000;
            padding: 15px;
            border-radius: 8px;
            position: relative;
            max-width: 800px;
            margin: 0 auto 20px;
            page-break-after: always;
        }

        /* Fixed Header - Will repeat on each page */
        .page-header {
            display: flex;
            justify-content: space-between;
            padding-bottom: 10px;
            border-bottom: 2px solid #000;
            margin-bottom: 10px;
        }

        .page-header-left {
            width: 48%;
        }

        .page-header-right {
            width: 48%;
            text-align: right;
        }

        .page-header p {
            line-height: 1.4;
            margin: 2px 0;
        }

        /* Compact row for other sections */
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

        .compact-col p {
            margin: 2px 0;
            line-height: 1.3;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin: 8px 0;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 5px 6px;
            vertical-align: middle;
        }

        thead th {
            background-color: #e9ecef;
            font-weight: bold;
        }

        tfoot td {
            border: none !important;
            font-weight: bold;
        }

        /* Footer table */
        .footer-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        .footer-table td {
            padding: 5px;
            vertical-align: top;
            border: none;
        }

        .footer-table .summary-col {
            width: 60%;
        }

        .footer-table .amount-col {
            width: 40%;
            text-align: right;
        }

        .note-box {
            border: 1px dashed #ccc;
            padding: 5px;
            min-height: 35px;
            font-size: 11px;
            margin-top: 5px;
        }

        .footer-totals {
            border-top: 2px solid #000 !important;
            padding-top: 4px !important;
        }

        .invoice-print-area_invoice {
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

        /* Buttons */
        .buttons {
            margin-top: 10px;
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
            font-size: 11px;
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

        /* Print styles */
        @media print {
            body {
                padding: 0;
                font-size: 11px;
            }

            .card {
                border: none;
                padding: 10px;
                margin: 0;
                page-break-after: always;
                max-width: 100%;
            }

            .card:last-child {
                page-break-after: auto;
            }

            .btn,
            .buttons {
                display: none !important;
            }

            .invoice-seal {
                font-size: 4rem;
            }

            /* Fixed header on every page */
            thead {
                display: table-header-group;
            }

            tfoot {
                display: table-footer-group;
            }

            @page {
                margin: 5mm;
            }
        }
    </style>
</head>

<body>

    @php
        $has_current_due = $sale->current_due > 0;
        $seal_text = $has_current_due ? 'DUE' : 'PAID';

        $totalQuantity = 0;
        $altQuantities = [];

        foreach ($sale->saleItems as $item) {
            $totalQuantity += $item->quantity;

            // Convert to alternative unit string (e.g., "1 box 5 pcs")
            $altStr = $item->product->toAlternativeUnit($item->quantity);
            if ($altStr) {
                $altQuantities[] = trim($altStr);
            }
        }

        // এখন altQuantities এর সব value যেমন:
        // ["1 box 5 pcs", "2 box 10 pcs"]
        // এগুলাকে parse করে যোগ করব

        $totals = [];
        $mainUnit = null;

        foreach ($altQuantities as $alt) {
            // pattern ধরার জন্য regex — সংখ্যার পর unit ধরবে
            preg_match_all('/([\d.]+)\s*([^\d\s]+)/', $alt, $matches, PREG_SET_ORDER);

            foreach ($matches as $m) {
                $qty = (float) $m[1];
                $unit = $m[2];

                if ($mainUnit === null) {
                    $mainUnit = $unit; // প্রথম ইউনিটটাকেই main ধরব
                }

                if (!isset($totals[$unit])) {
                    $totals[$unit] = 0;
                }

                $totals[$unit] += $qty;
            }
        }

        // এখন $totals এর মধ্যে যেমন থাকবে:
        // ['box' => 7, 'pcs' => 13]

        // একে string আকারে তৈরি করা
        $totalAlternativeQty = '';
        foreach ($totals as $unit => $val) {
            $totalAlternativeQty .= rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') . ' ' . $unit . ' ';
        }
        $totalAlternativeQty = trim($totalAlternativeQty);
    @endphp


    <!-- INVOICE PAGE -->
    <div class="invoice-print-area invoice-print-area_invoice ">

        <div class="card">

            @php
                // Footer text কে + দিয়ে ভাগ করছি
                $contact_lines = explode('+', $invoiceSetting->contact);
                $address_lines = explode('+', $invoiceSetting->address);
            @endphp


            <!-- Fixed Header -->
            <div class="page-header">
                <div class="page-header-left">
                    @if (isset($invoiceSetting) && $invoiceSetting->logo)
                        <img src="{{ Storage::url($invoiceSetting->logo) }}" alt="Company Logo"
                            style="height: 150px;width:480px;">
                    @else

                        
                           <h1 class="fw-bold" style="color: #6a0d0d; ">{{ $invoiceSetting->name ?? 'Company Name' }}</h1>
                    @endif
                </div>
                <div class="page-header-right small">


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

            <!-- Customer & Invoice Details -->
            <div class="compact-row mb-2">
                <div class="compact-col">
                    <h5 class="fw-bold mb-1">CUSTOMER DETAILS</h5>
                    <p class="mb-0"><strong>Name:</strong> {{ $sale->customer->name ?? 'SRINATHPUR JAM E MOSJID' }}
                    </p>
                    <p class="mb-0"><strong>Phone:</strong> {{ $sale->customer->phone ?? '01930248688' }}</p>
                    <p class="mb-0"><strong>Address:</strong> {{ $sale->customer->address ?? 'SRINATH PUR' }}</p>
                </div>
                <div class="compact-col compact-col-right">
                    <h5 class="fw-bold mb-1">INVOICE DETAILS</h5>
                    <p class="mb-0"><strong>Date:</strong>
                        {{ \Carbon\Carbon::parse($sale->sale_date)->format('d M, Y') }}</p>
                    <p class="mb-0"><strong>Invoice No:</strong> {{ $sale->reference_no }}</p>
                    <img src="https://barcode.tec-it.com/barcode.ashx?data={{ $sale->reference_no }}&code=Code128&dpi=96"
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
                    @foreach ($sale->saleItems as $index => $item)
                        @php
                            $p = $item->product;
                        @endphp
                        <tr>

                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $p->name }}</td>
                            <td class="text-center">{{ $p->toAlternativeUnit($item->quantity) }}</td>
                            <td class="text-end">{{ number_format($item->quantity, 2) }}</td>
                            <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                            <td class="text-center">{{ $p->baseUom->short_code ?? 'Sft' }}</td>
                            <td class="text-end">{{ number_format($item->sub_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Footer Information -->
            <table class="footer-table">
                <tr>
                    <td class="summary-col">
                        <table style="width: 100%; border: none;">
                            <tr>
                                <td style="border: none; padding: 2px; width: 30%;"><strong>Total</strong></td>
                                <td style="border: none; padding: 2px; text-align: center; width: 20%;">
                                    {{ $totalAlternativeQty }}
                                </td>
                                <td style="border: none; padding: 2px; text-align: right; width: 50%;">
                                    {{ number_format($totalQuantity, 2) }}
                                    {{ $sale->saleItems[0]->product->baseUom->short_code ?? 'Sft' }}
                                </td>
                            </tr>
                        </table>

                        <div class="mt-2">
                            <p class="mb-1">
                                <strong>In Word:</strong>
                                {{ Str::title(numberToWord($sale->grand_total)) }} Tk Only
                            </p>
                            <div style="position: relative; margin-top: 5px;">
                                <div class="note-box">
                                    <strong>Note:</strong> {{ $sale->narration ?? '-' }}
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
                        white-space: nowrap;
                    ">
                                    {{ $seal_text }}
                                </div>
                            </div>
                        </div>
                    </td>

                    <td class="amount-col">
                        <table style="width: 100%; border: none; font-size: 11px;">
                            <tr>
                                <td style="border: none; padding: 2px; text-align: left;"><strong>Sub Total</strong>
                                </td>
                                <td style="border: none; padding: 2px; text-align: right;">
                                    {{ number_format($sale->subtotal, 2) }}
                                </td>
                            </tr>
                            @if ($sale->total_discount > 0)
                                <tr>
                                    <td style="border: none; padding: 2px; text-align: left;"><strong>Discount</strong>
                                    </td>
                                    <td style="border: none; padding: 2px; text-align: right;">
                                        -{{ number_format($sale->total_discount, 2) }}
                                    </td>
                                </tr>
                            @endif
                            @if ($sale->vat_amount > 0)
                                <tr>
                                    <td style="border: none; padding: 2px; text-align: left;">
                                        <strong>VAT ({{ $sale->vat_percentage }}%)</strong>
                                    </td>
                                    <td style="border: none; padding: 2px; text-align: right;">
                                        {{ number_format($sale->vat_amount, 2) }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td style="border: none; padding: 2px; text-align: left;"><strong>Grand Total</strong>
                                </td>
                                <td style="border: none; padding: 2px; text-align: right;">
                                    {{ number_format($sale->grand_total, 2) }}
                                </td>
                            </tr>
                            @if ($sale->previous_due != 0)
                                <tr>
                                    <td style="border: none; padding: 2px; text-align: left;"><strong>Previous
                                            Due</strong></td>
                                    <td style="border: none; padding: 2px; text-align: right;">
                                        {{ number_format($sale->previous_due, 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="border: none; padding: 2px; text-align: left;"><strong>Total
                                            Payable</strong></td>
                                    <td style="border: none; padding: 2px; text-align: right;">
                                        {{ number_format($sale->total_payable, 2) }}
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <td style="border: none; padding: 2px; text-align: left;"><strong>Total Paid</strong>
                                </td>
                                <td style="border: none; padding: 2px; text-align: right;">
                                    {{ number_format($sale->total_paid, 2) }}
                                </td>
                            </tr>
                            @if ($sale->current_due > 0)
                                <tr class="footer-totals">
                                    <td style="border: none; padding: 4px 2px 2px 2px; text-align: left;">
                                        <strong>Total Due</strong>
                                    </td>
                                    <td style="border: none; padding: 4px 2px 2px 2px; text-align: right;">
                                        <strong>{{ number_format($sale->current_due, 2) }}</strong>
                                    </td>
                                </tr>
                            @endif
                        </table>
                    </td>
                </tr>
            </table>

            <!-- Footer Text -->
            <div class="mt-2 text-center small">

                @php
                    // Footer text কে + দিয়ে ভাগ করছি
                    $lines = explode('+', $invoiceSetting->invoice_footer);
                @endphp

                @foreach ($lines as $line)
                    <p class="mb-0">{{ trim($line) }}</p>
                @endforeach
            </div>
        </div>
    </div>

    <div style="page-break-before: always;"></div>
    <!-- CHALAN PAGE -->
    <div class="invoice-print-area">
        <div class="card">


            <div class="page-header">
                <div class="page-header-left">
                    @if (isset($invoiceSetting) && $invoiceSetting->logo)
                        <img src="{{ Storage::url($invoiceSetting->logo) }}" alt="Company Logo"
                            style="max-height: 80px;width:280px;">
                    @else
                        <h1 class="fw-bold" style="color: #6a0d0d;">বসুন্ধরা টাইলস</h1>
                    @endif
                </div>
                <div class="page-header-right small">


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

            <!-- Product Summary -->
            <h5 class="fw-bold mb-1">Product Summary</h5>
            <table>
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product</th>
                        <th>All. Qty</th>
                        <th class="text-end">Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->saleItems as $index => $item)
                        @php
                            $p = $item->product;
                        @endphp
                        <tr>

                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>{{ $p->name }}</td>
                            <td class="text-center">{{ $p->toAlternativeUnit($item->quantity) }}</td>
                            <td class="text-end">{{ number_format($item->quantity, 2) }}
                                {{ $p->baseUom->short_code ?? 'Sft' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <!-- Footer Information -->
            <table class="footer-table">
                <tr>
                    <td class="summary-col">
                        <table style="width: 100%; border: none;">
                            <tr>
                                <td style="border: none; padding: 2px; width: 40%;"><strong>Total</strong></td>
                                <td style="border: none; padding: 2px; text-align: center; width: 30%;">
                                    {{ $totalAlternativeQty }}
                                </td>
                                <td style="border: none; padding: 2px; text-align: right; width: 30%;">
                                    {{ number_format($totalQuantity, 2) }}
                                    {{ $sale->saleItems[0]->product->baseUom->short_code ?? 'Sft' }}
                                </td>
                            </tr>
                        </table>

                        <div class="mt-2">

                            <div class="note-box">
                                <strong>Note:</strong> {{ $sale->narration ?? '-' }}
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Buttons (shown only on screen, not in print) -->
    <div class="buttons">
        <button class="btn btn-back" onclick="window.history.back()">← Back</button>
        <button class="btn btn-print" onclick="window.print()">🖨️ Print</button>
    </div>

</body>

</html>
