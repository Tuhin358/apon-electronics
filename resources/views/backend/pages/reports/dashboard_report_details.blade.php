{{-- backend/pages/reports/dashboard_report_details.blade.php --}}

@extends('layouts.main')

@section('title', $report_title . ' Detail Report')

@section('content')
    <div class="card">
        <div class="card-header bg-secondary text-white">
            {{-- Vairable names corrected as per DashboardController --}}
            <h4>{{ $report_title }} (Filtered: {{ $start_date_for_form }} to {{ $end_date_for_form }})</h4>
        </div>
        <div class="card-body">

            {{-- Filter Form --}}
            <form id="reportFilterForm" method="GET"
                action="{{ route('admin.dashboard.report.details', ['report_key' => $report_key]) }}" class="mb-4">
                <div class="row g-3 align-items-end">

                    {{-- Date Range Selector --}}
                    <div class="col-md-3">
                        <label class="form-label">Date Range</label>
                        {{-- Added JavaScript function call to handle date range changes --}}
                        <select name="date_range" id="dateRangeSelect" class="form-select">
                            <option value="day" {{ $date_range == 'day' ? 'selected' : '' }}>Today</option>
                            <option value="week" {{ $date_range == 'week' ? 'selected' : '' }}>This Week</option>
                            <option value="month" {{ $date_range == 'month' ? 'selected' : '' }}>This Month</option>
                            <option value="year" {{ $date_range == 'year' ? 'selected' : '' }}>This Year</option>
                            <option value="all" {{ $date_range == 'all' ? 'selected' : '' }}>All Time</option>
                            <option value="custom" {{ $date_range == 'custom' ? 'selected' : '' }}>Custom Range</option>
                        </select>
                    </div>

                    {{-- From Date Input --}}
                    <div class="col-md-3">
                        <label class="form-label">From Date</label>
                        {{-- Variable name corrected --}}
                        <input type="date" name="start_date" id="startDate" class="form-control"
                            value="{{ $start_date_for_form }}">
                    </div>

                    {{-- To Date Input --}}
                    <div class="col-md-3">
                        <label class="form-label">To Date</label>
                        {{-- Variable name corrected --}}
                        <input type="date" name="end_date" id="endDate" class="form-control"
                            value="{{ $end_date_for_form }}">
                    </div>

                    {{-- Submit Button --}}
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-success w-100">Apply Filter</button>
                    </div>
                </div>
                <input type="hidden" name="report_key" value="{{ $report_key }}">
            </form>

            <hr>
            {{-- The final structure for dynamic data display --}}
            <div class="table-responsive mt-4">
                @if ($report_key == 'sales')
                    @include('backend.pages.reports.partials._sales_report_table', ['sales' => $data])
                @elseif ($report_key == 'expense')
                    @include('backend.pages.reports.partials._expense_report_table', ['expenses' => $data])
                @elseif (in_array($report_key, ['receivable', 'payable']))
                    @include('backend.pages.reports.partials._ledger_report_table', [
                        'ledger_data' => $data,
                        'report_title' => $report_title,
                    ])
                @else
                    <p class="text-center">No detailed report available for this selection.</p>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const select = document.getElementById('dateRangeSelect');
            const startDate = document.getElementById('startDate');
            const endDate = document.getElementById('endDate');
            const form = document.getElementById('reportFilterForm');

            function toggleDateInputs() {
                const isCustom = select.value === 'custom';

                // Toggle disabled state
                startDate.disabled = !isCustom;
                endDate.disabled = !isCustom;

                // Optional: Change background color to indicate disabled state
                startDate.style.backgroundColor = isCustom ? '' : '#e9ecef';
                endDate.style.backgroundColor = isCustom ? '' : '#e9ecef';
            }

            // Initial check on page load
            toggleDateInputs();

            // Add event listener for dropdown change
            select.addEventListener('change', function() {
                toggleDateInputs();

                // Automatically submit if a predefined range is selected
                if (select.value !== 'custom') {
                    form.submit();
                }
            });
        });
    </script>
@endpush
