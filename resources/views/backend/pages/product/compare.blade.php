@extends('layouts.main')
@section('title', 'Product Comparison')

@push('css')
    <style>
        /* Reusing and slightly adjusting previous styles for consistency */
        #product-search-results {
            max-height: 300px;
            overflow-y: auto;
            position: absolute;
            width: 100%;
            z-index: 1000;
            display: none;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            border-radius: 8px;
            transform: translateY(5px);
            opacity: 0;
            transition: opacity 0.3s ease, transform 0.3s ease;
        }

        #product-search-results.show {
            opacity: 1;
            transform: translateY(0);
        }

        #product-search-results .product-item {
            padding: 12px 15px;
            cursor: pointer;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f5f5f5;
            transition: background-color 0.2s ease;
        }

        #product-search-results .product-item:last-child {
            border-bottom: none;
        }

        #product-search-results .product-item img {
            width: 50px;
            height: 50px;
            object-fit: cover;
            margin-right: 15px;
            border-radius: 6px;
            border: 1px solid #eee;
        }

        #product-search-results .product-details {
            flex-grow: 1;
        }

        #product-search-results .product-details strong {
            display: block;
            font-size: 16px;
            margin-bottom: 2px;
        }

        #product-search-results .product-details small {
            font-size: 13px;
        }

        #product-search-results div.no-results {
            padding: 15px;
            text-align: center;
        }

        /* Styles for the selected product and its suppliers */
        #selected-product-info {
            margin-top: 30px;
            padding: 20px;
            border-radius: 8px;
        }

        #selected-product-info h5 {
            margin-bottom: 15px;
        }

        #selected-product-info .product-display-area {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
        }

        #selected-product-info .product-display-area img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 20px;
        }

        #selected-product-info .product-details-display strong {
            font-size: 20px;
            color: #007bff;
            display: block;
            margin-bottom: 5px;
        }

        #selected-product-info .product-details-display p {
            margin-bottom: 5px;
        }

        #supplier-list .list-group-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 16px;
            padding: 10px 15px;
            border-left: 5px solid #007bff;
            /* Accent border */
            margin-bottom: 8px;
            border-radius: 5px;
        }

        #supplier-list .list-group-item:last-child {
            margin-bottom: 0;
        }

        /* Loading indicator for suppliers */
        #supplier-loading-indicator {
            text-align: center;
            padding: 15px;
            font-style: italic;
        }
    </style>
@endpush

@section('content')
    <div class="mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">প্রোডাক্ট সাপ্লায়ার তুলনা</h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-end mb-3">
                            <a href="{{ route('admin.product.index') }}" class="btn btn-secondary me-2">
                                <i class="ti ti-arrow-back me-1"></i> Back to Product List
                            </a>
                        </div>

                        <div class="form-group position-relative">
                            <label for="product_search">প্রোডাক্ট সার্চ করুন:</label>
                            <input type="text" class="form-control" id="product_search"
                                placeholder="প্রোডাক্টের নাম বা SKU লিখুন" autocomplete="off">
                            <div id="product-search-results" class="card"></div>

                        </div>
                        <div class="card mt-2">

                            <div id="selected-product-info" style="display: none;" class="card-body">
                                <h5>নির্বাচিত প্রোডাক্টের তথ্য ও সাপ্লায়ার তালিকা</h5>
                                <div class="product-display-area">
                                    <img id="selected-product-image" src="" alt="Product Image">
                                    <div class="product-details-display">
                                        <strong id="selected-product-name"></strong>
                                        <p>SKU: <span id="selected-product-sku"></span></p>
                                        <p>সাধারণ দাম: <span id="selected-product-general-price"></span></p>
                                        <p>ব্র্যান্ড: <span id="selected-product-brand"></span></p>
                                        <p>ক্যাটাগরি: <span id="selected-product-category"></span></p>
                                        <p>সাব-ক্যাটাগরি: <span id="selected-product-subcategory"></span></p>
                                    </div>
                                </div>

                                <h6>সাপ্লায়ার তালিকা:</h6>
                                <ul class="list-group" id="supplier-list">
                                    {{-- Suppliers will be dynamically loaded here --}}
                                </ul>
                                <div id="supplier-loading-indicator" style="display: none;">সাপ্লায়ার লোড হচ্ছে...</div>
                                <li class="list-group-item text-center text-muted" id="no-supplier-message"
                                    style="display: none;">এই প্রোডাক্টের জন্য কোনো সাপ্লায়ার পাওয়া যায়নি।</li>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Supplier Details Modal -->
    <div class="modal fade" id="supplierModal" tabindex="-1" aria-labelledby="supplierModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content rounded-3 shadow-lg">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="supplierModalLabel">Supplier Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item"><strong>Name:</strong> <span id="modalSupplierName"></span></li>
                        <li class="list-group-item"><strong>Phone:</strong> <span id="modalSupplierPhone"></span></li>
                        <li class="list-group-item"><strong>Email:</strong> <span id="modalSupplierEmail"></span></li>
                        <li class="list-group-item"><strong>Address:</strong> <span id="modalSupplierAddress"></span></li>
                        <li class="list-group-item"><strong>Company:</strong> <span id="modalSupplierCompany"></span></li>
                        <li class="list-group-item"><strong>Website:</strong> <a href="#" id="modalSupplierWebsite"
                                target="_blank"></a></li>
                        <li class="list-group-item"><strong>Note:</strong> <span id="modalSupplierNote"></span></li>
                        <li class="list-group-item"><strong>Due Amount:</strong> <span id="modalSupplierDue"></span></li>
                    </ul>

                    <!-- Banks Table -->
                    <h6 class="mt-3">Bank Accounts</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>Bank Name</th>
                                    <th>Branch</th>
                                    <th>Account No</th>
                                    <th>Routing No</th>
                                </tr>
                            </thead>
                            <tbody id="modalSupplierBanks">
                                <!-- dynamically filled -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            let typingTimer;
            const doneTypingInterval = 300;

            function showResults() {
                $('#product-search-results').addClass('show');
            }

            function hideResults() {
                $('#product-search-results').removeClass('show');
                setTimeout(() => {
                    $('#product-search-results').hide();
                }, 300);
            }

            // Product Search AJAX (initial product search)
            $('#product_search').on('keyup', function() {
                clearTimeout(typingTimer);
                let query = $(this).val();
                let resultsContainer = $('#product-search-results');
                resultsContainer.empty();

                if (query.length === 0) {
                    hideResults();
                    return;
                }

                typingTimer = setTimeout(function() {
                    if (query.length >= 1) {
                        $.ajax({
                            url: "{{ route('admin.product.compare.searchProducts') }}",
                            method: 'GET',
                            data: {
                                query: query
                            },
                            success: function(response) {
                                if (response.length > 0) {
                                    $.each(response, function(index, product) {
                                        resultsContainer.append(
                                            `<div class="product-item card-body"
                                                data-product-id="${product.id}"
                                                data-product-name="${product.name}"
                                                data-product-sku="${product.sku}"
                                                data-product-general-price="${product.general_price}"
                                                data-product-image="${product.image}"
                                                data-product-brand="${product.brand_name}"
                                                data-product-category="${product.category_name}"
                                                data-product-subcategory="${product.sub_category_name}">
                                                <img src="${product.image}" alt="${product.name}">
                                                <div class="product-details">
                                                    <strong>${product.name}</strong>
                                                    <small>SKU: ${product.sku} | দাম: ${product.general_price} | ব্র্যান্ড: ${product.brand_name} | ক্যাটাগরি: ${product.category_name}</small>
                                                </div>
                                            </div>`
                                        );
                                    });
                                    resultsContainer.show();
                                    showResults();
                                } else {
                                    resultsContainer.append(
                                        `<div class="no-results">কোনো প্রোডাক্ট পাওয়া যায়নি।</div>`
                                    );
                                    resultsContainer.show();
                                    showResults();
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error("AJAX Error: ", status, error);
                                resultsContainer.empty().append(
                                    `<div class="no-results">সার্চ করতে সমস্যা হয়েছে।</div>`
                                ).show();
                                showResults();
                            }
                        });
                    } else {
                        hideResults();
                    }
                }, doneTypingInterval);
            });

            // Hide search results when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#product_search, #product-search-results').length) {
                    hideResults();
                }
            });

            // Select product from search results - **UPDATED LOGIC HERE**
            $('#product-search-results').on('click', '.product-item', function() {
                let productId = $(this).data('product-id');
                let productName = $(this).data('product-name');
                let productSku = $(this).data('product-sku');
                let productGeneralPrice = $(this).data('product-general-price');
                let productImage = $(this).data('product-image');
                let productBrand = $(this).data('product-brand');
                let productCategory = $(this).data('product-category');
                let productSubCategory = $(this).data('product-subcategory');

                // Populate selected product info first
                $('#selected-product-image').attr('src', productImage);
                $('#selected-product-name').text(productName);
                $('#selected-product-sku').text(productSku);
                $('#selected-product-general-price').text(productGeneralPrice);
                $('#selected-product-brand').text(productBrand);
                $('#selected-product-category').text(productCategory);
                $('#selected-product-subcategory').text(productSubCategory);

                // Show the info section
                $('#selected-product-info').slideDown();

                // Clear previous suppliers and show loading indicator
                let supplierList = $('#supplier-list');
                supplierList.empty();
                $('#no-supplier-message').hide();
                $('#supplier-loading-indicator').show(); // Show loading message

                // Make a separate AJAX call to get suppliers for this specific product
                $.ajax({
                    url: `{{ url('/admin/product/compare') }}/${productId}/suppliers`, // Using url() helper for robust path
                    method: 'GET',
                    success: function(suppliers) {
                        $('#supplier-loading-indicator').hide();
                        if (suppliers.length > 0) {
                            $.each(suppliers, function(index, supplier) {
                                // সমস্যা: banks ডাটা JSON.stringify করা হয়েছে কিন্তু পরে parse করা হয়নি
                                supplierList.append(
                                    `<li class="list-group-item supplier-item"
                    data-id="${supplier.id}"
                    data-name="${supplier.name}"
                    data-phone="${supplier.phone}"
                    data-email="${supplier.email ?? ''}"
                    data-address="${supplier.address ?? ''}"
                    data-company="${supplier.company_name ?? ''}"  // company_name থেকে company তে পরিবর্তন
                    data-website="${supplier.website ?? ''}"
                    data-note="${supplier.note ?? ''}"
                    data-due="${supplier.due_amount ?? 0}"
                    data-banks='${JSON.stringify(supplier.banks ?? [])}'  // একক কোটেশনের ভিতরে JSON
                    >
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                        <strong>${supplier.name}</strong> <span class="text-muted">(${supplier.phone})</span>
                        </div>
                        <span class="badge bg-info text-dark">Details</span>
                    </div>
                </li>`
                                );
                            });
                        } else {
                            $('#no-supplier-message').show();
                        }
                    },

                    error: function(xhr, status, error) {
                        $('#supplier-loading-indicator')
                            .hide(); // Hide loading message on error
                        console.error("Failed to load suppliers: ", status, error);
                        supplierList.append(
                            `<li class="list-group-item text-danger">সাপ্লায়ার লোড করতে সমস্যা হয়েছে।</li>`
                        );
                    }
                });

                $('#product_search').val('');
                hideResults();
            });
        });



        $(document).on('click', '.supplier-item', function() {
            let supplier = $(this).data();

            // banks ডাটা parse করা প্রয়োজন
            if (typeof supplier.banks === 'string') {
                supplier.banks = JSON.parse(supplier.banks);
            }

            // Basic info
            $('#modalSupplierName').text(supplier.name);
            $('#modalSupplierPhone').text(supplier.phone);
            $('#modalSupplierEmail').text(supplier.email);
            $('#modalSupplierAddress').text(supplier.address);
            $('#modalSupplierCompany').text(supplier.company); // company_name নয়
            $('#modalSupplierNote').text(supplier.note);
            $('#modalSupplierDue').text(supplier.due);

            if (supplier.website) {
                $('#modalSupplierWebsite').text(supplier.website).attr('href', supplier.website);
            } else {
                $('#modalSupplierWebsite').text('').attr('href', '#');
            }

            // Clear previous banks
            $('#modalSupplierBanks').empty();

            // Banks list loop
            if (supplier.banks && supplier.banks.length > 0) {
                $.each(supplier.banks, function(i, bank) {
                    // routing_number দেখানোর জন্য কলাম যোগ করুন
                    $('#modalSupplierBanks').append(`
                <tr>
                  <td>${bank.bank_name}</td>
                  <td>${bank.branch}</td>
                  <td>${bank.account_number}</td>
                  <td>${bank.routing_number ?? ''}</td>  <!-- routing_number যোগ করুন -->
                </tr>
            `);
                });
            } else {
                $('#modalSupplierBanks').append(
                    `<tr><td colspan="4" class="text-center text-muted">No Bank Accounts</td></tr>`
                );
            }

            // Show modal (Bootstrap 5 way)
            let modal = new bootstrap.Modal(document.getElementById('supplierModal'));
            modal.show();
        });
    </script>
@endpush
