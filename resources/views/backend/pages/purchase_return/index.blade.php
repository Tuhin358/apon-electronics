{{-- resources/views/backend/pages/purchase_return/index.blade.php --}}
@extends('layouts.main')

@section('title', 'Purchase Return List')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Purchase Return List</h4>
                    <a href="{{ route('backend.purchase.return.create') }}" class="btn btn-sm btn-primary float-right">
                        <i class="fas fa-plus"></i> New Return
                    </a>
                </div>
                <div class="card-body">
                    @include('backend.layouts.partials.message') {{-- For success/error messages --}}

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Reference No.</th>
                                    <th>Supplier</th>
                                    <th>Branch</th>
                                    <th>Return Date</th>
                                    <th>Total Value</th>
                                    <th>Refunded</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($returns as $return)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $return->reference_no }}</td>
                                    <td>{{ $return->supplier->name ?? 'N/A' }}</td>
                                    <td>{{ $return->branch->name ?? 'N/A' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($return->return_date)->format('d-M-Y') }}</td>
                                    <td>{{ number_format($return->subtotal, 2) }}</td>
                                    <td>{{ number_format($return->total_refunded, 2) }}</td>
                                    <td><span class="badge badge-success">Completed</span></td>
                                    <td>
                                        {{-- <a href="{{ route('backend.purchase.return.show', $return->id) }}" class="btn btn-sm btn-info"><i class="fas fa-eye"></i></a> --}}
                                        {{-- Add delete/print actions if necessary --}}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center">No Purchase Returns found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $returns->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
