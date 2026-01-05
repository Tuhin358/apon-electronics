{{-- resources/views/backend/supplier/refund_form.blade.php --}}

@extends('layouts.main')

@section('content')
    <div class="card mt-4">
        <div class="card-header">
            <h3>Record Refund from Supplier: {{ $supplier->name }}</h3>
        </div>
        <div class="card-body">

            <div class="alert alert-info">
                Current Due from Supplier (Credit Balance in A/P Ledger): {{ number_format($supplier->due_amount, 2) }}
            </div>

            <form action="{{ route('backend.supplier.processRefund', $supplier->id) }}" method="POST">
                @csrf

                {{-- Refund Amount --}}
                <div class="mb-3">
                    <label for="refund_amount" class="form-label">Refund Amount Received</label>
                    <input type="number" step="0.01" class="form-control @error('refund_amount') is-invalid @enderror"
                        id="refund_amount" name="refund_amount" value="{{ old('refund_amount') }}" required min="0.01">
                    @error('refund_amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Cash/Bank Account --}}
                <div class="mb-3">
                    <label for="account_id" class="form-label">Cash/Bank Account to Deposit</label>
                    <select class="form-select @error('account_id') is-invalid @enderror" id="account_id" name="account_id"
                        required>
                        <option value="" disabled selected>Select Account</option>
                        @foreach ($cashBankAccounts as $account)
                            <option value="{{ $account->id }}" {{ old('account_id') == $account->id ? 'selected' : '' }}>
                                {{ $account->name }} ({{ $account->account_code }})
                            </option>
                        @endforeach
                    </select>
                    @error('account_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Refund Date --}}
                <div class="mb-3">
                    <label for="refund_date" class="form-label">Date of Refund</label>
                    <input type="date" class="form-control @error('refund_date') is-invalid @enderror" id="refund_date"
                        name="refund_date" value="{{ old('refund_date', now()->format('Y-m-d')) }}" required>
                    @error('refund_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Narration --}}
                <div class="mb-3">
                    <label for="narration" class="form-label">Narration / Note (Optional)</label>
                    <textarea class="form-control @error('narration') is-invalid @enderror" id="narration" name="narration">{{ old('narration') }}</textarea>
                    @error('narration')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-success">Record Refund</button>
                <a href="{{ route('backend.supplier.index') }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
@endsection
