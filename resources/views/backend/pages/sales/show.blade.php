@extends('layouts.main')

@section('title', 'Invoice - Ref: ' . $sale->reference_no)

@section('content')
    {{-- Blade function to check for due for the seal logic --}}
    @php
        $has_current_due = $sale->current_due > 0;
        $seal_text = $has_current_due ? 'DUE' : 'PAID';
    @endphp

    <style>
        /* General table and card styling */
        .invoice-table thead th {
            border: 1px solid #000 !important;
            background-color: #e9ecef;
            color: #333;
            font-weight: bold;
        }

        .invoice-table th,
        .invoice-table td {
            border: 1px solid #000 !important;
            padding: 8px;
            vertical-align: middle;
        }

        .invoice-table tfoot td {
            border: 1px solid #000 !important;
            font-weight: bold;
        }

        /* Financial Summary Table */
        .financial-summary-table {
            width: 100%;
            max-width: 300px;
            float: right;
            border-collapse: collapse;
        }

        .financial-summary-table td {
            border: none !important;
            padding: 4px 8px;
        }

        .financial-summary-table tr:last-child td {
            border-top: 2px solid #000 !important;
        }

        /* Watermark/Seal Styling - BOLDER NOW */
        .invoice-print-area {
            position: relative;
        }

        .invoice-seal {
    position: absolute;
    top: 55%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-25deg);
    font-size: 4.5rem; /* smaller font */
    font-weight: 700;
    opacity: 0.15; /* lighter look */
    pointer-events: none;
    z-index: 10;
    border: 4px solid; /* thinner border */
    padding: 3px 8px;
    border-radius: 8px;
    letter-spacing: 3px;
}

    </style>

    <div class="card mt-4 p-4 invoice-print-area">
        {{-- Invoice Seal Watermark --}}
        <div class="invoice-seal"
            style="color: {{ $has_current_due ? '#dc3545' : '#198754' }}; border: 8px solid {{ $has_current_due ? '#dc3545' : '#198754' }};">
            {{ $seal_text }}</div>

        <div class="card-body">
            <div class="row mb-5">
                {{-- Company Logo/Name and Contact Info --}}
                <div class="col-6">
                    @if (isset($invoiceSetting) && $invoiceSetting->logo)
                        <img src="{{ Storage::url($invoiceSetting->logo) }}"
                            alt="{{ $invoiceSetting->name ?? 'Company Logo' }}" style="max-height: 80px; width: auto;">
                    @else
                        <h1 class="fw-bold" style="color: #6a0d0d;">{{ $invoiceSetting->name ?? 'Company Name' }}</h1>
                    @endif
                </div>
                <div class="col-6 text-end small">
                    <p class="mb-0">
                        <label class="fw-bold">Contact no:</label>
                        {{ $invoiceSetting->contact ?? '01953233336' }}
                    </p>
                    <p class="mb-0">
                        <label class="fw-bold">Email:</label>
                        {{ $invoiceSetting->email ?? 'redoyan99@gmail.com' }}
                    </p>
                    <p class="mb-0">
                        <label class="fw-bold">Address:</label>
                        {{ $invoiceSetting->address ?? 'খানা রোড, মকদুখালী, ফরিদপুর।' }}
                    </p>
                </div>
            </div>

            <div class="row mb-5">
                {{-- Customer Details --}}
                <div class="col-md-6">
                    <h5 class="fw-bold">CUSTOMER DETAILS</h5>
                    <div class="mb-1">
                        <label class="fw-bold me-2">Name:</label>
                        {{ $sale->customer ? $sale->customer->name : 'SRINATHPUR JAM E MOSJID' }}
                    </div>
                    <div class="mb-1">
                        <label class="fw-bold me-2">Phone:</label>
                        {{ $sale->customer ? $sale->customer->phone ?? '01930248688' : '01930248688' }}
                    </div>
                    <div class="mb-1">
                        <label class="fw-bold me-2">Address:</label>
                        {{ $sale->customer ? $sale->customer->address ?? 'SRINATH PUR' : 'SRINATH PUR' }}
                    </div>
                </div>
                {{-- Invoice Details --}}
                <div class="col-md-6 text-end">
                    <h5 class="fw-bold">INVOICE DETAILS</h5>
                    <div class="mb-1">
                        <label class="fw-bold me-2">Date:</label>
                        {{ \Carbon\Carbon::parse($sale->sale_date)->format('d M, Y') }}
                    </div>
                    <div class="mb-1">
                        <label class="fw-bold me-2">Invoice No:</label>
                        <span class="fs-5">{{ $sale->reference_no }}</span>
                        <div class="mt-2">
                            <img src="https://barcode.tec-it.com/barcode.ashx?data={{ $sale->reference_no }}&code=Code128&dpi=96"
                                alt="Barcode" style="height: 50px; width: auto;">
                        </div>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold">Product Summary</h5>
            <div class="table-responsive mb-4">
                <table class="table invoice-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th class="text-center">All. Quantity</th>
                            <th class="text-end">Quantity</th>
                            <th class="text-end">Rate</th>
                            <th>Per</th>
                            <th class="text-end">Amount (Tk)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalQuantity = 0;
                            $total_all_quantity_display = [
                                'fromUom' => '',
                                'toUom' => '',
                            ];
                        @endphp
                        @foreach ($sale->saleItems as $item)
                            @php
                                $p = $item->product;
                                $conv = $p->uomConversions->first();
                                $intermediateUomName = $p->intermediateUom->name ?? 'PCS';
                                $fromUomName = $conv ? $conv->fromUom->name : 'BOX';
                                $baseQty = $item->quantity;
                                $cf = $conv ? $conv->conversion_factor : 1;
                                $wf = $conv ? $conv->where_factor : 1;
                                $bcf = $conv ? $conv->base_conversion_factor : 1;
                                $fromUomCount = 0;
                                $toUomCount = 0;

                                if ($cf && $wf && $bcf && $cf > 0) {
                                    $intermediateQuantity = ($baseQty * $wf) / $bcf;
                                    $fromUomCount = floor($intermediateQuantity / $cf);
                                    $toUomCount = round(fmod($intermediateQuantity, $cf), 2);
                                }

                                $all_quantity_parts = [];
                                if ($fromUomCount > 0) {
                                    $all_quantity_parts[] = "{$fromUomCount} {$fromUomName}";
                                    // For footer total (simple concatenation, assuming same UOMs for simplicity for now)
                                    $total_all_quantity_display['fromUom'] = $fromUomName;
                                }
                                if ($toUomCount > 0 || count($all_quantity_parts) === 0) {
                                    $formatted_to_uom_count =
                                        $toUomCount == floor($toUomCount)
                                            ? (int) $toUomCount
                                            : number_format($toUomCount, 2);
                                    $all_quantity_parts[] = "{$formatted_to_uom_count} {$intermediateUomName}";
                                    // For footer total (simple concatenation)
                                    $total_all_quantity_display['toUom'] = $intermediateUomName;
                                }
                                $all_quantity_placeholder = implode(' ', $all_quantity_parts);

                                $totalQuantity += $baseQty;
                            @endphp
                            <tr>
                                <td>{{ $p->name }} {{ $p->category?->name }}  </td>
                                <td class="text-center">{{ $p->toAlternativeUnit($item->quantity) }}</td>
                                <td class="text-end">{{ number_format($item->quantity, 3) }} {{ $p->baseUom->short_code ?? 'Unit' }}</td>
                                <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                                <td class="text-center">{{ $p->baseUom->short_code ?? 'Unit' }}</td>
                                <td class="text-end">{{ number_format($item->sub_total, 2) }} Tk</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-start fw-bold">Total</td>
                            <td class="text-end fw-bold">{{ number_format($totalQuantity, 0) }}</td>
                            <td></td>
                            <td></td>
                            <td class="text-end fw-bold">{{ number_format($sale->subtotal, 2) }} Tk</td>
                        </tr>
                    </tfoot>

                </table>
            </div>

            <div class="row">
                <div class="col-6">
                    <p class="mb-0">
                        <strong>In Word:</strong>
                        {{ Str::title(numberToWord($sale->grand_total)) }} Tk Only
                    </p>

                    <div class="mt-4 p-2" style="border: 1px dashed #ccc; min-height: 50px;">
                        <label class="fw-bold">Note:</label>
                        {{ $sale->narration ?? '-' }}
                    </div>
                </div>

                <div class="col-6">
                    <div class="table-responsive">
                        <table class="financial-summary-table">
                            <tbody>
                                <tr>
                                    <td class="fw-bold">Sub Total</td>
                                    <td class="text-end">{{ number_format($sale->subtotal, 2) }} Tk</td>
                                </tr>
                                @if ($sale->total_discount > 0)
                                    <tr>
                                        <td class="fw-bold">Total Discount</td>
                                        <td class="text-end">- {{ number_format($sale->total_discount, 2) }} Tk</td>
                                    </tr>
                                @endif
                                @if ($sale->vat_amount > 0)
                                    <tr>
                                        <td class="fw-bold">VAT ({{ number_format($sale->vat_percentage, 2) }}%)</td>
                                        <td class="text-end">{{ number_format($sale->vat_amount, 2) }} Tk</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td class="fw-bold" style="border-top: 1px solid #000 !important;">Grand Total</td>
                                    <td class="text-end fw-bold" style="border-top: 1px solid #000 !important;">
                                        {{ number_format($sale->grand_total, 2) }} Tk</td>
                                </tr>

                                @if ($sale->previous_due != 0)
                                    {{-- Check for any previous due/advance --}}
                                    <tr>
                                        <td class="fw-bold">Previous Due/Advance</td>
                                        <td class="text-end">{{ number_format($sale->previous_due, 2) }} Tk</td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Total Payable</td>
                                        <td class="text-end fw-bold">{{ number_format($sale->total_payable, 2) }} Tk</td>
                                    </tr>
                                @endif

                                <tr>
                                    <td class="fw-bold">Total Paid</td>
                                    <td class="text-end">{{ number_format($sale->total_paid, 2) }} Tk</td>
                                </tr>

                                {{-- Show Due Box ONLY if there is a current due --}}
                                @if ($has_current_due)
                                    <tr style="border-top: 2px solid #000;">
                                        <td class="fw-bold">Total Due</td>
                                        <td class="text-end fw-bold">{{ number_format($sale->current_due, 2) }} Tk</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-5 text-center" style="font-size: 0.9rem;">
           
                  @php
                    // Footer text কে + দিয়ে ভাগ করছি
                    $lines = explode('+', $invoiceSetting->invoice_footer);
                @endphp

                @foreach ($lines as $line)
                    <p class="mb-0">{{ trim($line) }}</p>
                @endforeach
            </div>

            <hr style="border-top: 2px solid #000;">

            <div class="text-end mt-4">
                <a href="{{ route('backend.sales.print.invoice_with_calan', $sale->id) }}" class="btn btn-primary btn-sm">
                    <i class="ti ti-truck-delivery me-2"></i> Print Both
                </a>
                <a href="{{ route('backend.sales.print.invoice', $sale->id) }}" class="btn btn-primary btn-sm">`
                    <i class="ti ti-file-invoice me-2"></i> Print Invoice
                </a>
                <a href="{{ route('backend.sales.print.chalan', $sale->id) }}" class="btn btn-primary btn-sm">
                    <i class="ti ti-truck-delivery me-2"></i> Print Chalan
                </a>
                @if (
                    ($sale->customer && $sale->customer->email === 'walking@gmail.com') ||
                        \App\Models\Sale\Sale::where('customer_id', $sale->customer_id)->latest('id')->first()->id == $sale->id)
                    <a href="{{ route('backend.sales.edit', $sale->id) }}" class="btn btn-warning btn-sm">
                        <i class="ti ti-edit me-2"></i> Edit Sale
                    </a>
                    <form action="{{ route('backend.sales.destroy', $sale->id) }}" method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm"
                            onclick="return confirm('Are you sure you want to delete this sale?')">
                            <i class="ti ti-trash me-2"></i> Delete Sale
                        </button>
                    </form>
                @endif
                <a href="{{ route('backend.sales.index') }}" class="btn btn-info btn-sm">
                    Sale List
                </a>
                <a href="{{ route('backend.sale_returns.create') }}?sale_id={{ $sale->id }}"
                    class="btn btn-info btn-sm">
                    <i class="ti ti-rotate-clockwise me-2"></i> Return Sale
                </a>
            </div>
        </div>
    </div>
@endsection
