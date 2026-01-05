@extends('layouts.main')

@section('title', 'Profit Loss Report')

@section('content')
<div class="card mt-4">
    <div class="card-header">
        <h4>Profit Loss Report</h4>
    </div>
    <div class="card-body">
        <!-- Filter Form -->
        <form method="GET" action="{{ route('admin.profit_loss') }}">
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

        <!-- Report Table -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Sales</th>
                        <th>Cost of Goods Sold</th>
                        <th>Gross Profit</th>
                        <th>Expenses</th>
                        <th>Net Profit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report_data as $data)
                        <tr>
                            <td>{{ $group_by == 'month' ? \Carbon\Carbon::createFromFormat('Y-m', $data['period'])->format('M Y') : \Carbon\Carbon::createFromFormat('Y-m-d', $data['period'])->format('d M Y') }}</td>
                            <td>{{ number_format($data['sales'], 2) }}</td>
                            <td>{{ number_format($data['cogs'], 2) }}</td>
                            <td>{{ number_format($data['gross_profit'], 2) }}</td>
                            <td>{{ number_format($data['expenses'], 2) }}</td>
                            <td>{{ number_format($data['net_profit'], 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">No data available for the selected period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
