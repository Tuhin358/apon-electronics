@extends('layouts.main')
@section('title', 'Edit Supplier')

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
            <h3>Edit Supplier</h3>
            <a href="{{ route('backend.supplier.index') }}" class="btn btn-secondary">Back to List</a>
        </div>
        <div class="card-body">
            <form action="{{ route('backend.supplier.update', $supplier->id) }}" method="POST">
                @csrf
                @method('PUT')

                <!-- Supplier Details: 4 fields per row -->
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="name" class="form-label">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $supplier->name) }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $supplier->email) }}">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $supplier->phone) }}">
                        @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control @error('address') is-invalid @enderror" id="address" name="address" value="{{ old('address', $supplier->address) }}">
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-3 mb-3">
                        <label for="company_name" class="form-label">Company Name</label>
                        <input type="text" class="form-control @error('company_name') is-invalid @enderror" id="company_name" name="company_name" value="{{ old('company_name', $supplier->company_name) }}">
                        @error('company_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="website" class="form-label">Website</label>
                        <input type="url" class="form-control @error('website') is-invalid @enderror" id="website" name="website" value="{{ old('website', $supplier->website) }}">
                        @error('website')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="note" class="form-label">Note</label>
                        <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="1">{{ old('note', $supplier->note) }}</textarea>
                        @error('note')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Opening Balance Details -->
                <hr>
                <h4>Opening Balance</h4>
                <div class="row mb-3">
                    <div class="col-md-4 mb-3">
                        <label for="opening_balance" class="form-label">Opening Balance</label>
                        <input type="number" class="form-control @error('opening_balance') is-invalid @enderror" id="opening_balance" name="opening_balance" step="0.01" min="0" value="{{ old('opening_balance', $supplier->openingBalance ? $supplier->openingBalance->amount : '') }}">
                        @error('opening_balance')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="balance_type" class="form-label">Balance Type</label>
                        <select class="form-control @error('balance_type') is-invalid @enderror" id="balance_type" name="balance_type">
                            <option value="">Select Type</option>
                            <option value="payable" {{ old('balance_type', $supplier->openingBalance ? $supplier->openingBalance->type : '') == 'payable' ? 'selected' : '' }}>Payable</option>
                            <option value="receivable" {{ old('balance_type', $supplier->openingBalance ? $supplier->openingBalance->type : '') == 'receivable' ? 'selected' : '' }}>Receivable</option>
                        </select>
                        @error('balance_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="balance_date" class="form-label">Balance Date</label>
                        <input type="date" class="form-control @error('balance_date') is-invalid @enderror" id="balance_date" name="balance_date" value="{{ old('balance_date', $supplier->openingBalance ? $supplier->openingBalance->balance_date : '') }}">
                        @error('balance_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Bank Details -->
                <hr>
                <h4>Bank Details</h4>
                <div class="px-2">
                    <div id="bank-details-container">
                        @foreach ($supplier->banks as $index => $bank)
                            <div class="row bank-entry mb-3 border p-3 rounded">
                                <input type="hidden" name="bank_id[]" value="{{ $bank->id }}">
                                <div class="col-md-3 mb-3">
                                    <label for="bank_name_{{ $index }}" class="form-label">Bank Name</label>
                                    <input type="text" class="form-control" id="bank_name_{{ $index }}" name="bank_name[]" value="{{ old('bank_name.' . $index, $bank->bank_name) }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="branch_{{ $index }}" class="form-label">Branch</label>
                                    <input type="text" class="form-control" id="branch_{{ $index }}" name="branch[]" value="{{ old('branch.' . $index, $bank->branch) }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="account_number_{{ $index }}" class="form-label">Account Number</label>
                                    <input type="text" class="form-control" id="account_number_{{ $index }}" name="account_number[]" value="{{ old('account_number.' . $index, $bank->account_number) }}">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label for="routing_number_{{ $index }}" class="form-label">Routing Number</label>
                                    <input type="text" class="form-control" id="routing_number_{{ $index }}" name="routing_number[]" value="{{ old('routing_number.' . $index, $bank->routing_number) }}">
                                </div>
                                <div class="col-12 text-end">
                                    <button type="button" class="btn btn-danger btn-sm remove-bank-entry">Remove</button>
                                </div>
                            </div>
                        @endforeach
                        <div class="row bank-entry mb-3 border p-3 rounded" id="new-bank-entry">
                            <div class="col-md-3 mb-3">
                                <label for="bank_name_new" class="form-label">Bank Name</label>
                                <input type="text" class="form-control" id="bank_name_new" name="bank_name[]">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="branch_new" class="form-label">Branch</label>
                                <input type="text" class="form-control" id="branch_new" name="branch[]">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="account_number_new" class="form-label">Account Number</label>
                                <input type="text" class="form-control" id="account_number_new" name="account_number[]">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="routing_number_new" class="form-label">Routing Number</label>
                                <input type="text" class="form-control" id="routing_number_new" name="routing_number[]">
                            </div>
                            <div class="col-12 text-end">
                                <button type="button" class="btn btn-danger btn-sm remove-bank-entry" style="display:none;">Remove</button>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" id="add-bank-details" class="btn btn-success btn-sm mb-3">Add More Bank Details</button>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">Update Supplier</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(document).ready(function() {
            let bankEntryIndex = {{ $supplier->banks->count() }};

            $('#add-bank-details').on('click', function() {
                bankEntryIndex++;
                const newBankEntry = `
                    <div class="row bank-entry mb-3 border p-3 rounded">
                        <div class="col-md-3 mb-3">
                            <label for="bank_name_${bankEntryIndex}" class="form-label">Bank Name</label>
                            <input type="text" class="form-control" id="bank_name_${bankEntryIndex}" name="bank_name[]">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="branch_${bankEntryIndex}" class="form-label">Branch</label>
                            <input type="text" class="form-control" id="branch_${bankEntryIndex}" name="branch[]">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="account_number_${bankEntryIndex}" class="form-label">Account Number</label>
                            <input type="text" class="form-control" id="account_number_${bankEntryIndex}" name="account_number[]">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="routing_number_${bankEntryIndex}" class="form-label">Routing Number</label>
                            <input type="text" class="form-control" id="routing_number_${bankEntryIndex}" name="routing_number[]">
                        </div>
                        <div class="col-12 text-end">
                            <button type="button" class="btn btn-danger btn-sm remove-bank-entry">Remove</button>
                        </div>
                    </div>
                `;
                $('#bank-details-container').append(newBankEntry);
            });

            $(document).on('click', '.remove-bank-entry', function() {
                $(this).closest('.bank-entry').remove();
            });
        });
    </script>
@endpush
