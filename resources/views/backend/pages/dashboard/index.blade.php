{{-- backend/dashboard.blade.php --}}

@extends('layouts.main')

@section('title', 'Dashboard')

@section('content')

{{-- 1. KPI Cards --}}
<div class="row mb-4 mt-4">
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'sales', 'date_range' => 'day']) }}" class="card card-hover bg-primary text-white">
            <div class="card-body">
                <h5 class="card-title">Today Sold</h5>
                <p class="card-text h3">{{ number_format($today_sales, 0) }} BDT</p>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'expense', 'date_range' => 'day']) }}" class="card card-hover bg-danger text-white">
            <div class="card-body">
                <h5 class="card-title">Today Expense</h5>
                <p class="card-text h3">{{ number_format($today_expense, 0) }} BDT</p>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'sales', 'date_range' => 'month']) }}" class="card card-hover bg-success text-white">
            <div class="card-body">
                <h5 class="card-title">Sold This Month</h5>
                <p class="card-text h3">{{ number_format($monthly_sales, 0) }} BDT</p>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'expense', 'date_range' => 'month']) }}" class="card card-hover bg-warning text-dark">
            <div class="card-body">
                <h5 class="card-title">Expense This Month</h5>
                <p class="card-text h3">{{ number_format($monthly_expense, 0) }} BDT</p>
            </div>
        </a>
    </div>
</div>

<div class="row mb-4">
    {{-- Total Financials --}}
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'sales', 'date_range' => 'all']) }}" class="card card-hover bg-info text-white">
            <div class="card-body">
                <h5 class="card-title">Total Sold (Lifetime)</h5>
                <p class="card-text h3">{{ number_format($total_sales_all_time, 0) }} BDT</p>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'expense', 'date_range' => 'all']) }}" class="card card-hover bg-secondary text-white">
            <div class="card-body">
                <h5 class="card-title">Total Expense (Lifetime)</h5>
                <p class="card-text h3">{{ number_format($total_expense_all_time, 0) }} BDT</p>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'receivable', 'date_range' => 'all']) }}" class="card card-hover bg-dark text-white">
            <div class="card-body">
                <h5 class="card-title">Total Receivable (A/R)</h5>
                <p class="card-text h3">{{ number_format($total_receivable, 0) }} BDT</p>
            </div>
        </a>
    </div>
    <div class="col-md-3">
        <a href="{{ route('admin.dashboard.report.details', ['report_key' => 'payable', 'date_range' => 'all']) }}" class="card card-hover bg-light text-dark">
            <div class="card-body">
                <h5 class="card-title">Total Payable (A/P)</h5>
                <p class="card-text h3">{{ number_format($total_payable, 0) }} BDT</p>
            </div>
        </a>
    </div>

    {{-- Count KPIs --}}
    <div class="col-md-12 mt-4">
        <div class="row">
            <div class="col-md-2">
                <div class="card bg-info-light text-dark">
                    <div class="card-body text-center">
                        <h5 class="card-title">Customers</h5>
                        <p class="card-text h4">{{ number_format($total_customer, 0) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-info-light text-dark">
                    <div class="card-body text-center">
                        <h5 class="card-title">Suppliers</h5>
                        <p class="card-text h4">{{ number_format($total_supplier, 0) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-info-light text-dark">
                    <div class="card-body text-center">
                        <h5 class="card-title">Invoices</h5>
                        <p class="card-text h4">{{ number_format($total_sale_invoice, 0) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-info-light text-dark">
                    <div class="card-body text-center">
                        <h5 class="card-title">Products</h5>
                        <p class="card-text h4">{{ number_format($total_product, 0) }}</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success-light text-dark">
                    <div class="card-body text-center">
                        <h5 class="card-title">Total Asset (Approx)</h5>
                        <p class="card-text h4">{{ number_format($total_asset, 0) }} BDT</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<hr>

{{-- 2. Charts (Last 6 Months Revenue) --}}
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">Monthly Revenue & Cost Overview (Last 6 Months)</div>
            <div class="card-body">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
    </div>
</div>


@push('js')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('monthlyChart').getContext('2d');
    const chartData = @json($chart_data);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [
                {
                    label: 'Sales Revenue',
                    data: chartData.sales,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                },
                {
                    label: 'Approx. Purchase/Cost',
                    data: chartData.purchase_cost,
                    backgroundColor: 'rgba(255, 99, 132, 0.5)',
                    borderColor: 'rgba(255, 99, 132, 1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
@endpush

@endsection
