@extends('layouts.main')
@section('title', 'Create Purchase')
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
            <h3>Create Purchase</h3>
            <div class="d-flex">
                <a href="{{ route('backend.purchase.import') }}" class="btn btn-info me-2">
                    <i class="ti ti-file-import"></i> Import CSV
                </a>
                <a href="{{ route('backend.purchase.index') }}" class="btn btn-secondary">Back to List</a>
            </div>
        </div>

        <div class="card-body">
            <form action="{{ route('backend.purchase.store') }}" method="POST">
                @csrf

                <!-- Purchase Details -->
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="supplier_id" class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select class="form-control select2" id="supplier_id" name="supplier_id" required>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" data-due-amount="{{ $supplier->due_amount }}"
                                    {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="purchase_date" class="form-label">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="purchase_date" name="purchase_date"
                               value="{{ old('purchase_date', now()->format('Y-m-d')) }}" required>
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
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-8 d-flex align-items-end">
                        <div class="me-2 flex-grow-1">
                            <label for="product_id" class="form-label">Select Product</label>
                            <select class="form-control select2" id="product_id" name="product_id">
                                <option value="">Select a product</option>
                            </select>
                        </div>

                        <!-- Quick Add Button -->
                        <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                data-bs-target="#quickAddProductModal">
                            <i class="ti ti-plus"></i> Add New
                        </button>
                    </div>
                </div>

                <!-- Summary Table -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="product_summary_table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Unit Cost</th>
                                <th>Total Cost</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <!-- Financial Summary -->
                <hr>
                <h4>Financial Summary</h4>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="previous_due" class="form-label">Previous Due</label>
                        <input type="number" class="form-control" id="previous_due" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="subtotal" class="form-label">Subtotal</label>
                        <input type="number" class="form-control" id="subtotal" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="shipping_cost" class="form-label">Shipping Cost</label>
                        <input type="number" class="form-control" id="shipping_cost" name="shipping_cost"
                               step="0.01" min="0" value="{{ old('shipping_cost', 0) }}">
                    </div>
                    
                    
                       <div class="col-md-3 mb-3">
                        <label for="discount" class="form-label">Discount</label>
                        <input type="number" class="form-control" id="discount" name="discount"
                               step="0.01" min="0" value="{{ old('discount', 0) }}">
                    </div>
                    
                    
                    <div class="col-md-3 mb-3">
                        <label for="total_payable" class="form-label">Total Payable</label>
                        <input type="number" class="form-control" id="total_payable" readonly>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="total_paid" class="form-label">Total Paid</label>
                        <input type="number" class="form-control" id="total_paid" name="total_paid"
                               step="0.01" min="0" value="{{ old('total_paid', 0) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Method</label>
                        <select class="form-control select2" id="payment_account_id" name="payment_account_id" required>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="current_due" class="form-label">Current Due</label>
                        <input type="number" class="form-control" id="current_due" readonly>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control" id="narration" name="narration" rows="1">{{ old('narration') }}</textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Create Purchase</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Add Product Modal -->
    <div class="modal fade" id="quickAddProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quick Add Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form id="quickAddProductForm">
                    @csrf
                    <input type="hidden" name="branch_id" value="">

                    <div class="modal-body">
                        <!-- Name -->
                        <div class="mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required>
                        </div>

                        <div class="row">
                            <!-- Category -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Category</label>
                                <select class="form-select select2" name="category_id">
                                    <option value="">None</option>
                                    @foreach($categories as $c)
                                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Brand -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Brand</label>
                                <select class="form-select select2" name="brand_id">
                                    <option value="">None</option>
                                    @foreach($brands as $b)
                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Base UOM -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Base UOM <span class="text-danger">*</span></label>
                                <select class="form-select" name="base_uom_id" required>
                                    @foreach($uoms as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Unit Cost -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Unit Cost <span class="text-danger">*</span></label>
                                <input type="number" step="0.0001" min="0" class="form-control" name="unit_cost" required>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Unit Price -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Unit Price</label>
                                <input type="number" step="0.0001" min="0" class="form-control" name="unit_price">
                            </div>

                            <!-- Alert Qty -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Alert Qty</label>
                                <input type="number" step="0.0001" min="0" class="form-control" name="alert_qty" value="0">
                            </div>
                        </div>

                        <!-- Checkboxes -->
                        <div class="mb-3">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                                <label class="form-check-label">Active</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="support_negative_sale" value="1">
                                <label class="form-check-label">Negative Sale</label>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save & Add to Purchase</button>
                    </div>
                </form>
            </div>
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
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(document).ready(function () {
            // Initialize Select2
            $('.select2').select2({ width: '100%', placeholder: 'Select an option', allowClear: true });

            let productIndex = 0;

            // Load products when category changes
            $('#category_id').on('change', function () {
                const categoryId = $(this).val();
                loadProducts(categoryId);
            });

            function loadProducts(categoryId = '') {
                $('#product_id').empty().append('<option value="">Select a product</option>');
                if (!categoryId) { $('#product_id').trigger('change'); return; }

                $.ajax({
                    url: '{{ route('backend.products.search') }}',
                    method: 'GET',
                    data: { category_id: categoryId },
                    success: function (response) {
                        $.each(response, function (i, p) {
                            $('#product_id').append(`
                                <option value="${p.id}"
                                    data-unit-cost="${p.unit_cost}"
                                    data-conversion-factor="${p.conversion_factor || 1}"
                                    data-where-factor="${p.where_factor || 1}"
                                    data-base-conversion-factor="${p.base_conversion_factor || 1}"
                                    data-base-uom="${p.base_uom}"
                                    data-intermediate-uom="${p.intermediate_uom}"
                                    data-from-uom="${p.from_uom}"
                                    data-category="${p.category}">
                                    ${p.name}
                                </option>
                            `);
                        });
                        $('#product_id').trigger('change');
                    },
                    error: function () { alert('Error loading products.'); }
                });
            }

            // Add existing product
            $('#product_id').on('change', function () {
                const id = $(this).val();
                if (!id) return;

                const opt = $(this).find('option:selected');
                const name = opt.text();
                const unitCost = parseFloat(opt.data('unit-cost')) || 0;
                const conv = parseFloat(opt.data('conversion-factor')) || 1;
                const where = parseFloat(opt.data('where-factor')) || 1;
                const baseConv = parseFloat(opt.data('base-conversion-factor')) || 1;
                const baseUom = opt.data('base-uom') || '';
                const intUom = opt.data('intermediate-uom') || '';
                const fromUom = opt.data('from-uom') || '';
                const cat = opt.data('category') || '';

                if ($(`#product_summary_table tbody tr[data-product-id="${id}"]`).length) {
                    alert('Product already added!');
                    $(this).val('').trigger('change');
                    return;
                }

                $('#product_summary_table tbody').append(`
                    <tr data-index="${productIndex}" data-product-id="${id}"
                        data-conversion-factor="${conv}" data-where-factor="${where}"
                        data-base-conversion-factor="${baseConv}" data-base-uom="${baseUom}"
                        data-intermediate-uom="${intUom}" data-from-uom="${fromUom}">
                        <td>${name}<input type="hidden" name="product_id[]" value="${id}"></td>
                        <td>${cat}</td>
                        <td><input type="number" class="form-control quantity-base-input" name="quantity[]" step="0.0001" value="1" min="0.01"></td>
                        <td><input type="number" class="form-control unit-cost" name="unit_cost[]" value="${unitCost}" step="0.0001" min="0.01"></td>
                        <td><input type="number" class="form-control total-cost" value="${unitCost}" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="ti ti-trash"></i></button></td>
                    </tr>
                `);
                productIndex++;
                $(this).val('').trigger('change');
                updateFinancialSummary();
            });

            // Remove row
            $(document).on('click', '.remove-row', function () {
                $(this).closest('tr').remove();
                updateFinancialSummary();
            });

            // Quantity / Cost change
            $(document).on('input', '.quantity-base-input, .unit-cost', function () {
                const $row = $(this).closest('tr');
                const qty = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const cost = parseFloat($row.find('.unit-cost').val()) || 0;
                $row.find('.total-cost').val((qty * cost).toFixed(2));
                updateFinancialSummary();
            });

            function updateFinancialSummary() {
                let subtotal = 0;
                $('#product_summary_table tbody tr').each(function () {
                    const qty = parseFloat($(this).find('.quantity-base-input').val()) || 0;
                    const cost = parseFloat($(this).find('.unit-cost').val()) || 0;
                    subtotal += qty * cost;
                });
                const prev = parseFloat($('#previous_due').val()) || 0;
                const ship = parseFloat($('#shipping_cost').val()) || 0;
                const discount = parseFloat($('#discount').val()) || 0;
                const paid = parseFloat($('#total_paid').val()) || 0;
                
                const totalPayable = subtotal + ship + prev - discount;
                
                $('#subtotal').val(subtotal.toFixed(2));
                $('#total_payable').val(totalPayable.toFixed(2));
                $('#current_due').val((totalPayable - paid).toFixed(2));
            }

            // Supplier due
            $('#supplier_id').on('change', function () {
                const due = $(this).find('option:selected').data('due-amount') || 0;
                $('#previous_due').val(due.toFixed(2));
                updateFinancialSummary();
            }).trigger('change');

            $('#shipping_cost, #total_paid, #discount').on('input', updateFinancialSummary);

            // ---- QUICK ADD MODAL ----
            $('#quickAddProductModal').on('shown.bs.modal', function () {
                $(this).find('input[name="branch_id"]').val($('#branch_id').val());
                $(this).find('.select2').select2({ dropdownParent: $(this), width: '100%' });
            });

            $('#quickAddProductForm').on('submit', function (e) {
                e.preventDefault();
                const form = this;
                $.ajax({
                    url: '{{ route('admin.product.quickStore') }}',
                    method: 'POST',
                    data: $(form).serialize(),
                    success: function (res) {
                        if (!res.success) { alert(res.message); return; }
                        const p = res.product;

                        // Append row
                        $('#product_summary_table tbody').append(`
                            <tr data-index="${productIndex}" data-product-id="${p.id}"
                                data-conversion-factor="${p.conversion_factor}"
                                data-where-factor="${p.where_factor}"
                                data-base-conversion-factor="${p.base_conversion_factor}"
                                data-base-uom="${p.base_uom}"
                                data-intermediate-uom="${p.intermediate_uom}"
                                data-from-uom="${p.from_uom}">
                                <td>${p.name}<input type="hidden" name="product_id[]" value="${p.id}"></td>
                                <td>${p.category}</td>
                                <td><input type="number" class="form-control quantity-base-input" name="quantity[]" step="0.0001" value="1" min="0.01"></td>
                                <td><input type="number" class="form-control unit-cost" name="unit_cost[]" value="${p.unit_cost}" step="0.0001" min="0.01"></td>
                                <td><input type="number" class="form-control total-cost" value="${p.unit_cost}" readonly></td>
                                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="ti ti-trash"></i></button></td>
                            </tr>
                        `);
                        productIndex++;
                        $('#quickAddProductModal').modal('hide');
                        form.reset();
                        $('.select2').val(null).trigger('change');
                        updateFinancialSummary();
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON?.message || 'Failed to create product';
                        alert(msg);
                    }
                });
            });
        });
    </script>
@endpush