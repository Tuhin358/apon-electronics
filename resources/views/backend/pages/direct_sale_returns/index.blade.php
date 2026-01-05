{{-- resources/views/backend/pages/direct_sale_returns/index.blade.php --}}
@extends('layouts.main')
@section('title', 'Direct Sale Returns')
@push('css')
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        .table th,
        .table td {
            vertical-align: middle;
        }

        .badge {
            font-size: 0.9em;
        }
    </style>
@endpush
@section('content')
    <div class="card mt-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4>Direct Sale Returns</h4>
            <a href="{{ route('backend.direct_sale_returns.create') }}" class="btn btn-light btn-sm">
                <i class="ti ti-plus"></i> Create Return
            </a>
        </div>
        <div class="card-body">
            @include('backend.layouts.partials.message')

            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>Ref No</th>
                            <th>Customer</th>
                            <th>Branch</th>
                            <th>Date</th>
                            <th>Subtotal</th>
                            <th>VAT</th>
                            <th>Discount</th>
                            <th>Grand Total</th>
                            <th>Refunded</th>
                            <th>Credit</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($returns as $return)
                            <tr>
                                <td>{{ $loop->iteration + ($returns->currentPage() - 1) * $returns->perPage() }}</td>
                                <td>
                                    <a href="{{ route('backend.direct_sale_returns.show', $return->id) }}"
                                        class="text-decoration-none">
                                        {{ $return->reference_no }}
                                    </a>
                                </td>
                                <td>{{ $return->customer->name }}</td>
                                <td>{{ $return->branch->name }}</td>
                                <td>{{ \Carbon\Carbon::parse($return->return_date)->format('d M, Y') }}</td>
                                <td class="text-end">{{ number_format(abs($return->subtotal), 2) }}</td>
                                <td class="text-end">{{ number_format($return->vat_amount, 2) }}</td>
                                <td class="text-end">{{ number_format($return->total_discount, 2) }}</td>
                                <td class="text-end fw-bold">{{ number_format(abs($return->grand_total), 2) }}</td>
                                <td class="text-end text-danger">{{ number_format($return->total_refunded, 2) }}</td>
                                <td class="text-end text-success">{{ number_format($return->credit_amount, 2) }}</td>
                                <td>
                                    <span class="badge bg-success">Completed</span>
                                </td>
                                <td class="text-center">
                                    <!-- Edit Button -->
                                    <a href="{{ route('backend.direct_sale_returns.edit', $return->id) }}"
                                        class="btn btn-warning btn-sm" title="Edit">
                                        <i class="ti ti-edit"></i>
                                    </a>

                                    <!-- Delete Button -->
                                    <button type="button" class="btn btn-danger btn-sm delete-return"
                                        data-id="{{ $return->id }}" data-ref="{{ $return->reference_no }}"
                                        title="Delete">
                                        <i class="ti ti-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center text-muted">No returns found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center">
                {{ $returns->links() }}
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).on('click', '.delete-return', function() {
            const id = $(this).data('id');
            const ref = $(this).data('ref');

            Swal.fire({
                title: 'Are you sure?',
                text: `Delete Direct Sale Return: ${ref}? This action cannot be undone!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.post({
                        url: `{{ url('admin/direct_sale_returns') }}/${id}`,
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'DELETE'
                        },
                        success: function(response) {
                            Swal.fire('Deleted!', 'Return has been deleted.', 'success')
                                .then(() => location.reload());
                        },
                        error: function(xhr) {
                            Swal.fire('Error!', xhr.responseJSON?.message ||
                                'Something went wrong.', 'error');
                        }
                    });
                }
            });
        });
    </script>
@endpush
