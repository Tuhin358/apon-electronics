@extends('layouts.main')

@section('title', 'Purchase Report')

@section('content')
<div class="card mt-4">
    <div class="card-header">
        <h4>Purchase Report (Detailed)</h4>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.purchase_report') }}">
            <div class="row mb-4 align-items-end">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $start_date }}" required>
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $end_date }}" required>
                </div>
                <div class="col-md-3">
                    <label for="supplier_id" class="form-label">Supplier</label>
                    <select name="supplier_id" id="supplier_id" class="form-control">
                        <option value="">-- All Suppliers --</option>
                        @foreach ($all_suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ $supplier_id == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="product_id" class="form-label">Product</label>
                    <select name="product_id" id="product_id" class="form-control">
                        <option value="">-- All Products --</option>
                        @foreach ($all_products as $product)
                            <option value="{{ $product->id }}" {{ $product_id == $product->id ? 'selected' : '' }}>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mt-3">
                    <button type="submit" class="btn btn-primary w-100">Generate Report</button>
                </div>
            </div>
        </form>

        <hr>

        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm">
                <thead>
                    <tr class="table-dark">
                        <th>Date</th>
                        <th>Ref No.</th>
                        <th>Supplier</th>
                        <th>Product</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-center" colspan="2">Purchased Qty</th>
                        <th class="text-center" colspan="2">Returned Qty</th>
                        <th class="text-end">Net Qty (Base)</th>
                        <th class="text-end">Subtotal</th> {{-- UPDATED HEADER --}}
                    </tr>
                    <tr class="table-secondary">
                        <td colspan="5"></td>
                        <th class="text-center">Base UOM</th>
                        <th class="text-center">Alt UOM</th>
                        <th class="text-center">Base UOM</th>
                        <th class="text-center">Alt UOM</th>
                        <td colspan="2"></td>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report_data as $data)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($data['purchase_date'])->format('d M Y') }}</td>
                            <td>{{ $data['reference_no'] }}</td>
                            <td>{{ $data['supplier_name'] }}</td>
                            <td>{{ $data['product_name'] }}</td>
                            <td class="text-end">{{ number_format($data['unit_cost'], 2) }}</td>

                            {{-- Purchased Quantity --}}
                            <td class="text-center">{{ number_format($data['purchase_qty_base'], 2) }} {{ $data['purchase_uom_base'] }}</td>
                            <td class="text-center">{{ $data['purchase_qty_alt'] }}</td>

                            {{-- Returned Quantity --}}
                            <td class="text-center text-danger">{{ number_format($data['returned_qty_base'], 2) }} {{ $data['purchase_uom_base'] }}</td>
                            <td class="text-center text-danger">{{ $data['returned_qty_alt'] }}</td>

                            {{-- Net Qty & Subtotal --}}
                            <td class="text-end">{{ number_format($data['net_qty_base'], 2) }}</td>
                            <td class="text-end"><strong>{{ number_format($data['subtotal_cost'], 2) }}</strong></td> {{-- UPDATED DATA KEY --}}
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="text-center">No purchase data found for the selected criteria.</td> {{-- UPDATED COLSPAN --}}
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-info">
                        <th colspan="10" class="text-end">Total Purchase Subtotal:</th> {{-- UPDATED LABEL --}}
                        <th class="text-end"><strong>{{ number_format($total_subtotal_cost, 2) }}</strong></th> {{-- UPDATED TOTAL KEY --}}
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
