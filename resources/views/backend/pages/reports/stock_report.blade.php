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
                    <select name="product_id" class="form-select">
                        <option value="">Select Product</option>
                        @foreach($filters['products'] as $product)
                            <option value="{{ $product->id }}" {{ $current_product_id == $product->id ? 'selected' : '' }}>{{ $product->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Category</label>
                    <select name="category_id" class="form-select">
                        <option value="">Select Category</option>
                        @foreach($filters['categories'] as $category)
                            <option value="{{ $category->id }}" {{ $current_category_id == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Brand</label>
                    <select name="brand_id" class="form-select">
                        <option value="">Select Brand</option>
                        @foreach($filters['brands'] as $brand)
                            <option value="{{ $brand->id }}" {{ $current_brand_id == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Search (Name/Code)</label>
                    <input type="text" name="search" class="form-control" value="{{ $current_search }}" placeholder="Product Name or Code">
                </div>

                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Filter</button>
                </div>
            </div>
            <div class="mt-3">
                <a href="{{ route('admin.stock_report', ['report_type' => 'in_stock']) }}" class="btn btn-{{ $report_type == 'in_stock' ? 'info' : 'outline-info' }} btn-sm">In Stock</a>
                <a href="{{ route('admin.stock_report', ['report_type' => 'out_of_stock']) }}" class="btn btn-{{ $report_type == 'out_of_stock' ? 'info' : 'outline-info' }} btn-sm">Out of Stock</a>
                <a href="{{ route('admin.stock_report', ['report_type' => 'all']) }}" class="btn btn-{{ $report_type == 'all' ? 'info' : 'outline-info' }} btn-sm">All Stock</a>
            </div>
        </form>

        <hr>

        <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm">
                <thead>
                    <tr class="table-dark text-center">
                        <th rowspan="2">SL</th>
                        <th rowspan="2">Product</th>
                        <th rowspan="2">Category</th>
                        <th rowspan="2">Price</th>
                        <th colspan="6" class="border-start border-end">Movement (Base UOM)</th>
                        <th colspan="2">Stock</th>
                        <th colspan="2">Value (BDT)</th>
                    </tr>
                    <tr class="table-dark text-center">
                        <th>Purchased (In)</th>
                        <th>Sale Returned (In)</th>
                        <th>Sale (Out)</th>
                        <th>Purchase Returned (Out)</th>
                        <th>Damaged (Out)</th>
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
                            <td>{{ $data['product_name'] }}</td>
                            <td>{{ $data['category'] }}</td>
                            <td class="text-end">{{ number_format($data['price'], 2) }}</td>

                            {{-- Movement --}}
                            <td class="text-end text-success">{{ $data['purchased'] }}</td>
                            <td class="text-end text-success">{{ $data['sale_returned'] }}</td>
                            <td class="text-end text-danger">{{ $data['sale'] }}</td>
                            <td class="text-end text-danger">{{ $data['purchase_returned'] }}</td>
                            <td class="text-end text-danger">{{ $data['damaged'] }}</td>
                            <td class="text-end {{ $data['adjustment'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $data['adjustment'] }}</td>

                            {{-- Final Stock & Value --}}
                            <td class="text-end"><strong>{{ $data['available_stock_base'] }}</strong></td>
                            <td class="text-end"><strong>{{ $data['available_stock_alt'] }}</strong></td>
                            <td class="text-end">{{ $data['sell_value'] }}</td>
                            <td class="text-end">{{ $data['purchase_value'] }}</td>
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
@endsection
