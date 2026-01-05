@extends('layouts.main')
@section('title', 'Loan Details')

@section('content')

    <div class="content-header">
        <h2>লোনের বিস্তারিত: {{ $loan->person->name }}</h2>
        <p class="text-muted">লোন আইডি: #{{ $loan->id }} | ধরণ: {{ $loan->loan_type == 'given' ? 'প্রদত্ত' : 'গৃহীত' }}
        </p>
    </div>

    <div class="content-body">

        {{-- Success/Error Alerts --}}
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="row">
            <div class="col-md-5">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        লোনের মূল তথ্য (Loan Summary)
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-striped">
                            <tr>
                                <th>পার্টির নাম:</th>
                                <td>{{ $loan->person->name }}</td>
                            </tr>
                            <tr>
                                <th>লোনের পরিমাণ:</th>
                                <td>BDT {{ number_format($loan->loan_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <th>পরিশোধিত মূলধন:</th>
                                <td>BDT {{ number_format($loan->paid_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <th>অবশিষ্ট মূলধন:</th>
                                <td class="fw-bold text-danger">BDT
                                    {{ number_format($loan->loan_amount - $loan->paid_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <th>সুদের হার:</th>
                                <td>{{ $loan->interest_rate ? number_format($loan->interest_rate, 2) . '%' : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>পরিশোধিত সুদ:</th>
                                <td>BDT {{ number_format($loan->interest_paid, 2) }}</td>
                            </tr>
                            <tr>
                                <th>শুরুর তারিখ:</th>
                                <td>{{ $loan->loan_date->format('Y-m-d') }}</td>
                            </tr>
                            <tr>
                                <th>পরিশোধের শেষ তারিখ:</th>
                                <td>{{ $loan->due_date ? $loan->due_date->format('Y-m-d') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>বর্তমান অবস্থা:</th>
                                <td><span
                                        class="badge bg-{{ $loan->status == 'completed' ? 'success' : ($loan->status == 'cancelled' ? 'dark' : 'warning') }}">{{ ucfirst($loan->status) }}</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        পরিশোধের ইতিহাস (Repayment History)
                    </div>
                    <div class="card-body">
                        @if ($loan->repayments->isEmpty())
                            <p class="text-center text-muted">এই লোনের কোনো পরিশোধ রেকর্ড করা হয়নি।</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead>
                                        <tr>
                                            <th>তারিখ</th>
                                            <th>মূলধন</th>
                                            <th>সুদ</th>
                                            <th>মোট পরিশোধ</th>
                                            <th>অ্যাকশন</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($loan->repayments as $repayment)
                                            <tr>
                                                <td>{{ $repayment->payment_date->format('Y-m-d') }}</td>
                                                <td>{{ number_format($repayment->principal_paid, 2) }}</td>
                                                <td>{{ number_format($repayment->interest_paid, 2) }}</td>
                                                <td>{{ number_format($repayment->total_payment, 2) }}</td>
                                                <td>
                                                    {{-- পরিশোধ রিভার্স/মুছে ফেলার বাটন (repayments.destroy) --}}
                                                    <form
                                                        action="{{ route('backend.repayments.destroy', $repayment->id) }}"
                                                        method="POST" class="d-inline"
                                                        onsubmit="return confirm('আপনি কি নিশ্চিত? এই পরিশোধটি মুছে ফেলা হলে লেজারে এর এন্ট্রিগুলি উল্টে যাবে।');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-warning btn-sm"
                                                            title="পরিশোধ রিভার্স করুন">
                                                            <i class="ti ti-refresh"></i> রিভার্স
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
