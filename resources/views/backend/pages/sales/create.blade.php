@extends('layouts.main')
@section('title', 'Create Sale')
@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mt-4 border-0 shadow-sm">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center py-3">
            <h4 class="mb-0 fw-bold">Create Sale</h4>
            <a href="{{ route('backend.sales.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="ti ti-arrow-left"></i> Back
            </a>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('backend.sales.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label for="sale_date" class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="sale_date" name="sale_date"
                            value="{{ old('sale_date', now()->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label for="branch_id" class="form-label fw-semibold">Branch <span class="text-danger">*</span></label>
                        <select class="form-select select2" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                <div class="col-md-4">
    <label for="customer_id" class="form-label fw-semibold">
        Customer <span class="text-danger">*</span>
    </label>
    <div class="d-flex align-items-stretch gap-1">
        <select class="form-select select2 flex-grow-1" id="customer_id" name="customer_id" required>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}"
                    data-due-amount="{{ $customer->due_amount ?? 0 }}"
                    data-credit-limit="{{ $customer->credit_limit ?? 0 }}"
                    {{ $customer->email == 'walking@gmail.com' ? 'selected' : '' }}>
                    {{ $customer->name }}
                </option>
            @endforeach
        </select>

        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
            <i class="ti ti-plus"></i>
        </button>
    </div>
</div>

               
                </div>

             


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

                <div class="table-responsive mb-4">
                    <table class="table table-hover align-middle" id="product_summary_table">
                        <thead>
                            <tr>
                                <th class="fw-semibold">Product</th>
                                    <th class="fw-semibold">Category</th>
                                <th class="fw-semibold">Base Qty</th>
                                <th class="fw-semibold">Unit Cost</th>
                                <th class="fw-semibold">Unit Price</th>
                                <th class="fw-semibold">Amount</th>
                                <th class="fw-semibold">Stock</th>
                                <th class="fw-semibold text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>

                <hr class="my-4">

                <div class="row">
                    <div class="col-md-8"></div>
                    <div class="col-md-4">
                        <div class="financial-summary-box p-3 border rounded">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-semibold">Subtotal</span>
                                <input type="number" class="form-control form-control-sm text-end w-50" id="subtotal" readonly step="1">
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-semibold">Discount</span>
                                <input type="number" class="form-control form-control-sm text-end w-50" id="total_discount"
                                    name="total_discount" step="1" min="0" value="{{ old('total_discount', 0) }}">
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-semibold">Previous Due</span>
                                <input type="number" class="form-control form-control-sm text-end w-50" id="previous_due" readonly step="1">
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-bold text-primary">Total Payable</span>
                                <input type="number" class="form-control form-control-sm text-end w-50 fw-bold text-primary" id="total_payable" readonly step="1">
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span class="fw-semibold">Total Paid</span>
                                <input type="number" class="form-control form-control-sm text-end w-50" id="total_paid"
                                    name="total_paid" step="1" min="0" value="{{ old('total_paid', 0) }}">
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <span class="fw-bold text-danger">Due</span>
                                <input type="number" class="form-control form-control-sm text-end w-50 fw-bold text-danger" id="current_due" readonly step="1">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold d-block">Payment Method</label>
                                <select class="form-select form-select-sm" id="payment_account_id" name="payment_account_id">
                                    @foreach ($payment_accounts as $account)
                                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                                    @endforeach
                                </select>
                            </div>
            
                            <div class="mb-3">
                                <label class="form-label fw-semibold d-block">Narration</label>
                                <textarea class="form-control form-control-sm" id="narration" name="narration" rows="2"
                                    placeholder="Optional note...">{{ old('narration') }}</textarea>
                            </div>
                            <input type="hidden" id="vat_percentage" name="vat_percentage" value="0">
                            <input type="hidden" id="vat_amount" name="vat_amount">
                            <input type="hidden" id="grand_total" name="grand_total">
                        </div>
                    </div>
                </div>

                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-warning btn-lg px-5 fw-semibold">
                        <i class="ti ti-check"></i> Submit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="customer_error" class="alert alert-danger" style="display: none;"></div>
                    <form id="addCustomerForm">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Name</label><input type="text" class="form-control" name="name" required></div>
                            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone"></div>
                            <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
                            <div class="col-md-6"><label class="form-label">Credit Limit</label><input type="number" class="form-control" name="credit_limit" step="1" min="0" required></div>
                            <div class="col-md-6"><label class="form-label">Opening Due</label><input type="number" class="form-control" name="opening_due" step="1" min="0" value="0" required></div>
                            <div class="col-md-6"><label class="form-label">Balance Type</label>
                                <select class="form-control" name="balance_type" required>
                                    <option value="receivable">Receivable</option>
                                    <option value="payable">Payable</option>
                                </select>
                            </div>
                            <div class="col-md-6"><label class="form-label">Balance Date</label><input type="date" class="form-control" name="balance_date" value="{{ now()->format('Y-m-d') }}" required></div>
                            <div class="col-md-12"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"></textarea></div>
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

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .form-control:focus, .form-select:focus { border-color: #ffc107; box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25); }
    .btn-warning { background-color: #ff9800; border-color: #ff9800; }
    .btn-warning:hover { background-color: #f57c00; border-color: #f57c00; }
    .card { border-radius: 10px; }
    .select2-container--bootstrap-5 .select2-selection { border-radius: 0.375rem; }
    .select2-container--bootstrap-5 .select2-selection--single { height: 38px; padding-top: 6px; }
</style>
@endpush

@push('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function () {
        // Initialize Select2
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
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

        // Reload products when filters change
        $('#branch_id, #category_id').on('change', function () {
            $('#product_search_select').val(null).trigger('change');
        });

        let productIndex = 0;

        // Add Product to Table
        function addProduct(product) {
            const {
                id, name, selling_price = 0, conversion_factor = 1, where_factor = 1,
                base_conversion_factor = 1, base_uom = 'Unit', intermediate_uom = 'Unit',
                from_uom = 'Unit', available_stock = 0,category = "N/A",unit_cost=0
            } = product;

            const existingRow = $(`#product_summary_table tbody tr[data-product-id="${id}"]`);
            if (existingRow.length > 0) {
                const $qtyInput = existingRow.find('.quantity-base-input');
                let currentQty = parseFloat($qtyInput.val()) || 0;
                currentQty += 1;
                if (currentQty > available_stock) {
                    alert(`Stock insufficient! Available: ${available_stock} ${base_uom}`);
                    return;
                }
                $qtyInput.val(currentQty.toFixed(4));
                updateRowFromBase(existingRow);
                updateFinancialSummary();
                return;
            }

            const baseQty = 1;
            const altQty = toAlternativeUnit(baseQty, conversion_factor, where_factor, base_conversion_factor, from_uom, intermediate_uom);
            const subtotal = baseQty * parseFloat(selling_price);
            const stockAlt = toAlternativeUnit(available_stock, conversion_factor, where_factor, base_conversion_factor, from_uom, intermediate_uom);
        
            if (baseQty > available_stock) {
                alert(`Stock insufficient! Available: ${available_stock} ${base_uom}`);
                return;
            }

            $('#product_summary_table tbody').append(`
                <tr data-index="${productIndex++}" data-product-id="${id}"
                    data-conversion-factor="${conversion_factor}" data-where-factor="${where_factor}"
                    data-base-conversion-factor="${base_conversion_factor}" data-base-uom="${base_uom}"
                    data-intermediate-uom="${intermediate_uom}" data-from-uom="${from_uom}">
                    
                    <td>${name}<input type="hidden" name="product_id[]" value="${id}"></td>
                        <td>${category}</td>
                    <td><input type="number" class="form-control form-control-sm quantity-base-input"
                               name="quantity[]" required step="0.0001" min="0.0001" value="${baseQty}"></td>
                               
                    <td><input type="number" class="form-control form-control-sm unit-cost"
                               name="unit_pcost[]" step="0.01" min="0" readonly value="${parseFloat(unit_cost)}"></td>
                               
                    <td><input type="number" class="form-control form-control-sm unit-price"
                               name="unit_price[]" step="0.01" min="0" value="${parseFloat(selling_price)}"></td>
                               
                               
                    <td><input type="number" class="form-control form-control-sm sub-total"
                               name="sub_total[]" value="${subtotal.toFixed(2)}" readonly step="0.01"></td>
                    <td class="text-muted small">${parseFloat(stockAlt).toFixed(4)} (${Number(available_stock)} ${base_uom})</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm remove-row">
                            <i class="ti ti-trash"></i>
                        </button>
                    </td>
                    <input type="hidden" name="discount[]" value="0">
                </tr>
            `);
            updateFinancialSummary();
        }

        function toAlternativeUnit(qty, cf, wf, bcf, from, int) {
            return cf > 0 ? (qty / cf).toFixed(4) : qty.toFixed(4);
        }

        function toBaseUnit(input, cf, wf, bcf, from, int) {
            const q = parseFloat(input.replace(',', '.')) || 0;
            return cf > 0 ? (q * cf) : q;
        }

        function updateRowFromBase($row) {
            const qty = parseFloat($row.find('.quantity-base-input').val()) || 0;
            const price = parseFloat($row.find('.unit-price').val()) || 0;
            const cf = parseFloat($row.attr('data-conversion-factor')) || 1;
            $row.find('.alternative-quantity-input').val(toAlternativeUnit(qty, cf));
            $row.find('.sub-total').val((qty * price).toFixed(2));
            updateFinancialSummary();
        }

        function updateRowFromAlternative($row) {
            const input = $row.find('.alternative-quantity-input').val();
            const price = parseFloat($row.find('.unit-price').val()) || 0;
            const cf = parseFloat($row.attr('data-conversion-factor')) || 1;
            const base = toBaseUnit(input, cf);
            $row.find('.quantity-base-input').val(base.toFixed(4));
            $row.find('.sub-total').val((base * price).toFixed(2));
            updateFinancialSummary();
        }

        function updateRowTotal($row) {
            const qty = parseFloat($row.find('.quantity-base-input').val()) || 0;
            const price = parseFloat($row.find('.unit-price').val()) || 0;
            $row.find('.sub-total').val((qty * price).toFixed(2));
            updateFinancialSummary();
        }

        $(document).on('input', '.quantity-base-input', function () { updateRowFromBase($(this).closest('tr')); });
        $(document).on('input', '.alternative-quantity-input', function () { updateRowFromAlternative($(this).closest('tr')); });
        $(document).on('input', '.unit-price', function () { updateRowTotal($(this).closest('tr')); });
        $(document).on('click', '.remove-row', function () { $(this).closest('tr').remove(); updateFinancialSummary(); });

        function updateFinancialSummary() {
            let subtotal = 0;
            $('#product_summary_table tbody tr').each(function () {
                subtotal += parseFloat($(this).find('.sub-total').val()) || 0;
            });

            const discount = parseFloat($('#total_discount').val()) || 0;
            const previousDue = parseFloat($('#previous_due').val()) || 0;
            const net = subtotal - discount;
            const payable = Math.ceil(previousDue + net);
            const paid = parseFloat($('#total_paid').val()) || 0;
            const due = payable > paid ? Math.ceil(payable - paid) : 0;

            $('#subtotal').val(subtotal.toFixed(2));
            $('#total_payable').val(payable);
            $('#current_due').val(due);

            const custId = $('#customer_id').val();
            if (custId) {
                const limit = parseFloat($('#customer_id option:selected').data('credit-limit')) || 0;
                const totalDue = previousDue + due;
                $('#credit_limit_warning').remove();
                if (totalDue > limit && limit > 0) {
                    $('.card-body').prepend(`
                        <div id="credit_limit_warning" class="alert alert-danger">
                            Warning: Total due (${totalDue.toFixed(2)}) exceeds credit limit (${limit.toFixed(2)}).
                        </div>
                    `);
                }
            }
        }

        $('#total_discount, #total_paid').on('input', updateFinancialSummary);

        $('#customer_id').on('change', function () {
            const customerId = $(this).val();
            if (customerId) {
                $.get('{{ route('backend.sales.getCustomerDue') }}', { customer_id: customerId }, function(res) {
                    $('#previous_due').val(parseFloat(res.previous_due) || 0);
                    updateFinancialSummary();
                }).fail(function() {
                    $('#previous_due').val(0);
                    updateFinancialSummary();
                });
            } else {
                $('#previous_due').val(0);
                updateFinancialSummary();
            }
        });

        if ($('#customer_id').val()) $('#customer_id').trigger('change');

        $('#saveCustomerBtn').on('click', function () {
            const $btn = $(this);
            const originalText = $btn.html();
            $btn.prop('disabled', true).html('<i class="ti ti-loader"></i> Saving...');
            $('#customer_error').hide();

            $.ajax({
                url: '{{ route('backend.customers.store') }}',
                method: 'POST',
                data: $('#addCustomerForm').serialize(),
                success: function (res) {
                    if (res.success) {
                        const customer = res.customer;
                        const newOption = new Option(customer.name, customer.id, true, true);
                        $(newOption).data('due-amount', customer.due_amount);
                        $(newOption).data('credit-limit', customer.credit_limit);
                        $('#customer_id').append(newOption).trigger('change');

                        $('#previous_due').val(parseFloat(customer.due_amount) || 0);
                        updateFinancialSummary();
                        $('#addCustomerModal').modal('hide');
                        $('#addCustomerForm')[0].reset();
                    } else {
                        $('#customer_error').html(res.message || 'Error saving customer').show();
                    }
                },
                error: function (xhr) {
                    let errorMsg = 'Error saving customer.';
                    if (xhr.responseJSON?.errors) {
                        errorMsg = '<ul>' + Object.values(xhr.responseJSON.errors).flat().map(e => `<li>${e}</li>`).join('') + '</ul>';
                    } else if (xhr.responseJSON?.message) {
                        errorMsg = xhr.responseJSON.message;
                    }
                    $('#customer_error').html(errorMsg).show();
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        });

        $('form').on('submit', function (e) {
            const customerId = $('#customer_id').val();
            if (customerId) {
                const limit = parseFloat($('#customer_id option:selected').data('credit-limit')) || 0;
                const prev = parseFloat($('#previous_due').val()) || 0;
                const curr = parseFloat($('#current_due').val()) || 0;
                if ((prev + curr) > limit && limit > 0) {
                    e.preventDefault();
                    alert(`Total due (${(prev + curr).toFixed(2)}) exceeds credit limit (${limit.toFixed(2)}).`);
                    return false;
                }
            }
            if ($('#product_summary_table tbody tr').length === 0) {
                e.preventDefault();
                alert('Please add at least one product to the sale.');
                return false;
            }
            updateFinancialSummary();
        });
    });
</script>
@endpush