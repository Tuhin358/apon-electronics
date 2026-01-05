@extends('layouts.main')
@section('title', 'Supplier List')

@section('content')
    <div class="card mt-4">
        @if (session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Supplier List</h3>
            <a href="{{ route('backend.supplier.create') }}" class="btn btn-primary">Add New Supplier</a>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control" id="search"
                            placeholder="Search by name, email, phone, company">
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
                            <th>Name</th>
                            <th>Current Due</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Company Name</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="supplierTableBody">
                    </tbody>
                </table>
            </div>

            <div id="paginationLinks" class="d-flex justify-content-center">
            </div>
        </div>
    </div>

    {{-- Supplier Details Modal --}}
    <div class="modal fade" id="supplierDetailsModal" tabindex="-1" aria-labelledby="supplierDetailsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="supplierDetailsModalLabel">Supplier Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Supplier Information</h6>
                            <p><strong>Name:</strong> <span id="modal-name"></span></p>
                            <p><strong>Email:</strong> <span id="modal-email"></span></p>
                            <p><strong>Phone:</strong> <span id="modal-phone"></span></p>
                            <p><strong>Address:</strong> <span id="modal-address"></span></p>
                            <p><strong>Company Name:</strong> <span id="modal-company_name"></span></p>
                            <p><strong>Website:</strong> <span id="modal-website"></span></p>
                            <p><strong>Note:</strong> <span id="modal-note"></span></p>
                        </div>
                        <div class="col-md-6">
                            <h6>Bank Information</h6>
                            <div id="modal-banks">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            let currentPage = 1;
            let currentSearchTerm = '';

            function fetchSuppliers(page = 1, search = '') {
                $.ajax({
                    url: '{{ route('backend.supplier.data') }}',
                    method: 'GET',
                    data: {
                        page: page,
                        search: search
                    },
                    success: function(response) {
                        $('#supplierTableBody').empty();
                        if (response.data.length > 0) {
                            $.each(response.data, function(index, supplier) {
                                const editUrl =
                                    "{{ route('backend.supplier.edit', '__SUPPLIER_ID__') }}"
                                    .replace('__SUPPLIER_ID__', supplier.id);
                                const bindUrl =
                                    "{{ route('backend.supplier.bindProducts.form', '__SUPPLIER_ID__') }}"
                                    .replace('__SUPPLIER_ID__', supplier.id);
                                const deleteUrl =
                                    "{{ route('backend.supplier.destroy', '__SUPPLIER_ID__') }}"
                                    .replace('__SUPPLIER_ID__', supplier.id);
                                const transactionsUrl =
                                    "{{ route('backend.supplier.transactions', '__SUPPLIER_ID__') }}"
                                    .replace('__SUPPLIER_ID__', supplier.id);
                                const viewPaymentsUrl =
                                    "{{ route('backend.payments.index') }}?account_type=Supplier&account_id=" +
                                    supplier.id;
                                const addPaymentUrl =
                                    "{{ route('backend.payments.create') }}?account_type=Supplier&account_id=" +
                                    supplier.id;

                                $('#supplierTableBody').append(`
                                    <tr>
                                        <td>${supplier.id}</td>
                                        <td>${supplier.name}</td>
                                        <td>${supplier.due_amount}</td>
                                        <td>${supplier.email || 'N/A'}</td>
                                        <td>${supplier.phone || 'N/A'}</td>
                                        <td>${supplier.company_name || 'N/A'}</td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" id="dropdownMenuButton${supplier.id}" data-bs-toggle="dropdown" aria-expanded="false">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton${supplier.id}">
                                                    <li><button class="dropdown-item view-supplier" data-id="${supplier.id}">View Details</button></li>
                                                    <li><a class="dropdown-item" href="${editUrl}">Edit</a></li>
                                                    <li><a class="dropdown-item" href="${bindUrl}">Manage Products</a></li>
                                                    <li><a class="dropdown-item" href="${viewPaymentsUrl}">View Payments</a></li>
                                                    <li><a class="dropdown-item" href="${addPaymentUrl}">Add Payment</a></li>
                                                    <li><a class="dropdown-item" href="${transactionsUrl}">View Transactions</a></li>
                                                    <li>
                                                        <form action="${deleteUrl}" method="POST" style="display:inline-block;" class="dropdown-item">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-link btn-sm text-danger" onclick="return confirm('Are you sure?')">Delete</button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                `);
                            });
                        } else {
                            $('#supplierTableBody').append(
                                `<tr><td colspan="7" class="text-center">No suppliers found.</td></tr>`
                            );
                        }

                        $('#paginationLinks').html(response.links);
                        $('.pagination .page-link').on('click', function(e) {
                            e.preventDefault();
                            const url = new URL($(this).attr('href'));
                            const page = url.searchParams.get('page');
                            currentPage = page;
                            fetchSuppliers(currentPage, currentSearchTerm);
                        });
                    },
                    error: function(xhr) {
                        console.error('Error fetching suppliers:', xhr.responseText);
                    }
                });
            }

            // Initial load
            fetchSuppliers();

            // Apply Filters
            $('#applyFilters').on('click', function() {
                currentSearchTerm = $('#search').val();
                currentPage = 1; // Reset to first page on new search
                fetchSuppliers(currentPage, currentSearchTerm);
            });

            // Clear Filters
            $('#clearFilters').on('click', function() {
                $('#search').val('');
                currentSearchTerm = '';
                currentPage = 1;
                fetchSuppliers(currentPage, currentSearchTerm);
            });

            // View Supplier Details in Modal
            $(document).on('click', '.view-supplier', function() {
                const supplierId = $(this).data('id');
                $.ajax({
                    url: `{{ url('admin/suppliers') }}/${supplierId}`,
                    method: 'GET',
                    success: function(supplier) {
                        $('#modal-name').text(supplier.name);
                        $('#modal-email').text(supplier.email || 'N/A');
                        $('#modal-phone').text(supplier.phone || 'N/A');
                        $('#modal-address').text(supplier.address || 'N/A');
                        $('#modal-company_name').text(supplier.company_name || 'N/A');
                        $('#modal-website').text(supplier.website || 'N/A');
                        $('#modal-note').text(supplier.note || 'N/A');

                        $('#modal-banks').empty();
                        if (supplier.banks.length > 0) {
                            $.each(supplier.banks, function(index, bank) {
                                $('#modal-banks').append(`
                                    <div class="mb-2">
                                        <p class="mb-0"><strong>Bank Name:</strong> ${bank.bank_name || 'N/A'}</p>
                                        <p class="mb-0"><strong>Branch:</strong> ${bank.branch || 'N/A'}</p>
                                        <p class="mb-0"><strong>Account No:</strong> ${bank.account_number || 'N/A'}</p>
                                        <p class="mb-0"><strong>Routing No:</strong> ${bank.routing_number || 'N/A'}</p>
                                        <hr class="my-1">
                                    </div>
                                `);
                            });
                        } else {
                            $('#modal-banks').text('No bank details available.');
                        }

                        var supplierDetailsModal = new bootstrap.Modal(document.getElementById(
                            'supplierDetailsModal'));
                        supplierDetailsModal.show();
                    },
                    error: function(xhr) {
                        console.error('Error fetching supplier details:', xhr.responseText);
                    }
                });
            });
        });
    </script>
@endpush
