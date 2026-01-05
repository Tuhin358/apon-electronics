@extends('layouts.main')

@section('title', 'Cash Flow Statement')

@section('content')
<div class="card mt-4">
    <div class="card-header bg-primary text-white">
        <h4>Cash Flow Statement</h4>
        <p class="mb-0">Shows cash inflows and outflows for the selected period.</p>
    </div>
    <div class="card-body">

        <form method="GET" action="{{ route('admin.cashbook_report') }}" id="filterForm">
            <input type="hidden" name="range" id="rangeInput" value="{{ $range }}">

            <div class="mb-3 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-{{ $range === 'today' ? 'primary' : 'outline-primary' }} btn-sm" onclick="setRange('today')">Today</button>
                <button type="button" class="btn btn-{{ $range === 'week' ? 'primary' : 'outline-primary' }} btn-sm" onclick="setRange('week')">This Week</button>
                <button type="button" class="btn btn-{{ $range === 'month' ? 'primary' : 'outline-primary' }} btn-sm" onclick="setRange('month')">This Month</button>
                <button type="button" class="btn btn-{{ $range === 'year' ? 'primary' : 'outline-primary' }} btn-sm" onclick="setRange('year')">This Year</button>
                <button type="button" class="btn btn-{{ $range === 'custom' ? 'primary' : 'outline-primary' }} btn-sm" onclick="setRange('custom')">Custom Date</button>
            </div>

            <div class="row mb-4 align-items-end border p-3 rounded {{ $range !== 'custom' ? 'd-none' : '' }}" id="customDateSection">
                <div class="col-md-3">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" name="start_date" id="start_date" class="form-control" value="{{ $start_date->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" name="end_date" id="end_date" class="form-control" value="{{ $end_date->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-success w-100 mt-3 mt-md-0">Generate Report</button>
                </div>
            </div>
        </form>

        <hr>

        <p class="mb-3">Report period: <strong>{{ $start_date->format('d M Y') }}</strong> to <strong>{{ $end_date->format('d M Y') }}</strong></p>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 60%">Description</th>
                        <th class="text-end" style="width: 20%">Debit (Inflow)</th>
                        <th class="text-end" style="width: 20%">Credit (Outflow)</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Opening Balance Row -->
                    <tr class="table-info">
                        <td colspan="3"><strong>OPENING BALANCE (as of {{ $start_date->copy()->subDay()->format('d M Y') }})</strong></td>
                    </tr>
                    <tr class="table-info">
                        <td>Beginning Cash Balance</td>
                        <td class="text-end">{{ number_format($opening_balance, 2) }}</td>
                        <td class="text-end"></td>
                    </tr>

                    <!-- Cash Inflows Section -->
                    <tr class="table-success">
                        <td colspan="3"><strong>CASH INFLOWS</strong></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Cash Sales</td>
                        <td class="text-end text-success">{{ number_format($cash_inflows['total_sale_cash'], 2) }}</td>
                        <td class="text-end"></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Payments Received</td>
                        <td class="text-end text-success">{{ number_format($cash_inflows['total_payment_received'], 2) }}</td>
                        <td class="text-end"></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Sale Return Refunds</td>
                        <td class="text-end text-success">{{ number_format($cash_inflows['total_sale_return_refund'], 2) }}</td>
                        <td class="text-end"></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Purchase Return Refunds</td>
                        <td class="text-end text-success">{{ number_format($cash_inflows['total_purchase_return_refund'], 2) }}</td>
                        <td class="text-end"></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Customer Opening (Receivable)</td>
                        <td class="text-end text-success">{{ number_format($cash_inflows['customer_opening_receivable_cash'], 2) }}</td>
                        <td class="text-end"></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Supplier Opening (Payable)</td>
                        <td class="text-end text-success">{{ number_format($cash_inflows['supplier_opening_payable_cash'], 2) }}</td>
                        <td class="text-end"></td>
                    </tr>

                    <!-- Cash Outflows Section -->
                    <tr class="table-danger">
                        <td colspan="3"><strong>CASH OUTFLOWS</strong></td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Sale Return Cash</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['total_sale_return_cash'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Payments Paid</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['total_payment_paid'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Cash Purchases</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['total_purchase_cash'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Purchase Returns</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['total_purchase_return'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Expenses</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['total_expense'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Customer Opening (Payable)</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['customer_opening_payable_cash'], 2) }}</td>
                    </tr>
                    <tr>
                        <td>&nbsp;&nbsp;&nbsp;Supplier Opening (Receivable)</td>
                        <td class="text-end"></td>
                        <td class="text-end text-danger">{{ number_format($cash_outflows['supplier_opening_receivable_cash'], 2) }}</td>
                    </tr>

                    <!-- Totals Row -->
                    <tr class="table-warning">
                        <td><strong>TOTALS</strong></td>
                        <td class="text-end"><strong>{{ number_format($total_debit, 2) }}</strong></td>
                        <td class="text-end"><strong>{{ number_format($total_credit, 2) }}</strong></td>
                    </tr>

                    <!-- Net Cash Flow -->
                    <tr class="table-secondary">
                        <td><strong>NET CASH FLOW</strong></td>
                        <td colspan="2" class="text-end {{ $net_cash_flow >= 0 ? 'text-success' : 'text-danger' }}">
                            <strong>{{ number_format($net_cash_flow, 2) }}</strong>
                            <small class="text-muted d-block">(Inflow - Outflow)</small>
                        </td>
                    </tr>

                    <!-- Closing Balance -->
                    <tr class="table-primary">
                        <td><strong>CLOSING BALANCE (as of {{ $end_date->format('d M Y') }})</strong></td>
                        <td colspan="2" class="text-end">
                            <h5 class="mb-0 text-success">{{ number_format($closing_balance, 2) }}</h5>
                            <small class="text-muted">Opening Balance + Net Cash Flow</small>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Additional Information Section -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Additional Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Total Sales (All)</small>
                                        <strong>{{ number_format($additional_info['total_sale_all'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Total Purchases (All)</small>
                                        <strong>{{ number_format($additional_info['total_purchase_all'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Customer Opening (Receivable)</small>
                                        <strong>{{ number_format($additional_info['customer_opening_receivable_total'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Customer Opening (Payable)</small>
                                        <strong>{{ number_format($additional_info['customer_opening_payable_total'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Supplier Opening (Receivable)</small>
                                        <strong>{{ number_format($additional_info['supplier_opening_receivable_total'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Supplier Opening (Payable)</small>
                                        <strong>{{ number_format($additional_info['supplier_opening_payable_total'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Customer Current Due</small>
                                        <strong class="text-danger">{{ number_format($additional_info['customer_current_due'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card mb-3">
                                    <div class="card-body text-center p-2">
                                        <small class="text-muted d-block">Supplier Current Due</small>
                                        <strong class="text-danger">{{ number_format($additional_info['supplier_current_due'], 2) }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Boxes -->
        <div class="row mt-3">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Opening Balance</h6>
                        <h2 class="card-text">{{ number_format($opening_balance, 2) }}</h2>
                        <small>as of {{ $start_date->copy()->subDay()->format('d M Y') }}</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card {{ $net_cash_flow >= 0 ? 'bg-success' : 'bg-danger' }} text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Net Cash Flow</h6>
                        <h2 class="card-text">{{ number_format($net_cash_flow, 2) }}</h2>
                        <small>Inflow - Outflow</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Closing Balance</h6>
                        <h2 class="card-text">{{ number_format($closing_balance, 2) }}</h2>
                        <small>as of {{ $end_date->format('d M Y') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const rangeInput = document.getElementById('rangeInput');
        const customDateSection = document.getElementById('customDateSection');

        if (rangeInput.value === 'custom') {
            customDateSection.classList.remove('d-none');
        }

        const activeBtn = document.querySelector(`[onclick="setRange('${rangeInput.value}')"]`);
        if(activeBtn) {
            activeBtn.classList.remove('btn-outline-primary');
            activeBtn.classList.add('btn-primary');
        }
    });

    function setRange(range) {
        const rangeInput = document.getElementById('rangeInput');
        const filterForm = document.getElementById('filterForm');
        const customDateSection = document.getElementById('customDateSection');

        rangeInput.value = range;

        document.querySelectorAll('#filterForm .btn-sm').forEach(btn => {
            btn.classList.add('btn-outline-primary');
            btn.classList.remove('btn-primary');
        });

        const selectedBtn = document.querySelector(`[onclick="setRange('${range}')"]`);
        if(selectedBtn) {
            selectedBtn.classList.remove('btn-outline-primary');
            selectedBtn.classList.add('btn-primary');
        }

        if (range === 'custom') {
            customDateSection.classList.remove('d-none');
        } else {
            customDateSection.classList.add('d-none');
            document.getElementById('start_date').value = '';
            document.getElementById('end_date').value = '';
            filterForm.submit();
        }
    }
</script>
@endsection