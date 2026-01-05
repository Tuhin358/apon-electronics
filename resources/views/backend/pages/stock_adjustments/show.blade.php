@extends('layouts.main')
@section('title', 'Stock Adjustment Details')

@section('content')
    <div class="card mt-4" id="printable-area">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Stock Adjustment Details</h3>
            <div class="no-print">
                <button onclick="window.print()" class="btn btn-primary">
                    <i class="fas fa-print"></i> Print
                </button>
                <a href="{{ route('backend.stock-adjustments.index') }}" class="btn btn-secondary">Back to List</a>
            </div>
        </div>
        <div class="card-body">
            <!-- Adjustment Header Information -->
            <div class="row mb-4">
                <div class="col-md-12">
                    <h4 class="border-bottom pb-2 mb-3">Adjustment Information</h4>
                </div>
                <div class="col-md-3">
                    <strong>Reference No:</strong>
                    <p>{{ $adjustment->reference_no }}</p>
                </div>
                <div class="col-md-3">
                    <strong>Branch:</strong>
                    <p>{{ $adjustment->branch->name ?? 'N/A' }}</p>
                </div>
                <div class="col-md-3">
                    <strong>Adjustment Date:</strong>
                    <p>{{ \Carbon\Carbon::parse($adjustment->adjustment_date)->format('d M Y') }}</p>
                </div>
                <div class="col-md-3">
                    <strong>Created At:</strong>
                    <p>{{ $adjustment->created_at->format('d M Y h:i A') }}</p>
                </div>
                @if($adjustment->narration)
                <div class="col-md-12 mt-2">
                    <strong>Narration:</strong>
                    <p>{{ $adjustment->narration }}</p>
                </div>
                @endif
            </div>

            <!-- Product Details Table -->
            <div class="table-responsive">
                <h4 class="border-bottom pb-2 mb-3">Product Details</h4>
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Adjustment Type</th>
                            <th>Base Quantity</th>
                            <th>Alternative Quantity</th>
                            <th>Unit Cost</th>
                            <th>Total Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalStockIn = 0;
                            $totalStockOut = 0;
                            $grandTotal = 0;
                        @endphp
                        @foreach ($adjustment->items as $index => $item)
                            @php
                                $conv = $item->product->uomConversions->first();
                                $conversionFactor = $conv->conversion_factor ?? 1;
                                $whereFactor = $conv->where_factor ?? 1;
                                $baseConversionFactor = $conv->base_conversion_factor ?? 1;
                                $fromUom = $conv->fromUom->name ?? 'Unit';
                                $intermediateUom = $item->product->intermediateUom->name ?? 'Unit';

                                $altQuantity = toAlternativeUnit(
                                    $item->quantity,
                                    $conversionFactor,
                                    $whereFactor,
                                    $baseConversionFactor,
                                    $fromUom,
                                    $intermediateUom
                                );

                                if ($item->adjustment_type === 'stock_in') {
                                    $totalStockIn += $item->total_cost;
                                } else {
                                    $totalStockOut += $item->total_cost;
                                }
                                $grandTotal += $item->total_cost;
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $item->product->name }}</td>
                                <td>{{ $item->product->category?->name ?? "N/A" }}</td>
                                <td>
                                    @if($item->adjustment_type === 'stock_in')
                                        <span class="badge bg-success">Stock In</span>
                                    @else
                                        <span class="badge bg-danger">Stock Out</span>
                                    @endif
                                </td>
                                <td>{{ number_format($item->quantity, 4) }} {{ $item->product->baseUom->name ?? 'Unit' }}</td>
                                <td>{{ $altQuantity }}</td>
                                <td>{{ number_format($item->unit_cost, 2) }}</td>
                                <td>{{ number_format($item->total_cost, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="7" class="text-end"><strong>Total Stock In:</strong></td>
                            <td><strong>{{ number_format($totalStockIn, 2) }}</strong></td>
                        </tr>
                        <tr>
                            <td colspan="7" class="text-end"><strong>Total Stock Out:</strong></td>
                            <td><strong>{{ number_format($totalStockOut, 2) }}</strong></td>
                        </tr>
                        <tr class="table-dark">
                            <td colspan="7" class="text-end"><strong>Grand Total:</strong></td>
                            <td><strong>{{ number_format($grandTotal, 2) }}</strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Footer Actions (No Print) -->
            <div class="mt-4 no-print">
                <a href="{{ route('backend.stock-adjustments.edit', $adjustment->id) }}" class="btn btn-warning">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <a href="{{ route('backend.stock-adjustments.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
    </div>
@endsection

@push('css')
<style>
    @media print {
        /* Hide elements that shouldn't print */
        .no-print,
        .sidebar,
        .navbar,
        .footer,
        .btn {
            display: none !important;
        }

        /* Adjust page margins */
        @page {
            margin: 1cm;
        }

        /* Ensure proper page breaks */
        .card {
            box-shadow: none !important;
            border: none !important;
        }

        /* Improve table printing */
        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-footer-group;
        }

        /* Better text contrast for printing */
        body {
            color: #000 !important;
            background: #fff !important;
        }

        .table-dark {
            background-color: #343a40 !important;
            color: white !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .badge {
            border: 1px solid #000;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>
@endpush
