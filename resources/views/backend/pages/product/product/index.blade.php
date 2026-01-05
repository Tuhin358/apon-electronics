@extends('layouts.main')
@section('title', 'Product Management')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="mb-0">
                        {{ request('tab') == 'low_stock' ? 'Low Stock Products' : 'All Products' }}
                    </h3>
                    <a href="{{ route('admin.product.create') }}" class="btn btn-primary">Create Product</a>
                </div>

                <ul class="nav nav-tabs card-header-tabs mt-3">
                    <li class="nav-item">
                        <a class="nav-link {{ request('tab') != 'low_stock' ? 'active' : '' }}"
                            href="{{ route('admin.product.index', array_merge(request()->except(['tab', 'page']), [])) }}">
                            <i class="bi bi-box-seam"></i> All Products <span
                                class="badge bg-primary">{{ number_format($allProductCount ?? 0) }}</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request('tab') == 'low_stock' ? 'active' : '' }}"
                            href="{{ route('admin.product.index', array_merge(request()->except(['page']), ['tab' => 'low_stock'])) }}">
                            <i class="bi bi-exclamation-triangle text-danger"></i> Low Stock <span
                                class="badge bg-danger">{{ number_format($lowStockCount ?? 0) }}</span>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request('tab') == 'deleted_products' ? 'active' : '' }}"
                            href="{{ route('admin.product.index', array_merge(request()->except(['page']), ['tab' => 'deleted_products'])) }}">
                            <i class="bi bi-trash text-danger"></i> Deleted Products
                        </a>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('admin.product.index') }}" class="mb-4" id="filterForm">
                    {{-- Hidden field to maintain the 'tab' if it's present --}}
                    @if (request()->filled('tab'))
                        <input type="hidden" name="tab" value="{{ request('tab') }}">
                    @endif
                    <div class="row">
                        <div class="col-md-2 mb-3">
                            <select name="branch_id" class="form-select" id="branchFilter">
                                <option value="">All Branches</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}"
                                        {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <input type="text" name="name" class="form-control" placeholder="Search by name"
                                value="{{ request('name') }}" id="nameFilter">
                        </div>
                        
                        <div class="col-md-2 mb-3">
                            <select name="category_id" class="form-control selectpicker" data-live-search="true" id="categoryFilter">
                                <option value="">All Categories</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}"
                                        {{ request('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2 mb-3">
                            <select name="brand_id" class="form-control selectpicker" data-live-search="true" id="brandFilter">
                                <option value="">All Brand</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}"
                                        {{ request('brand_id') == $brand->id ? 'selected' : '' }}>
                                        {{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        
                        <div class="col-md-2 mb-3">
                            <button type="submit" class="btn btn-primary d-none" id="filterButton">Filter</button>
                            <a href="{{ route('admin.product.index', ['tab' => request('tab')]) }}"
                                class="btn btn-secondary">Reset</a>
                        </div>
                    </div>
                </form>

                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Base UOM</th>
                            <th>Unit Cost</th>
                            <th>Unit Price</th>
                            <th>Status</th>
                            <th>Branches</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                              
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->category ? $product->category->name : 'N/A' }}</td>
                                <td>{{ $product->brand ? $product->brand->name : 'N/A' }}</td>
                                <td>{{ $product->baseUom ? $product->baseUom->name : 'N/A' }}</td>
                
                        <td>{{ floor($product->unit_cost) }}</td>
                        <td>{{ floor($product->unit_price) }}</td>
                        
      
                                        <td>{{ $product->is_active ? 'Active' : 'Inactive' }}</td>
                                <td>
                                    @foreach ($product->branchProducts as $branchProduct)
                                        {{ $branchProduct->branch->name }}:
                                        {{ floor($branchProduct->stock) }}<br>
                                    @endforeach
                                </td>
                                <td>
                                    <a href="{{ route('admin.product.edit', ['product' => $product->id, 'page' => request('page', 1)]) }}"
                                        class="btn btn-sm btn-primary">Edit</a>
                                    @if ($product->is_active)
                                        <form action="{{ route('admin.product.destroy', $product->id) }}" method="POST"
                                            style="display: inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger"
                                                onclick="return confirm('Are you sure you want to delete this product?')">Delete</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.product.restore', $product->id) }}" method="POST"
                                            style="display: inline-block;">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success"
                                                onclick="return confirm('Are you sure you want to restore this product?')">Restore</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Pagination Links --}}
                 <div class="d-flex justify-content-center mt-4">
                        {{ $products->appends(request()->except('page'))->links() }}
                    </div>

            </div>
        </div>
    </div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get filter elements
    const branchFilter = document.getElementById('branchFilter');
    const nameFilter = document.getElementById('nameFilter');
    const categoryFilter = document.getElementById('categoryFilter');
    const brandFilter = document.getElementById('brandFilter');
    const filterForm = document.getElementById('filterForm');
    
    // Debounce function to prevent too many requests
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Function to submit the form
    function submitForm() {
        filterForm.submit();
    }
    
    // Create debounced version of submitForm
    const debouncedSubmit = debounce(submitForm, 500);
    
    // Add event listeners for filter changes
    if (branchFilter) {
        branchFilter.addEventListener('change', debouncedSubmit);
    }
    
    if (categoryFilter) {
        categoryFilter.addEventListener('change', debouncedSubmit);
    }
    
    if (brandFilter) {
        brandFilter.addEventListener('change', debouncedSubmit);
    }
    
    if (nameFilter) {
        nameFilter.addEventListener('input', debouncedSubmit);
    }
});
</script>
@endpush