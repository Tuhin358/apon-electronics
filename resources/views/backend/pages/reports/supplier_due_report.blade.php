@extends('layouts.main') {{-- Your main layout --}}

@section('title', 'Supplier Due Report')

@section('content')
<div class="card mt-4">
    <div class="card-header">
        <h4>Supplier Due Report (Current Outstanding Payable)</h4>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.supplier_due') }}"> {{-- Adjust your route name --}}
            <div class="row mb-4 align-items-end">
                <div class="col-md-4">
                    <label for="supplier_id" class="form-label">Filter by Supplier (Optional)</label>
                    <select name="supplier_id" id="supplier_id" class="form-control">
                        <option value="">-- All Suppliers with Due --</option>
                        @foreach ($all_suppliers as $s)
                            <option value="{{ $s->id }}" {{ $selected_supplier_id == $s->id ? 'selected' : '' }}>
                                {{ $s->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter Report</button>
                </div>
            </div>
        </form>

        <hr>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr class="table-dark">
                        <th>#</th>
                        <th>Supplier Name</th>
                        <th>Phone/Email</th>
                        <th class="text-end">Current Due Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report_data as $index => $data)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $data['name'] }}</td>
                            <td>
                                {{ $data['phone'] ?? 'N/A' }}
                                @if($data['email']) <br> <small class="text-muted">{{ $data['email'] }}</small> @endif
                            </td>
                            <td class="text-end text-danger">
                                <strong>{{ number_format($data['due_amount'], 2) }}</strong>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">No outstanding payable found for the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-info">
                        <th colspan="3" class="text-end">Total Outstanding Payable:</th>
                        <th class="text-end text-danger">
                            <strong>{{ number_format($total_due, 2) }}</strong>
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
