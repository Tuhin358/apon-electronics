@extends('layouts.main')

@section('title', 'Sales VAT Report')

@section('content')
<div class="card mt-4">
    <div class="card-header">
        <h4>Sales VAT Report</h4>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.sales_vat') }}">
            <div class="row mb-3">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $start_date }}" required>
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $end_date }}" required>
                </div>
                <div class="col-md-3">
                    <label for="group_by" class="form-label">Group By</label>
                    <select name="group_by" id="group_by" class="form-control">
                        <option value="month" {{ $group_by == 'month' ? 'selected' : '' }}>Month</option>
                        <option value="day" {{ $group_by == 'day' ? 'selected' : '' }}>Day</option>
                    </select>
                </div>
                <div class="col-md-3 align-self-end">
                    <button type="submit" class="btn btn-primary mt-3">Generate Report</button>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Period</th>
                        {{-- UPDATED: Use more specific column names from the controller logic --}}
                        <th>Sales (Excl. VAT)</th>
                        <th>VAT Collected</th>
                        <th>Sales (Incl. VAT)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report_data as $data)
                        <tr>
                            <td>{{ $group_by == 'month' ? \Carbon\Carbon::createFromFormat('Y-m', $data['period'])->format('M Y') : \Carbon\Carbon::createFromFormat('Y-m-d', $data['period'])->format('d M Y') }}</td>
                            {{-- UPDATED: Mapping to new keys from controller --}}
                            <td>{{ number_format($data['sales_excl_vat'], 2) }}</td>
                            <td>{{ number_format($data['vat_collected'], 2) }}</td>
                            <td>{{ number_format($data['sales_incl_vat'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            {{-- UPDATED: Colspan is now 4 --}}
                            <td colspan="4" class="text-center">No data available for the selected period.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total</th>
                        {{-- UPDATED: Mapping to new totals keys from controller --}}
                        <th>{{ number_format($totals['total_sales_excl_vat'], 2) }}</th>
                        <th>{{ number_format($totals['total_vat_collected'], 2) }}</th>
                        <th>{{ number_format($totals['total_sales_incl_vat'], 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
