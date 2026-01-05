@extends('layouts.main')
@section('title', 'Edit Stock Adjustment')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Edit Stock Adjustment</h3>
            <a href="{{ route('backend.stock-adjustments.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('backend.stock-adjustments.update', $adjustment->id) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- Adjustment Details -->
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control @error('branch_id') is-invalid @enderror" id="branch_id"
                            name="branch_id" required>
                            <option value="" disabled>Select Branch</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}"
                                    {{ $adjustment->branch_id == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('branch_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="adjustment_date" class="form-label">Adjustment Date <span
                                class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('adjustment_date') is-invalid @enderror"
                            id="adjustment_date" name="adjustment_date"
                            value="{{ old('adjustment_date', $adjustment->adjustment_date) }}" required>
                        @error('adjustment_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="narration" class="form-label">Narration (Optional)</label>
                        <textarea class="form-control @error('narration') is-invalid @enderror" id="narration" name="narration" rows="1">{{ old('narration', $adjustment->narration) }}</textarea>
                        @error('narration')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Product Search -->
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

                <!-- Product Summary Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="product_summary_table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Adjustment Type</th>
                                <th>Base Quantity</th>
                                <th>Unit Cost</th>
                                <th>Total Cost</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($adjustment->items as $item)
                                <tr data-index="{{ $loop->index }}" data-product-id="{{ $item->product_id }}"
                                    data-conversion-factor="{{ $item->product->uomConversions->first()->conversion_factor ?? 1 }}"
                                    data-where-factor="{{ $item->product->uomConversions->first()->where_factor ?? 1 }}"
                                    data-base-conversion-factor="{{ $item->product->uomConversions->first()->base_conversion_factor ?? 1 }}"
                                    data-from-uom="{{ $item->product->uomConversions->first()->fromUom->name ?? 'Unit' }}"
                                    data-intermediate-uom="{{ $item->product->intermediateUom->name ?? 'Unit' }}"
                                    data-base-uom="{{ $item->product->baseUom->name ?? 'Unit' }}"
                                    data-unit-cost="{{ $item->product->unit_cost }}">
                                    <td>{{ $item->product->name }} <input
                                            type="hidden" name="product_id[]" value="{{ $item->product_id }}"></td>
                                            
                                    <td>{{ $item->product->category?->name }} </td>
                                            
                                    <td>
                                        <select class="form-control adjustment-type" name="adjustment_type[]">
                                            <option value="stock_in"
                                                {{ $item->adjustment_type == 'stock_in' ? 'selected' : '' }}>Stock In
                                            </option>
                                            <option value="stock_out"
                                                {{ $item->adjustment_type == 'stock_out' ? 'selected' : '' }}>Stock Out
                                            </option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control quantity-base-input" name="quantity[]"
                                            step="0.0001" min="0" value="{{ $item->quantity }}">
                                    </td>
                            
                                    <td><input type="number" class="form-control unit-cost" name="unit_cost[]"
                                            step="0.0001" min="0" value="{{ $item->unit_cost }}"
                                            {{ $item->adjustment_type == 'stock_out' ? 'readonly' : '' }}></td>
                                   
                                    <td><input type="number" class="form-control total-cost"
                                            value="{{ $item->total_cost }}" readonly></td>
                                    <td><button type="button" class="btn btn-danger btn-sm remove-row">
                                        
                                          <i class="ti ti-trash"></i>
                                    </button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Total Cost -->
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="total_cost" class="form-label">Total Cost</label>
                        <input type="number" class="form-control" id="total_cost"
                            value="{{ $adjustment->items->sum('total_cost') }}" readonly>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Update Adjustment</button>
                    <a href="{{ route('backend.stock-adjustments.index') }}" class="btn btn-secondary">Cancel</a>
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
    <script>
        $(document).ready(function() {
            
                      $('.select2').select2({
                width: '100%',
                placeholder: 'Select an option',
                allowClear: true
            });
            
            let productIndex = {{ $adjustment->items->count() }};
            let isUpdating = false;

            
            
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
                        <select class="form-control adjustment-type" name="adjustment_type[]">
                            <option value="stock_in">Stock In</option>
                            <option value="stock_out">Stock Out</option>
                        </select>
                    </td>
                    
                    
                    
                        <td>
                            <input type="number" class="form-control quantity-base-input" name="quantity[]" step="0.0001" value="1" min="0.01">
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

            });

          
          
          
            // Remove Row
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                updateTotalCost();
            });

            // Adjustment Type Change
            $(document).on('change', '.adjustment-type', function() {
                const $row = $(this).closest('tr');
                const $unitCost = $row.find('.unit-cost');
                const originalUnitCost = parseFloat($row.attr('data-unit-cost')) || 0;

                if ($(this).val() === 'stock_in') {
                    $unitCost.prop('readonly', false).val(originalUnitCost.toFixed(2));
                } else {
                    $unitCost.prop('readonly', true).val(originalUnitCost.toFixed(2));
                }
                updateRowFromBase($row);
            });

            // Base Quantity Input
            $(document).on('input', '.quantity-base-input', function() {
                if (isUpdating) return;
                isUpdating = true;
                const $row = $(this).closest('tr');
                updateRowFromBase($row);
                isUpdating = false;
            });

            // Alternative Quantity Input
            $(document).on('input', '.alternative-quantity-input', function() {
                if (isUpdating) return;
                isUpdating = true;
                const $row = $(this).closest('tr');
                updateRowFromAlternative($row);
                isUpdating = false;
            });

            function updateRowFromBase($row) {
                const quantity = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const unitCost = parseFloat($row.find('.unit-cost').val()) || 0;
                const stockText = $row.find('.current-stock').text().match(/^\d+\.?\d*/);
                const stock = stockText ? parseFloat(stockText[0]) : 0;
                const adjustmentType = $row.find('.adjustment-type').val();
                const $alternativeQuantity = $row.find('.alternative-quantity-input');
                const $totalCost = $row.find('.total-cost');

                if (adjustmentType === 'stock_out' && quantity > stock && stock > 0) {
                    console.warn('Quantity exceeds stock:', {
                        quantity,
                        stock
                    });
                    alert('Quantity exceeds available stock!');
                    $row.find('.quantity-base-input').val('');
                    $alternativeQuantity.val('');
                    $totalCost.val('0.00');
                    updateTotalCost();
                    return;
                }

                const conversionFactor = parseFloat($row.attr('data-conversion-factor')) || 1;
                const whereFactor = parseFloat($row.attr('data-where-factor')) || 1;
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor')) || 1;
                const fromUom = $row.attr('data-from-uom') || 'Unit';
                const intermediateUom = $row.attr('data-intermediate-uom') || 'Unit';

                const altUnit = toAlternativeUnit(quantity, conversionFactor, whereFactor, baseConversionFactor,
                    fromUom, intermediateUom);
                $alternativeQuantity.val(altUnit);

                const totalCost = quantity * unitCost;
                $totalCost.val(totalCost.toFixed(2));
                updateTotalCost();
            }

            function updateRowFromAlternative($row) {
                const alternativeInput = $row.find('.alternative-quantity-input').val();
                const unitCost = parseFloat($row.find('.unit-cost').val()) || 0;
                const stockText = $row.find('.current-stock').text().match(/^\d+\.?\d*/);
                const stock = stockText ? parseFloat(stockText[0]) : 0;
                const adjustmentType = $row.find('.adjustment-type').val();
                const $baseQuantity = $row.find('.quantity-base-input');
                const $totalCost = $row.find('.total-cost');

                const conversionFactor = parseFloat($row.attr('data-conversion-factor')) || 1;
                const whereFactor = parseFloat($row.attr('data-where-factor')) || 1;
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor')) || 1;
                const fromUom = $row.attr('data-from-uom') || 'Unit';
                const intermediateUom = $row.attr('data-intermediate-uom') || 'Unit';

                const baseQuantity = toBaseUnit(alternativeInput, conversionFactor, whereFactor,
                    baseConversionFactor, fromUom, intermediateUom);

                if (adjustmentType === 'stock_out' && baseQuantity > stock && stock > 0) {
                    console.warn('Base quantity exceeds stock:', {
                        baseQuantity,
                        stock
                    });
                    alert('Quantity exceeds available stock!');
                    $baseQuantity.val('');
                    $row.find('.alternative-quantity-input').val('');
                    $totalCost.val('0.00');
                    updateTotalCost();
                    return;
                }

                $baseQuantity.val(baseQuantity.toFixed(4));
                const totalCost = baseQuantity * unitCost;
                $totalCost.val(totalCost.toFixed(2));
                updateTotalCost();
            }

            function updateTotalCost() {
                let totalCost = 0;
                $('#product_summary_table tbody tr').each(function() {
                    const total = parseFloat($(this).find('.total-cost').val()) || 0;
                    totalCost += total;
                });
                $('#total_cost').val(totalCost.toFixed(2));
            }

            // Update table on branch change
            $('#branch_id').on('change', function() {
                $('#product_summary_table tbody').empty();
                $('#product_search').val('');
                $('#product_search_results').hide();
                updateTotalCost();
            });

            // Initialize total cost
            updateTotalCost();
        });
    </script>
@endpush
