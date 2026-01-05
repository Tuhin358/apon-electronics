@extends('layouts.main')

@section('title', 'Edit Sale')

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
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="card-title">Edit Sale - Ref: {{ $sale->reference_no }}</h4>
            <a href="{{ route('backend.sales.index') }}" class="btn btn-light btn-sm">Back to List</a>
        </div>
        <div class="card-body">
            <form action="{{ route('backend.sales.update', $sale->id) }}" method="POST" enctype="multipart/form-data"
                id="saleForm">
                @csrf
                @method('PUT')

                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ $sale->branch_id == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="customer_id" class="form-label">Customer</label>
                        <div class="input-group">
                            <select class="form-control selectpicker" id="customer_id" name="customer_id"
                                data-live-search="true" required>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" data-due-amount="{{ $sale->previous_due ?? 0 }}"
                                        data-credit-limit="{{ $customer->credit_limit ?? 0 }}"
                                        {{ $sale->customer_id == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                data-bs-target="#addCustomerModal">
                                <i class="ti ti-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="sale_date" class="form-label">Sale Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="sale_date" name="sale_date"
                            value="{{ old('sale_date', $sale->sale_date) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="reference_no" class="form-label">Reference No</label>
                        <input type="text" readonly class="form-control" id="reference_no" name="reference_no"
                            value="{{ old('reference_no', $sale->reference_no) }}">
                    </div>
                </div>

                <h5>Product Details</h5>

                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <h5 class="fw-bold mb-3">Product Details</h5>
                    </div>
                    <div class="col-md-6">
                        <label for="category_id" class="form-label fw-semibold">Category</label>
                        <select class="form-select select2" id="category_id">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="product_search_select" class="form-label fw-semibold">Select Product</label>
                        <select class="form-select select2-ajax" id="product_search_select" style="width: 100%;">
                            <option value="">Type to search product...</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="product_summary_table">
                        <thead class="bg-light">
                            <tr>
                                <th width="25%">Product</th>
                                <th width="15%">Sold Qty (Base)</th>
                                <th width="30%">Unit Cost</th>
                                <th width="10%">Unit Price</th>
                                <th width="10%">Discount</th>
                                <th width="10%">Sub Total</th>
                                <th width="10%">Stock</th>
                                <th width="10%">Action</th>
                            </tr>
                        </thead>
                        <tbody>

                            @foreach ($sale->saleItems as $index => $item)
                                @php
                                    $p = $item->product;
                                    $conv = $p->uomConversions->first();
                                    $baseUomName = $p->baseUom->name ?? 'UNIT';
                                    $intermediateUomName = $p->intermediateUom->name ?? 'PCS';
                                    $fromUomName = $conv ? $conv->fromUom->name : 'BOX';
                                    $baseQty = $item->quantity;
                                    $cf = $conv ? $conv->conversion_factor : 1;
                                    $wf = $conv ? $conv->where_factor : 1;
                                    $bcf = $conv ? $conv->base_conversion_factor : 1;
                                    $alt_display = number_format($baseQty, 4) . ' ' . $baseUomName;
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
                                <tr data-index="{{ $index }}" data-product-id="{{ $p->id }}"
                                    data-conversion-factor="{{ $cf }}" data-where-factor="{{ $wf }}"
                                    data-base-conversion-factor="{{ $bcf }}"
                                    data-base-uom="{{ $baseUomName }}" data-from-uom="{{ $fromUomName }}"
                                    data-intermediate-uom="{{ $intermediateUomName }}">
                                    <td>
                                        {{ $p->name }}
                                        <input type="hidden" name="product_id[]" value="{{ $p->id }}">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm base-qty-input"
                                            step="0.0001" min="0"
                                            value="{{ number_format($item->quantity, 2) }}">
                                        <input type="hidden" name="quantity[]" class="base-qty-hidden"
                                            value="{{ $item->quantity }}">
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm alt-qty-input"
                                            placeholder=""
                                            value="{{ floor($p->unit_cost) }}">
                                       
                                 
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm unit-price"
                                            name="unit_price[]" step="0.01" min="0"
                                            value="{{ number_format($item->unit_price, 2, '.', '') }}">
                                    </td>
                                    <td>
                                        <input type="number" class="form-control form-control-sm discount"
                                            name="discount[]" step="0.01" min="0"
                                            value="{{ number_format($item->discount, 2, '.', '') }}">
                                    </td>
                                    <td>
                                        <span class="row-total">{{ number_format($item->sub_total, 2) }}</span>
                                        <input type="hidden" name="sub_total[]" class="row-total-hidden"
                                            value="{{ $item->sub_total }}">
                                    </td>
                                    <td>
                                        {{ toAlternativeUnit($p->stockForBranch($sale->branch_id), $cf, $wf, $bcf, $fromUomName, $intermediateUomName) }}
                                        ({{ number_format($p->stockForBranch($sale->branch_id), 4) }})
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-end"><b>Subtotal:</b></td>
                                <td><b id="subtotal">{{ number_format($sale->subtotal, 2) }}</b>
                                    <input type="hidden" name="subtotal" id="subtotal_input"
                                        value="{{ $sale->subtotal }}">
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>VAT (%):</b></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm" name="vat_percentage"
                                        id="vat_percentage" value="{{ old('vat_percentage', $sale->vat_percentage) }}"
                                        step="0.01" min="0">
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>VAT Amount:</b></td>
                                <td><b id="vat_amount">{{ number_format($sale->vat_amount, 2) }}</b>
                                    <input type="hidden" name="vat_amount" id="vat_amount_input"
                                        value="{{ $sale->vat_amount }}">
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>Total Discount:</b></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm" name="total_discount"
                                        id="total_discount" value="{{ old('total_discount', $sale->total_discount) }}"
                                        step="0.01" min="0">
                                </td>
                                <td colspan="2"></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>Grand Total:</b></td>
                                <td><b id="grand_total">{{ number_format($sale->grand_total, 2) }}</b>
                                    <input type="hidden" name="grand_total" id="grand_total_input"
                                        value="{{ $sale->grand_total }}">
                                </td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <hr>
                <h5>Settlement</h5>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="previous_due" class="form-label">Previous Due</label>
                        <input type="number" class="form-control" id="previous_due" readonly
                            value="{{ $sale->previous_due }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="total_payable" class="form-label">Total Payable</label>
                        <input type="number" class="form-control" id="total_payable" readonly
                            value="{{ $sale->total_payable }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="total_paid" class="form-label">Total Paid</label>
                        <input type="number" class="form-control" id="total_paid" name="total_paid" step="0.01"
                            min="0" value="{{ old('total_paid', $sale->total_paid) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="current_due" class="form-label">Current Due</label>
                        <input type="number" class="form-control" id="current_due" readonly
                            value="{{ $sale->current_due }}">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Method</label>
                        <select class="form-control selectpicker" id="payment_account_id" name="payment_account_id">
                            <option value="">Select Payment Method</option>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ $sale->payment_account_id == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="document" class="form-label">Attach Document</label>
                        <input type="file" class="form-control" id="document" name="document"
                            accept=".pdf,.jpg,.png">
                        @if ($sale->document)
                            <small class="text-muted">Current: <a href="{{ Storage::url($sale->document) }}"
                                    target="_blank">View Document</a></small>
                        @endif
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control" id="narration" name="narration" rows="3">{{ old('narration', $sale->narration) }}</textarea>
                    </div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-check-circle"></i> Update Sale
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-labelledby="addCustomerModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCustomerModalLabel">Add New Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="customer_error" class="alert alert-danger" style="display: none;"></div>
                    <form id="addCustomerForm">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="customer_name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="customer_name" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="customer_phone" class="form-label">Phone</label>
                                <input type="text" class="form-control" id="customer_phone" name="phone">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="customer_email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="customer_email" name="email">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="customer_credit_limit" class="form-label">Credit Limit</label>
                                <input type="number" class="form-control" id="customer_credit_limit"
                                    name="credit_limit" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="opening_due" class="form-label">Opening Due</label>
                                <input type="number" class="form-control" id="opening_due" name="opening_due"
                                    step="0.01" min="0" required value="0">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="balance_type" class="form-label">Balance Type</label>
                                <select class="form-control" id="balance_type" name="balance_type" required>
                                    <option value="receivable">Receivable</option>
                                    <option value="payable">Payable</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="balance_date" class="form-label">Balance Date</label>
                                <input type="date" class="form-control" id="balance_date" name="balance_date"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="customer_address" class="form-label">Address</label>
                                <textarea class="form-control" id="customer_address" name="address" rows="2"></textarea>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="saveCustomerBtn">Save Customer</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
    <script>
        $(document).ready(function() {
            
            
                        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });

            let productIndex = {{ count($sale->saleItems) }};

            // Unit Conversion Functions
            function number_format(number, decimals, decPoint = '.', thousandsSep = ',') {
                number = (number + '').replace(/[^0-9+\-Ee.]/g, '');
                const n = !isFinite(+number) ? 0 : +number;
                const prec = !isFinite(+decimals) ? 0 : Math.abs(decimals);
                const sep = (typeof thousandsSep === 'undefined') ? ',' : thousandsSep;
                const dec = (typeof decPoint === 'undefined') ? '.' : decPoint;
                let s = '';
                const toFixedFix = function(n, prec) {
                    const k = Math.pow(10, prec);
                    return '' + (Math.round(n * k) / k).toFixed(prec);
                };
                s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
                if (s[0].length > 3) {
                    s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
                }
                if ((s[1] || '').length < prec) {
                    s[1] = s[1] || '';
                    s[1] += new Array(prec - s[1].length + 1).join('0');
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

                const baseQty = toBaseUnit(altInput, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);
                const altOutput = toAlternativeUnit(baseQty, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);
                const total = baseQty * up - discount;

                $row.find('.base-qty-input').val(baseQty.toFixed(4));
                $row.find('.base-qty-hidden').val(baseQty);
                $row.find('.alt-display-converted').text(altOutput);
                $row.find('.row-total').text(total.toFixed(2));
                $row.find('.row-total-hidden').val(total.toFixed(2));

                updateFinancialSummary();
            }

            function updateRowFromBase($row) {
                const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
                const up = parseFloat($row.find('.unit-price').val()) || 0;
                const discount = parseFloat($row.find('.discount').val()) || 0;
                const data = getRowData($row);

                const altOutput = toAlternativeUnit(baseQty, data.cf, data.wf, data.bcf, data.fromUom, data.toUom);
                const total = baseQty * up - discount;

                $row.find('.alt-qty-input').val(altOutput);
                $row.find('.alt-display-converted').text(altOutput);
                $row.find('.base-qty-hidden').val(baseQty);
                $row.find('.row-total').text(total.toFixed(2));
                $row.find('.row-total-hidden').val(total.toFixed(2));

                updateFinancialSummary();
            }

            function addProduct(product) {
                const {
                    id,
                    name,
                    selling_price,
                    conversion_factor,
                    where_factor,
                    base_conversion_factor,
                    base_uom,
                    intermediate_uom,
                    from_uom,
                    available_stock,
                    unit_cost
                } = product;

                // Check if product already exists
                const existingRow = $(`#product_summary_table tbody tr[data-product-id="${id}"]`);
                if (existingRow.length) {
                    const $qtyInput = existingRow.find('.base-qty-input');
                    const currentQty = parseFloat($qtyInput.val()) || 0;
                    const newQty = currentQty + 1;

                    if (newQty > (available_stock || 0)) {
                        alert(`Insufficient stock for ${name}. Available: ${available_stock} ${base_uom}`);
                        return;
                    }

                    $qtyInput.val(newQty);
                    updateRowFromBase(existingRow);
                    return;
                }

                // Check stock availability
                if (1 > (available_stock || 0)) {
                    alert(`Insufficient stock for ${name}. Available: ${available_stock} ${base_uom}`);
                    return;
                }

                const initialBaseQty = 1;
                const initialAltUnit = toAlternativeUnit(initialBaseQty, conversion_factor, where_factor,
                    base_conversion_factor, from_uom, intermediate_uom);
                const initialSubtotal = (initialBaseQty * selling_price).toFixed(2);

                $('#product_summary_table tbody').append(`
                    <tr data-index="${productIndex}" data-product-id="${id}"
                        data-conversion-factor="${conversion_factor}"
                        data-where-factor="${where_factor}"
                        data-base-conversion-factor="${base_conversion_factor}"
                        data-base-uom="${base_uom}"
                        data-from-uom="${from_uom}"
                        data-intermediate-uom="${intermediate_uom}">
                        <td>
                            ${name}
                            <input type="hidden" name="product_id[]" value="${id}">
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm base-qty-input" step="0.0001" min="0.01" value="${initialBaseQty}">
                            <input type="hidden" name="quantity[]" class="base-qty-hidden" value="${initialBaseQty}">
                        </td>
                                       
                    <td><input type="number" class="form-control form-control-sm unit-cost"
                               name="unit_pcost[]" step="0.01" min="0" readonly value="${parseFloat(unit_cost)}"></td>
                        <td>
                            <input type="number" class="form-control form-control-sm unit-price" name="unit_price[]" step="0.01" min="0" value="${selling_price}">
                        </td>
                        <td>
                            <input type="number" class="form-control form-control-sm discount" name="discount[]" step="0.01" min="0" value="0">
                        </td>
                        <td>
                            <span class="row-total">${initialSubtotal}</span>
                            <input type="hidden" name="sub_total[]" class="row-total-hidden" value="${initialSubtotal}">
                        </td>
                        <td>
                            ${toAlternativeUnit(available_stock, conversion_factor, where_factor, base_conversion_factor, from_uom, intermediate_uom)} (${Number(available_stock).toFixed(4)})
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm remove-row">Remove</button>
                        </td>
                    </tr>
                `);

                productIndex++;
                $('#product_search').val('');
                $('#product_search_results').hide();
                updateFinancialSummary();
            }

            function updateFinancialSummary() {
                let subtotal = 0;
                $('#product_summary_table tbody tr').each(function() {
                    const rowTotal = parseFloat($(this).find('.row-total-hidden').val()) || 0;
                    subtotal += Number(rowTotal);
                });

                const previousDue = parseFloat($('#previous_due').val()) || 0;
                const totalDiscount = parseFloat($('#total_discount').val()) || 0;
                const vatPercentage = parseFloat($('#vat_percentage').val()) || 0;
                const netSaleTotal = subtotal - totalDiscount;
                const vatAmount = netSaleTotal * (vatPercentage / 100);
                const grandTotal = netSaleTotal + vatAmount;
                const totalPayable = previousDue + grandTotal;
                const totalPaid = parseFloat($('#total_paid').val()) || 0;
                        const currentDue = totalPayable - totalPaid;
                            
                if(currentDue < 0){
                    alert("Please update Paid Amount Amount");
                }
                         

                $('#subtotal').text(subtotal.toFixed(2));
                $('#subtotal_input').val(subtotal.toFixed(2));
                $('#vat_amount').text(vatAmount.toFixed(2));
                $('#vat_amount_input').val(vatAmount.toFixed(2));
                $('#grand_total').text(grandTotal.toFixed(2));
                $('#grand_total_input').val(grandTotal.toFixed(2));
                $('#total_payable').val(totalPayable.toFixed(2));
                
                
                $('#current_due').val(currentDue.toFixed(2));

                const customerId = $('#customer_id').val();
                if (customerId) {
                    const $selectedCustomer = $('#customer_id option:selected');
                    const creditLimit = parseFloat($selectedCustomer.data('credit-limit')) || 0;
                    const totalDue = currentDue;

                    if (totalDue > creditLimit) {
                        $('#credit_limit_warning').remove();
                        $('.card-body').prepend(`
                            <div id="credit_limit_warning" class="alert alert-danger">
                                Warning: The total due (${totalDue.toFixed(2)}) exceeds the customer's credit limit (${creditLimit.toFixed(2)}).
                            </div>
                        `);
                    } else {
                        $('#credit_limit_warning').remove();
                    }
                }
            }

            // Event Handlers
            $(document).on('input', '.alt-qty-input', function() {
                const $row = $(this).closest('tr');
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

            $(document).on('input', '#vat_percentage, #total_discount, #total_paid', function() {
                updateFinancialSummary();
            });

            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                updateFinancialSummary();
            });

            
            


        // Product Search with Select2 AJAX
        $('#product_search_select').select2({
            theme: 'bootstrap-5',
            placeholder: 'Type to search product...',
            minimumInputLength: 0,
            ajax: {
                url: '{{ route('backend.sales.searchProducts') }}',
                dataType: 'json',
                delay: 300,
                data: function (params) {
                    return {
                        query: params.term || '',
                        branch_id: $('#branch_id').val(),
                        category_id: $('#category_id').val() || ''
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.success ? data.data.map(p => ({
                            id: p.id,
                            text: `${p.name}`,
                            product: p
                        })) : []
                    };
                },
                cache: true
            }
        });

        // On Product Select → Add to Table
        $('#product_search_select').on('select2:select', function (e) {
            const product = e.params.data.product;
            if (product) {
                addProduct(product);
                $(this).val(null).trigger('change'); // Clear selection
            }
        });

            $('#customer_id').on('change', function() {
                const customerId = $(this).val();
                if (customerId) {
                    $.ajax({
                        url: '{{ route('backend.sales.getCustomerDue') }}',
                        method: 'GET',
                        data: {
                            customer_id: customerId
                        },
                        success: function(response) {
                            $('#previous_due').val(response.previous_due.toFixed(2));
                            updateFinancialSummary();
                        }
                    });
                } else {
                    $('#previous_due').val('0.00');
                    updateFinancialSummary();
                }
            });

            $('#refresh_customer').on('click', function() {
                const customerId = $('#customer_id').val();
                if (customerId) {
                    $.ajax({
                        url: '{{ route('backend.sales.getCustomerDue') }}',
                        method: 'GET',
                        data: {
                            customer_id: customerId
                        },
                        success: function(response) {
                            $('#previous_due').val(response.previous_due.toFixed(2));
                            const $selectedOption = $('#customer_id option:selected');
                            $selectedOption.data('due-amount', response.previous_due);
                            $selectedOption.data('credit-limit', response.credit_limit);
                            updateFinancialSummary();
                        }
                    });
                }
            });

            $('#saveCustomerBtn').on('click', function() {
                const formData = $('#addCustomerForm').serialize();
                $.ajax({
                    url: '{{ route('backend.customers.store') }}',
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            const $customerSelect = $('#customer_id');
                            $customerSelect.selectpicker('destroy');
                            $customerSelect.append(`
                                <option value="${response.customer.id}"
                                    data-due-amount="${response.customer.due_amount}"
                                    data-credit-limit="${response.customer.credit_limit}">
                                    ${response.customer.name}
                                </option>
                            `);
                            $customerSelect.val(response.customer.id);
                            $customerSelect.selectpicker({
                                liveSearch: true,
                                title: 'Select a Customer'
                            });
                            $('#previous_due').val(parseFloat(response.customer.due_amount)
                                .toFixed(2));
                            updateFinancialSummary();
                            $('#addCustomerModal').modal('hide');
                            $('#addCustomerForm')[0].reset();
                            $('#customer_error').hide().empty();
                        } else {
                            $('#customer_error').html(response.message).show();
                        }
                    },
                    error: function(xhr) {
                        $('#customer_error').html(xhr.responseJSON.message ||
                            'Failed to create customer.').show();
                    }
                });
            });

            $('#saleForm').on('submit', function(e) {
                const customerId = $('#customer_id').val();
                if (customerId) {
                    const $selectedCustomer = $('#customer_id option:selected');
                    const creditLimit = parseFloat($selectedCustomer.data('credit-limit')) || 0;
                    const previousDue = parseFloat($('#previous_due').val()) || 0;
                    const currentDue = parseFloat($('#current_due').val()) || 0;
                    const totalDue = currentDue;

                    if (totalDue > creditLimit) {
                        e.preventDefault();
                        alert(
                            `Cannot update sale: Total due (${totalDue.toFixed(2)}) exceeds the customer's credit limit (${creditLimit.toFixed(2)}).`
                        );
                        return false;
                    }
                }
            });

            // Initialize financial summary
            updateFinancialSummary();
        });
    </script>
@endpush
