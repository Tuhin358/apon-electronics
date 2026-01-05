@extends('layouts.main')

@section('content')
    <div class="card mt-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3>Clear Due for {{ $supplier->name }}</h3>
            <a href="{{ route('backend.supplier.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            <form action="{{ route('backend.supplier.clearDue', $supplier->id) }}" method="POST">
                @csrf

                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="branch_id" class="form-label">Branch <span class="text-danger">*</span></label>
                        <select class="form-control" id="branch_id" name="branch_id" required>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="payment_date" name="payment_date"
                            value="{{ now()->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="amount" name="amount" step="0.01"
                            min="0" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="supplier_bank_id" class="form-label">Supplier Bank</label>
                        <select class="form-control" id="supplier_bank_id" name="supplier_bank_id">
                            <option value="">Select Bank</option>
                            @foreach ($supplierBanks as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->bank_name }} (A/C:
                                    {{ $bank->account_number }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="trx_id" class="form-label">Transaction ID</label>
                        <input type="text" class="form-control" id="trx_id" name="trx_id">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="payment_account_id" class="form-label">Payment Method</label>
                        <select class="form-control" id="payment_account_id" name="payment_account_id">
                            <option value="">Select Method</option>
                            @foreach ($payment_accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="narration" class="form-label">Narration</label>
                        <textarea class="form-control" id="narration" name="narration" rows="3"></textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Clear Due</button>
                </div>
            </form>
        </div>
    </div>
@endsection
