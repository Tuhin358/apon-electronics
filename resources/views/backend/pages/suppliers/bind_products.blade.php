@extends('layouts.main')
@section('title', 'Supplier Product Binding')

@push("css")
    {{-- অতিরিক্ত CSS যুক্ত করুন --}}
    <style>
        /* Product Search Box Styling */
        #product_search {
            border-radius: 8px; /* Slightly rounded corners */
            border: 1px solid #dcdcdc; /* Lighter border */
            padding: 10px 15px; /* More padding */
            box-shadow: 0 2px 5px rgba(0,0,0,0.05); /* Subtle shadow */
            transition: all 0.3s ease; /* Smooth transition for focus */
        }
        #product_search:focus {
            border-color: #007bff; /* Primary color on focus */
            box-shadow: 0 2px 8px rgba(0,123,255,0.2); /* Enhanced shadow on focus */
            outline: none; /* Remove default outline */
        }

        /* Product Search Results Styling */
        #product-search-results {
            border: 1px solid #e0e0e0; /* Lighter, more modern border */
            max-height: 300px; /* Increased height for more results */
            overflow-y: auto;
            position: absolute;
            width: 100%;
            background-color: #ffffff; /* Pure white background */
            z-index: 1000;
            display: none;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15); /* More prominent, softer shadow */
            border-radius: 8px; /* Rounded corners for the results box */
            transform: translateY(5px); /* Slightly move down on display for a subtle effect */
            opacity: 0; /* Start hidden for animation */
            transition: opacity 0.3s ease, transform 0.3s ease; /* Smooth fade and slide */
        }
        #product-search-results.show {
            opacity: 1; /* Fully visible */
            transform: translateY(0); /* Return to original position */
        }

        #product-search-results .product-item {
            padding: 12px 15px; /* More padding for individual items */
            cursor: pointer;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f5f5f5; /* Very light separator */
            transition: background-color 0.2s ease; /* Smooth hover effect */
        }
        #product-search-results .product-item:last-child {
            border-bottom: none;
        }
        #product-search-results .product-item:hover {
            background-color: #f8f9fa; /* Lighter hover background */
        }
        #product-search-results .product-item img {
            width: 50px; /* Slightly larger image */
            height: 50px;
            object-fit: cover;
            margin-right: 15px; /* More space to the right */
            border-radius: 6px; /* Slightly more rounded image corners */
            border: 1px solid #eee; /* Light border for images */
        }
        #product-search-results .product-details {
            flex-grow: 1;
        }
        #product-search-results .product-details strong {
            display: block;
            font-size: 16px; /* Slightly larger product name */
            color: #333; /* Darker text for name */
            margin-bottom: 2px;
        }
        #product-search-results .product-details small {
            color: #777; /* Slightly darker grey for details */
            font-size: 13px; /* Slightly smaller detail text */
        }
        .product-image-thumbnail {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #e0e0e0; /* Consistent border for thumbnails */
        }
        /* No search results message */
        #product-search-results div.no-results {
            padding: 15px;
            text-align: center;
            color: #888;
        }
    </style>
@endpush

@section('content')
    <div class="mt-4">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">সাপ্লায়ার: {{ $supplier->name }} - প্রোডাক্ট বাইন্ডিং</h3>
                    </div>
                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        <div class="d-flex justify-content-end mb-3">
                            <a href="{{ route('backend.supplier.index') }}" class="btn btn-secondary me-2">
                                <i class="ti ti-arrow-back me-1"></i> Back to List
                            </a>
                            <a href="{{ route('backend.supplier.create') }}" class="btn btn-primary">
                                <i class="ti ti-plus me-1"></i> Create New Supplier
                            </a>
                        </div>

                        <form action="{{ route('backend.supplier.syncProducts', $supplier->id) }}" method="POST">
                            @csrf

                            <div class="form-group position-relative">
                                <label for="product_search">প্রোডাক্ট সার্চ করুন:</label>
                                <input type="text" class="form-control" id="product_search" placeholder="প্রোডাক্টের নাম বা SKU লিখুন" autocomplete="off">
                                <div id="product-search-results"></div>
                            </div>

                            <div class="form-group mt-4">
                                <label>এই সাপ্লায়ারের জন্য নির্বাচিত প্রোডাক্টগুলো:</label>
                                <div class="table-responsive"> {{-- Added for better responsiveness on smaller screens --}}
                                    <table class="table table-bordered" id="selected-products-table">
                                        <thead>
                                            <tr>
                                                <th>ছবি</th>
                                                <th>ID</th>
                                                <th>নাম</th>
                                                <th>SKU</th>
                                                <th>ব্র্যান্ড</th>
                                                <th>ক্যাটাগরি</th>
                                                <th>সাব-ক্যাটাগরি</th>
                                                <th>দাম</th>
                                                <th>অ্যাকশন</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($supplier->products as $product)
                                                <tr data-product-id="{{ $product->id }}">
                                                    <td><img src="{{ $product->image ? asset('storage/' . $product->image) : asset('path/to/default/image.jpg') }}" alt="{{ $product->name }}" class="product-image-thumbnail"></td>
                                                    <td>{{ $product->id }}</td>
                                                    <td>{{ $product->name }}</td>
                                                    <td>{{ $product->sku }}</td>
                                                    <td>{{ $product->brand->name ?? 'N/A' }}</td>
                                                    <td>{{ $product->category->name ?? 'N/A' }}</td>
                                                    <td>{{ $product->subCategory->name ?? 'N/A' }}</td>
                                                    <td>{{ number_format($product->general_price, 2) }}</td>
                                                    <td>
                                                        <button type="button" class="btn btn-danger btn-sm remove-product" data-product-id="{{ $product->id }}">বাদ দিন</button>
                                                        <input type="hidden" name="product_ids[]" value="{{ $product->id }}">
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">সেভ করুন</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push("js")
    <script>
        $(document).ready(function() {
            let selectedProducts = new Set(@json($supplier->products->pluck('id'))); // Initialize with currently bound products
            let typingTimer;
            const doneTypingInterval = 300;

            // Function to show search results with fade-in animation
            function showResults() {
                $('#product-search-results').addClass('show');
            }

            // Function to hide search results with fade-out animation
            function hideResults() {
                $('#product-search-results').removeClass('show');
                setTimeout(() => { // Give time for animation to complete before hiding
                    $('#product-search-results').hide();
                }, 300);
            }

            // Product search AJAX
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
                            url: "{{ route('backend.supplier.searchProducts', ['supplier' => $supplier->id]) }}",
                            method: 'GET',
                            data: { query: query },
                            success: function(response) {
                                if (response.length > 0) {
                                    $.each(response, function(index, product) {
                                        if (!selectedProducts.has(product.id)) {
                                            let imageUrl = product.image;
                                            resultsContainer.append(
                                                `<div class="product-item"
                                                    data-product-id="${product.id}"
                                                    data-product-name="${product.name}"
                                                    data-product-sku="${product.sku}"
                                                    data-product-price="${product.general_price}"
                                                    data-product-image="${imageUrl}"
                                                    data-product-brand="${product.brand_name || 'N/A'}"
                                                    data-product-category="${product.category_name || 'N/A'}"
                                                    data-product-subcategory="${product.sub_category_name || 'N/A'}">
                                                    <img src="${imageUrl}" alt="${product.name}">
                                                    <div class="product-details">
                                                        <strong>${product.name}</strong>
                                                        <small>SKU: ${product.sku} | দাম: ${product.general_price} | ব্র্যান্ড: ${product.brand_name || 'N/A'} | ক্যাটাগরি: ${product.category_name || 'N/A'}</small>
                                                    </div>
                                                </div>`
                                            );
                                        }
                                    });
                                    if (resultsContainer.children().length > 0) {
                                        resultsContainer.show();
                                        showResults();
                                    } else {
                                        resultsContainer.append(`<div class="no-results">কোনো প্রোডাক্ট পাওয়া যায়নি।</div>`);
                                        resultsContainer.show();
                                        showResults();
                                    }
                                } else {
                                    resultsContainer.append(`<div class="no-results">কোনো প্রোডাক্ট পাওয়া যায়নি।</div>`);
                                    resultsContainer.show();
                                    showResults();
                                }
                            },
                            error: function(xhr, status, error) {
                                console.error("AJAX Error: ", status, error);
                                resultsContainer.empty().append(`<div class="no-results">সার্চ করতে সমস্যা হয়েছে।</div>`);
                                resultsContainer.show();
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

            // Select product from search results
            $('#product-search-results').on('click', '.product-item', function() {
                let productId = $(this).data('product-id');
                let productName = $(this).data('product-name');
                let productSku = $(this).data('product-sku');
                let productPrice = $(this).data('product-price');
                let productImage = $(this).data('product-image');
                let productBrand = $(this).data('product-brand');
                let productCategory = $(this).data('product-category');
                let productSubCategory = $(this).data('product-subcategory');

                if (!selectedProducts.has(productId)) {
                    selectedProducts.add(productId);

                    $('#selected-products-table tbody').append(
                        `<tr data-product-id="${productId}">
                            <td><img src="${productImage}" alt="${productName}" class="product-image-thumbnail"></td>
                            <td>${productId}</td>
                            <td>${productName}</td>
                            <td>${productSku}</td>
                            <td>${productBrand}</td>
                            <td>${productCategory}</td>
                            <td>${productSubCategory}</td>
                            <td>${productPrice}</td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm remove-product" data-product-id="${productId}">বাদ দিন</button>
                                <input type="hidden" name="product_ids[]" value="${productId}">
                            </td>
                        </tr>`
                    );
                }
                $('#product_search').val('');
                hideResults();
            });

            // Remove product from the selected products list
            $('#selected-products-table').on('click', '.remove-product', function() {
                let productIdToRemove = $(this).data('product-id');
                selectedProducts.delete(productIdToRemove);
                $(this).closest('tr').remove();
            });
        });
    </script>
@endpush
