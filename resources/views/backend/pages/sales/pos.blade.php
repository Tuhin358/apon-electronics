@extends('layouts.main')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>POS Terminal - {{ now()->setTimeZone('Asia/Dhaka')->format('h:i A') }}
                ({{ now()->setTimeZone('Asia/Dhaka')->format('l, F d, Y') }})
            </h3>
            <a href="{{ route('backend.sales.index') }}" class="btn btn-secondary">Back to Sales</a>
        </div>
        <div class="card-body">
            <form action="{{ route('backend.sales.store') }}" method="POST" enctype="multipart/form-data" id="saleForm">
                @csrf

                <input type="hidden" id="hidden_total_discount" name="total_discount" value="0">
                <input type="hidden" id="hidden_vat_percentage" name="vat_percentage" value="0">
                <input type="hidden" id="hidden_total_paid" name="total_paid" value="0">
                <input type="hidden" id="hidden_payment_account_id" name="payment_account_id" value="">
                <input type="hidden" id="hidden_narration" name="narration" value="">


                <div class="row">
                    <div id="sale-summary" class="col-md-7">
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label for="branch_id" class="form-label visually-hidden">Branch</label>
                                <select class="form-control selectpicker" id="branch_id" name="branch_id" required>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="customer_id" class="form-label visually-hidden">Customer</label>
                                <div class="input-group">
                                    <select class="form-control selectpicker" id="customer_id" name="customer_id"
                                        data-live-search="true" required>
                                        @foreach ($customers as $customer)
                                            <option value="{{ $customer->id }}"
                                                data-due-amount="{{ $customer->due_amount ?? 0 }}"
                                                data-credit-limit="{{ $customer->credit_limit ?? 0 }}"
                                                {{ $customer->email == 'walking@gmail.com' ? 'selected' : '' }}>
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
                            <div class="col-md-3">
                                <label for="sale_date" class="form-label visually-hidden">Date</label>
                                <input type="date" class="form-control" id="sale_date" name="sale_date"
                                    value="{{ now()->format('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-2">
                                <label for="barcode_input" class="form-label visually-hidden">Barcode</label>
                                <input type="text" class="form-control" id="barcode_input"
                                    placeholder="Scan product code">
                            </div>
                        </div>
                        <h4>Sale Summary</h4>
                        <div class="mb-3">
                            <label for="product_search" class="form-label">Search Product</label>
                            <input type="text" class="form-control" id="product_search"
                                placeholder="Type product name or code">
                            <ul id="product_search_results" class="list-group" style="display: none;"></ul>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="sale_summary_table">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Stock</th>
                                        <th>Base Qty</th>
                                        <th>Alt Qty</th>
                                        <th>Unit Price</th>
                                        <th>Sub Total</th>

                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>

                    <div id="product-selection" class="col-md-5">
                        <div class="row">
                            <div class="col-md-3">
                                <h4>Filters</h4>
                                <div class="mb-3">
                                    <select class="form-control selectpicker" id="filter_type">
                                        <option value="size">Size</option>
                                        <option value="category">Category</option>

                                    </select>
                                </div>
                                <div id="filter_options_container" style="max-height: 500px; overflow-y: auto;">
                                </div>
                            </div>
                            <div class="col-md-9">
                                <h4>Product Grid</h4>
                                <div class="mb-3 d-flex gap-2">
                                    <input type="text" class="form-control" id="grid_product_search"
                                        placeholder="Search products">
                                    <button type="button" class="btn btn-secondary btn-sm"
                                        id="reset_grid">Reset</button>
                                </div>

                                <!-- Pagination Info -->
                                <div class="pagination-info" id="pagination_info">
                                    Showing 0 products
                                </div>

                                <!-- Product Grid -->
                                <div class="product-grid-container">
                                    <div id="product_grid" class="row ">
                                        <!-- Products will be loaded here via AJAX -->
                                    </div>
                                </div>

                                <!-- Pagination -->
                                <nav aria-label="Product grid pagination">
                                    <ul class="pagination justify-content-center" id="product_grid_pagination">
                                        <!-- Pagination will be loaded here via AJAX -->
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                        data-bs-target="#confirmSaleModal">Complete Sale</button>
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
    <div class="modal fade" id="confirmSaleModal" tabindex="-1" aria-labelledby="confirmSaleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmSaleModalLabel">Confirm Sale</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">


                    <h4>Financial Summary</h4>

                    <div id="credit_limit_warning" class="mt-2" style="display:none;">
                    </div>
                    <div class="row mb-3 mt-3">
                        <div class="col-md-3">
                            <label for="previous_due" class="form-label">Previous Due</label>
                            <input type="number" class="form-control" id="previous_due" value="0.00" readonly>
                        </div>
                        <div class="col-md-3">
                            <label for="subtotal" class="form-label">Subtotal</label>
                            <input type="number" class="form-control" id="subtotal" value="0.00" readonly>
                        </div>
                        <div class="col-md-3">
                            <label for="total_discount" class="form-label">Sale Discount</label>
                            <input type="number" class="form-control" id="total_discount" step="0.01"
                                min="0" value="0">
                        </div>
                        <div class="col-md-3">
                            <label for="vat_percentage" class="form-label">VAT %</label>
                            <input type="number" class="form-control" id="vat_percentage" step="0.01"
                                min="0" value="0">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-3 d-none">
                            <label for="vat_amount" class="form-label">VAT Amount</label>
                            <input type="number" class="form-control" id="vat_amount" value="0.00" readonly>
                        </div>
                        <div class="col-md-3">
                            <label for="grand_total" class="form-label">Grand Total</label>
                            <input type="number" class="form-control" id="grand_total" value="0.00" readonly>
                        </div>
                        <div class="col-md-3">
                            <label for="total_payable" class="form-label">Total Payable</label>
                            <input type="number" class="form-control" id="total_payable" value="0.00" readonly>
                        </div>
                        <div class="col-md-3">
                            <label for="total_paid" class="form-label">Amount Paid</label>
                            <input type="number" class="form-control" id="total_paid" step="0.01" min="0"
                                value="0">
                        </div>

                        <div class="col-md-3">
                            <label for="mark_paid" class="form-label">Mark as Paid</label> <br>
                            <button id="mark_paid" class="btn btn-primary">Paid</button>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="current_due" class="form-label">Current Due</label>
                            <input type="number" class="form-control" id="current_due" value="0.00" readonly>
                        </div>
                        <div class="col-md-3">
                            <label for="payment_account_id" class="form-label">Payment Method</label>
                            <select class="form-control" id="payment_account_id">
                                <option value="">Select Payment Method</option>
                                @foreach ($payment_accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="document" class="form-label">Attachment (Optional)</label>
                            <input type="file" class="form-control" id="document" name="document"
                                accept=".pdf,.jpg,.png">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <label for="narration" class="form-label">Narration / Notes</label>
                            <textarea class="form-control" id="narration" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="finalConfirmSaleBtn">Confirm Sale</button>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('css')
    <style>
        .product-grid-item {
            min-height: 180px;
            border: 1px solid #ddd;
            text-align: center;
            padding: 5px;
            cursor: pointer;
            box-shadow: 0 0 3px rgba(0, 0, 0, 0.1);
        }

        .filter-button {
            display: block;
            width: 100%;
            margin-bottom: 5px;
            text-align: left;
        }

        .filter-button.active {
            background-color: #0d6efd;
            color: white;
            border-color: #0d6efd;
        }

        /* Custom scrollbar for filter options */
        #filter_options_container::-webkit-scrollbar,
        #product_grid::-webkit-scrollbar {
            width: 6px;
        }

        #filter_options_container::-webkit-scrollbar-thumb,
        #product_grid::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 3px;
        }

        /* Search results styling */
        .product-result.active {
            background-color: #0d6efd !important;
            color: white !important;
        }

        .product-result:hover {
            background-color: #f8f9fa;
            cursor: pointer;
        }

        #product_search_results {
            position: absolute;
            z-index: 1000;
            width: 100%;
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #ddd;
            border-top: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        /* Pagination Styles */
        .pagination {
            margin: 10px 0;
        }

        .pagination .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }

        .pagination .page-link {
            color: #0d6efd;
        }



        .pagination-info {
            font-size: 0.875rem;
            color: #6c757d;
            margin-bottom: 10px;
        }
    </style>
@endpush


@push('js')
    <script>
        $(document).ready(function() {
            $('.selectpicker').selectpicker();


            let productIndex = 0;
            let currentFilter = {
                type: 'size',
                id: ''
            };
            let selectedResultIndex = -1;
            let currentPage = 1;
            let perPage = 12; // Number of products per page
            let totalProducts = 0;
            let lastPage = 1;

            // --- END UNIT CONVERSION FUNCTIONS ---

            // --- DYNAMIC FILTERING & GRID LOGIC ---
            const allCategories = @json($categories);
            const allSizes = @json($sizes);

            function loadFilterOptions(filterType) {
                const $container = $('#filter_options_container');
                $container.empty();

                const data = filterType === 'category' ? allCategories : allSizes;
                const label = filterType === 'category' ? 'Category' : 'Size';
                const filterClass = filterType === 'category' ? 'category-filter-btn' : 'size-filter-btn';

                $container.append(
                    `<button type="button" class="btn btn-sm btn-outline-dark filter-button all-filter-btn active" data-id="">All ${label}s</button>`
                );

                $.each(data, function(index, item) {
                    $container.append(`
                    <button type="button" class="btn btn-sm btn-outline-dark filter-button ${filterClass}" data-id="${item.id}">
                        ${item.name}
                    </button>
                `);
                });
            }

            // Initial load
            loadFilterOptions('size');
            updateProductGrid('', 1);

            $('#filter_type').on('change', function() {
                currentFilter.type = $(this).val();
                currentFilter.id = ''; // Reset selected filter
                loadFilterOptions(currentFilter.type);
                updateProductGrid('', 1); // Reload grid with page 1
            });

            // Handle filter button clicks
            $(document).on('click', '.category-filter-btn, .size-filter-btn, .all-filter-btn', function() {
                $('#filter_options_container .filter-button').removeClass('active');
                $(this).addClass('active');

                currentFilter.id = $(this).data('id');
                updateProductGrid($('#grid_product_search').val(), 1);
            });

            // Product Grid Search & Reset
            $('#grid_product_search').on('input', function() {
                updateProductGrid($(this).val(), 1);
            });

            $('#reset_grid').on('click', function() {
                $('#grid_product_search').val('');
                currentFilter.id = '';
                $('#filter_options_container .filter-button').removeClass('active');
                $('#filter_options_container .all-filter-btn').addClass('active');
                updateProductGrid('', 1);
            });


            // Pagination click handler
            $(document).on('click', '.page-link', function(e) {
                e.preventDefault();
                const page = $(this).data('page');
                if (page) {
                    updateProductGrid($('#grid_product_search').val(), page);
                }
            });

            function updateProductGrid(query, page = 1) {
                currentPage = page;
                const data = {
                    query: query,
                    branch_id: $('#branch_id').val(),
                    page: page,
                    per_page: perPage,
                    with_pagination: true
                };

                if (currentFilter.type === 'category' && currentFilter.id) {
                    data.category_id = currentFilter.id;
                } else if (currentFilter.type === 'size' && currentFilter.id) {
                    data.size_id = currentFilter.id;
                }

                // Show loading indicator
                $('#product_grid').html(
                    '<div class="col-12 text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>'
                );

                $.ajax({
                    url: '{{ route('backend.sales.searchProducts') }}',
                    method: 'GET',
                    data: data,
                    success: function(response) {
                        $('#product_grid').empty();

                        if (response.success && response.data.data && response.data.data.length > 0) {
                            // Update pagination info
                            totalProducts = response.data.total;
                            lastPage = response.data.last_page;

                            // Update pagination info text
                            const start = (response.data.current_page - 1) * response.data.per_page + 1;
                            const end = Math.min(start + response.data.per_page - 1, response.data
                                .total);
                            $('#pagination_info').text(
                                `Showing ${start}-${end} of ${response.data.total} products`);

                            // Render products
                            $.each(response.data.data, function(index, product) {
                                const stock = Number(product.available_stock).toFixed(2) || 0;
                                $('#product_grid').append(`
                                <div class="product-grid-item col-4"
                                    data-id="${product.id}"
                                    data-name="${product.name}"
                                    data-price="${product.selling_price || 0}"
                                    data-conversion-factor="${product.conversion_factor || 1}"
                                    data-where-factor="${product.where_factor || 1}"
                                    data-base-conversion-factor="${product.base_conversion_factor || 1}"
                                    data-base-uom="${product.base_uom || 'Unit'}"
                                    data-intermediate-uom="${product.intermediate_uom || 'Unit'}"
                                    data-available-stock="${stock}"
                                    data-from-uom="${product.from_uom || 'Unit'}">
                                    <img src="/storage/${product.image || 'default.jpg'}" alt="${product.name}" style="max-width: 80px; max-height: 80px;">
                                    <p class="mb-0">${product.name}</p>
                                    <small>৳${product.selling_price || 0}<br>Stock: ${stock}</small>
                                </div>
                            `);
                            });

                            // Render pagination
                            renderPagination(response.data);
                        } else {
                            $('#product_grid').html(
                                '<p class="text-muted col-12 text-center">No products found.</p>');
                            $('#pagination_info').text('Showing 0 products');
                            $('#product_grid_pagination').empty();
                        }
                    },
                    error: function(xhr) {
                        $('#product_grid').html(
                            '<p class="text-danger col-12 text-center">Error loading products.</p>');
                        $('#pagination_info').text('Error loading products');
                        $('#product_grid_pagination').empty();
                    }
                });
            }



            function renderPagination(paginationData) {
                const $pagination = $('#product_grid_pagination');
                $pagination.empty();

                if (paginationData.last_page <= 1) return;

                const currentPage = paginationData.current_page;
                const lastPage = paginationData.last_page;
                const maxPagesToShow = 5; // Number of page links to show around the current page
                const delta = Math.floor(maxPagesToShow / 2); // Pages to show on each side of current page
                let startPage = Math.max(1, currentPage - delta);
                let endPage = Math.min(lastPage, currentPage + delta);

                // Adjust start and end to always show maxPagesToShow pages when possible
                if (endPage - startPage + 1 < maxPagesToShow) {
                    if (currentPage < lastPage / 2) {
                        endPage = Math.min(lastPage, startPage + maxPagesToShow - 1);
                    } else {
                        startPage = Math.max(1, endPage - maxPagesToShow + 1);
                    }
                }

                // Previous button
                const prevDisabled = currentPage === 1 ? 'disabled' : '';
                $pagination.append(`
        <li class="page-item ${prevDisabled}">
            <a class="page-link" href="#" data-page="${currentPage - 1}" aria-label="Previous">
                <span aria-hidden="true">&laquo;</span>
            </a>
        </li>
    `);

                // First page
                if (startPage > 1) {
                    $pagination.append(`
            <li class="page-item">
                <a class="page-link" href="#" data-page="1">1</a>
            </li>
        `);
                    if (startPage > 2) {
                        $pagination.append(`
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
            `);
                    }
                }

                // Page numbers
                for (let i = startPage; i <= endPage; i++) {
                    const active = i === currentPage ? 'active' : '';
                    $pagination.append(`
            <li class="page-item ${active}">
                <a class="page-link" href="#" data-page="${i}">${i}</a>
            </li>
        `);
                }

                // Last page and ellipsis
                if (endPage < lastPage) {
                    if (endPage < lastPage - 1) {
                        $pagination.append(`
                <li class="page-item disabled">
                    <span class="page-link">...</span>
                </li>
            `);
                    }
                    $pagination.append(`
            <li class="page-item">
                <a class="page-link" href="#" data-page="${lastPage}">${lastPage}</a>
            </li>
        `);
                }

                // Next button
                const nextDisabled = currentPage === lastPage ? 'disabled' : '';
                $pagination.append(`
        <li class="page-item ${nextDisabled}">
            <a class="page-link" href="#" data-page="${currentPage + 1}" aria-label="Next">
                <span aria-hidden="true">&raquo;</span>
            </a>
        </li>
    `);
            }


            // --- SALE SUMMARY LOGIC ---
            $(document).on('click', '.product-grid-item', function() {
                const product = {
                    id: $(this).data('id'),
                    name: $(this).data('name'),
                    selling_price: $(this).data('price'),
                    conversion_factor: $(this).data('conversion-factor'),
                    where_factor: $(this).data('where-factor'),
                    base_conversion_factor: $(this).data('base-conversion-factor'),
                    base_uom: $(this).data('base-uom'),
                    intermediate_uom: $(this).data('intermediate-uom'),
                    available_stock: $(this).data('available-stock'),
                    from_uom: $(this).data('from-uom')
                };
                addProduct(product);
            });

            function addProduct(product) {
                const existingRow = $(`#sale_summary_table tbody tr[data-product-id="${product.id}"]`);

                if (existingRow.length) {
                    const $qtyInput = existingRow.find('.quantity-base-input');
                    $qtyInput.val(parseFloat($qtyInput.val()) + 1);
                    updateRowFromBase(existingRow);
                    return;
                }

                const initialBaseQuantity = 1;
                const initialAltUnit = toAlternativeUnit(initialBaseQuantity, product.conversion_factor, product
                    .where_factor, product.base_conversion_factor, product.from_uom, product.intermediate_uom);
                const initialSubtotal = initialBaseQuantity * product.selling_price;
                const stockBase = product.available_stock || 0;

                const stockAlt = toAlternativeUnit(stockBase, product.conversion_factor, product.where_factor,
                    product.base_conversion_factor, product.from_uom, product.intermediate_uom);

                $('#sale_summary_table tbody').append(`
                <tr data-index="${productIndex}" data-product-id="${product.id}"
                    data-conversion-factor="${product.conversion_factor}"
                    data-where-factor="${product.where_factor}"
                    data-base-conversion-factor="${product.base_conversion_factor}"
                    data-base-uom="${product.base_uom}"
                    data-intermediate-uom="${product.intermediate_uom}"
                    data-from-uom="${product.from_uom}">
                    <td>${product.name}<input type="hidden" name="product_id[]" value="${product.id}"></td>

                     <td>
                       (${Number(stockBase).toFixed(2)})
                    </td>


                    <td><input type="number" class="form-control quantity-base-input" required name="quantity[]" step="0.0001" min="0" value="${initialBaseQuantity}"></td>
                    <td><input type="text" class="form-control alternative-quantity-input" placeholder="e.g., 2 ${product.from_uom} 5 ${product.intermediate_uom}" value="${initialAltUnit}"></td>
                    <td><input type="number" class="form-control unit-price" name="unit_price[]" step="0.01" min="0" value="${product.selling_price || 0}"></td>
                    <td><input type="number" class="form-control sub-total" readonly value="${Number(initialSubtotal).toFixed(2)}"></td>

                    <td><button type="button" class="btn btn-danger btn-sm remove-row">X</button></td>
                </tr>
            `);
                updateFinancialSummary();
                productIndex++;
            }

            // Remove Row Event
            $(document).on('click', '.remove-row', function() {
                $(this).closest('tr').remove();
                updateFinancialSummary();
            });

            // Input Change Events
            $(document).on('input', '.quantity-base-input, .alternative-quantity-input, .unit-price, .discount',
                function() {
                    const $row = $(this).closest('tr');
                    if ($(this).hasClass('alternative-quantity-input')) {
                        updateRowFromAlternative($row);
                    } else if ($(this).hasClass('quantity-base-input')) {
                        updateRowFromBase($row);
                    } else {
                        updateRowTotal($row);
                    }
                });

            // Update Row Logic
            function updateRowFromBase($row) {
                const quantity = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const unitPrice = parseFloat($row.find('.unit-price').val()) || 0;
                const discount = parseFloat($row.find('.discount').val()) || 0;
                const $alternativeQuantity = $row.find('.alternative-quantity-input');
                const $subTotal = $row.find('.sub-total');

                const conversionFactor = parseFloat($row.attr('data-conversion-factor'));
                const whereFactor = parseFloat($row.attr('data-where-factor'));
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor'));
                const fromUom = $row.attr('data-from-uom');
                const intermediateUom = $row.attr('data-intermediate-uom');

                // Update Alternative Quantity Display
                const altUnit = toAlternativeUnit(quantity, conversionFactor, whereFactor, baseConversionFactor,
                    fromUom, intermediateUom);
                $alternativeQuantity.val(altUnit);

                const itemSubtotal = (quantity * unitPrice);
                $subTotal.val(itemSubtotal.toFixed(2));
                updateFinancialSummary();
            }

            function updateRowFromAlternative($row) {
                const alternativeInput = $row.find('.alternative-quantity-input').val();
                const unitPrice = parseFloat($row.find('.unit-price').val()) || 0;
                const discount = parseFloat($row.find('.discount').val()) || 0;
                const $baseQuantity = $row.find('.quantity-base-input');
                const $subTotal = $row.find('.sub-total');

                const conversionFactor = parseFloat($row.attr('data-conversion-factor'));
                const whereFactor = parseFloat($row.attr('data-where-factor'));
                const baseConversionFactor = parseFloat($row.attr('data-base-conversion-factor'));
                const fromUom = $row.attr('data-from-uom');
                const intermediateUom = $row.attr('data-intermediate-uom');

                // Update Base Quantity Input
                const baseQuantity = toBaseUnit(alternativeInput, conversionFactor, whereFactor,
                    baseConversionFactor, fromUom, intermediateUom);
                $baseQuantity.val(baseQuantity);

                const itemSubtotal = (baseQuantity * unitPrice);
                $subTotal.val(itemSubtotal.toFixed(2));
                updateFinancialSummary();
            }

            function updateRowTotal($row) {
                const quantity = parseFloat($row.find('.quantity-base-input').val()) || 0;
                const unitPrice = parseFloat($row.find('.unit-price').val()) || 0;
                const $subTotal = $row.find('.sub-total');

                const itemSubtotal = (quantity * unitPrice);
                $subTotal.val(itemSubtotal.toFixed(2));
                updateFinancialSummary();
            }

            // --- FINANCIAL SUMMARY LOGIC ---
            function updateFinancialSummary() {
                let subtotalBeforeItemDiscount = 0;

                $('#sale_summary_table tbody tr').each(function() {
                    const quantity = parseFloat($(this).find('.quantity-base-input').val()) || 0;
                    const unitPrice = parseFloat($(this).find('.unit-price').val()) || 0;

                    subtotalBeforeItemDiscount += quantity * unitPrice;
                });

                const previousDue = Math.ceil($('#previous_due').val()) || 0;
                const totalDiscount = parseFloat($('#total_discount').val()) || 0;
                const vatPercentage = parseFloat($('#vat_percentage').val()) || 0;

                const netSubtotal = subtotalBeforeItemDiscount;
                const vatAmount = netSubtotal * (vatPercentage / 100);
                const grandTotal = netSubtotal + vatAmount - totalDiscount;
                const totalPayable = previousDue + grandTotal;
                const totalPaid = Math.ceil($('#total_paid').val()) || 0;
                const currentDue = totalPayable - totalPaid;

                // Update Modal Fields
                $('#subtotal').val(netSubtotal.toFixed(2));
                $('#vat_amount').val(vatAmount.toFixed(2));
                $('#grand_total').val(grandTotal.toFixed(2));
                $('#total_payable').val(totalPayable.toFixed(2));
                $('#current_due').val(currentDue.toFixed(2));

                // Check Credit Limit
                checkCreditLimit(currentDue);
            }

            // --- CREDIT LIMIT CHECK LOGIC ---
            function checkCreditLimit(currentDue) {
                const $customerSelect = $('#customer_id');
                const selectedOption = $customerSelect.find('option:selected');
                const creditLimit = parseFloat(selectedOption.data('credit-limit')) || 0;

                const $warningDiv = $('#credit_limit_warning');

                if (currentDue > creditLimit) {
                    const exceededAmount = (currentDue - creditLimit).toFixed(2);
                    $warningDiv.html(
                        `⚠️ <strong>Warning:</strong> Credit Limit Exceeded! (Limit: ${creditLimit.toFixed(2)} | Exceeded by: ${exceededAmount})`
                    ).addClass('alert alert-warning').show();
                } else {
                    $warningDiv.hide().empty();
                }
            }

            // Event listeners for financial inputs
            $('#total_discount, #vat_percentage, #total_paid').on('input', updateFinancialSummary);

            // Customer change to fetch previous due and credit limit
            $('#customer_id').on('change', function() {
                const customerId = $(this).val();

                // Clear existing warning
                $('#credit_limit_warning').hide().empty();

                if (customerId) {
                    const selectedOption = $(this).find('option:selected');
                    const initialDue = selectedOption.data('due-amount');
                    const creditLimit = selectedOption.data('credit-limit');

                    if (initialDue !== undefined && initialDue !== null) {
                        $('#previous_due').val(parseFloat(initialDue).toFixed(2));
                        updateFinancialSummary();
                    } else {
                        // Fallback to AJAX if data attribute is missing
                        $.ajax({
                            url: '{{ route('backend.sales.getCustomerDue') }}',
                            method: 'GET',
                            data: {
                                customer_id: customerId
                            },
                            success: function(response) {
                                $('#previous_due').val(parseFloat(response.previous_due || 0)
                                    .toFixed(2));
                                updateFinancialSummary();
                            },
                            error: function() {
                                $('#previous_due').val('0.00');
                                updateFinancialSummary();
                            }
                        });
                    }
                } else {
                    $('#previous_due').val('0.00');
                    updateFinancialSummary();
                }
            }).trigger('change');

            // --- PRODUCT SEARCH WITH KEYBOARD NAVIGATION AND AUTO-INSERT ---
            $('#product_search').on('input', function() {
                const search = $(this).val();
                selectedResultIndex = -1;

                if (search.length < 1) {
                    $('#product_search_results').hide();
                    return;
                }

                $.ajax({
                    url: '{{ route('backend.sales.searchProducts') }}',
                    method: 'GET',
                    data: {
                        query: search,
                        branch_id: $('#branch_id').val()
                    },
                    success: function(response) {
                        $('#product_search_results').empty();
                        if (response.success && response.data.length > 0) {

                            // AUTO-INSERT: If only one product found, add it automatically
                            if (response.data.length === 1) {
                                const product = response.data[0];
                                const productData = {
                                    id: product.id,
                                    name: product.name,
                                    selling_price: product.selling_price,
                                    conversion_factor: product.conversion_factor || 1,
                                    where_factor: product.where_factor || 1,
                                    base_conversion_factor: product
                                        .base_conversion_factor || 1,
                                    base_uom: product.base_uom || 'Unit',
                                    intermediate_uom: product.intermediate_uom || 'Unit',
                                    from_uom: product.from_uom || 'Unit',
                                    available_stock: product.available_stock || 0
                                };

                                addProduct(productData);
                                $('#product_search').val('').focus();
                                $('#product_search_results').hide();
                                return;
                            }

                            // Multiple products found - show the list
                            $('#product_search_results').show();
                            $.each(response.data, function(index, product) {
                                const isActive = index === 0 ? 'active' : '';
                                $('#product_search_results').append(`
                                <li class="list-group-item product-result ${isActive}"
                                    data-id="${product.id}"
                                    data-name="${product.name}"
                                    data-selling-price="${product.selling_price}"
                                    data-conversion-factor="${product.conversion_factor || 1}"
                                    data-where-factor="${product.where_factor || 1}"
                                    data-base-conversion-factor="${product.base_conversion_factor || 1}"
                                    data-base-uom="${product.base_uom}"
                                    data-intermediate-uom="${product.intermediate_uom}"
                                    data-from-uom="${product.from_uom}"
                                    data-available-stock="${product.available_stock || 0}">
                                    ${product.name} (${product.sku}) - Stock: ${toAlternativeUnit(product.available_stock, product.conversion_factor, product.where_factor, product.base_conversion_factor, product.from_uom, product.intermediate_uom)}
                                </li>
                            `);
                            });
                            selectedResultIndex = 0;
                        } else {
                            $('#product_search_results').show().append(
                                '<li class="list-group-item text-muted">No products found.</li>'
                            );
                        }
                    },
                    error: function() {
                        $('#product_search_results').empty().show().append(
                            '<li class="list-group-item text-danger">Error loading products.</li>'
                        );
                    }
                });
            });

            // Keyboard navigation for search results
            $('#product_search').on('keydown', function(e) {
                const $results = $('#product_search_results .product-result');
                const resultsCount = $results.length;

                if (resultsCount === 0) return;

                switch (e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        selectedResultIndex = (selectedResultIndex + 1) % resultsCount;
                        updateSelectedResult($results, selectedResultIndex);
                        break;

                    case 'ArrowUp':
                        e.preventDefault();
                        selectedResultIndex = (selectedResultIndex - 1 + resultsCount) % resultsCount;
                        updateSelectedResult($results, selectedResultIndex);
                        break;

                    case 'Enter':
                        e.preventDefault();
                        if (selectedResultIndex >= 0 && selectedResultIndex < resultsCount) {
                            const $selectedResult = $results.eq(selectedResultIndex);
                            selectProductFromResult($selectedResult);
                        } else if (resultsCount === 1) {
                            // If only one result, select it automatically
                            selectProductFromResult($results.first());
                        }
                        break;

                    case 'Escape':
                        $('#product_search_results').hide();
                        selectedResultIndex = -1;
                        break;
                }
            });

            function updateSelectedResult($results, index) {
                $results.removeClass('active bg-primary text-white');
                $results.eq(index).addClass('active bg-primary text-white');

                // Scroll into view if needed
                const selectedElement = $results.get(index);
                if (selectedElement) {
                    selectedElement.scrollIntoView({
                        block: 'nearest',
                        behavior: 'smooth'
                    });
                }
            }

            function selectProductFromResult($result) {
                const product = {
                    id: $result.data('id'),
                    name: $result.data('name'),
                    selling_price: $result.data('selling-price'),
                    conversion_factor: $result.data('conversion-factor'),
                    where_factor: $result.data('where-factor'),
                    base_conversion_factor: $result.data('base-conversion-factor'),
                    base_uom: $result.data('base-uom'),
                    intermediate_uom: $result.data('intermediate-uom'),
                    from_uom: $result.data('from-uom'),
                    available_stock: $result.data('available-stock')
                };

                addProduct(product);
                $('#product_search').val('');
                $('#product_search_results').hide();
                selectedResultIndex = -1;

                // Refocus on search input for next entry
                setTimeout(() => {
                    $('#product_search').focus();
                }, 100);
            }

            // Handle product selection from search results by click
            $(document).on('click', '.product-result', function() {
                selectProductFromResult($(this));
            });

            // Close results when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#product_search, #product_search_results').length) {
                    $('#product_search_results').hide();
                    selectedResultIndex = -1;
                }
            });

            // --- MODAL & SUBMISSION LOGIC ---
            $('#finalConfirmSaleBtn').on('click', function() {
                const paymentAccountId = $('#payment_account_id').val();
                const totalPaid = parseFloat($('#total_paid').val()) || 0;
                const currentDue = parseFloat($('#current_due').val()) || 0;
                const $customerSelect = $('#customer_id');
                const selectedOption = $customerSelect.find('option:selected');
                const creditLimit = Number(selectedOption.data('credit-limit')) || 0;

                if ($('#sale_summary_table tbody tr').length === 0) {
                    alert('Please add at least one product to the sale.');
                    return;
                }

                if ((totalPaid > 0 || currentDue > 0) && !paymentAccountId) {
                    alert('Please select a Payment Method.');
                    $('#payment_account_id').focus();
                    return;
                }

                // Check if credit limit is 0 and current due exists
                if (creditLimit < currentDue) {
                    alert('Customer has a credit limit of 0. No due amount is allowed.');
                    return;
                }

                const $warningDiv = $('#credit_limit_warning');
                if ($warningDiv.is(':visible')) {
                    if (!confirm(
                            'Credit Limit has been exceeded. Do you want to continue with the sale?')) {
                        return;
                    }
                }

                $('#hidden_total_discount').val($('#total_discount').val());
                $('#hidden_vat_percentage').val($('#vat_percentage').val());
                $('#hidden_total_paid').val($('#total_paid').val());
                $('#hidden_payment_account_id').val(paymentAccountId);
                $('#hidden_narration').val($('#narration').val());

                $('#saleForm').submit();
            });

            $('#saleForm').on('submit', function(e) {
                if (!$('#hidden_payment_account_id').val() && $('#sale_summary_table tbody tr').length >
                    0) {
                    e.preventDefault();
                    $('#confirmSaleModal').modal('show');
                }
            });

            // --- CUSTOMER MANAGEMENT ---
            $('#saveCustomerBtn').on('click', function() {
                const formData = $('#addCustomerForm').serialize();

                $.ajax({
                    url: '{{ route('backend.customers.store') }}',
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            // Add new customer to the selectpicker
                            const $customerSelect = $('#customer_id');

                            $customerSelect.selectpicker('destroy');

                            $customerSelect.append(`
                            <option value="${response.customer.id}"
                                data-due-amount="${response.customer.due_amount}"
                                data-credit-limit="${response.customer.credit_limit}">
                                ${response.customer.name}
                            </option>
                        `);

                            // Select the newly added customer
                            $customerSelect.val(response.customer.id);

                            $('#customer_id').selectpicker({
                                liveSearch: true,
                                title: 'Select a Customer'
                            });

                            // Update financial summary with new customer's due
                            $('#previous_due').val(parseFloat(response.customer.due_amount)
                                .toFixed(2));
                            updateFinancialSummary();

                            // Close modal
                            $('#addCustomerModal').modal('hide');

                            // Reset form
                            $('#addCustomerForm')[0].reset();
                            $('#customer_error').hide().empty();
                        } else {
                            // Show warning for duplicate phone
                            $('#customer_error').html(response.message).show();
                        }
                    },
                    error: function(xhr) {
                        $('#customer_error').html(xhr.responseJSON.message ||
                                'Failed to create customer.')
                            .show();
                    }
                });
            });

            // --- BARCODE INPUT HANDLER ---
            $('#barcode_input').on('keypress', function(e) {
                if (e.which === 13) { // Enter key pressed
                    e.preventDefault();
                    const barcode = $(this).val().trim();
                    if (!barcode) {
                        alert('Please enter or scan a valid barcode.');
                        return;
                    }

                    $.ajax({
                        url: '{{ route('backend.sales.searchProducts') }}',
                        method: 'GET',
                        data: {
                            query: barcode,
                            branch_id: $('#branch_id').val()
                        },
                        success: function(response) {
                            if (response.success && response.data.length > 0) {
                                const product = response.data[
                                    0]; // Take the first matching product
                                addProduct({
                                    id: product.id,
                                    name: product.name,
                                    selling_price: product.selling_price,
                                    conversion_factor: product.conversion_factor || 1,
                                    where_factor: product.where_factor || 1,
                                    base_conversion_factor: product
                                        .base_conversion_factor || 1,
                                    base_uom: product.base_uom || 'Unit',
                                    intermediate_uom: product.intermediate_uom ||
                                        'Unit',
                                    from_uom: product.from_uom || 'Unit',
                                    available_stock: product.available_stock || 0
                                });
                                $('#barcode_input').val('').focus(); // Clear and refocus input
                            } else {
                                alert('No product found with barcode: ' + barcode);
                                $('#barcode_input').val('').focus();
                            }
                        },
                        error: function(xhr) {
                            alert('Error fetching product: ' + (xhr.responseJSON?.message ||
                                'Unknown error'));
                            $('#barcode_input').val('').focus();
                        }
                    });
                }
            });

            // --- AUTO-FOCUS MANAGEMENT ---
            // Auto-focus on search input when page loads and after modal closes
            $('#product_search').focus();

            // Refocus after modal close
            $('.modal').on('hidden.bs.modal', function() {
                $('#product_search').focus();
            });

            // Focus management between different inputs
            $('#barcode_input').on('focus', function() {
                $('#product_search_results').hide();
            });

            $('#product_search').on('focus', function() {
                $('#barcode_input').blur();
            });


            $("#mark_paid").on('click', function() {
                const totalPayable = parseFloat($('#total_payable').val()) || 0;
                $('#total_paid').val(totalPayable.toFixed(2));
                updateFinancialSummary();
            });

        });
    </script>
@endpush
