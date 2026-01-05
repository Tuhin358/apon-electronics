@extends('layouts.main') {{-- Adjust your master layout --}}

@section('title', $owner_name . ' - Owner Statement')

@section('content')
    <div class="mt-4">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4>Owner Statement: {{ $owner_name }}</h4> {{-- Changed text --}}
                <div>
                    <a href="{{ route('backend.owners.download_statement_pdf', $owner_info->id) }}" class="btn btn-danger"
                        target="_blank">
                        <i class="fa fa-file-pdf-o"></i> Download PDF {{-- Changed text --}}
                    </a>
                    <a href="{{ route('backend.owners.index') }}" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Back to Owners List {{-- Changed text --}}
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p><strong>Owner Name:</strong> {{ $owner_info->name }}</p> {{-- Changed text --}}
                        <p><strong>Email:</strong> {{ $owner_info->email ?? 'N/A' }}</p> {{-- Changed text --}}
                        <p><strong>Phone:</strong> {{ $owner_info->phone ?? 'N/A' }}</p> {{-- Changed text --}}
                    </div>
                    <div class="col-md-6 text-end">
                        <p><strong>Statement Date:</strong> {{ date('Y-m-d') }}</p> {{-- Changed text --}}
                        <p class="lead">Current Capital Balance: <strong
                                class="text-success">{{ number_format($current_balance, 2) }} BDT</strong></p>
                        {{-- Changed text --}}
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-striped table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>Date</th> {{-- Changed text --}}
                                <th>Particular</th> {{-- Changed text --}}
                                <th>Medium</th> {{-- Added new column: Changed text --}}
                                <th class="text-end">Debit</th> {{-- Changed text --}}
                                <th class="text-end">Credit</th> {{-- Changed text --}}
                                <th class="text-end">Balance</th> {{-- Changed text --}}
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($statement as $entry)
                                <tr>
                                    <td>{{ $entry['date'] }}</td>
                                    <td>{{ $entry['particular'] }}</td>
                                    <td>{{ $entry['cash_bank_account'] ?? 'N/A' }}</td> {{-- Display Cash/Bank Account Name --}}
                                    <td class="text-end">
                                        {{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}</td>
                                    <td class="text-end">
                                        {{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}</td>
                                    <td class="text-end {{ $entry['balance'] < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ number_format($entry['balance'], 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">No statement entries found.</td>
                                    {{-- Changed text, colspan increased to 6 --}}
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
