@extends('layouts.main')

@section('title', 'Create New Loan Transaction')

@section('content')
    <div class="mt-4">
        <section class="">
            <div class="row">
                <div class="col-md-12 ">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Initiate Loan Transaction</h3>
                        </div>
                        <form action="{{ route('backend.loans.store') }}" method="POST">
                            @csrf
                            <div class="card-body">
                                {{-- Loan Type Selector --}}
                                <div class="mb-3">
                                    <label class="form-label">Loan Type *</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check me-4">
                                            <input class="form-check-input" type="radio" name="loan_type" id="loanGiven"
                                                value="given" required {{ old('loan_type') == 'given' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="loanGiven">
                                                Loan Given (Asset)
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="loan_type" id="loanTaken"
                                                value="taken" required {{ old('loan_type') == 'taken' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="loanTaken">
                                                Loan Taken (Liability)
                                            </label>
                                        </div>
                                    </div>
                                    @error('loan_type')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Conditional Loan Term for Loan Taken --}}
                                <div class="mb-3" id="loanTermGroup"
                                    style="display: {{ old('loan_type') == 'taken' ? 'block' : 'none' }};">
                                    <label class="form-label">Loan Term (Applicable for Loan Taken) *</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check me-4">
                                            <input class="form-check-input" type="radio" name="loan_term" id="termShort"
                                                value="short" {{ old('loan_term') == 'short' ? 'checked' : 'checked' }}>
                                            <label class="form-check-label" for="termShort">Short-Term (2001)</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="loan_term" id="termLong"
                                                value="long" {{ old('loan_term') == 'long' ? 'checked' : '' }}>
                                            <label class="form-check-label" for="termLong">Long-Term (2003)</label>
                                        </div>
                                    </div>
                                    @error('loan_term')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Person (Borrower/Lender) --}}
                                <div class="mb-3">
                                    <label for="person_id" class="form-label">Person (Party) *</label>
                                    <select name="person_id" id="person_id" class="form-select" required>
                                        <option value="">Select Person</option>
                                        @foreach ($people as $person)
                                            <option value="{{ $person->id }}"
                                                {{ old('person_id') == $person->id ? 'selected' : '' }}>
                                                {{ $person->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('person_id')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Loan Details --}}
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="loan_amount" class="form-label">Principal Amount *</label>
                                        <input type="number" step="0.01" name="loan_amount" id="loan_amount"
                                            class="form-control" value="{{ old('loan_amount') }}" required>
                                        @error('loan_amount')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="interest_rate" class="form-label">Annual Interest Rate (%)</label>
                                        <input type="number" step="0.01" name="interest_rate" id="interest_rate"
                                            class="form-control" value="{{ old('interest_rate') }}">
                                        @error('interest_rate')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                {{-- Dates --}}
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="loan_date" class="form-label">Loan Date *</label>
                                        <input type="date" name="loan_date" id="loan_date" class="form-control"
                                            value="{{ old('loan_date', date('Y-m-d')) }}" required>
                                        @error('loan_date')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="due_date" class="form-label">Due Date (Optional)</label>
                                        <input type="date" name="due_date" id="due_date" class="form-control"
                                            value="{{ old('due_date') }}">
                                        @error('due_date')
                                            <div class="text-danger">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                {{-- Payment Account (Cash/Bank) --}}
                                <div class="mb-3">
                                    <label for="payment_account_id" class="form-label">
                                        Money Source/Destination (Cash/Bank Account) *
                                    </label>
                                    <select name="payment_account_id" id="payment_account_id" class="form-select"
                                        required>
                                        <option value="">Select Transactional Account</option>
                                        @foreach ($transactionalAccounts as $account)
                                            <option value="{{ $account->id }}"
                                                {{ old('payment_account_id') == $account->id ? 'selected' : '' }}>
                                                [{{ strtoupper($account->usage_type) }}] {{ $account->name }}
                                                ({{ $account->account_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('payment_account_id')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Purpose --}}
                                <div class="mb-3">
                                    <label for="purpose" class="form-label">Purpose/Note</label>
                                    <textarea name="purpose" id="purpose" class="form-control">{{ old('purpose') }}</textarea>
                                    @error('purpose')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>

                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">Save Loan Transaction</button>
                                <a href="{{ route('backend.loans.index') }}" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            const loanTypeRadios = $('input[name="loan_type"]');
            const loanTermGroup = $('#loanTermGroup');

            function toggleLoanTerm() {
                if ($('#loanTaken').is(':checked')) {
                    loanTermGroup.slideDown();
                    $('input[name="loan_term"]').prop('required', true);
                } else {
                    loanTermGroup.slideUp();
                    $('input[name="loan_term"]').prop('required', false);
                }
            }

            loanTypeRadios.on('change', toggleLoanTerm);

            // Initial check on page load (important for validation errors)
            toggleLoanTerm();
        });
    </script>
@endpush
