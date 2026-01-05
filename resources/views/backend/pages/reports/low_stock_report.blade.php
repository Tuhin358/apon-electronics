@extends('layouts.main')

@section('title', 'Low Stock Report')

@section('content')
    <div class="card mt-4">
        <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">🚨 Low Stock Alert Report</h4>
                <small>Products where Total Stock is ≤ Alert Quantity.</small>
            </div>
            <div class="d-flex align-items-center">
                <label for="per_page" class="mr-2 mb-0">Show:</label>
                <select id="per_page" class="form-control form-control-sm" onchange="changePerPage(this.value)" style="width: auto;">
                    @foreach([10, 20, 50, 100] as $size)
                        <option value="{{ $size }}" {{ request('per_page') == $size ? 'selected' : '' }}>{{ $size }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="card-body">
            @if($report_data->total() > 0)
                <div class="alert alert-info py-2">
                    <strong>Total Low Stock Products:</strong> {{ $report_data->total() }} items found
                </div>
            @endif

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover table-sm">
                    <thead>
                        <tr class="table-dark text-center">
                            <th>#</th>
                            <th class="text-left">Product Name</th>
                            <th>Product Code</th>
                            <th>Alert Qty</th>
                            <th>Total Stock</th>
                            <th>Shortage</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($report_data as $index => $data)
                            <tr>
                                <td class="text-center">{{ $report_data->firstItem() + $index }}</td>
                                <td>{{ $data['name'] }}</td>
                                <td class="text-center">{{ $data['product_code'] ?? 'N/A' }}</td>
                                <td class="text-end font-weight-bold">{{ number_format($data['alert_qty'], 2) }}</td>
                                <td class="text-end">
                                    <span class="badge {{ $data['total_stock'] <= 0 ? 'badge-danger' : 'badge-secondary' }}">
                                        {{ number_format($data['total_stock'], 2) }}
                                    </span>
                                </td>
                                <td class="text-end text-danger font-weight-bold">
                                    {{ number_format($data['difference'], 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    🎉 <strong>Excellent!</strong> No products are currently below the alert level.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    @if($report_data->total() > 0)
                        Showing {{ $report_data->firstItem() }} to {{ $report_data->lastItem() }} of {{ $report_data->total() }} entries
                    @endif
                </div>
                <div>
                    {{ $report_data->appends(request()->input())->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function changePerPage(value) {
            const url = new URL(window.location.href);
            url.searchParams.set('per_page', value);
            url.searchParams.delete('page'); // Reset to page 1 when changing limit
            window.location.href = url.toString();
        }
    </script>
@endsection