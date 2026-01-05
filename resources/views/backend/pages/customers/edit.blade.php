@extends('layouts.main')
@section('title', 'Edit Customer')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Edit Customer</h3>
            <a href="{{ route('backend.customers.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('backend.customers.update', $customer->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                            name="name" value="{{ old('name', $customer->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email"
                            name="email" value="{{ old('email', $customer->email) }}">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="phone" class="form-label">Primary Phone Number <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone"
                            name="phone" value="{{ old('phone', $customer->phone) }}" required>
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Additional Phone Numbers</label>
                        <div id="phone-numbers">
                            @forelse ($customer->phones as $phone)
                                <div class="input-group mb-2 phone-group">
                                    <input type="text" class="form-control @error('phones.*') is-invalid @enderror"
                                        name="phones[]" value="{{ old('phones.' . $loop->index, $phone->phone) }}">
                                    <button type="button" class="btn btn-danger remove-phone">Remove</button>
                                </div>
                            @empty
                                <div class="input-group mb-2 phone-group">
                                    <input type="text" class="form-control @error('phones.*') is-invalid @enderror"
                                        name="phones[]" placeholder="Enter additional phone number">
                                    <button type="button" class="btn btn-danger remove-phone">Remove</button>
                                </div>
                            @endforelse
                        </div>
                        <button type="button" class="btn btn-primary btn-sm mt-2" id="add-phone">Add Phone Number</button>
                        @error('phones.*')
                            <div class="text-danger">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="3">{{ old('address', $customer->address) }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="credit_limit" class="form-label">Credit Limit <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('credit_limit') is-invalid @enderror"
                            id="credit_limit" name="credit_limit" step="0.01" min="0"
                            value="{{ old('credit_limit', $customer->credit_limit) }}" required>
                        @error('credit_limit')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="opening_due" class="form-label">Opening Due <span class="text-danger">*</span></label>
                        <input type="number" class="form-control @error('opening_due') is-invalid @enderror"
                            id="opening_due" name="opening_due" step="0.01" min="0"
                            value="{{ old('opening_due', $customer->openingBalance->amount ?? 0) }}" required>
                        @error('opening_due')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="balance_type" class="form-label">Balance Type <span class="text-danger">*</span></label>
                        <select class="form-control @error('balance_type') is-invalid @enderror" id="balance_type"
                            name="balance_type" required>
                            <option value="receivable"
                                {{ old('balance_type', $customer->openingBalance->type ?? '') == 'receivable' ? 'selected' : '' }}>
                                Receivable</option>
                            <option value="payable"
                                {{ old('balance_type', $customer->openingBalance->type ?? '') == 'payable' ? 'selected' : '' }}>
                                Payable</option>
                        </select>
                        @error('balance_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="balance_date" class="form-label">Balance Date <span
                                class="text-danger">*</span></label>
                        <input type="date" class="form-control @error('balance_date') is-invalid @enderror"
                            id="balance_date" name="balance_date"
                            value="{{ old('balance_date', $customer->openingBalance->balance_date ?? now()->format('Y-m-d')) }}"
                            required>
                        @error('balance_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Update Customer</button>
                    <a href="{{ route('backend.customers.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>


@endsection
@push('js')
    <script>
        document.getElementById('add-phone').addEventListener('click', function() {
            const phoneContainer = document.getElementById('phone-numbers');
            const newPhoneGroup = document.createElement('div');
            newPhoneGroup.className = 'input-group mb-2 phone-group';
            newPhoneGroup.innerHTML = `
                    <input type="text" class="form-control" name="phones[]" placeholder="Enter additional phone number">
                    <button type="button" class="btn btn-danger remove-phone">Remove</button>
                `;
            phoneContainer.appendChild(newPhoneGroup);
        });

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-phone')) {
                const phoneGroups = document.querySelectorAll('.phone-group');
                if (phoneGroups.length > 1) {
                    e.target.closest('.phone-group').remove();
                }
            }
        });
    </script>
@endpush
