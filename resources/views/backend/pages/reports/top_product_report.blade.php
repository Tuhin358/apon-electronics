@extends('layouts.main')

@section('title', 'Top Product Report')

@section('content')
    <div class="card mt-4">
        <div class="card-header">
            <h4>Top Product Report (By Sold Quantity)</h4>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.top_product_report') }}" id="filterForm">
                <input type="hidden" name="range" id="rangeInput" value="{{ $range }}">

                <div class="mb-3 d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-{{ $range === 'today' ? 'primary' : 'outline-primary' }} btn-sm"
                        onclick="setRange('today')">Today</button>
                    <button type="button" class="btn btn-{{ $range === 'week' ? 'primary' : 'outline-primary' }} btn-sm"
                        onclick="setRange('week')">This Week</button>
                    <button type="button" class="btn btn-{{ $range === 'month' ? 'primary' : 'outline-primary' }} btn-sm"
                        onclick="setRange('month')">This Month</button>
                    <button type="button" class="btn btn-{{ $range === 'year' ? 'primary' : 'outline-primary' }} btn-sm"
                        onclick="setRange('year')">This Year</button>
                    <button type="button" class="btn btn-{{ $range === 'custom' ? 'primary' : 'outline-primary' }} btn-sm"
                        onclick="setRange('custom')">Custom Date</button>
                </div>

                <div class="row mb-4 align-items-end border p-3 rounded">

                    <div class="col-md-3 {{ $range !== 'custom' ? 'd-none' : '' }}" id="customDateRange">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" name="start_date" id="start_date" class="form-control"
                            value="{{ $start_date }}">
                    </div>
                    <div class="col-md-3 {{ $range !== 'custom' ? 'd-none' : '' }}" id="customDateRangeEnd">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" name="end_date" id="end_date" class="form-control"
                            value="{{ $end_date }}">
                    </div>

                    <div class="col-md-3">
                        <label for="limit" class="form-label">Top N Products</label>
                        <input type="number" name="limit" id="limit" class="form-control"
                            value="{{ $limit }}" min="1">
                    </div>

                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100 mt-3 mt-md-0">Generate Report</button>
                    </div>
                </div>
            </form>

            <hr>

            <p>Showing **Top {{ $limit }}** products sold from
                **{{ \Carbon\Carbon::parse($start_date)->format('d M Y') }}** to
                **{{ \Carbon\Carbon::parse($end_date)->format('d M Y') }}**.</p>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr class="table-dark">
                            <th>Rank</th>
                            <th>Product Name</th>
                            <th class="text-end">Total Sold Quantity</th>
                            <th>Base UOM</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report_data as $data)
                            <tr>
                                <td><span class="badge bg-primary">{{ $data['rank'] }}</span></td>
                                <td>{{ $data['product_name'] }}</td>
                                <td class="text-end text-success">
                                    <strong>{{ $data['total_sold_quantity'] }} {{ $data['base_uom'] }}</strong>
                                </td>
                                <td class="text-end text-success">
                                    <strong>{{ $data['total_sold_alt'] }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">No sales data found for the selected period.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function setRange(range) {
            document.getElementById('rangeInput').value = range;

            // Hide/Show custom date inputs
            const customDateDiv = document.getElementById('customDateRange');
            const customDateDivEnd = document.getElementById('customDateRangeEnd');

            if (range === 'custom') {
                customDateDiv.classList.remove('d-none');
                customDateDivEnd.classList.remove('d-none');
            } else {
                customDateDiv.classList.add('d-none');
                customDateDivEnd.classList.add('d-none');
                // Clear custom date values so the controller uses preset logic
                document.getElementById('start_date').value = '';
                document.getElementById('end_date').value = '';

                // Automatically submit for presets (optional, for quicker UX)
                document.getElementById('filterForm').submit();
            }

            // Re-submit form if it's a custom range, or let the automatic submit handle presets
            if (range === 'custom') {
                // Change button styles (pure JS example)
                document.querySelectorAll('.btn-outline-primary').forEach(btn => btn.classList.remove('btn-primary'));
                document.querySelector(`[onclick="setRange('${range}')"]`).classList.add('btn-primary');
            }
        }

        // Initial setup for custom date visibility
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('rangeInput').value === 'custom') {
                document.getElementById('customDateRange').classList.remove('d-none');
                document.getElementById('customDateRangeEnd').classList.remove('d-none');
            }
        });
    </script>
@endsection
