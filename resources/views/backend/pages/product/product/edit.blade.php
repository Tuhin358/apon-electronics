@extends('layouts.main')
@section('title', 'Edit Product')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header">
                <h3>Edit Product</h3>
            </div>
            <div class="card-body">
                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.product.update', $product->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="page" value="{{ request('page') }}">

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label for="brand_id" class="form-label">Brand</label>
                            <div class="input-group">
                                <select name="brand_id" id="brand_id" class="form-select">
                                    <option value="">None</option>
                                    @foreach ($brands as $brand)
                                        <option value="{{ $brand->id }}"
                                            {{ old('brand_id', $product->brand_id) == $brand->id ? 'selected' : '' }}>
                                            {{ $brand->name }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#addBrandModal">
                                    <i class="ti ti-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="size_id" class="form-label">Size</label>
                            <div class="input-group">
                                <select name="size_id" id="size_id" class="form-select">
                                    <option value="">None</option>
                                    @foreach ($sizes as $size)
                                        <option value="{{ $size->id }}"
                                            {{ old('size_id', $product->size_id) == $size->id ? 'selected' : '' }}>
                                            {{ $size->name }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal"
                                    data-bs-target="#addSizeModal">
                                    <i class="ti ti-plus"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="product_code" class="form-label">Product Code</label>
                            <input type="text" name="product_code" id="product_code" class="form-control"
                                value="{{ old('product_code', $product->product_code) }}" required>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="grade_id" class="form-label">Grade</label>
                            <select name="grade_id" id="grade_id" class="form-select">
                                <option value="">None</option>
                                @foreach ($grades as $grade)
                                    <option value="{{ $grade->id }}"
                                        {{ old('grade_id', $product->grade_id) == $grade->id ? 'selected' : '' }}>
                                        {{ $grade->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" name="name" id="name" class="form-control"
                                value="{{ old('name', $product->name) }}" required>
                        </div>

                        <input type="text" name="slug" id="slug" class="form-control"
                            value="{{ old('slug', $product->slug) }}" hidden>

                        <div class="col-md-3 mb-3">
                            <label for="image" class="form-label">Product Image</label>
                            <input type="file" name="image" id="image" class="form-control"
                                accept="image/jpeg,image/png,image/jpg">
                            @if ($product->image)
                                <div class="mt-2">
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}"
                                        style="max-width: 150px; height: auto;">
                                </div>
                            @endif
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="category_id" class="form-label">Category</label>
                            <select name="category_id" id="category_id" class="form-select">
                                <option value="">None</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="color_id" class="form-label">Color</label>
                            <select name="color_id" id="color_id" class="form-select">
                                <option value="">None</option>
                                @foreach ($colors as $color)
                                    <option value="{{ $color->id }}"
                                        {{ old('color_id', $product->color_id) == $color->id ? 'selected' : '' }}>
                                        {{ $color->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="base_uom_id" class="form-label">Base UOM</label>
                            <select name="base_uom_id" id="base_uom_id" class="form-select" required>
                                @foreach ($uoms as $uom)
                                    <option value="{{ $uom->id }}"
                                        {{ old('base_uom_id', $product->base_uom_id) == $uom->id ? 'selected' : '' }}>
                                        {{ $uom->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="unit_cost" class="form-label">Unit Cost</label>
                            <input type="number" name="unit_cost" id="unit_cost" class="form-control" step="0.0001"
                                min="0" value="{{ old('unit_cost', $product->unit_cost) }}" required>
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="unit_price" class="form-label">Unit Price</label>
                            <input type="number" name="unit_price" id="unit_price" class="form-control" step="0.0001"
                                min="0" value="{{ old('unit_price', $product->unit_price) }}" required>
                        </div>

                        <input type="text" name="type" value="Inventory" hidden>

                        <div class="col-md-3 mb-3">

                            <label for="alert_qty" class="form-label">Low Stock Alert</label>
                            <input type="text" class="form-control" name="alert_qty"
                                value="{{ old('unit_price', $product->alert_qty) }}">
                        </div>

                        <div class="col-md-3 mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="is_active" id="is_active" class="form-check-input"
                                    {{ old('is_active', $product->is_active) ? 'checked' : '' }}>
                                <label for="is_active" class="form-check-label">Active</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="support_negative_sale" id="support_negative_sale"
                                    class="form-check-input"
                                    {{ old('support_negative_sale', $product->support_negative_sale) ? 'checked' : '' }}>
                                <label for="support_negative_sale" class="form-check-label">Support Negative Sale</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" name="support_compound_unit" id="support_compound_unit"
                                    class="form-check-input"
                                    {{ old('support_compound_unit', $product->uomConversions->count() > 0) ? 'checked' : '' }}>
                                <label for="support_compound_unit" class="form-check-label">Support Compound Unit</label>
                            </div>
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label">Branches and Stock</label>
                            <div id="branches">
                                @foreach ($branches as $branch)
                                    @php
                                        $branchProduct = $product->branchProducts->firstWhere('branch_id', $branch->id);
                                    @endphp
                                    <div class="row mb-2 branch-row" data-branch-id="{{ $branch->id }}">
                                        <div class="col-md-3">
                                            <div class="form-check">
                                                <input type="checkbox" name="branches[{{ $branch->id }}][branch_id]"
                                                    value="{{ $branch->id }}" class="form-check-input branch-checkbox"
                                                    id="branch_{{ $branch->id }}"
                                                    {{ old("branches.{$branch->id}.branch_id", $branchProduct ? $branch->id : '') ? 'checked' : '' }}>
                                                <label for="branch_{{ $branch->id }}"
                                                    class="form-check-label">{{ $branch->name }}</label>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="number" name="branches[{{ $branch->id }}][stock]"
                                                class="form-control stock-input" step="0.0001" min="0"
                                                value="{{ old("branches.{$branch->id}.stock", $branchProduct ? $branchProduct->stock : '') }}"
                                                {{ old("branches.{$branch->id}.branch_id", $branchProduct ? $branch->id : '') ? '' : 'disabled' }}>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="col-md-12 mb-3" id="compound-unit-section"
                            style="display: {{ old('support_compound_unit', $product->uomConversions->count() > 0) ? 'block' : 'none' }};">
                            <label class="form-label">Compound Unit Conversions</label>
                            <div id="conversions">
                                @foreach ($product->uomConversions as $index => $conversion)
                                    <div class="conversion-row mb-3" data-index="{{ $index }}">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <select name="conversions[{{ $index }}][from_uom_id]"
                                                    class="form-select from-uom" required>
                                                    <option value="">Select From UOM</option>
                                                    @foreach ($uoms as $uom)
                                                        <option value="{{ $uom->id }}"
                                                            {{ old("conversions.{$index}.from_uom_id", $conversion->from_uom_id) == $uom->id ? 'selected' : '' }}>
                                                            {{ $uom->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number"
                                                    name="conversions[{{ $index }}][conversion_factor]"
                                                    class="form-control conversion-factor"
                                                    value="{{ old("conversions.{$index}.conversion_factor", $conversion->conversion_factor) }}"
                                                    step="0.000001" min="0" required>
                                            </div>
                                            <div class="col-md-2">
                                                <select name="conversions[{{ $index }}][to_uom_id]"
                                                    class="form-select to-uom" {{ $index == 0 ? '' : 'disabled' }}
                                                    required>
                                                    <option value="">Select To UOM</option>
                                                    @foreach ($uoms as $uom)
                                                        <option value="{{ $uom->id }}"
                                                            {{ old("conversions.{$index}.to_uom_id", $conversion->to_uom_id) == $uom->id ? 'selected' : '' }}>
                                                            {{ $uom->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <span class="where-clause">where
                                                    <input type="number"
                                                        name="conversions[{{ $index }}][where_factor]"
                                                        class="form-control d-inline-block w-auto where-factor"
                                                        value="{{ old("conversions.{$index}.where_factor", $conversion->where_factor) }}"
                                                        step="0.000001" min="0" style="width: 80px;">
                                                    <span
                                                        class="to-uom-name">{{ $conversion->toUom ? $conversion->toUom->name : 'To UOM' }}</span>
                                                    =
                                                    <input type="number"
                                                        name="conversions[{{ $index }}][base_conversion_factor]"
                                                        class="form-control d-inline-block w-auto base-conversion-factor"
                                                        value="{{ old("conversions.{$index}.base_conversion_factor", $conversion->base_conversion_factor) }}"
                                                        step="0.000001" min="0" style="width: 80px;">
                                                    <span
                                                        class="base-uom-name">{{ $product->baseUom ? $product->baseUom->name : 'Base UOM' }}</span>
                                                </span>
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-danger btn-sm"
                                                    onclick="removeConversionRow({{ $index }})">Remove</button>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-secondary mt-2" onclick="addConversionRow()">Add
                                Conversion</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.product.index') }}" class="btn btn-secondary">Cancel</a>
                </form>

                <!-- Add Brand Modal -->
                <div class="modal fade" id="addBrandModal" tabindex="-1" aria-labelledby="addBrandModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="addBrandModalLabel">Add New Brand</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div id="brand_error" class="alert alert-danger" style="display: none;"></div>
                                <form id="addBrandForm">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="brand_name" class="form-label">Brand Name</label>
                                        <input type="text" class="form-control" id="brand_name" name="name"
                                            required>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" id="saveBrandBtn">Save Brand</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Add Size Modal -->
                <div class="modal fade" id="addSizeModal" tabindex="-1" aria-labelledby="addSizeModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="addSizeModalLabel">Add New Size</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div id="size_error" class="alert alert-danger" style="display: none;"></div>
                                <form id="addSizeForm">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="size_name" class="form-label">Size Name</label>
                                        <input type="text" class="form-control" id="size_name" name="name"
                                            required>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="size_status"
                                                name="status" value="1" checked>
                                            <label for="size_status" class="form-check-label">Active</label>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-primary" id="saveSizeBtn">Save Size</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        let firstToUomId = '{{ $product->uomConversions->first() ? $product->uomConversions->first()->to_uom_id : '' }}';

        // Add Conversion Row
        function addConversionRow(conversion = null, isFirst = true) {
            const index = $('#conversions').children().length;
            const baseUomId = $('#base_uom_id').val();
            const baseUomName = $('#base_uom_id option:selected').text() || 'Base UOM';
            const fromUomId = conversion ? conversion.from_uom_id : '';
            const toUomId = conversion ? conversion.to_uom_id : (isFirst ? '' : firstToUomId);
            const conversionFactor = conversion ? conversion.conversion_factor : '1';
            const whereFactor = conversion ? conversion.where_factor : '1';
            const baseConversionFactor = conversion ? conversion.base_conversion_factor : '1';
            const toUomName = conversion ? conversion.toUomName : (isFirst ? 'To UOM' : ($(
                `#conversions .to-uom:first option:selected`).text() || 'To UOM'));

            // Determine default fromUomId (crtn or box)
            let defaultFromUomId = fromUomId;
            if (!fromUomId) {
                @foreach ($uoms as $uom)
                    if ('{{ strtolower($uom->name) }}' === 'crtn') {
                        defaultFromUomId = '{{ $uom->id }}';
                    } else if ('{{ strtolower($uom->name) }}' === 'box' && !defaultFromUomId) {
                        defaultFromUomId = '{{ $uom->id }}';
                    }
                @endforeach
            }

            // Determine default toUomId (pcs)
            let defaultToUomId = toUomId || (isFirst ? '' : firstToUomId);
            if (!defaultToUomId) {
                @foreach ($uoms as $uom)
                    if ('{{ strtolower($uom->name) }}' === 'pcs') {
                        defaultToUomId = '{{ $uom->id }}';
                    }
                @endforeach
            }

            const row = `
                <div class="conversion-row mb-3" data-index="${index}">
                    <div class="row">
                        <div class="col-md-3">
                            <select name="conversions[${index}][from_uom_id]" class="form-select from-uom" required>
                                <option value="">Select From UOM</option>
                                @foreach ($uoms as $uom)
                                    <option value="{{ $uom->id }}" >{{ $uom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="conversions[${index}][conversion_factor]" class="form-control conversion-factor" value="${conversionFactor}" step="0.000001" min="0" required>
                        </div>
                        <div class="col-md-2">
                            <select name="conversions[${index}][to_uom_id]" class="form-select to-uom" ${isFirst ? '' : 'disabled'} required>
                                <option value="">Select To UOM</option>
                                @foreach ($uoms as $uom)
                                    <option value="{{ $uom->id }}" ${defaultToUomId == '{{ $uom->id }}' ? 'selected' : ''}>{{ $uom->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <span class="where-clause">where
                                <input type="number" name="conversions[${index}][where_factor]" class="form-control d-inline-block w-auto where-factor" value="${whereFactor}" step="0.000001" min="0" style="width: 80px;">
                                <span class="to-uom-name">${toUomName}</span> =
                                <input type="number" name="conversions[${index}][base_conversion_factor]" class="form-control d-inline-block w-auto base-conversion-factor" value="${baseConversionFactor}" step="0.000001" min="0" style="width: 80px;">
                                <span class="base-uom-name">${baseUomName}</span>
                            </span>
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeConversionRow(${index})">Remove</button>
                        </div>
                    </div>
                </div>
            `;
            $('#conversions').append(row);
            if (!isFirst && firstToUomId) {
                $(`#conversions .conversion-row[data-index="${index}"] .to-uom`).val(firstToUomId);
            }
            updateUomReferences();
        }

        // Remove Conversion Row
        function removeConversionRow(index) {
            $(`#conversions .conversion-row[data-index="${index}"]`).remove();
        }

        // Update UOM References
        function updateUomReferences() {
            const baseUomName = $('#base_uom_id option:selected').text() || 'Base UOM';
            $('.base-uom-name').text(baseUomName);
            $('#conversions .conversion-row').each(function() {
                const toUomName = $(this).find('.to-uom option:selected').text() || 'To UOM';
                $(this).find('.to-uom-name').text(toUomName);
            });
        }

        // Event Listeners
        $('#support_compound_unit').on('change', function() {
            $('#compound-unit-section').toggle(this.checked);
            if (this.checked && $('#conversions').children().length === 0) {
                addConversionRow();
            }
        });

        $(document).on('change', '.to-uom:first', function() {
            firstToUomId = $(this).val();
            const toUomName = $(this).find('option:selected').text() || 'To UOM';
            $('.to-uom-name').text(toUomName);
            $('#conversions .conversion-row:not(:first) .to-uom').val(firstToUomId);
            updateUomReferences();
        });

        $(document).on('change', '.from-uom, .to-uom', function() {
            updateUomReferences();
        });

        $('#base_uom_id').on('change', function() {
            updateUomReferences();
        });

        $('.branch-checkbox').on('change', function() {
            const stockInput = $(this).closest('.branch-row').find('.stock-input');
            stockInput.prop('disabled', !this.checked);
            if (!this.checked) {
                stockInput.val('');
            }
        });

        // Add Brand via AJAX
        $('#saveBrandBtn').on('click', function() {
            const formData = $('#addBrandForm').serialize();
            $.ajax({
                url: '{{ route('admin.brand.store') }}',
                method: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $('#brand_id').append(
                            `<option value="${response.brand.id}" selected>${response.brand.name}</option>`
                        );
                        $('#addBrandModal').modal('hide');
                        $('#addBrandForm')[0].reset();
                        $('#brand_error').hide().empty();
                    } else {
                        $('#brand_error').html(response.message).show();
                    }
                },
                error: function(xhr) {
                    $('#brand_error').html(xhr.responseJSON.message || 'Failed to create brand.')
                        .show();
                }
            });
        });

        // Add Size via AJAX
        $('#saveSizeBtn').on('click', function() {
            const formData = $('#addSizeForm').serialize();
            $.ajax({
                url: '{{ route('admin.size.store') }}',
                method: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        $('#size_id').append(
                            `<option value="${response.size.id}" selected>${response.size.name}</option>`
                        );
                        $('#addSizeModal').modal('hide');
                        $('#addSizeForm')[0].reset();
                        $('#addSizeForm #size_status').prop('checked', true);
                        $('#size_error').hide().empty();
                    } else {
                        $('#size_error').html(response.message).show();
                    }
                },
                error: function(xhr) {
                    $('#size_error').html(xhr.responseJSON.message || 'Failed to create size.').show();
                }
            });
        });
    </script>
@endpush
