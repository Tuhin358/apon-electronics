@extends('layouts.main')

@section('title', 'Create Sale Return')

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
            <h4 class="card-title">Create Sale Return</h4>
            <a href="{{ route('backend.sale_returns.index') }}" class="btn btn-light btn-sm">Back</a>
        </div>

        <div class="card-body">
            @include('backend.layouts.partials.message')

            @if (!$sale)
                <!-- Step 1: Select Sale -->
                <form action="{{ route('backend.sale_returns.create') }}" method="GET">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="sale_id">Select Sale <span class="text-danger">*</span></label>
                            <select class="form-control selectpicker" id="sale_id" name="sale_id" data-live-search="true"
                                required>
                                <option value="">Select a Sale</option>
                                @foreach ($sales as $s)
                                    <option value="{{ $s->id }}" {{ old('sale_id') == $s->id ? 'selected' : '' }}>
                                        {{ $s->reference_no }} - {{ $s->customer->name }}
                                        ({{ $s->sale_date }})
                                    </option>
                                @endforeach
                            </select>
                            @error('sale_id')
                                <span class="text-danger">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" class="btn btn-primary">Proceed</button>
                    </div>
                </form>
            @else
                <!-- Step 2: Return Form -->
                <form id="saleReturnForm" action="{{ route('backend.sale_returns.store') }}" method="POST"
                    enctype="multipart/form-data">
                    @csrf

                    <input type="hidden" name="original_sale_id" value="{{ $sale->id }}">
                    <input type="hidden" name="customer_id" value="{{ $sale->customer->id }}">

                    <div class="row mb-3">
                        <div class="col-md-3 mb-3">
                            <label>Customer</label>
                            <input type="text" class="form-control" value="{{ $sale->customer->name }}" readonly>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="branch_id">Branch <span class="text-danger">*</span></label>
                            <select class="form-control selectpicker" id="branch_id" name="branch_id" required>
                                @foreach (\App\Models\branch\Branch::all() as $branch)
                                    <option value="{{ $branch->id }}"
                                        {{ $sale->branch_id == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="sale_date">Return Date <span class="text-danger">*</span></label>
                            <input type="date" id="sale_date" name="sale_date" class="form-control"
                                value="{{ old('sale_date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="reference_no">Reference No</label>
                            <input type="text" class="form-control" id="reference_no" name="reference_no"
                                value="{{ old('reference_no', 'SR-' . $sale->reference_no) }}">
                        </div>
                    </div>

                    <hr>

                    <h5>Return Items</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="return_table">
                            <thead class="bg-light">
                                <tr>
                                    <th width="25%">Product</th>
                                    <th width="15%">Sold Qty (Base)</th>
                                    <th width="30%">Return Qty (Alt)</th>
                                    <th width="15%">Return Qty (Base)</th>
                                    <th width="10%">Unit Price</th>
                                    <th width="10%">Discount</th>
                                    <th width="10%">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($sale->saleItems as $item)
                                    @php
                                        $p = $item->product;
                                        $conv = $p->uomConversion;
                                        $baseUomName = $p->baseUom->name ?? 'UNIT';
                                        $intermediateUomName = $p->intermediateUom->name ?? 'PCS';
                                        $fromUomName = $conv->fromUom->name ?? 'BOX';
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
                                                $formatted_to_uom_count =
                                                    $toUomCount == floor($toUomCount)
                                                        ? (int) $toUomCount
                                                        : number_format($toUomCount, 2);
                                                $alt_parts[] = "{$formatted_to_uom_count} {$intermediateUomName}";
                                            }
                                            $alt_display = implode(' ', $alt_parts);
                                        }
                                    @endphp
                                    <tr data-product-id="{{ $p->id }}"
                                        data-conversion-factor="{{ $conv->conversion_factor ?? 1 }}"
                                        data-where-factor="{{ $conv->where_factor ?? 1 }}"
                                        data-base-conversion-factor="{{ $conv->base_conversion_factor ?? 1 }}"
                                        data-base-unit-price="{{ $item->unit_price }}" data-base-uom="{{ $baseUomName }}"
                                        data-from-uom="{{ $fromUomName }}"
                                        data-intermediate-uom="{{ $intermediateUomName }}">
                                        <td>
                                            {{ $p->name }}
                                            <input type="hidden" name="product_id[]" value="{{ $p->id }}">
                                            <input type="hidden" name="sale_item_id[]" value="{{ $item->id }}">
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
                                                Input Format: N {{ $fromUomName }} M {{ $intermediateUomName }}
                                            </small>
                                            <br>
                                            <small
                                                class="text-success alt-display-converted">{{ $initial_alt_return_display }}</small>
                                        </td>
                                        <td>
                                            <input type="number" step="0.0001" min="0"
                                                class="form-control form-control-sm base-qty-input" value="0.0000">
                                            <input type="hidden" name="quantity[]" class="base-qty-hidden"
                                                value="0">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm unit-price"
                                                name="unit_price[]"
                                                value="{{ number_format($item->unit_price, 2, '.', '') }}"
                                                step="0.01">
                                        </td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm discount"
                                                name="discount[]" value="0.00" step="0.01" min="0">
                                        </td>
                                        <td><span class="row-total">0.00</span>
                                            <input type="hidden" name="total_after_discount[]" class="row-total-hidden"
                                                value="0">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="text-end"><b>Subtotal:</b></td>
                                    <td><b id="subtotal">0.00</b>
                                        <input type="hidden" name="subtotal" id="subtotal_input" value="0.00">
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6" class="text-end"><b>VAT (%):</b></td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm" name="vat_percentage"
                                            id="vat_percentage" value="{{ old('vat_percentage', 0) }}" step="0.01"
                                            min="0">
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6" class="text-end"><b>VAT Amount:</b></td>
                                    <td><b id="vat_amount">0.00</b>
                                        <input type="hidden" name="vat_amount" id="vat_amount_input" value="0.00">
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6" class="text-end"><b>Total Discount:</b></td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm" name="total_discount"
                                            id="total_discount" value="{{ old('total_discount', 0) }}" step="0.01"
                                            min="0">
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="6" class="text-end"><b>Grand Total:</b></td>
                                    <td><b id="grand_total">0.00</b>
                                        <input type="hidden" name="grand_total" id="grand_total_input" value="0.00">
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <hr>

                    <h5>Settlement</h5>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="total_refunded">Refund Paid</label>
                            <input type="number" class="form-control" id="total_refunded" name="total_refunded"
                                value="0.00" step="0.01" min="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="account_id">Refund Account</label>
                            <select class="form-control selectpicker" id="account_id" name="account_id">
                                <option value="">Select Account</option>
                                @foreach ($paymentAccounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="credit_amount">Credit to Customer</label>
                            <input type="text" class="form-control" id="credit_amount" name="credit_amount"
                                value="0.00" readonly>
                            <small class="text-muted">Grand Total - Refunded Amount</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="narration">Remarks</label>
                        <textarea class="form-control" name="narration" rows="2">{{ old('narration') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label for="document">Document (PDF/JPG/PNG)</label>
                        <input type="file" class="form-control" name="document" id="document"
                            accept=".pdf,.jpg,.png">
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-check-circle"></i> Complete Return
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection




@push('js')
    <script>
        $(function() {
            $('.selectpicker').selectpicker();

            // Core Unit Conversion Functions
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


            // Row Update Logic
            function getRowData($row) {
                return {
                    cf: parseFloat($row.attr('data-conversion-factor')) || 1,
                    wf: parseFloat($row.attr('data-where-factor')) || 1,
                    bcf: parseFloat($row.attr('data-base-conversion-factor')) || 1,
                    fromUom: $row.attr('data-from-uom'),
                    toUom: $row.attr('data-intermediate-uom')
                };
            }

            function updateRowFromAlternative($row) {
                const altInput = $row.find('.alt-qty-input').val().trim();
                const up = parseFloat($row.find('.unit-price').val()) || 0;
                const discount = parseFloat($row.find('.discount').val()) || 0;
                const data = getRowData($row);

                // Convert to base quantity (positive, as input is absolute)
                const baseQty = toBaseUnit(altInput, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);
                // For returns, use negative quantity
                const returnQty = -Math.abs(baseQty);
                const altOutput = toAlternativeUnit(Math.abs(baseQty), data.cf, data.wf, data.bcf, data.fromUom,
                    data.toUom);
                const total = returnQty * up - discount;

                // Update UI only if input is valid
                if (baseQty >= 0) {
                    $row.find('.base-qty-input').val(Math.abs(baseQty).toFixed(4)); // Display positive
                    $row.find('.base-qty-hidden').val(returnQty.toFixed(4)); // Store negative
                    $row.find('.alt-display-converted').text(altOutput);
                    $row.find('.row-total').text(total.toFixed(2));
                    $row.find('.row-total-hidden').val(total.toFixed(2));
                } else {
                    $row.find('.alt-display-converted').text('Invalid input');
                }

                calcTotals();
            }

            function updateRowFromBase($row) {
                const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
                const up = parseFloat($row.find('.unit-price').val()) || 0;
                const discount = parseFloat($row.find('.discount').val()) || 0;
                const data = getRowData($row);

                // For returns, use negative quantity
                const returnQty = -Math.abs(baseQty);
                const altOutput = toAlternativeUnit(Math.abs(baseQty), data.cf, data.wf, data.bcf, data.fromUom,
                    data.toUom);
                const total = returnQty * up - discount;

                $row.find('.alt-qty-input').val(altOutput);
                $row.find('.alt-display-converted').text(altOutput);
                $row.find('.base-qty-hidden').val(returnQty.toFixed(4));
                $row.find('.row-total').text(total.toFixed(2));
                $row.find('.row-total-hidden').val(total.toFixed(2));

                calcTotals();
            }

            function calcTotals() {
                let subtotal = 0;
                $('#return_table tbody tr').each(function() {
                    const currentRowTotal = parseFloat($(this).find('.row-total').text()) || 0;
                    subtotal += currentRowTotal;
                });

                const vatPercentage = parseFloat($('#vat_percentage').val()) || 0;
                const totalDiscount = parseFloat($('#total_discount').val()) || 0;
                const vatAmount = subtotal * (vatPercentage / 100);
                const grandTotal = subtotal + vatAmount - totalDiscount;

                $('#subtotal').text(subtotal.toFixed(2));
                $('#subtotal_input').val(subtotal.toFixed(2));
                $('#vat_amount').text(vatAmount.toFixed(2));
                $('#vat_amount_input').val(vatAmount.toFixed(2));
                $('#grand_total').text(grandTotal.toFixed(2));
                $('#grand_total_input').val(grandTotal.toFixed(2));

                updateCredit(grandTotal);
            }

            function updateCredit(grandTotal) {
                const refunded = parseFloat($('#total_refunded').val()) || 0;
                const credit = Math.max(0, Math.abs(grandTotal) - refunded);
                $('#credit_amount').val(credit.toFixed(2));
            }

            // Event Handlers
            $(document).on('input', '.alt-qty-input', function(e) {
                const $row = $(this).closest('tr');
                // Delay update to allow typing
                clearTimeout($(this).data('timer'));
                $(this).data('timer', setTimeout(() => {
                    updateRowFromAlternative($row);
                }, 500));
            });

            $(document).on('input', '.base-qty-input', function() {
                const $row = $(this).closest('tr');
                updateRowFromBase($row);
            });

            $(document).on('input', '.unit-price, .discount', function() {
                const $row = $(this).closest('tr');
                updateRowFromBase($row);
            });

            $(document).on('input', '#vat_percentage, #total_discount', function() {
                calcTotals();
            });

            $('#total_refunded').on('input', function() {
                updateCredit(parseFloat($('#grand_total_input').val()) || 0);
            });

            calcTotals();
        });
    </script>
@endpush
