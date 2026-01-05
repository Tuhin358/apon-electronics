{{-- resources/views/backend/purchase/return_form.blade.php --}}
@extends('layouts.main')

@section('title', 'Purchase Return')

@push('css')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css"
        rel="stylesheet">
    <style>
        .table td,
        .table th {
            vertical-align: middle;
        }
    </style>
@endpush

@section('content')
    <div class="card mt-4">
        <div class="card-header bg-warning text-white d-flex justify-content-between align-items-center">
            <h4 class="card-title">Purchase Return - Ref: {{ $original_purchase->reference_no }}</h4>
            <a href="{{ route('backend.purchase.index') }}" class="btn btn-light btn-sm">Back</a>
        </div>

        <div class="card-body">
            @include('backend.layouts.partials.message')

            <form id="purchaseReturnForm" action="{{ route('backend.purchase.return.store') }}" method="POST">
                @csrf

                <input type="hidden" name="original_purchase_id" value="{{ $original_purchase->id }}">
                <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">

                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label>Supplier</label>
                        <input type="text" class="form-control" value="{{ $supplier->name }}" readonly>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="branch_id">Branch <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}"
                                    {{ $original_purchase->branch_id == $branch->id ? 'selected' : '' }}>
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
                            value="{{ old('reference_no', 'RTN-' . $original_purchase->reference_no) }}">
                    </div>
                </div>

                <hr>

                <h5>Return Items</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="return_table">
                        <thead class="bg-light">
                            <tr>
                                <th width="25%">Product</th>
                                <th width="15%">Purchased Qty (Base)</th>
                                <th width="30%">Return Qty (Alt)</th>
                                <th width="15%">Return Qty (Base)</th>
                                <th width="10%">Unit Cost</th>
                                <th width="10%">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchase_items as $item)
                                @php
                                    $p = $item->product;
                                    $conv = $p->uomConversion;

                                    // Set default names if UOM is null, for safety
                                    $baseUomName = $p->baseUom->name ?? 'UNIT';
                                    $intermediateUomName = $p->intermediateUom->name ?? 'PCS';
                                    $fromUomName = $conv->from_uom->name ?? 'BOX';

                                    // --- PHP Logic to calculate Alternative Display for Purchased Qty (Default 0 0) ---
                                    $baseQty = $item->quantity;
                                    $cf = $conv->conversion_factor ?? 1;
                                    $wf = $conv->where_factor ?? 1;
                                    $bcf = $conv->base_conversion_factor ?? 1;

                                    $alt_display = number_format($baseQty, 4) . ' ' . $baseUomName;
                                    $initial_alt_return_display = "0 {$fromUomName} 0 {$intermediateUomName}"; // For initial return 0,0

                                    if ($cf && $wf && $bcf && $cf > 0) {
                                        $intermediateQuantity = ($baseQty * $wf) / $bcf;
                                        $fromUomCount = floor($intermediateQuantity / $cf);
                                        $toUomCount = round(fmod($intermediateQuantity, $cf), 2);

                                        $alt_parts = [];
                                        if ($fromUomCount > 0) {
                                            $alt_parts[] = "{$fromUomCount} {$fromUomName}";
                                        }
                                        if ($toUomCount > 0 || count($alt_parts) === 0) {
                                            $formatted_to_uom_count =
                                                $toUomCount == floor($toUomCount)
                                                    ? (int) $toUomCount
                                                    : number_format($toUomCount, 2);
                                            $alt_parts[] = "{$formatted_to_uom_count} {$intermediateUomName}";
                                        }
                                        $alt_display = implode(' ', $alt_parts);
                                    }
                                    // --- End PHP Logic ---
                                @endphp
                                <tr data-product-id="{{ $p->id }}"
                                    data-conversion-factor="{{ $conv->conversion_factor ?? 1 }}"
                                    data-where-factor="{{ $conv->where_factor ?? 1 }}"
                                    data-base-conversion-factor="{{ $conv->base_conversion_factor ?? 1 }}"
                                    data-base-unit-cost="{{ $item->unit_cost }}" data-base-uom="{{ $baseUomName }}"
                                    data-from-uom="{{ $fromUomName }}"
                                    data-intermediate-uom="{{ $intermediateUomName }}">
                                    <td>
                                        {{ $p->name }}
                                        <input type="hidden" name="product_id[]" value="{{ $p->id }}">
                                    </td>
                                    <td>
                                        {{ number_format($item->quantity, 4) }} {{ $baseUomName }}
                                        <br>
                                        <small class="text-info">**{{ $alt_display }}**</small>
                                    </td>
                                    <td>
                                        {{-- ALTERNATIVE QUANTITY INPUT/DISPLAY (Now accepts '2 Box 5 Pcs' format) --}}
                                        <input type="text" class="form-control form-control-sm alt-qty-input"
                                            placeholder="e.g., 2 {{ $fromUomName }} 5 {{ $intermediateUomName }}"
                                            value="{{ $initial_alt_return_display }}">
                                        <small class="text-muted">
                                            Input Format: N {{ $fromUomName }} M {{ $intermediateUomName }}
                                        </small>
                                        {{-- কনভার্টেড Alt Qty ডিসপ্লে --}}
                                        <br>
                                        <small
                                            class="text-success alt-display-converted">{{ $initial_alt_return_display }}</small>
                                    </td>
                                    <td>
                                        {{-- BASE QUANTITY INPUT/DISPLAY --}}
                                        <input type="number" step="0.0001" min="0"
                                            class="form-control form-control-sm base-qty-input" value="0.0000">
                                        {{-- BASE QUANTITY (Hidden input for form submission) --}}
                                        <input type="hidden" name="quantity[]" class="base-qty-hidden" value="0">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm unit-cost"
                                            name="unit_cost[]" value="{{ number_format($item->unit_cost, 4, '.', '') }}"
                                            step="0.0001">
                                    </td>
                                    <td><span class="row-total">0.00</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-end"><b>Subtotal:</b></td>
                                <td><b id="subtotal">0.00</b>
                                    <input type="hidden" name="subtotal" id="subtotal_input" value="0.00">
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <hr>

                {{-- Settlement Details --}}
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
    <script>
        $(function() {
            $('.selectpicker').selectpicker();

            // ----------------------------------------------------------------------
            // CORE UNIT CONVERSION FUNCTIONS (Two-Way)
            // ----------------------------------------------------------------------

            // Simple number formatting helper
            function number_format(number, decimals, decPoint = '.', thousandsSep = ',') {
                number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
                const n = !isFinite(+number) ? 0 : +number;
                const prec = !isFinite(+decimals) ? 0 : Math.abs(decimals);
                const sep = (typeof thousandsSep === 'undefined') ? ',' : thousandsSep;
                const dec = (typeof decPoint === 'undefined') ? '.' : decPoint;
                let s = '';

                const toFixedFix = function(n, prec) {
                    const k = Math.pow(10, prec);
                    return '' + (Math.round(n * k) / k)
                        .toFixed(prec);
                };

                s = (prec ? toFixedFix(n, prec) : '' + Math.round(n))
                    .split('.');
                if (s[0].length > 3) {
                    s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
                }
                if ((s[1] || '').length < prec) {
                    s[1] = s[1] || '';
                    s[1] += new Array(prec - s[1].length + 1)
                        .join('0');
                }
                return s.join(dec);
            }


            // ----------------------------------------------------------------------
            // ROW UPDATE LOGIC
            // ----------------------------------------------------------------------

            // Reads data attributes from the row
            function getRowData($row) {
                return {
                    cf: parseFloat($row.attr('data-conversion-factor')) || 1,
                    wf: parseFloat($row.attr('data-where-factor')) || 1,
                    bcf: parseFloat($row.attr('data-base-conversion-factor')) || 1,
                    fromUom: $row.attr('data-from-uom'),
                    toUom: $row.attr('data-intermediate-uom')
                };
            }

            // Triggered when Alternative Qty changes
            function updateRowFromAlternative($row) {
                const altInput = $row.find('.alt-qty-input').val();
                const uc = parseFloat($row.find('.unit-cost').val()) || 0;
                const data = getRowData($row);

                // 1. Convert Alt Input to Base Qty
                const baseQty = toBaseUnit(altInput, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);

                // 2. Convert Base Qty back to Alt Display/Input Format
                const altOutput = toAlternativeUnit(baseQty, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);

                // 3. Calculate Row Total
                const total = baseQty * uc;

                // 4. Update Base Qty Display/Hidden
                $row.find('.base-qty-input').val(baseQty.toFixed(4));
                $row.find('.base-qty-hidden').val(baseQty.toFixed(4));

                // 5. Update Alt Input FIELD (Set the canonical '2 Box 5 Pcs' format)
                $row.find('.alt-qty-input').val(altOutput);

                // 6. Update Alt Display (Set the canonical '2 Box 5 Pcs' format)
                $row.find('.alt-display-converted').text(altOutput);

                // 7. Update Total
                $row.find('.row-total').text(total.toFixed(2));

                calcTotals();
            }

            // Triggered when Base Qty changes (Base -> Alt Input/Display)
            function updateRowFromBase($row) {
                const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
                const uc = parseFloat($row.find('.unit-cost').val()) || 0;
                const data = getRowData($row);

                // 1. Convert Base Qty to Alternative Qty (for INPUT & DISPLAY: "1 Box 5 Pcs")
                const altOutput = toAlternativeUnit(baseQty, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);

                // 2. Calculate Row Total
                const total = baseQty * uc;

                // 3. Update Alternative Qty Input FIELD (The final requirement)
                $row.find('.alt-qty-input').val(altOutput);

                // 4. Update Alternative Qty Display
                $row.find('.alt-display-converted').text(altOutput);

                // 5. Update Base Qty Hidden
                $row.find('.base-qty-hidden').val(baseQty.toFixed(4));

                // 6. Update Total
                $row.find('.row-total').text(total.toFixed(2));

                calcTotals();
            }

            // ----------------------------------------------------------------------
            // GRAND TOTALS LOGIC
            // ----------------------------------------------------------------------

            function calcTotals() {
                let subtotal = 0;
                $('#return_table tbody tr').each(function() {
                    const currentRowTotal = parseFloat($(this).find('.row-total').text()) || 0;
                    subtotal += currentRowTotal;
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

            // ----------------------------------------------------------------------
            // EVENT HANDLERS
            // ----------------------------------------------------------------------

            // 1. Alternative Qty Input (Alt -> Base, and updates Alt Input/Display to canonical format)
            $(document).on('input', '.alt-qty-input', function() {
                const $row = $(this).closest('tr');
                updateRowFromAlternative($row);
            });

            // 2. Base Qty Input (Base -> Alt Input/Display)
            $(document).on('input', '.base-qty-input', function() {
                const $row = $(this).closest('tr');
                updateRowFromBase($row);
            });

            // 3. Unit Cost Input (Affects Total)
            $(document).on('input', '.unit-cost', function() {
                const $row = $(this).closest('tr');
                // Calculate total based on current Base Qty and new Unit Cost
                const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
                const uc = parseFloat($(this).val()) || 0;
                const total = baseQty * uc;

                $row.find('.row-total').text(total.toFixed(2));
                calcTotals();
            });

            // 4. Refunded Amount Input (Affects Credit)
            $('#total_refunded').on('input', function() {
                updateCredit(parseFloat($('#subtotal_input').val()) || 0);
            });

            // Initial calculation on page load
            calcTotals();
        });
    </script>
@endpush
