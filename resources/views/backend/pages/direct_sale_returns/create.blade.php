{{-- resources/views/backend/pages/direct_sale_returns/create.blade.php --}}
@extends('layouts.main')
@section('title', 'Direct Sale Return')
@push('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .table td,
        .table th {
            vertical-align: middle;
        }

        .alt-display-converted {
            color: #28a745;
        }

        .alt-hint {
            font-size: 0.8em;
            color: #6c757d;
        }
        .select2-container--default .select2-selection--single {
            height: 38px;
            padding: 6px 12px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endpush
@section('content')
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between">
            <h4>Create Direct Sale Return</h4>
            <a href="{{ route('backend.direct_sale_returns.index') }}" class="btn btn-light btn-sm">Back</a>
        </div>
        <div class="card-body">
            @include('backend.layouts.partials.message')
            <form id="directReturnForm" action="{{ route('backend.direct_sale_returns.store') }}" method="POST"
                enctype="multipart/form-data">
                @csrf

                <!-- Customer & Basic Info -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label>Customer <span class="text-danger">*</span></label>
                        <select class="form-control select2" id="customer_id" name="customer_id" required>
                            <option value="">Select Customer</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Branch <span class="text-danger">*</span></label>
                        <select class="form-control select2" name="branch_id" required>
                            @foreach (\App\Models\branch\Branch::all() as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Return Date <span class="text-danger">*</span></label>
                        <input type="date" name="return_date" class="form-control" value="{{ date('Y-m-d') }}"
                            required>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4">
                        <label>Reference No</label>
                        <input type="text" name="reference_no" class="form-control" placeholder="Auto Generated">
                    </div>
                </div>

                <!-- Category & Product Selection -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label>Category</label>
                        <select class="form-control select2" id="category_id" name="category_id">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label>Select Product</label>
                        <select class="form-control select2" id="product_id" name="product_id">
                            <option value="">Select a product</option>
                            <!-- Products will be loaded dynamically based on category selection -->
                        </select>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-sm" id="return_table">
                        <thead class="bg-light">
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Return Qty (Alt)</th>
                                <th>Return Qty (Base)</th>
                                <th>Unit Price</th>
                                <th>Discount</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-end"><b>Subtotal:</b></td>
                                <td><b id="subtotal">0.00</b><input type="hidden" name="subtotal" id="subtotal_input">
                                </td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>VAT (%):</b></td>
                                <td><input type="number" step="0.01" min="0" name="vat_percentage"
                                        id="vat_percentage" class="form-control form-control-sm" value="0"></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>VAT Amount:</b></td>
                                <td><b id="vat_amount">0.00</b></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>Total Discount:</b></td>
                                <td><input type="number" step="0.01" min="0" name="total_discount"
                                        id="total_discount" class="form-control form-control-sm" value="0"></td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="5" class="text-end"><b>Grand Total:</b></td>
                                <td><b id="grand_total">0.00</b><input type="hidden" name="grand_total"
                                        id="grand_total_input"></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Settlement -->
                <hr>
                <h5>Settlement</h5>
                <div class="row">
                    <div class="col-md-4">
                        <label>Refund Paid</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="total_refunded"
                            name="total_refunded" value="0.00">
                    </div>
                    <div class="col-md-4">
                        <label>Refund Account</label>
                        <select class="form-control select2" id="account_id" name="account_id">
                            <option value="">Select Account</option>
                            @foreach ($paymentAccounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label>Credit to Customer</label>
                        <input type="text" class="form-control" id="credit_amount" readonly value="0.00">
                    </div>
                </div>
                <div class="mt-3">
                    <label>Narration</label>
                    <textarea name="narration" class="form-control" rows="2"></textarea>
                </div>
                <div class="mt-3">
                    <label>Document</label>
                    <input type="file" name="document" class="form-control" accept=".pdf,.jpg,.png">
                </div>
                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-success btn-lg">Complete Return</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function() {
            // Initialize Select2
            $('.select2').select2({
                width: '100%',
                placeholder: 'Select an option',
                allowClear: true
            });

            let productIndex = 0;

            // Load products when category changes
            $('#category_id').on('change', function() {
                const categoryId = $(this).val();
                loadProducts(categoryId);
            });

            function loadProducts(categoryId = '') {
                $('#product_id').empty().append('<option value="">Select a product</option>');
                
                if (!categoryId) {
                    $('#product_id').trigger('change');
                    return;
                }

                $.ajax({
                    url: '{{ route('backend.products.search') }}',
                    method: 'GET',
                    data: {
                        category_id: categoryId,
                        query: '' // Empty query to get all products in category
                    },
                    success: function(response) {
                        // Handle both array and object responses
                        const products = Array.isArray(response) ? response : (response.data || response.products || []);
                        
                        $.each(products, function(index, product) {
                            $('#product_id').append(`
                                <option value="${product.id}" 
                                    data-unit-cost="${product.unit_cost || 0}"
                                    data-unit-price="${product.unit_price || 0}"
                                    data-conversion-factor="${product.conversion_factor || 1}"
                                    data-where-factor="${product.where_factor || 1}"
                                    data-base-conversion-factor="${product.base_conversion_factor || 1}"
                                    data-base-uom="${product.base_uom || ''}"
                                    data-intermediate-uom="${product.intermediate_uom || ''}"
                                    data-from-uom="${product.from_uom || ''}"
                                    data-category="${product.category || ''}">
                                    ${product.name} (${product.sku || product.code || ''})
                                </option>
                            `);
                        });
                        $('#product_id').trigger('change');
                    },
                    error: function(xhr) {
                        console.error('Error loading products:', xhr);
                        alert('Error loading products. Please try again.');
                    }
                });
            }

            // Automatically add product to table when product is selected
            $('#product_id').on('change', function() {
                const productId = $(this).val();
                if (!productId) return;

                const $selectedOption = $(this).find('option:selected');
                const productName = $selectedOption.text();
                const unitPrice = parseFloat($selectedOption.data('unit-price')) || 
                                 parseFloat($selectedOption.data('unit-cost')) || 0;
                const conversionFactor = parseFloat($selectedOption.data('conversion-factor')) || 1;
                const whereFactor = parseFloat($selectedOption.data('where-factor')) || 1;
                const baseConversionFactor = parseFloat($selectedOption.data('base-conversion-factor')) || 1;
                const baseUom = $selectedOption.data('base-uom') || 'UNIT';
                const intermediateUom = $selectedOption.data('intermediate-uom') || 'PCS';
                const fromUom = $selectedOption.data('from-uom') || 'BOX';
                const category = $selectedOption.data('category') || 'N/A';
                // Check if product already exists
                if ($(`#return_table tbody tr[data-product-id="${productId}"]`).length) {
                    alert('Product already added!');
                    $('#product_id').val('').trigger('change');
                    return;
                }

                $('#return_table tbody').append(`
                    <tr data-index="${productIndex}" data-product-id="${productId}">
                        <td>
                            ${productName}
                            <input type="hidden" name="product_id[]" value="${productId}">
                        </td>
                        
                         <td>
                            ${category}
                        </td>
                        <td>
                            <input type="text" class="form-control form-control-sm alt-qty-input"
                                   placeholder="e.g., 2 ${fromUom} 5 ${intermediateUom}">
                            <small class="alt-hint">Format: N ${fromUom} M ${intermediateUom}</small>
                            <br><small class="alt-display-converted">0 ${fromUom} 0 ${intermediateUom}</small>
                        </td>
                        <td>
                            <input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm base-qty-input" value="0">
                            <input type="hidden" name="quantity[]" class="base-qty-hidden" value="0">
                            <small class="text-muted">${baseUom}</small>
                        </td>
                        <td>
                            <input type="number" min="0.01" step="0.01" name="unit_price[]" 
                                   class="form-control form-control-sm unit-price" value="${unitPrice.toFixed(2)}">
                        </td>
                        <td>
                            <input type="number" step="0.01" name="discount[]" 
                                   class="form-control form-control-sm discount" value="0">
                        </td>
                        <td>
                            <span class="row-total">0.00</span>
                            <input type="hidden" name="total_after_discount[]" class="row-total-hidden" value="0.00">
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm remove-row">
                                <i class="ti ti-trash"></i>
                            </button>
                        </td>
                    </tr>
                `);

                const $row = $(`#return_table tbody tr[data-index="${productIndex}"]`);
                $row.attr('data-conversion-factor', conversionFactor);
                $row.attr('data-where-factor', whereFactor);
                $row.attr('data-base-conversion-factor', baseConversionFactor);
                $row.attr('data-base-uom', baseUom);
                $row.attr('data-intermediate-uom', intermediateUom);
                $row.attr('data-from-uom', fromUom);

                productIndex++;

                // Reset product selection
                $('#product_id').val('').trigger('change');

                updateFinancialSummary();
            });

            // === Update from Alt ===
            function updateRowFromAlt($row) {
                const altInput = $row.find('.alt-qty-input').val().trim();
                const up = parseFloat($row.find('.unit-price').val()) || 0;
                const disc = parseFloat($row.find('.discount').val()) || 0;
                const cf = parseFloat($row.attr('data-conversion-factor')) || 1;
                const wf = parseFloat($row.attr('data-where-factor')) || 1;
                const bcf = parseFloat($row.attr('data-base-conversion-factor')) || 1;
                const fromUom = $row.attr('data-from-uom');
                const toUom = $row.attr('data-intermediate-uom');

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
                updateFinancialSummary();
            }

            // === Update from Base ===
            function updateRowFromBase($row) {
                const baseQty = parseFloat($row.find('.base-qty-input').val()) || 0;
                const up = parseFloat($row.find('.unit-price').val()) || 0;
                const disc = parseFloat($row.find('.discount').val()) || 0;
                const cf = parseFloat($row.attr('data-conversion-factor')) || 1;
                const wf = parseFloat($row.attr('data-where-factor')) || 1;
                const bcf = parseFloat($row.attr('data-base-conversion-factor')) || 1;
                const fromUom = $row.attr('data-from-uom');
                const toUom = $row.attr('data-intermediate-uom');

                const returnQty = -Math.abs(baseQty);
                const altOut = toAlternativeUnit(Math.abs(baseQty), cf, wf, bcf, fromUom, toUom);
                const total = returnQty * up - disc;

                $row.find('.alt-qty-input').val(altOut);
                $row.find('.alt-display-converted').text(altOut);
                $row.find('.base-qty-hidden').val(returnQty.toFixed(4));
                $row.find('.row-total').text(total.toFixed(2));
                $row.find('.row-total-hidden').val(total.toFixed(2));
                updateFinancialSummary();
            }

            // === Financial Summary ===
            function updateFinancialSummary() {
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

            // === Events ===
            $(document).on('input', '.alt-qty-input', function() {
                clearTimeout($(this).data('timer'));
                $(this).data('timer', setTimeout(() => updateRowFromAlt($(this).closest('tr')), 500));
            });
            
            $(document).on('input', '.base-qty-input, .unit-price, .discount', function() {
                updateRowFromBase($(this).closest('tr'));
            });
            
            $(document).on('input', '#vat_percentage, #total_discount, #total_refunded', updateFinancialSummary);
            
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                updateFinancialSummary();
            });

           

            updateFinancialSummary();
        });
    </script>
@endpush