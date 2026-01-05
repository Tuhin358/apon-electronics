@extends('layouts.main')
@section('title', 'Login')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Record Customer Payment</h3>
            <a href="{{ request('from')=="customer_list"?  route('backend.customers.index'):  route('backend.customer_payments.index')}}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            <form action="{{ route('backend.customer_payments.store') }}" method="POST" enctype="multipart/form-data">
                @csrf


                <input type="text" value="{{ request('from') }}" name="from" hidden>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>


                    <div class="col-md-3 mb-3">
                        <label for="customer_id" class="form-label">Customer <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="customer_id" name="customer_id"
                            data-live-search="true" required>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" data-due-amount="{{ $customer->due_amount }}"
                                    {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="payment_date" name="payment_date"
                            value="{{ old('payment_date', now()->format('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="amount" name="amount" step="0.01"
                            min="0.01" required>
                    </div>
                </div>
                <div class="row mb-3">

                    <div class="col-md-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Method <span
                                class="text-danger">*</span></label>
                        <select class="form-control" id="payment_account_id" name="payment_account_id" required>
                            <option value="">Select Payment Method</option>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="reference_no" class="form-label">Reference No</label>
                        <input type="text" class="form-control" id="reference_no" name="reference_no"
                            value="{{ old('reference_no') }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="document" class="form-label">Attach Document</label>
                        <input type="file" class="form-control" id="document" name="document" accept=".pdf,.jpg,.png">
                    </div>


                    <div class="col-md-3 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control" id="narration" name="narration" rows="1">{{ old('narration') }}</textarea>
                    </div>
                </div>


                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
@endsection


@push('js')
    <script>
        $(document).ready(function() {

            // Update Sale Dropdown when Customer Changes
            $('#customer_id').on('change', function() {
                const customerId = $(this).val();

                if (customerId) {
                    // Optional: show loading text while fetching
                    $('#sale_id').empty()
                        .append('<option value="">Loading...</option>')
                        .selectpicker('refresh');

                    $.ajax({
                        url: '{{ route('backend.sales.getData') }}',
                        method: 'GET',
                        data: {
                            customer_id: customerId
                        },
                        success: function(response) {

                            // Step 1️⃣: Destroy old selectpicker instance
                            $('#sale_id').selectpicker('destroy');

                            // Step 2️⃣: Rebuild the <select> options
                            let options = '<option value="">Select Sale</option>';
                            $.each(response.data, function(index, sale) {
                                if (sale.customer_id == customerId && sale.current_due >
                                    0) {
                                    options += `<option value="${sale.id}">
                                    ${sale.reference_no} (Due: ${sale.current_due})
                                </option>`;
                                }
                            });

                            $('#sale_id').html(options);

                            // Step 3️⃣: Reinitialize selectpicker
                            $('#sale_id').selectpicker();

                            // Optional: Keep selected if old value exists
                            const oldVal = '{{ old('sale_id') }}';
                            if (oldVal) {
                                $('#sale_id').val(oldVal).selectpicker('refresh');
                            }
                        },
                        error: function() {
                            $('#sale_id').selectpicker('destroy');
                            $('#sale_id').html('<option value="">Select Sale</option>')
                                .selectpicker();
                        }
                    });

                } else {
                    // Reset if no customer selected
                    $('#sale_id').selectpicker('destroy');
                    $('#sale_id').html('<option value="">Select Sale</option>').selectpicker();
                }
            });

            // Trigger auto-load if customer already selected (edit page)
            if ($('#customer_id').val()) {
                $('#customer_id').trigger('change');
            }
        });
    </script>
@endpush
