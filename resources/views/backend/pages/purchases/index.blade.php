@extends('layouts.main')
@section('title', 'Purchase List')

@section('content')
    <div class="card mt-4">
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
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
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Purchase List</h3>
            <a href="{{ route('backend.purchase.create') }}" class="btn btn-primary">Create Purchase</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search"
                            placeholder="Search by reference no, supplier name">
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button id="clearFilters" class="btn btn-secondary mb-3 me-2">Clear Filters</button>
                    <button id="applyFilters" class="btn btn-info mb-3">Apply Filters</button>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive" style="min-height: 500px;">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Reference No</th>
                            <th>Supplier</th>
                            <th>Branch</th>
                            <th>Date</th>
                            <th>Sub total</th>
                            <th>Shipping Cost</th>
                            <th>Discount</th>
                            <th>Total Payable</th>
                            <th>Paid</th>
                            <th>Due</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="purchaseTableBody">
                    </tbody>
                </table>
            </div>
            <div id="paginationLinks" class="d-flex justify-content-center">
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            let currentPage = 1;
            let currentSearchTerm = '';
            const latestPurchases = @json($latestPurchases); // Pass latest purchase IDs from controller

            function fetchPurchases(page = 1, search = '') {
                $.ajax({
                    url: '{{ route('backend.purchase.data') }}',
                    method: 'GET',
                    data: {
                        page: page,
                        search: search
                    },
                    success: function(response) {
                        $('#purchaseTableBody').empty();
                        if (response.data.length > 0) {
                            $.each(response.data, function(index, purchase) {
                                // Check if the purchase is the latest for the supplier
                                const isLatest = latestPurchases.includes(purchase.id);
                                const editLink = isLatest ?
                                    `<a class="dropdown-item" href="{{ url('admin/purchases') }}/${purchase.id}/edit">Edit</a>` :
                                    `<a class="dropdown-item disabled" href="#" onclick="alert('Only the latest purchase for this supplier can be edited.'); return false;">Edit</a>`;
                                const deleteLink = isLatest ?
                                    `<form method="POST" action="{{ url('admin/purchases') }}/${purchase.id}" onsubmit="return confirm('Are you sure you want to delete this purchase?')" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger">Delete</button>
                                </form>` :
                                    `<a class="dropdown-item text-danger disabled" href="#"
                                    onclick="alert('Only the latest purchase for this supplier can be deleted.'); return false;">Delete</a>`;

                                $('#purchaseTableBody').append(`
                                    <tr>
                                        <td>${purchase.id}</td>
                                        <td>${purchase.reference_no}</td>
                                        <td>${purchase.supplier.name}</td>
                                        <td>${purchase.branch.name}</td>
                                        <td>${purchase.purchase_date}</td>
                                        <td>${purchase.subtotal}</td>
                                        <td>${purchase.shipping_cost}</td>
                                        <td>${purchase.discount}</td>
                                        <td>${purchase.total_payable}</td>
                                        <td>${purchase.total_paid}</td>
                                        <td>${purchase.current_due}</td>
                                        <td>${purchase.status}</td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="{{ url('admin/purchases') }}/${purchase.id}">View</a></li>
                                                    <li><a class="dropdown-item" href="{{ url('admin/purchases/invoice') }}/${purchase.id}">Print Invoice</a></li>
                                                    <li>${editLink}</li>
                                                    <li>${deleteLink}</li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                `);
                            });
                        } else {
                            $('#purchaseTableBody').append(`
                                <tr><td colspan="10" class="text-center">No purchases found.</td></tr>
                            `);
                        }

                        $('#paginationLinks').html(response.links);
                        $('.pagination .page-link').on('click', function(e) {
                            e.preventDefault();
                            const url = new URL($(this).attr('href'));
                            const page = url.searchParams.get('page');
                            currentPage = page;
                            fetchPurchases(currentPage, currentSearchTerm);
                        });
                    },
                    error: function(xhr) {
                        console.error('Error fetching purchases:', xhr.responseText);
                    }
                });
            }

            // Initial load
            fetchPurchases();

            // Apply Filters
            $('#applyFilters').on('click', function() {
                currentSearchTerm = $('#search').val();
                currentPage = 1;
                fetchPurchases(currentPage, currentSearchTerm);
            });

            // Clear Filters
            $('#clearFilters').on('click', function() {
                $('#search').val('');
                currentSearchTerm = '';
                currentPage = 1;
                fetchPurchases(currentPage, currentSearchTerm);
            });
        });
    </script>
@endpush
