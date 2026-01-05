@extends('layouts.main')

@section('title', 'Stock Report')

@section('content')
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4>Stock Report: {{ ucwords(str_replace('_', ' ', $report_type)) }}</h4>
        </div>
        <div class="card-body">

            <form method="GET" action="{{ route('admin.stock_report', ['report_type' => $report_type]) }}" class="mb-4">
                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">Product</label>
                        <select name="product_id" class="form-select select2">
                            <option value="">Select Product</option>
                            @foreach ($filters['products'] as $product)
                                <option value="{{ $product->id }}"
                                    {{ $current_product_id == $product->id ? 'selected' : '' }}>{{ $product->name }}
                                    ({{ $product->product_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Select Category</option>
                            @foreach ($filters['categories'] as $category)
                                <option value="{{ $category->id }}"
                                    {{ $current_category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Brand</label>
                        <select name="brand_id" class="form-select">
                            <option value="">Select Brand</option>
                            @foreach ($filters['brands'] as $brand)
                                <option value="{{ $brand->id }}"
                                    {{ $current_brand_id == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Search (Name/Code)</label>
                        <input type="text" name="search" class="form-control" value="{{ $current_search }}"
                            placeholder="Product Name or Code">
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">Filter</button>
                    </div>
                </div>
                <div class="mt-3">
                    <a href="{{ route('admin.stock_report', ['report_type' => 'all', 'product_id' => $current_product_id, 'category_id' => $current_category_id, 'brand_id' => $current_brand_id, 'search' => $current_search]) }}"
                        class="btn btn-{{ $report_type == 'all' ? 'info' : 'outline-info' }} btn-sm">All Stock</a>
                    <a href="{{ route('admin.stock_report', ['report_type' => 'in_stock', 'product_id' => $current_product_id, 'category_id' => $current_category_id, 'brand_id' => $current_brand_id, 'search' => $current_search]) }}"
                        class="btn btn-{{ $report_type == 'in_stock' ? 'info' : 'outline-info' }} btn-sm">In Stock</a>
                    <a href="{{ route('admin.stock_report', ['report_type' => 'out_of_stock', 'product_id' => $current_product_id, 'category_id' => $current_category_id, 'brand_id' => $current_brand_id, 'search' => $current_search]) }}"
                        class="btn btn-{{ $report_type == 'out_of_stock' ? 'info' : 'outline-info' }} btn-sm">Out of
                        Stock</a>
                </div>
            </form>

            <hr>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-sm text-center">
                    <thead>
                        <tr class="table-dark">
                            <th rowspan="2">SL</th>
                            <th rowspan="2">Image</th>
                            <th rowspan="2" class="text-start">Product</th>
                            <th rowspan="2">Category</th>
                            <th rowspan="2">Price</th>
                            <th colspan="7" class="border-start border-end">Stock Movement (Base UOM)</th>
                            <th colspan="2">Available Stock</th>
                            <th colspan="2">Value (BDT)</th>
                        </tr>
                        <tr class="table-dark">
                            <th>Opening Stock</th>
                            <th>Purchased (In)</th>
                            <th>Purchase Returned (Out)</th>
                            <th>Sale (Out)</th>
                            <th>Damaged (Out)</th>
                            <th>Returned (In)</th>
                            <th>Adjustment (+ / -)</th>
                            <th>Base UOM</th>
                            <th>Alt UOM</th>
                            <th>Sell Value</th>
                            <th>Purchase Value</th>
                        </tr>
                    </thead>
                    <tbody>

                        @forelse ($report_data as $index => $data)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    @if ($data['image'])
                                        <img src="{{ asset('storage/' . $data['image']) }}" alt="Product Image"
                                            style="width: 30px; height: 30px; object-fit: cover;">
                                    @else
                                        No image
                                    @endif
                                </td>
                                <td class="text-start">{{ $data['product_name'] }}</td>
                                <td>{{ $data['category'] }}</td>
                                <td class="text-end">{{ number_format($data['unit_price'], 2) }}</td>

                                {{-- Movement (In Base UOM) --}}
                                <td class="text-end text-primary">{{ number_format($data['opening_stock'], 2) }}</td>
                                <td class="text-end text-success">{{ number_format($data['purchased'], 2) }}</td>
                                <td class="text-end text-danger">{{ number_format($data['purchase_returned'], 2) }}</td>
                                <td class="text-end text-danger">{{ number_format($data['sale'], 2) }}</td>
                                <td class="text-end text-danger">{{ number_format($data['damaged'], 2) }}</td>
                                <td class="text-end text-success">{{ number_format($data['returned'], 2) }}</td>
                                @php
                                    $adjustment = $data['adjustment'];
                                @endphp
                                <td class="text-end {{ $adjustment >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ number_format($adjustment, 2) }}</td>

                                {{-- Final Stock & Value --}}
                                <td class="text-end"><strong>{{ number_format($data['available_stock_base'], 2) }}
                                        {{ $data['base_uom_name'] ?? 'Unit' }}</strong></td>
                                <td class="text-end"><strong>{{ $data['available_stock_alt_text'] }}</strong></td>
                                <td class="text-end">{{ number_format($data['sell_value'], 2) }}</td>
                                <td class="text-end">{{ number_format($data['purchase_value'], 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="text-center">No products found based on your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Note: If you are using Select2 for the product dropdown, ensure the necessary assets are included in your layout. --}}

@endsection
