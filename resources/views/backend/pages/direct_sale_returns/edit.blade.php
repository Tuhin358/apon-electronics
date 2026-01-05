{{-- resources/views/backend/pages/direct_sale_returns/edit.blade.php --}}
@extends('layouts.main')
@section('title', 'Edit Direct Sale Return')
@push('css')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css" rel="stylesheet">
    <style>
        .table td, .table th { vertical-align: middle; }
        .alt-display-converted { color: #28a745; }
        .alt-hint { font-size: 0.8em; color: #6c757d; }
        .text-negative { color: #dc3545; }
    </style>
@endpush
@section('content')
<div class="card mt-4">
    <div class="card-header bg-warning text-dark d-flex justify-content-between">
        <h4>Edit Direct Sale Return: {{ $return->reference_no }}</h4>
        <a href="{{ route('backend.direct_sale_returns.index') }}" class="btn btn-light btn-sm">Back</a>
    </div>
    <div class="card-body">
        @include('backend.layouts.partials.message')
        <form id="directReturnEditForm" action="{{ route('backend.direct_sale_returns.update', $return->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row mb-3">
                <div class="col-md-4">
                    <label>Customer</label>
                    <select class="form-control selectpicker" id="customer_id" name="customer_id" data-live-search="true" required disabled>
                        <option value="{{ $return->customer_id }}">{{ $return->customer->name }} ({{ $return->customer->phone }})</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>Sales (Locked)</label>
                    <select multiple class="form-control selectpicker" id="sale_ids" disabled>
                        @foreach($return->items->pluck('saleItem.sale.reference_no')->unique() as $ref)
                            <option selected>{{ $ref }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <small class="text-muted">Customer & Sales cannot be changed. Create new return if needed.</small>
                </div>
            </div>
            <div id="return_section">
                <hr>
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label>Branch <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" name="branch_id" required>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" {{ $b->id == $return->branch_id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Return Date <span class="text-danger">*</span></label>
                        <input type="date" name="return_date" class="form-control" value="{{ $return->return_date }}" required>
                    </div>
                    <div class="col-md-3">
                        <label>Reference No</label>
                        <input type="text" name="reference_no" class="form-control" value="{{ $return->reference_no }}" readonly>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="return_table">
                        <thead class="bg-light">
                            <tr>
                                <th>Product</th>
                                <th>Sold Qty (Base)</th>
                                <th>Return Qty (Alt)</th>
                                <th>Return Qty (Base)</th>
                                <th>Unit Price</th>
                                <th>Discount</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($return->items as $item)
                                @php
                                    $p = $item->product;
                                    $conv = $p->uom_conversion ?? [];
                                    $baseUom = $p->base_uom->name ?? 'UNIT';
                                    $fromUom = $conv['from_uom']['name'] ?? 'BOX';
                                    $toUom = $p->intermediate_uom->name ?? 'PCS';
                                    $cf = $conv['conversion_factor'] ?? 1;
                                    $wf = $conv['where_factor'] ?? 1;
                                    $bcf = $conv['base_conversion_factor'] ?? 1;
                                    $soldAlt = toAlternativeUnit(abs($item->saleItem->quantity ?? 0), $cf, $wf, $bcf, $fromUom, $toUom);
                                    $returnAlt = toAlternativeUnit(abs($item->quantity), $cf, $wf, $bcf, $fromUom, $toUom);
                                @endphp
                                <tr data-product-id="{{ $p->id }}"
                                    data-cf="{{ $cf }}" data-wf="{{ $wf }}" data-bcf="{{ $bcf }}"
                                    data-from-uom="{{ $fromUom }}" data-to-uom="{{ $toUom }}">
                                    <td>{{ $p->name }}<input type="hidden" name="item_id[]" value="{{ $item->id }}"><input type="hidden" name="product_id[]" value="{{ $p->id }}"></td>
                                    <td>
                                        {{ number_format(abs($item->saleItem->quantity ?? 0), 4) }} {{ $baseUom }}
                                        <br><small class="text-info">{{ $soldAlt }}</small>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm alt-qty-input" value="{{ $returnAlt }}">
                                        <small class="alt-hint">Format: N {{ $fromUom }} M {{ $toUom }}</small>
                                        <br><small class="alt-display-converted">{{ $returnAlt }}</small>
                                    </td>
                                    <td>
                                        <input type="number" step="0.0001" min="0" class="form-control form-control-sm base-qty-input" value="{{ abs($item->quantity) }}">
                                        <input type="hidden" name="quantity[]" class="base-qty-hidden" value="{{ $item->quantity }}">
                                    </td>
                                    <td><input type="number" step="0.01" name="unit_price[]" class="form-control form-control-sm unit-price" value="{{ $item->unit_price }}"></td>
                                    <td><input type="number" step="0.01" name="discount[]" class="form-control form-control-sm discount" value="{{ $item->discount }}"></td>
                                    <td>
                                        <span class="row-total text-negative">{{ number_format($item->sub_total, 2) }}</span>
                                        <input type="hidden" name="total_after_discount[]" class="row-total-hidden" value="{{ $item->sub_total }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" class="text-end"><b>Subtotal:</b></td>
                                <td><b id="subtotal">{{ number_format(abs($return->subtotal), 2) }}</b><input type="hidden" name="subtotal" id="subtotal_input" value="{{ abs($return->subtotal) }}"></td>
                            </tr>
                            <tr>
                                <td colspan="6" class="text-end"><b>VAT (%):</b></td>
                                <td><input type="number" step="0.01" min="0" name="vat_percentage" id="vat_percentage" class="form-control form-control-sm" value="{{ $return->vat_percentage }}"></td>
                            </tr>
                            <tr>
                                <td colspan="6" class="text-end"><b>VAT Amount:</b></td>
                                <td><b id="vat_amount">{{ number_format($return->vat_amount, 2) }}</b></td>
                            </tr>
                            <tr>
                                <td colspan="6" class="text-end"><b>Total Discount:</b></td>
                                <td><input type="number" step="0.01" min="0" name="total_discount" id="total_discount" class="form-control form-control-sm" value="{{ $return->total_discount }}"></td>
                            </tr>
                            <tr>
                                <td colspan="6" class="text-end"><b>Grand Total:</b></td>
                                <td><b id="grand_total">{{ number_format(abs($return->grand_total), 2) }}</b><input type="hidden" name="grand_total" id="grand_total_input" value="{{ abs($return->grand_total) }}"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <hr>
                <h5>Settlement</h5>
                <div class="row">
                    <div class="col-md-4">
                        <label>Refund Paid</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="total_refunded" name="total_refunded" value="{{ $return->total_refunded }}">
                    </div>
                    <div class="col-md-4">
                        <label>Refund Account</label>
                        <select class="form-control selectpicker" id="account_id" name="account_id">
                            <option value="">Select Account</option>
                            @foreach ($paymentAccounts as $acc)
                                <option value="{{ $acc->id }}" {{ $acc->id == $return->account_id ? 'selected' : '' }}>{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Credit to Customer</label>
                        <input type="text" class="form-control" id="credit_amount" readonly value="{{ $return->credit_amount }}">
                    </div>
                </div>
                <div class="mt-3">
                    <label>Narration</label>
                    <textarea name="narration" class="form-control" rows="2">{{ $return->narration }}</textarea>
                </div>
                <div class="mt-3">
                    <label>Document (Current: {{ $return->document ? basename($return->document) : 'None' }})</label>
                    <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.png">
                </div>
                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-success btn-lg">Update Return</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
@push('js')
<script>

    $(function() {
        function updateRowFromAlt($row) {
            const altInput = $row.find('.alt-qty-input').val().trim();
            const up = parseFloat($row.find('.unit-price').val()) || 0;
            const disc = parseFloat($row.find('.discount').val()) || 0;
            const cf = parseFloat($row.attr('data-cf')) || 1;
            const wf = parseFloat($row.attr('data-wf')) || 1;
            const bcf = parseFloat($row.attr('data-bcf')) || 1;
            const fromUom = $row.attr('data-from-uom');
            const toUom = $row.attr('data-to-uom');

            const baseQty = toBaseUnit(altInput, cf, wf, bcf, fromUom, toUom);
            const returnQty = -Math.abs(baseQty);
            const total = returnQty * up - disc;

            if (baseQty >= 0) {
                const altOut = toAlternativeUnit(Math.abs(baseQty), cf, wf, bcf, fromUom, toUom);
                $row.find('.base-qty-input').val(Math.abs(baseQty).toFixed(4));
                $row.find('.base-qty-hidden').val(returnQty.toFixed(4));
                $row.find('.alt-display-converted').text(altOut);
                $row.find('.row-total').text(total.toFixed(2));
                $row.find('.row-total-hidden').val(total.toFixed(2));
            } else {
                $row.find('.base-qty-input').val('0');
                $row.find('.base-qty-hidden').val('0');
                $row.find('.alt-display-converted').text('Invalid');
                $row.find('.row-total').text('0.00');
                $row.find('.row-total-hidden').val('0.00');
            }
            calcTotals();
        }

        function updateRowFromBase($row) {
            const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
            const up = parseFloat($row.find('.unit-price').val()) || 0;
            const disc = parseFloat($row.find('.discount').val()) || 0;
            const cf = parseFloat($row.attr('data-cf')) || 1;
            const wf = parseFloat($row.attr('data-wf')) || 1;
            const bcf = parseFloat($row.attr('data-bcf')) || 1;
            const fromUom = $row.attr('data-from-uom');
            const toUom = $row.attr('data-to-uom');

            const returnQty = -Math.abs(baseQty);
            const altOut = toAlternativeUnit(Math.abs(baseQty), cf, wf, bcf, fromUom, toUom);
            const total = returnQty * up - disc;

            $row.find('.alt-qty-input').val(altOut);
            $row.find('.alt-display-converted').text(altOut);
            $row.find('.base-qty-hidden').val(returnQty.toFixed(4));
            $row.find('.row-total').text(total.toFixed(2));
            $row.find('.row-total-hidden').val(total.toFixed(2));
            calcTotals();
        }

        function calcTotals() {
            let subtotal = 0;
            $('#return_table tbody tr').each(function() {
                subtotal += parseFloat($(this).find('.row-total').text()) || 0;
            });
            const vatPercent = parseFloat($('#vat_percentage').val()) || 0;
            const totalDiscount = parseFloat($('#total_discount').val()) || 0;
            const vatAmount = subtotal * (vatPercent / 100);
            const grandTotal = subtotal + vatAmount - totalDiscount;

            $('#subtotal').text(subtotal.toFixed(2));
            $('#subtotal_input').val(subtotal.toFixed(2));
            $('#vat_amount').text(vatAmount.toFixed(2));
            $('#grand_total').text(grandTotal.toFixed(2));
            $('#grand_total_input').val(grandTotal.toFixed(2));

            const refunded = parseFloat($('#total_refunded').val()) || 0;
            $('#credit_amount').val(Math.max(0, Math.abs(grandTotal) - refunded).toFixed(2));
        }

        $(document).on('input', '.alt-qty-input', function() {
            clearTimeout($(this).data('timer'));
            $(this).data('timer', setTimeout(() => updateRowFromAlt($(this).closest('tr')), 500));
        });
        $(document).on('input', '.base-qty-input, .unit-price, .discount', function() {
            updateRowFromBase($(this).closest('tr'));
        });
        $(document).on('input', '#vat_percentage, #total_discount, #total_refunded', calcTotals);
        calcTotals();
    });
</script>
@endpush
