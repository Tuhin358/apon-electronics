@extends('layouts.main')
@section('title', 'Create Damage Record')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Record New Product Damage</h3>
            <a href="{{ route('backend.damage.index') }}" class="btn btn-secondary">Back to List</a>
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

            <form action="{{ route('backend.damage.store') }}" method="POST">
                @csrf

                <!-- Damage Details -->
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control @error('branch_id') is-invalid @enderror" id="branch_id"
                            name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('branch_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="damage_date" class="form-label">Damage Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('damage_date') is-invalid @enderror"
                            id="damage_date" name="damage_date" value="{{ old('damage_date', now()->format('Y-m-d')) }}"
                            required>
                        @error('damage_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="narration" class="form-label">Narration (Optional)</label>
                        <textarea class="form-control @error('narration') is-invalid @enderror" id="narration" name="narration" rows="1">{{ old('narration') }}</textarea>
                        @error('narration')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Product Search -->
                <hr>
                <h4>Product Details</h4>
                <div class="row mb-3">
                    <div class="col-md-2">
                        <label for="category_id" class="form-label">Category</label>
                        <div class="input-group">
                            <select class="form-control selectpicker" id="category_id" name="category_id"
                                data-live-search="true" required>

                                <option value="get_all">
                                    All Categories
                                </option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-md-2">
                        <label for="brand_id" class="form-label">Brand</label>
                        <div class="input-group">
                            <select class="form-control selectpicker" id="brand_id" name="brand_id" data-live-search="true"
                                required>
                                <option value="get_all">
                                    All Brands
                                </option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}">
                                        {{ $brand->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>


                    <div class="col-md-2">
                        <label for="size_id" class="form-label">Size</label>
                        <div class="input-group">
                            <select class="form-control selectpicker" id="size_id" name="size_id" data-live-search="true"
                                required>
                                <option value="get_all">
                                    All Sizes
                                </option>
                                @foreach ($sizes as $size)
                                    <option value="{{ $size->id }}">
                                        {{ $size->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="">
                            <label for="product_search" class="form-label">Search Product</label>
                            <input type="text" class="form-control" id="product_search"
                                placeholder="Type product name or code">
                            <ul id="product_search_results" class="list-group" style="display: none;"></ul>
                        </div>
                    </div>
                </div>


                <!-- Product Summary Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="product_summary_table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Base Quantity</th>
                                <th>Alternative Quantity</th>
                                <th>Unit Cost</th>
                                <th>Current Stock</th>
                                <th>Total Cost</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                <!-- Total Cost -->
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="total_cost" class="form-label">Total Cost</label>
                        <input type="number" class="form-control" id="total_cost" readonly>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Record Damage</button>
                    <a href="{{ route('backend.damage.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection


@push('js')
    <script>
        $(document).ready(function() {
            let productIndex = 0;



            // Rest of the JavaScript remains unchanged
            // Product Search
            $('#product_search').on('input', function() {
                const search = $(this).val();
                const branchId = $('#branch_id').val();
                if (search.length < 1) {
                    $('#product_search_results').hide();
                    return;
                }

                $.ajax({
                    url: '{{ route('backend.damage.searchProducts') }}',
                    method: 'GET',
                    data: {
                        query: search,
                            branch_id: $('#branch_id').val(),
                        brand_id: $('#brand_id').val(),
                        category_id: $('#category_id').val(),
                        size_id: $('#size_id').val(),
                    },
                    success: function(response) {
                        $('#product_search_results').empty().show();
                        $.each(response, function(index, product) {
                            $('#product_search_results').append(`
                            <li class="list-group-item product-result"
                                data-id="${product.id}"
                                data-name="${product.name}"
                                data-product-code="${product.product_code}"
                                data-conversion-factor="${product.conversion_factor || 1}"
                                data-where-factor="${product.where_factor || 1}"
                                data-base-conversion-factor="${product.base_conversion_factor || 1}"
                                data-base-uom="${product.base_uom}"
                                data-intermediate-uom="${product.intermediate_uom}"
                                data-from-uom="${product.from_uom}"
                                data-unit-cost="${product.unit_cost}"
                                data-stock="${product.stock}">
                                ${product.name} (${product.product_code})
                            </li>
                        `);
                        });
                    }
                });
            });

            // Select Product
            $(document).on('click', '.product-result', function() {
                const id = $(this).data('id');
                const name = $(this).data('name');
                const productCode = $(this).data('product-code');
                const conversionFactor = $(this).data('conversion-factor');
                const whereFactor = $(this).data('where-factor');
                const baseConversionFactor = $(this).data('base-conversion-factor');
                const baseUom = $(this).data('base-uom');
                const intermediateUom = $(this).data('intermediate-uom');
                const fromUom = $(this).data('from-uom');
                const unitCost = parseFloat($(this).data('unit-cost')).toFixed(2);
                const stock = parseFloat($(this).data('stock')).toFixed(2);

                if ($(`#product_summary_table tbody tr[data-product-id="${id}"]`).length) {
                    alert('Product already added!');
                    return;
                }

                const altStock = toAlternativeUnit(stock, conversionFactor, whereFactor,
                    baseConversionFactor, fromUom, intermediateUom);

                $('#product_summary_table tbody').append(`
                <tr data-index="${productIndex}" data-product-id="${id}">
                    <td>${name} (${productCode})<input type="hidden" name="product_id[]" value="${id}"></td>
                    <td>
                        <input type="number" class="form-control quantity-base-input" name="quantity[]" required step="0.0001" min="0.01" max="${stock}">
                    </td>
                    <td>
                        <input type="text" class="form-control alternative-quantity-input"  placeholder="e.g., 2,5 or 2 ${fromUom} 5 ${intermediateUom}">
                    </td>
                    <td><input type="number" class="form-control unit-cost" name="unit_cost[]" step="0.0001" min="0" value="${unitCost}" readonly></td>
                    <td><span class="current-stock">${stock} ${baseUom} (${altStock})</span></td>
                    <td><input type="number" class="form-control total-cost" readonly></td>
                    <td><button type="button" class="btn btn-danger btn-sm remove-row">Remove</button></td>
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
                $('#product_search').val('');
                $('#product_search_results').hide();
                updateTotalCost();
            });

            // Remove Row
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                updateTotalCost();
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

            function updateRowFromBase($row) {
                const quantity = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const unitCost = parseFloat($row.find('.unit-cost').val()) || 0;
                const stock = parseFloat($row.find('.current-stock').text().split(' ')[0]) || 0;
                const $alternativeQuantity = $row.find('.alternative-quantity-input');
                const $totalCost = $row.find('.total-cost');

                if (quantity > stock) {
                    alert('Quantity exceeds available stock!');
                    $row.find('.quantity-base-input').val('');
                    $alternativeQuantity.val('');
                    $totalCost.val('0.00');
                    updateTotalCost();
                    return;
                }

                const conversionFactor = parseFloat($row.attr('data-conversion-factor'));
                const whereFactor = parseFloat($row.attr('data-where-factor'));
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor'));
                const fromUom = $row.attr('data-from-uom');
                const intermediateUom = $row.attr('data-intermediate-uom');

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
                const stock = parseFloat($row.find('.current-stock').text().split(' ')[0]) || 0;
                const $baseQuantity = $row.find('.quantity-base-input');
                const $totalCost = $row.find('.total-cost');

                const conversionFactor = parseFloat($row.attr('data-conversion-factor'));
                const whereFactor = parseFloat($row.attr('data-where-factor'));
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor'));
                const fromUom = $row.attr('data-from-uom');
                const intermediateUom = $row.attr('data-intermediate-uom');

                const baseQuantity = toBaseUnit(alternativeInput, conversionFactor, whereFactor,
                    baseConversionFactor, fromUom, intermediateUom);
                if (baseQuantity > stock) {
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

            $('#branch_id').on('change', function() {
                $('#product_summary_table tbody').empty();
                $('#product_search').val('');
                $('#product_search_results').hide();
                updateTotalCost();
            });
        });
    </script>
@endpush
