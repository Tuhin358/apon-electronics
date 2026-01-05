{{-- এই ফাইলটি আপনার index.blade.php হবে --}}

@extends('layouts.main')
@section('title', 'Loan List')

@section('content')
    <div class="content-header mt-4">
        {{-- Header content like breadcrumbs/title --}}
        <h2>সকল লোন তালিকা</h2>
    </div>

    <div class="content-body">
        <div class="card">
            <div class="card-header">
                <a href="{{ route('backend.loans.create') }}" class="btn btn-primary">
                    নতুন লোন যোগ করুন
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>ব্যক্তি/প্রতিষ্ঠান</th>
                                <th>ধরণ</th> {{-- Given/Taken --}}
                                <th>পরিমাণ</th>
                                <th>পরিশোধিত</th>
                                <th>বাকি</th>
                                <th>শুরুর তারিখ</th>
                                <th>অবস্থা</th>
                                <th>অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($loans as $loan)
                                <tr>
                                    <td>{{ $loan->id }}</td>
                                    <td>{{ $loan->person->name ?? 'N/A' }}</td>
                                    <td>{{ $loan->loan_type == 'given' ? 'প্রদত্ত' : 'গৃহীত' }}</td>
                                    <td>{{ number_format($loan->loan_amount, 2) }}</td>
                                    <td>{{ number_format($loan->paid_amount, 2) }}</td>
                                    <td>{{ number_format($loan->loan_amount - $loan->paid_amount, 2) }}</td>
                                    <td>{{ $loan->loan_date->format('Y-m-d') }}</td>
                                    <td>
                                        <span
                                            class="badge
                                    @if ($loan->status == 'ongoing') bg-warning
                                    @elseif($loan->status == 'completed') bg-success
                                    @else bg-danger @endif">
                                            {{ ucfirst($loan->status) }}
                                        </span>
                                    </td>
                                    <td style="width:18%">

                                        {{-- ১. পরিশোধ/প্রাপ্তি বাটন (Repay Button) --}}
                                        @if ($loan->status == 'ongoing')
                                            <button type="button" class="btn btn-success btn-sm repayment-btn me-1"
                                                data-bs-toggle="modal" data-bs-target="#repaymentModal"
                                                data-loan-id="{{ $loan->id }}"
                                                data-loan-amount="{{ $loan->loan_amount }}"
                                                data-paid-amount="{{ $loan->paid_amount }}"
                                                data-loan-type="{{ $loan->loan_type }}"
                                                title="{{ $loan->loan_type == 'given' ? 'পরিশোধ গ্রহণ করুন' : 'পরিশোধ করুন' }}">
                                                <i class="ti ti-wallet"></i>
                                                {{ $loan->loan_type == 'given' ? 'প্রাপ্তি' : 'পরিশোধ' }}
                                            </button>
                                        @endif

                                        {{-- ২. বিস্তারিত দেখুন বাটন (View Details) --}}
                                        <a href="{{ route('backend.loans.show', $loan->id) }}"
                                            class="btn btn-info btn-sm me-1" title="বিস্তারিত দেখুন">
                                            <i class="ti ti-eye"></i>
                                        </a>

                                        {{-- ৩. বাতিল/মুছে ফেলুন বাটন (Cancel/Delete Button) --}}
                                        {{-- শুধুমাত্র তখনই বাতিল করা যাবে যখন কোনো পরিশোধ হয়নি এবং লোনটি চলমান --}}
                                        @if ($loan->status == 'ongoing' && $loan->paid_amount == 0)
                                            <form action="{{ route('backend.loans.destroy', $loan->id) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('আপনি কি নিশ্চিত? লোনটি বাতিল হলে লেজারে এর এন্ট্রিগুলি উল্টে যাবে।');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm" title="লোন বাতিল">
                                                    <i class="ti ti-trash"></i> বাতিল
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ২. পরিশোধের জন্য মডাল (Repayment Modal) --}}
    @include('backend.loan.repayment_modal')

    {{-- ৩. জাভাস্ক্রিপ্ট (JavaScript) --}}
    @push('js')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                var repaymentModal = document.getElementById('repaymentModal');
                repaymentModal.addEventListener('show.bs.modal', function(event) {
                    var button = event.relatedTarget;
                    var loanId = button.getAttribute('data-loan-id');
                    var loanAmount = parseFloat(button.getAttribute('data-loan-amount'));
                    var paidAmount = parseFloat(button.getAttribute('data-paid-amount'));
                    var loanType = button.getAttribute('data-loan-type');

                    var remainingAmount = loanAmount - paidAmount;

                    var modalTitle = repaymentModal.querySelector('.modal-title');
                    var modalForm = repaymentModal.querySelector('#repaymentForm');
                    var principalPaidInput = repaymentModal.querySelector('#principal_paid');
                    var totalPaymentElement = repaymentModal.querySelector('#total_payment_display');

                    // Update Modal Content
                    modalTitle.textContent = (loanType === 'given' ? 'লোন পরিশোধ গ্রহণ' : 'লোন পরিশোধ') +
                        ' (বাকি: ' + remainingAmount.toFixed(2) + ')';

                    // Update Form Action
                    modalForm.action = '{{ url('admin/loans') }}/' + loanId + '/repay';

                    // Set Max Principal Paid
                    principalPaidInput.max = remainingAmount;

                    // Initial Total Update
                    updateTotalPayment();

                    // Event listener for calculation
                    repaymentModal.querySelector('#principal_paid').addEventListener('input',
                        updateTotalPayment);
                    repaymentModal.querySelector('#interest_paid').addEventListener('input',
                    updateTotalPayment);

                    function updateTotalPayment() {
                        var principal = parseFloat(repaymentModal.querySelector('#principal_paid').value) || 0;
                        var interest = parseFloat(repaymentModal.querySelector('#interest_paid').value) || 0;
                        var total = principal + interest;
                        totalPaymentElement.textContent = total.toFixed(2);
                    }
                });
            });
        </script>
    @endpush
@endsection

{{-- Note: You need to ensure the route is defined as: Route::resource('loans', LoanController::class); --}}
