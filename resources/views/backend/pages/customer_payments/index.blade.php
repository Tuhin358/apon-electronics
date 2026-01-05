@extends('layouts.main')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Customer Payments List</h3>
            <a href="{{ route('backend.customer_payments.create') }}" class="btn btn-primary">Record Payment</a>
        </div>
        <div class="card-body">
            <!-- Search Bar -->
            <div class="mb-3">
                <input type="text" class="form-control" id="search"
                    placeholder="Search by customer name or reference no...">
            </div>

            <!-- Payments Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="payments_table">
                    <thead>
                        <tr>
                            <th>Reference No</th>
                            <th>Customer</th>
                            <th>Branch</th>
                            <th>Sale</th>
                            <th>Payment Date</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div id="pagination" class="mt-3"></div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            function loadPayments(page = 1, search = '') {
                $.ajax({
                    url: '{{ route('backend.customer_payments.getData') }}',
                    method: 'GET',
                    data: {
                        page: page,
                        search: search
                    },
                    success: function(response) {
                        $('#payments_table tbody').empty();
                        $.each(response.data, function(index, payment) {


                            const PRINT_ROUTE = '{{ route("backend.customer_payments.print_invoice","__ID__") }}'.replace("__ID__",payment.id)
                            $('#payments_table tbody').append(`
                                <tr>
                                    <td>${payment.reference_no || '-'}</td>
                                    <td>${payment.customer ? payment.customer.name : '-'}</td>
                                    <td>${payment.branch ? payment.branch.name : '-'}</td>
                                    <td>${payment.sale ? payment.sale.reference_no : '-'}</td>
                                    <td>${payment.payment_date}</td>
                                    <td>${parseFloat(payment.amount).toFixed(2)}</td>
                                    <td>${payment.payment_account ? payment.payment_account.name : '-'}</td>
                                    <td>
                                        <a href="${PRINT_ROUTE}"
                                        target="_blank"
                                        class="btn btn-sm btn-outline-secondary">
                                            🖨️ Print Receipt
                                        </a>
                                    </td>
                                </tr>
                            `);

                        });
                        $('#pagination').html(response.links);
                    },
                    error: function(xhr) {
                        alert('Failed to load payments: ' + xhr.responseJSON.message);
                    }
                });
            }

            // Initial load
            loadPayments();

            // Search
            $('#search').on('input', function() {
                loadPayments(1, $(this).val());
            });

            // Pagination
            $(document).on('click', '#pagination a', function(e) {
                e.preventDefault();
                const page = $(this).attr('href').split('page=')[1];
                loadPayments(page, $('#search').val());
            });
        });
    </script>
@endpush
