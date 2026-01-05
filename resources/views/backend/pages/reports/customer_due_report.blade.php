@extends('layouts.main') {{-- আপনার মেইন লেআউট --}}

@section('title', 'Customer Due Report')

@section('content')
<div class="card mt-4">
    <div class="card-header">
        <h4>Customer Due Report (Current Outstanding)</h4>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('admin.customer_due') }}"> {{-- আপনার রাউট অনুযায়ী পরিবর্তন করুন --}}
            <div class="row mb-4 align-items-end">
                <div class="col-md-4">
                    <label for="customer_id" class="form-label">Filter by Customer (Optional)</label>
                    <select name="customer_id" id="customer_id" class="form-control">
                        <option value="">-- All Customers with Due --</option>
                        @foreach ($all_customers as $c)
                            <option value="{{ $c->id }}" {{ $selected_customer_id == $c->id ? 'selected' : '' }}>
                                {{ $c->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter Report</button>
                </div>
                {{-- এখানে অন্যান্য তারিখ বা ফিল্টার ইনপুট যুক্ত করা যেতে পারে, তবে Due Report সাধারণত বর্তমান দিনের বকেয়া দেখায়। --}}
            </div>
        </form>

        <hr>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr class="table-dark">
                        <th>#</th>
                        <th>Customer Name</th>
                        <th>Phone/Email</th>
                        <th class="text-end">Credit Limit</th>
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
                            <td class="text-end">{{ number_format($data['credit_limit'], 2) }}</td>
                            <td class="text-end text-danger">
                                <strong>{{ number_format($data['due_amount'], 2) }}</strong>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">No outstanding due found for the selected filter.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="table-info">
                        <th colspan="4" class="text-end">Total Outstanding Due:</th>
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
