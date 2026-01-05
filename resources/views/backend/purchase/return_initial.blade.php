{{-- resources/views/backend/purchase/return_single_page.blade.php --}}
@extends('layouts.main')

@section('title', 'Purchase Return')

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css" rel="stylesheet">
<style>
    .table td, .table th {
        vertical-align: middle;
    }
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    .item-row {
        transition: all 0.3s;
    }
    .item-row.removed {
        opacity: 0.5;
        background-color: #f8f9fa;
        text-decoration: line-through;
    }
</style>
@endpush

@section('content')
<div class="card mt-4">
    <div class="card-header bg-warning text-white d-flex justify-content-between align-items-center">
        <h4 class="card-title">Purchase Return</h4>
        <a href="{{ route('backend.purchase.return.index') }}" class="btn btn-light btn-sm">View Returns</a>
    </div>

    <div class="card-body">
        @include('backend.layouts.partials.message')

        <div class="row mb-4">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="purchase_search">Select Purchase <span class="text-danger">*</span></label>
                    <select id="purchase_search" class="form-control select2" style="width: 100%;">
                        <option value="">Search purchase by reference no or supplier...</option>
                        @if($selected_purchase)
                            <option value="{{ $selected_purchase->id }}" selected>
                                {{ $selected_purchase->reference_no }} - {{ $selected_purchase->supplier->name ?? '' }}
                            </option>
                        @endif
                    </select>
                </div>
            </div>
        </div>

        <form id="purchaseReturnForm" action="{{ route('backend.purchase.return.store') }}" method="POST" 
              style="{{ !$selected_purchase ? 'display: none;' : '' }}">
            @csrf

            <input type="hidden" id="original_purchase_id" name="original_purchase_id" value="{{ $selected_purchase->id ?? '' }}">
            <input type="hidden" id="supplier_id" name="supplier_id" value="{{ $supplier->id ?? '' }}">

            <div class="row mb-3">
                <div class="col-md-3 mb-3">
                    <label>Supplier</label>
                    <input type="text" class="form-control" id="supplier_name" value="{{ $supplier->name ?? '' }}" readonly>
                </div>

                <div class="col-md-3 mb-3">
                    <label for="branch_id">Branch <span class="text-danger">*</span></label>
                    <select class="form-control selectpicker" id="branch_id" name="branch_id" required>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" 
                                {{ ($selected_purchase->branch_id ?? '') == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3 mb-3">
                    <label for="return_date">Return Date <span class="text-danger">*</span></label>
                    <input type="date" id="return_date" name="return_date" class="form-control"
                           value="{{ old('return_date', date('Y-m-d')) }}" required>
                </div>

                <div class="col-md-3 mb-3">
                    <label for="reference_no">Reference No</label>
                    <input type="text" class="form-control" id="reference_no" name="reference_no"
                           value="{{ old('reference_no', 'RTN-' . ($selected_purchase->reference_no ?? '')) }}">
                </div>
            </div>

            <hr>

            <h5>Return Items</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="return_table">
                    <thead class="bg-light">
                        <tr>
                            <th width="25%">Product</th>
                            <th width="20%">Purchased Qty (Base)</th>
                            <th width="20%">Return Qty (Alt)</th>
                            <th width="15%">Return Qty (Base)</th>
                            <th width="10%">Unit Cost</th>
                            <th width="10%">Total</th>
                            <th width="5%">Action</th>
                        </tr>
                    </thead>
                    <tbody id="return_items_body">
                        @if($selected_purchase && count($purchase_items) > 0)
                            @foreach($purchase_items as $item)
                                @php
                                    $p = $item->product;
                                    $conv = $p->uomConversion ?? null;

                                    $baseUomName = $p->baseUom->name ?? 'UNIT';
                                    $intermediateUomName = $p->intermediateUom->name ?? 'PCS';
                                    $fromUomName = $conv->from_uom->name ?? 'BOX';

                                    $baseQty = $item->quantity;
                                    $cf = $conv->conversion_factor ?? 1;
                                    $wf = $conv->where_factor ?? 1;
                                    $bcf = $conv->base_conversion_factor ?? 1;

                                    $alt_display = number_format($baseQty, 4) . ' ' . $baseUomName;
                                    $initial_alt_return_display = "0 {$fromUomName} 0 {$intermediateUomName}";

                                    if ($cf && $wf && $bcf && $cf > 0) {
                                        $intermediateQuantity = ($baseQty * $wf) / $bcf;
                                        $fromUomCount = floor($intermediateQuantity / $cf);
                                        $toUomCount = round(fmod($intermediateQuantity, $cf), 2);

                                        $alt_parts = [];
                                        if ($fromUomCount > 0) {
                                            $alt_parts[] = "{$fromUomCount} {$fromUomName}";
                                        }
                                        if ($toUomCount > 0 || count($alt_parts) === 0) {
                                            $formatted_to_uom_count = $toUomCount == floor($toUomCount) ? (int) $toUomCount : number_format($toUomCount, 2);
                                            $alt_parts[] = "{$formatted_to_uom_count} {$intermediateUomName}";
                                        }
                                        $alt_display = implode(' ', $alt_parts);
                                    }
                                @endphp
                                <tr class="item-row" data-product-id="{{ $p->id }}"
                                    data-conversion-factor="{{ $cf }}"
                                    data-where-factor="{{ $wf }}"
                                    data-base-conversion-factor="{{ $bcf }}"
                                    data-base-unit-cost="{{ $item->unit_cost }}"
                                    data-base-uom="{{ $baseUomName }}"
                                    data-from-uom="{{ $fromUomName }}"
                                    data-intermediate-uom="{{ $intermediateUomName }}">
                                    <td>
                                        {{ $p->name }}
                                        <input type="hidden" name="product_id[]" value="{{ $p->id }}">
                                    </td>
                                    <td>
                                        {{ number_format($item->quantity, 4) }} {{ $baseUomName }}
                                        <br>
                                        <small class="text-info">{{ $alt_display }}</small>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm alt-qty-input"
                                               placeholder="e.g., 2 {{ $fromUomName }} 5 {{ $intermediateUomName }}"
                                               value="{{ $initial_alt_return_display }}">
                                        <small class="text-muted">
                                            Format: N {{ $fromUomName }} M {{ $intermediateUomName }}
                                        </small>
                                        <br>
                                        <small class="text-success alt-display-converted">{{ $initial_alt_return_display }}</small>
                                    </td>
                                    <td>
                                        <input type="number" step="0.0001" min="0"
                                               class="form-control form-control-sm base-qty-input" value="0.0000">
                                        <input type="hidden" name="quantity[]" class="base-qty-hidden" value="0">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm unit-cost"
                                               name="unit_cost[]" value="{{ number_format($item->unit_cost, 4, '.', '') }}"
                                               step="0.0001">
                                    </td>
                                    <td><span class="row-total">0.00</span></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-danger remove-item">
                                            <i class="ti ti-close"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr id="no_items_row">
                                <td colspan="7" class="text-center text-muted">
                                    Please select a purchase to load items
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="5" class="text-end"><b>Subtotal:</b></td>
                            <td><b id="subtotal">0.00</b>
                                <input type="hidden" name="subtotal" id="subtotal_input" value="0.00">
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <hr>

            <h5>Settlement</h5>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="total_refunded">Refund Received</label>
                    <input type="number" class="form-control" id="total_refunded" name="total_refunded"
                           value="0.00" step="0.01" min="0">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="account_id">Refund Account</label>
                    <select class="form-control selectpicker" id="account_id" name="account_id">
                        <option value="">Select Account</option>
                        @foreach ($payment_accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="credit_amount">Credit to Supplier</label>
                    <input type="text" class="form-control" id="credit_amount" name="credit_amount"
                           value="0.00" readonly>
                    <small class="text-muted">Return Value - Refunded Amount</small>
                </div>
            </div>

            <div class="mb-3">
                <label for="narration">Remarks</label>
                <textarea class="form-control" name="narration" rows="2">{{ old('narration') }}</textarea>
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-success btn-lg">
                    <i class="fas fa-check-circle"></i> Complete Return
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script>
$(function() {
    // Initialize select2 for purchase search
    $('#purchase_search').select2({
        placeholder: 'Search purchase by reference no or supplier...',
        ajax: {
            url: '{{ route("backend.purchase.return.get.purchases") }}',
            dataType: 'json',
            delay: 250,
            data: function (params) {
                return {
                    search: params.term
                };
            },
            processResults: function (data) {
                return {
                    results: data.results
                };
            },
            cache: true
        }
    });
    
    // Handle purchase selection
    $('#purchase_search').on('select2:select', function (e) {
        const purchaseId = e.params.data.id;
        
        // Show loading
        $('#return_items_body').html('<tr><td colspan="7" class="text-center">Loading items...</td></tr>');
        $('#purchaseReturnForm').hide();
        
        // Load purchase items
        $.ajax({
            url: '{{ route("backend.purchase.return.get.purchase.items", ":id") }}'.replace(':id', purchaseId),
            type: 'GET',
            success: function(response) {
                // Update hidden inputs
                $('#original_purchase_id').val(response.purchase.id);
                $('#supplier_id').val(response.purchase.supplier_id);
                $('#supplier_name').val(response.purchase.supplier_name);
                $('#reference_no').val('RTN-' + response.purchase.reference_no);
                
                // Update branch select
                $('#branch_id').val(response.purchase.branch_id);
                $('#branch_id').selectpicker('refresh');
                
                // Build items table
                let itemsHtml = '';
                response.items.forEach(function(item) {
                    itemsHtml += `
                    <tr class="item-row" data-product-id="${item.product_id}"
                        data-conversion-factor="${item.conversion_factor}"
                        data-where-factor="${item.where_factor}"
                        data-base-conversion-factor="${item.base_conversion_factor}"
                        data-base-unit-cost="${item.unit_cost}"
                        data-base-uom="${item.base_uom}"
                        data-from-uom="${item.from_uom}"
                        data-intermediate-uom="${item.intermediate_uom}">
                        <td>
                            ${item.product_name}
                            <input type="hidden" name="product_id[]" value="${item.product_id}">
                        </td>
                        <td>
                            ${item.purchased_qty} ${item.base_uom}
                            <br>
                            <small class="text-info">${item.purchased_qty_display}</small>
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm alt-qty-input"
                                   placeholder="e.g., 2 ${item.from_uom} 5 ${item.intermediate_uom}"
                                   value="0 ${item.from_uom} 0 ${item.intermediate_uom}">
                            <small class="text-muted">
                                Format: N ${item.from_uom} M ${item.intermediate_uom}
                            </small>
                            <br>
                            <small class="text-success alt-display-converted">0 ${item.from_uom} 0 ${item.intermediate_uom}</small>
                        </td>
                        <td>
                            <input type="number" step="0.0001" min="0" max="${item.max_return_qty}"
                                   class="form-control form-control-sm base-qty-input" value="0.0000">
                            <input type="hidden" name="quantity[]" class="base-qty-hidden" value="0">
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm unit-cost"
                                   name="unit_cost[]" value="${item.unit_cost}" step="0.0001">
                        </td>
                        <td><span class="row-total">0.00</span></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger remove-item">
                                <i class="ti ti-trash"></i>
                            </button>
                        </td>
                    </tr>
                    `;
                });
                
                $('#return_items_body').html(itemsHtml);
                $('#purchaseReturnForm').show();
                
                // Initialize new rows
                initRowEvents();
                calcTotals();
            },
            error: function(xhr) {
                alert('Error loading purchase items');
                $('#return_items_body').html('<tr><td colspan="7" class="text-center text-danger">Error loading items</td></tr>');
            }
        });
    });
    
    // Unit conversion functions
    function toBaseUnit(altString, cf, wf, bcf, fromUom, toUom) {
        if (!altString || altString.trim() === '') return 0;
        
        const regex = new RegExp(`(\\d+(?:\\.\\d+)?)\\s*${fromUom}?\\s*(\\d+(?:\\.\\d+)?)?\\s*${toUom}?`);
        const match = altString.match(regex);
        
        if (!match) return 0;
        
        const fromQty = parseFloat(match[1] || 0);
        const toQty = parseFloat(match[2] || 0);
        
        // Convert to base unit
        const intermediateQty = (fromQty * cf) + toQty;
        const baseQty = (intermediateQty * bcf) / wf;
        
        return baseQty;
    }
    
    function toAlternativeUnit(baseQty, cf, wf, bcf, fromUom, toUom) {
        if (!baseQty || baseQty <= 0) return `0 ${fromUom} 0 ${toUom}`;
        
        const intermediateQty = (baseQty * wf) / bcf;
        const fromQty = Math.floor(intermediateQty / cf);
        const toQty = intermediateQty % cf;
        
        const formattedToQty = toQty === Math.floor(toQty) ? parseInt(toQty) : toQty.toFixed(2);
        
        return `${fromQty} ${fromUom} ${formattedToQty} ${toUom}`;
    }
    
    // Initialize row events
    function initRowEvents() {
        // Remove item button
        $('.remove-item').off('click').on('click', function() {
            const $row = $(this).closest('tr');
            $row.toggleClass('removed');
            
            // Disable inputs when removed
            $row.find('input').prop('disabled', function(i, val) {
                return !val;
            });
            
            // Set quantity to 0 when removed
            if ($row.hasClass('removed')) {
                $row.find('.base-qty-input').val('0.0000');
                $row.find('.base-qty-hidden').val('0');
                $row.find('.alt-qty-input').val('0 ' + $row.data('from-uom') + ' 0 ' + $row.data('intermediate-uom'));
                $row.find('.alt-display-converted').text('0 ' + $row.data('from-uom') + ' 0 ' + $row.data('intermediate-uom'));
                $row.find('.row-total').text('0.00');
            }
            
            calcTotals();
        });
        
        // Alternative qty input
        $('.alt-qty-input').off('input').on('input', function() {
            const $row = $(this).closest('tr');
            updateRowFromAlternative($row);
        });
        
        // Base qty input
        $('.base-qty-input').off('input').on('input', function() {
            const $row = $(this).closest('tr');
            updateRowFromBase($row);
        });
        
        // Unit cost input
        $('.unit-cost').off('input').on('input', function() {
            const $row = $(this).closest('tr');
            const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
            const uc = parseFloat($(this).val()) || 0;
            const total = baseQty * uc;
            
            $row.find('.row-total').text(total.toFixed(2));
            calcTotals();
        });
    }
    
    function updateRowFromAlternative($row) {
        if ($row.hasClass('removed')) return;
        
        const altInput = $row.find('.alt-qty-input').val();
        const uc = parseFloat($row.find('.unit-cost').val()) || 0;
        
        const cf = parseFloat($row.data('conversion-factor')) || 1;
        const wf = parseFloat($row.data('where-factor')) || 1;
        const bcf = parseFloat($row.data('base-conversion-factor')) || 1;
        const fromUom = $row.data('from-uom');
        const toUom = $row.data('intermediate-uom');
        
        // Convert to base
        const baseQty = toBaseUnit(altInput, cf, wf, bcf, fromUom, toUom);
        
        // Convert back to alt for display
        const altOutput = toAlternativeUnit(baseQty, cf, wf, bcf, fromUom, toUom);
        
        // Update
        $row.find('.base-qty-input').val(baseQty.toFixed(4));
        $row.find('.base-qty-hidden').val(baseQty.toFixed(4));
        $row.find('.alt-qty-input').val(altOutput);
        $row.find('.alt-display-converted').text(altOutput);
        
        const total = baseQty * uc;
        $row.find('.row-total').text(total.toFixed(2));
        
        calcTotals();
    }
    
    function updateRowFromBase($row) {
        if ($row.hasClass('removed')) return;
        
        const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
        const uc = parseFloat($row.find('.unit-cost').val()) || 0;
        
        const cf = parseFloat($row.data('conversion-factor')) || 1;
        const wf = parseFloat($row.data('where-factor')) || 1;
        const bcf = parseFloat($row.data('base-conversion-factor')) || 1;
        const fromUom = $row.data('from-uom');
        const toUom = $row.data('intermediate-uom');
        
        // Convert to alt
        const altOutput = toAlternativeUnit(baseQty, cf, wf, bcf, fromUom, toUom);
        
        // Update
        $row.find('.alt-qty-input').val(altOutput);
        $row.find('.alt-display-converted').text(altOutput);
        $row.find('.base-qty-hidden').val(baseQty.toFixed(4));
        
        const total = baseQty * uc;
        $row.find('.row-total').text(total.toFixed(2));
        
        calcTotals();
    }
    
    function calcTotals() {
        let subtotal = 0;
        $('.item-row').each(function() {
            if (!$(this).hasClass('removed')) {
                subtotal += parseFloat($(this).find('.row-total').text()) || 0;
            }
        });
        
        $('#subtotal').text(subtotal.toFixed(2));
        $('#subtotal_input').val(subtotal.toFixed(2));
        updateCredit(subtotal);
    }
    
    function updateCredit(subtotal) {
        const refunded = parseFloat($('#total_refunded').val()) || 0;
        const credit = Math.max(0, subtotal - refunded);
        $('#credit_amount').val(credit.toFixed(2));
    }
    
    // Initialize existing rows if any
    @if($selected_purchase && count($purchase_items) > 0)
        initRowEvents();
        calcTotals();
    @endif
    
    // Refund amount input
    $('#total_refunded').on('input', function() {
        updateCredit(parseFloat($('#subtotal_input').val()) || 0);
    });
    
    // Form validation
    $('#purchaseReturnForm').on('submit', function(e) {
        let hasReturnItems = false;
        $('.item-row').each(function() {
            if (!$(this).hasClass('removed')) {
                const qty = parseFloat($(this).find('.base-qty-input').val()) || 0;
                if (qty > 0) {
                    hasReturnItems = true;
                }
            }
        });
        
        if (!hasReturnItems) {
            e.preventDefault();
            alert('Please add at least one item to return.');
        }
    });
});
</script>
@endpush