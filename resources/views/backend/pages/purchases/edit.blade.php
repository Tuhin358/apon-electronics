@extends('layouts.main')
@section('title', 'Edit Purchase')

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
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Edit Purchase</h3>
            <a href="{{ route('backend.purchase.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            <form action="{{ route('backend.purchase.update', $purchase->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}"
                                    {{ old('branch_id', $purchase->branch_id) == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="supplier_id" class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="supplier_id" name="supplier_id"
                            data-live-search="true" required>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" data-due-amount="{{ $purchase->previous_due }}"
                                    {{ old('supplier_id', $purchase->supplier_id) == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="purchase_date" class="form-label">Purchase Date <span
                                class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="purchase_date" name="purchase_date"
                            value="{{ old('purchase_date', $purchase->purchase_date) }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="reference_no" class="form-label">Reference No</label>
                        <input type="text" class="form-control" id="reference_no" readonly name="reference_no"
                            value="{{ old('reference_no', $purchase->reference_no) }}">
                    </div>
                </div>

                <hr>
                <h4>Product Details</h4>
                 <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-control select2" id="category_id" name="category_id">
                            <option value="get_all">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label for="product_id" class="form-label">Select Product</label>
                        <select class="form-control select2" id="product_id" name="product_id">
                            <option value="">Select a product</option>
                            <!-- Products will be loaded dynamically based on category selection -->
                        </select>
                    </div>
                </div>


                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="product_summary_table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Base Quantity</th>
                                <th>Unit Cost</th>
                                <th>Total Cost</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($purchase->purchaseItems->sortBy('id') as $item)
                                @php
                                    $conversion = $item->product->uomConversions->first();
                                    $conversionFactor = $conversion->conversion_factor ?? 1;
                                    $whereFactor = $conversion->where_factor ?? 1;
                                    $baseConversionFactor = $conversion->base_conversion_factor ?? 1;
                                    $baseUom = $item->product->baseUom->name ?? 'Unit';
                                    $intermediateUom = $item->product->intermediateUom->name ?? 'Unit';
                                    $fromUom = $conversion->fromUom->name ?? 'Unit';
                                @endphp

                                <tr data-index="{{ $loop->index }}" data-product-id="{{ $item->product_id }}"
                                    data-conversion-factor="{{ $conversionFactor }}"
                                    data-where-factor="{{ $whereFactor }}"
                                    data-base-conversion-factor="{{ $baseConversionFactor }}"
                                    data-base-uom="{{ $baseUom }}" data-intermediate-uom="{{ $intermediateUom }}"
                                    data-from-uom="{{ $fromUom }}">
                                    <td>
                                        {{ $item->product->name }}  {{ $item->product->brand?->name }} 
                                        <input type="hidden" name="product_id[]" value="{{ $item->product_id }}">
                                    </td>
                                    
                                        <td>
                                        {{ $item->product->category?->name }}
                                    </td>

                                    <td>
                                        <input type="number" class="form-control quantity-base-input" name="quantity[]"
                                            step="0.0001" min="0" value="{{ $item->quantity }}">
                                    </td>

                             

                                    <td>
                                        <input type="number" class="form-control unit-cost" name="unit_cost[]"
                                            step="0.0001" min="0" value="{{ $item->unit_cost }}">
                                    </td>

                                    <td>
                                        <input type="number" class="form-control total-cost" readonly
                                            value="{{ $item->total_cost }}">
                                    </td>

                                    <td>
                                        <button type="button" class="btn btn-danger btn-sm remove-row">
                                              <i class="ti ti-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                </div>

                <hr>
                <h4>Financial Summary</h4>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="previous_due" class="form-label">Previous Due</label>
                        <input type="number" class="form-control" id="previous_due" readonly
                            value="{{ $purchase->previous_due }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="subtotal" class="form-label">Subtotal</label>
                        <input type="number" class="form-control" id="subtotal" readonly
                            value="{{ old('subtotal', $purchase->subtotal) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="shipping_cost" class="form-label">Shipping Cost</label>
                        <input type="number" class="form-control" id="shipping_cost" name="shipping_cost"
                            step="0.01" min="0" value="{{ old('shipping_cost', $purchase->shipping_cost) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="total_payable" class="form-label">Total Payable</label>
                        <input type="number" class="form-control" id="total_payable" readonly
                            value="{{ old('total_payable', $purchase->total_payable) }}">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="total_paid" class="form-label">Total Paid</label>
                        <input type="number" class="form-control" id="total_paid" name="total_paid" step="0.01"
                            min="0" value="{{ old('total_paid', $purchase->total_paid) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Method</label>
                        <select class="form-control" id="payment_account_id" name="payment_account_id">
                            <option value="">Select Payment Method</option>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ old('payment_account_id', $purchase->payment_account_id) == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="current_due" class="form-label">Current Due</label>
                        <input type="number" class="form-control" id="current_due" readonly
                            value="{{ old('current_due', $purchase->current_due) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control" id="narration" name="narration" rows="1">{{ old('narration', $purchase->narration) }}</textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Update Purchase</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        .select2-container--default .select2-selection--single {
            height: 38px;
            padding: 6px 12px;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endpush


@push('js')
    {{-- The base functions (toBaseUnit, toAlternativeUnit) are assumed to be loaded from your main layout as you mentioned. --}}
    {{-- If not, you must place them here or in the main layout. --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
                  $('.select2').select2({
                width: '100%',
                placeholder: 'Select an option',
                allowClear: true
            });

            let productIndex = {{ $purchase->purchaseItems->count() }};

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
                        category_id: categoryId
                    },
                    success: function(response) {
                        $.each(response, function(index, product) {
                            $('#product_id').append(`
                                <option value="${product.id}" 
                                    data-unit-cost="${product.unit_cost}"
                                    data-conversion-factor="${product.conversion_factor || 1}"
                                    data-where-factor="${product.where_factor || 1}"
                                    data-base-conversion-factor="${product.base_conversion_factor || 1}"
                                    data-base-uom="${product.base_uom}"
                                    data-intermediate-uom="${product.intermediate_uom}"
                                    data-from-uom="${product.from_uom}"
                                    
                                data-category="${product.category}"
                                         
                                         >
                                    ${product.name}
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

            // Add product to table when product is selected
            $('#product_id').on('change', function() {
                const productId = $(this).val();
                if (!productId) return;

                const $selectedOption = $(this).find('option:selected');
                const productName = $selectedOption.text();
                const unitCost = parseFloat($selectedOption.data('unit-cost')) || 0;
                const conversionFactor = parseFloat($selectedOption.data('conversion-factor')) || 1;
                const whereFactor = parseFloat($selectedOption.data('where-factor')) || 1;
                const baseConversionFactor = parseFloat($selectedOption.data('base-conversion-factor')) || 1;
                const baseUom = $selectedOption.data('base-uom') || '';
                const intermediateUom = $selectedOption.data('intermediate-uom') || '';
                const fromUom = $selectedOption.data('from-uom') || '';
                const categoryName = $selectedOption.data('category') || '';
                // Check if product already exists
                if ($(`#product_summary_table tbody tr[data-product-id="${productId}"]`).length) {
                    alert('Product already added!');
                    $('#product_id').val('').trigger('change');
                    return;
                }

                $('#product_summary_table tbody').append(`
                    <tr data-index="${productIndex}" data-product-id="${productId}">
                        <td>${productName}<input type="hidden" name="product_id[]" value="${productId}"></td>
                           <td>${categoryName}</td>
                        <td>
                            <input type="number" class="form-control quantity-base-input" name="quantity[]" step="0.0001" value="1" min="0.01">
                            <small class="text-muted">${baseUom}</small>
                        </td>
     
                        <td>
                            <input type="number" class="form-control unit-cost" name="unit_cost[]" value="${unitCost}" step="0.0001" min="0.01">
                        </td>
                        <td>
                            <input type="number" class="form-control total-cost" value="${unitCost}" readonly>
                        </td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm remove-row">
                                <i class="ti ti-trash"></i>
                            </button>
                        </td>
                    </tr>
                `);

                const $row = $(`#product_summary_table tbody tr[data-index="${productIndex}"]`);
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

            // Remove Row
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                updateFinancialSummary();
            });

            // Base Quantity Input
            $(document).on('input', '.quantity-base-input', function() {
                const $row = $(this).closest('tr');
                updateRowFromBase($row);
            });

            // Alternative Quantity Input
            $(document).on('input', '.alternative-quantity-input', function() {
                const $row = $(this).closest('tr');
                updateRowFromAlternative($row);
            });

            // Unit Cost Input
            $(document).on('input', '.unit-cost', function() {
                const $row = $(this).closest('tr');
                updateRowTotal($row);
            });


            function updateRowFromBase($row) {
                const quantity = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const unitCost = parseFloat($row.find('.unit-cost').val()) || 0;
                const $alternativeQuantity = $row.find('.alternative-quantity-input');
                const $totalCost = $row.find('.total-cost');

                // Always read fresh data from DOM attributes
                const conversionFactor = parseFloat($row.attr('data-conversion-factor')) || 1;
                const whereFactor = parseFloat($row.attr('data-where-factor')) || 1;
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor')) || 1;
                const fromUom = $row.attr('data-from-uom') || '';
                const intermediateUom = $row.attr('data-intermediate-uom') || '';

                // Update alternative unit field
                if (typeof toAlternativeUnit === 'function') {
                    const altUnit = toAlternativeUnit(
                        quantity,
                        conversionFactor,
                        whereFactor,
                        baseConversionFactor,
                        fromUom,
                        intermediateUom
                    );
                    $alternativeQuantity.val(altUnit);
                }

                // Update total cost
                const totalCost = quantity * unitCost;
                $totalCost.val(totalCost.toFixed(2));

                updateFinancialSummary();
            }

            function updateRowFromAlternative($row) {
                const alternativeInput = $row.find('.alternative-quantity-input').val();
                const unitCost = parseFloat($row.find('.unit-cost').val()) || 0;
                const $baseQuantity = $row.find('.quantity-base-input');
                const $totalCost = $row.find('.total-cost');

                // Always read fresh data from DOM attributes
                const conversionFactor = parseFloat($row.attr('data-conversion-factor')) || 1;
                const whereFactor = parseFloat($row.attr('data-where-factor')) || 1;
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor')) || 1;
                const fromUom = $row.attr('data-from-uom') || '';
                const intermediateUom = $row.attr('data-intermediate-uom') || '';

                // Convert alternative to base unit
                let baseQuantity = 0;
                if (typeof toBaseUnit === 'function') {
                    baseQuantity = toBaseUnit(
                        alternativeInput,
                        conversionFactor,
                        whereFactor,
                        baseConversionFactor,
                        fromUom,
                        intermediateUom
                    );
                    $baseQuantity.val(baseQuantity.toFixed(4));
                }

                // Update total cost
                const totalCost = baseQuantity * unitCost;
                $totalCost.val(totalCost.toFixed(2));

                updateFinancialSummary();
            }


            function updateRowTotal($row) {
                const quantity = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const unitCost = parseFloat($row.find('.unit-cost').val()) || 0;
                const $totalCost = $row.find('.total-cost');
                const totalCost = quantity * unitCost;
                $totalCost.val(totalCost.toFixed(2));
                updateFinancialSummary();
            }

            function updateFinancialSummary() {
                let subtotal = 0;
                $('#product_summary_table tbody tr').each(function() {
                    const totalCost = parseFloat($(this).find('.total-cost').val()) || 0;
                    subtotal += totalCost;
                });

                const previousDue = parseFloat($('#previous_due').val()) || 0;
                const shippingCost = parseFloat($('#shipping_cost').val()) || 0;
                const totalPayable = subtotal + shippingCost + previousDue;
                const totalPaid = parseFloat($('#total_paid').val()) || 0;
                const currentDue = totalPayable - totalPaid;

                $('#subtotal').val(subtotal.toFixed(2));
                $('#total_payable').val(totalPayable.toFixed(2));
                $('#current_due').val(currentDue.toFixed(2));
            }

            // --- Financial/Supplier Logic ---

            $('#supplier_id').on('change', function() {
                // Read the previous due from the selected option's data attribute
                // Note: The data-due-amount is set based on $purchase->previous_due on load,
                // but if you want it to reflect the CURRENT supplier's due, you might need
                // another AJAX call or a better way to store supplier due amounts.
                // Assuming for now it's correctly set on the selected option or via another mechanism.
                const dueAmount = $(this).find('option:selected').data('due-amount') || 0;
                $('#previous_due').val(Number(dueAmount).toFixed(2));
                updateFinancialSummary();
            });

            // Initial trigger for previous due
            if ($('#supplier_id').val()) {
                $('#supplier_id').trigger('change');
            }

            $('#shipping_cost, #total_paid').on('input', updateFinancialSummary);


            // ====================================================================
            // FIX: Initialize existing rows with product conversion data
            // This is the core fix for pre-loaded products.
            // ====================================================================
            $('#product_summary_table tbody tr').each(function() {
                const $row = $(this);
                const productId = $row.attr('data-product-id');

                // Fetch product details for the existing row by ID
                $.ajax({
                    url: '{{ route('backend.products.search') }}',
                    method: 'GET',
                    // Use product ID as the query to get full details
                    data: {
                        query: productId
                    },
                    success: function(response) {
                        // Assuming your search endpoint returns the single product data
                        // structure, either directly or as the first element of an array.
                        const product = Array.isArray(response) ? response[0] : response;

                        if (product && product.id) {
                            // Set the required data attributes on the pre-loaded row
                            $row.attr('data-conversion-factor', product.conversion_factor);
                            $row.attr('data-where-factor', product.where_factor);
                            $row.attr('data-base-conversion-factor', product
                                .base_conversion_factor);
                            $row.attr('data-base-uom', product.base_uom);
                            $row.attr('data-intermediate-uom', product.intermediate_uom);
                            $row.attr('data-from-uom', product.from_uom);

                            // Now that data is present, re-calculate the alternative quantity
                            // and totals based on the existing base quantity.
                            updateRowFromBase($row);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Error fetching product data for ID:", productId, error);
                    }
                });
            });
            // Final summary update after all initial data is loaded
            updateFinancialSummary();
        });
    </script>
@endpush
