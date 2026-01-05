@extends('layouts.main')
@section('title', 'Create Payment')

@section('content')
    <div class="card mt-4">
        {{-- Error & Success Messages --}}
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Create Payment</h3>
            <a href="{{ route('backend.payments.index') }}" class="btn btn-secondary">Back to Payments</a>
        </div>

        <div class="card-body">
            <form action="{{ route('backend.payments.store') }}" method="POST">
                @csrf
                <div class="row mb-3">


                    {{-- Payment Date --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('payment_date') is-invalid @enderror"
                            id="payment_date" name="payment_date" value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                            required>
                        @error('payment_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>


                    {{-- Payment Type --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="payment_type" class="form-label">Payment Type <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker @error('payment_type') is-invalid @enderror"
                            id="payment_type" name="payment_type" required>
                            <option value="">Select Type</option>
                            <option value="pay" {{ old('payment_type') == 'pay' ? 'selected' : '' }}>Pay</option>
                            <option value="receive" {{ old('payment_type') == 'receive' ? 'selected' : '' }}>Receive
                            </option>
                        </select>
                        @error('payment_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Account Type --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="account_type" class="form-label">Account Type <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker @error('account_type') is-invalid @enderror"
                            id="account_type" name="account_type" required>
                            <option value="">Select Account Type</option>
                            <option value="Customer" {{ old('account_type') == 'Customer' ? 'selected' : '' }}>Customer
                            </option>
                            <option value="Supplier" {{ old('account_type') == 'Supplier' ? 'selected' : '' }}>Supplier
                            </option>
                        </select>
                        @error('account_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Account --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="account_id" class="form-label">Account <span class="text-danger">*</span></label>
                        <select data-live-search="true"
                            class="form-control selectpicker @error('account_id') is-invalid @enderror" id="account_id"
                            name="account_id" required>
                            <option value="">Select Account</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" data-due="{{ $customer->due_amount }}"
                                    {{ old('account_id') == $customer->id ? 'selected' : '' }} data-type="Customer">
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" data-due="{{ $supplier->due_amount_negetive }}"
                                    {{ old('account_id') == $supplier->id ? 'selected' : '' }} data-type="Supplier">
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('account_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Due Amount Display --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="due_amount" class="form-label">Due Amount</label>
                        <input type="text" class="form-control" id="due_amount" readonly>
                    </div>

                    {{-- Amount --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('amount') is-invalid @enderror" id="amount"
                            name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" required>
                        @error('amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Current Due Amount --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="current_due" class="form-label">Current Due</label>
                        <input type="text" class="form-control" id="current_due" readonly>
                    </div>

                    {{-- Payment Account --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Account <span
                                class="text-danger">*</span></label>
                        <select data-live-search="true"
                            class="form-control selectpicker @error('payment_account_id') is-invalid @enderror"
                            id="payment_account_id" name="payment_account_id" required>
                            <option value="">Select Payment Account</option>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}"
                                    {{ old('payment_account_id') == $account->id ? 'selected' : '' }}>
                                    {{ $account->name }} ({{ $account->account_code }})
                                </option>
                            @endforeach
                        </select>
                        @error('payment_account_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Transaction ID --}}
                    <div class="col-md-4 col-lg-3 mb-3">
                        <label for="trx_id" class="form-label">Transaction ID</label>
                        <input type="text" class="form-control @error('trx_id') is-invalid @enderror" id="trx_id"
                            name="trx_id" value="{{ old('trx_id') }}">
                        @error('trx_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Sale --}}
                    <div class="col-md-4 col-lg-3 mb-3" id="sale_wrapper">
                        <label for="sale_id" class="form-label">Sale</label>
                        <select data-live-search="true"
                            class="form-control selectpicker @error('sale_id') is-invalid @enderror" id="sale_id"
                            name="sale_id">
                            <option value="">Select Sale</option>
                            @foreach ($sales as $sale)
                                <option value="{{ $sale->id }}" {{ old('sale_id') == $sale->id ? 'selected' : '' }}>
                                    {{ $sale->reference_no }}
                                </option>
                            @endforeach
                        </select>
                        @error('sale_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Supplier Bank --}}
                    <div class="col-md-4 col-lg-3 mb-3" id="supplier_bank_wrapper">
                        <label for="supplier_bank_id" class="form-label">Supplier Bank</label>
                        <select data-live-search="true"
                            class="form-control selectpicker @error('supplier_bank_id') is-invalid @enderror"
                            id="supplier_bank_id" name="supplier_bank_id">
                            <option value="">Select Supplier Bank</option>
                        </select>
                        @error('supplier_bank_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Narration --}}
                    <div class="col-md-8 col-lg-6 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control @error('narration') is-invalid @enderror" id="narration" name="narration"
                            rows="3">{{ old('narration') }}</textarea>
                        @error('narration')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Create Payment</button>
                </div>
            </form>
        </div>
    </div>



    @push('js')
        <script>
            $(document).ready(function() {

                function resetSelect($select, placeholder = 'Select Option') {
                    $select.selectpicker('destroy');
                    $select.html(`<option value="">${placeholder}</option>`);
                    $select.selectpicker();
                }

                function populateSelect($select, data, selectedValue = null, key = 'id', label = 'name', sub_label =
                    "") {
                    $select.selectpicker('destroy');
                    $select.empty();
                    $select.append('<option value="">Select Option</option>');
                    $.each(data, function(_, item) {
                        const isSelected = selectedValue && selectedValue == item[key] ? 'selected' : '';
                        $select.append(
                            `<option value="${item[key]}" ${isSelected} data-due="${item.due_amount || ''}" data-type="${item.type || ''}">${item[label]} ${item[sub_label]??'' }</option>`
                        );
                    });
                    $select.selectpicker();
                }

                function toggleFields(accountType) {
                    if (accountType === 'Customer') {
                        $('#sale_wrapper').show();
                        $('#supplier_bank_wrapper').hide();
                    } else if (accountType === 'Supplier') {
                        $('#sale_wrapper').hide();
                        $('#supplier_bank_wrapper').show();
                    } else {
                        $('#sale_wrapper').hide();
                        $('#supplier_bank_wrapper').hide();
                    }
                }

                function updateDueAmount() {
                    const selectedOption = $('#account_id option:selected');
                    const accountType = $('#account_type').val();
                    const dueAmount = Number(selectedOption.attr('data-due')) || 0;

                    if (accountType === 'Supplier') {
                        $('#due_amount').val((0 - dueAmount).toFixed(2));
                    } else {
                        $('#due_amount').val(dueAmount.toFixed(2));
                    }

                    calculateCurrentDue();
                }

                function calculateCurrentDue() {
                    const dueAmount = parseFloat($('#due_amount').val()) || 0;
                    const paymentAmount = parseFloat($('#amount').val()) || 0;
                    const paymentType = $('#payment_type').val();
                    let currentDue = dueAmount;

                    if (paymentType === 'pay') {
                        currentDue = dueAmount + paymentAmount;
                    } else if (paymentType === 'receive') {
                        currentDue = dueAmount - paymentAmount;
                    }

                    $('#current_due').val(currentDue.toFixed(2));
                }

                // Read values from URL or old input
                const initialAccountType = "{{ old('account_type', request('account_type')) }}";
                const initialAccountId = "{{ old('account_id', request('account_id')) }}";

                // Set account type pre-selected
                if (initialAccountType) {
                    $('#account_type').selectpicker('destroy');
                    $('#account_type').val(initialAccountType);
                    $('#account_type').selectpicker();
                }

                // Toggle UI
                toggleFields(initialAccountType);

                // Populate account list and sales based on preselected type
                if (initialAccountType === 'Customer') {
                    populateSelect($('#account_id'), @json($customers), initialAccountId);
                    updateDueAmount();

                    // Fetch sales for pre-selected customer
                    if (initialAccountId) {
                        $.ajax({
                            url: `{{ url('admin/customers') }}/${initialAccountId}/sales`,
                            method: 'GET',
                            success: function(sales) {
                                populateSelect($('#sale_id'), sales, "{{ old('sale_id') }}", 'id',
                                    'reference_no');
                            },
                            error: function() {
                                resetSelect($('#sale_id'), 'Select Sale');
                            }
                        });
                    }
                } else if (initialAccountType === 'Supplier') {
                    populateSelect($('#account_id'), @json($suppliers), initialAccountId);
                    updateDueAmount();

                    if (initialAccountId) {
                        $.ajax({
                            url: `{{ url('admin/suppliers') }}/${initialAccountId}/banks`,
                            method: 'GET',
                            success: function(banks) {
                                populateSelect($('#supplier_bank_id'), banks, null, 'id', 'bank_name');
                            }
                        });
                    }
                }

                // Account Type Change Event
                $('#account_type').on('change', function() {
                    const accountType = $(this).val();
                    const $accountSelect = $('#account_id');
                    resetSelect($accountSelect, 'Select Account');
                    resetSelect($('#supplier_bank_id'), 'Select Supplier Bank');
                    resetSelect($('#sale_id'), 'Select Sale'); // Reset sales dropdown
                    $('#due_amount').val('');
                    $('#current_due').val('');
                    toggleFields(accountType);
                    const paymentType = $('#payment_type').val();

                    if (accountType === 'Customer') {
                        const allCustomers = @json($customers);
                        if (paymentType === 'pay') {
                            const filteredCustomers = allCustomers.filter(customer => customer.due_amount <= 0);
                            populateSelect($accountSelect, filteredCustomers);
                        } else if (paymentType === 'receive') {
                            const filteredCustomers = allCustomers.filter(customer => customer.due_amount >= 0);
                            populateSelect($accountSelect, filteredCustomers);
                        }
                    } else if (accountType === 'Supplier') {
                        const allSuppliers = @json($suppliers);
                        if (paymentType === 'pay') {
                            const filteredSuppliers = allSuppliers.filter(supplier => supplier.due_amount >= 0);
                            populateSelect($accountSelect, filteredSuppliers);
                        } else if (paymentType === 'receive') {
                            const filteredSuppliers = allSuppliers.filter(supplier => supplier.due_amount <= 0);
                            populateSelect($accountSelect, filteredSuppliers);
                        }
                    }
                });

                // Payment Type Change Event
                $('#payment_type').on('change', function() {
                    const paymentType = $(this).val();
                    const accountType = $('#account_type').val();
                    $('#due_amount').val('');
                    $('#current_due').val('');
                    resetSelect($('#account_id'), 'Select Account');
                    resetSelect($('#supplier_bank_id'), 'Select Supplier Bank');
                    resetSelect($('#sale_id'), 'Select Sale'); // Reset sales dropdown

                    if (accountType) {
                        const $accountSelect = $('#account_id');
                        if (accountType === 'Customer') {
                            const allCustomers = @json($customers);
                            if (paymentType === 'pay') {
                                const filteredCustomers = allCustomers.filter(customer => customer.due_amount <=
                                    0);
                                populateSelect($accountSelect, filteredCustomers);
                            } else if (paymentType === 'receive') {
                                const filteredCustomers = allCustomers.filter(customer => customer.due_amount >=
                                    0);
                                populateSelect($accountSelect, filteredCustomers);
                            }
                        } else if (accountType === 'Supplier') {
                            const allSuppliers = @json($suppliers);
                            if (paymentType === 'pay') {
                                const filteredSuppliers = allSuppliers.filter(supplier => supplier.due_amount >=
                                    0);
                                populateSelect($accountSelect, filteredSuppliers);
                            } else if (paymentType === 'receive') {
                                const filteredSuppliers = allSuppliers.filter(supplier => supplier.due_amount <=
                                    0);
                                populateSelect($accountSelect, filteredSuppliers);
                            }
                        }
                    }
                });

                // Account Change Event
                $('#account_id').on('change', function() {
                    const accountType = $('#account_type').val();
                    const accountId = $(this).val();
                    updateDueAmount();

                    const dueAmount = Number($('#due_amount').val()) || 0;
                    const paymentType = $('#payment_type').val();
                    let amountToPaid = Math.abs(dueAmount);
                    let currentDue = 0;

                    $('#amount').val(amountToPaid.toFixed(2));
                    $('#current_due').val(currentDue.toFixed(2));

                    // Fetch sales for selected customer
                    if (accountType === 'Customer' && accountId) {
                        $.ajax({
                            url: `{{ url('admin/customers') }}/${accountId}/sales`,
                            method: 'GET',
                            success: function(sales) {
                                populateSelect($('#sale_id'), sales, null, 'id', 'reference_no',
                                    'current_due');
                            },
                            error: function() {
                                resetSelect($('#sale_id'), 'Select Sale');
                            }
                        });
                    } else {
                        resetSelect($('#sale_id'), 'Select Sale');
                    }

                    // Fetch banks for selected supplier
                    if (accountType === 'Supplier' && accountId) {
                        $.ajax({
                            url: `{{ url('admin/suppliers') }}/${accountId}/banks`,
                            method: 'GET',
                            success: function(banks) {
                                populateSelect($('#supplier_bank_id'), banks, null, 'id',
                                    'bank_name');
                            },
                            error: function() {
                                resetSelect($('#supplier_bank_id'), 'Select Supplier Bank');
                            }
                        });
                    } else {
                        resetSelect($('#supplier_bank_id'), 'Select Supplier Bank');
                    }
                });

                // Amount or Payment Type Change Event
                $('#amount, #payment_type').on('input change', function() {
                    calculateCurrentDue();
                });
            });
        </script>
    @endpush
@endsection
