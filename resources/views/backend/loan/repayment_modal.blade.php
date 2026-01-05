<div class="modal fade" id="repaymentModal" tabindex="-1" aria-labelledby="repaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="repaymentModalLabel">লোন পরিশোধ রেকর্ড করুন</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="repaymentForm" method="POST">
                @csrf
                <div class="modal-body">
                    
                    <div class="mb-3">
                        <label for="payment_date" class="form-label">পরিশোধের তারিখ</label>
                        <input type="date" class="form-control" id="payment_date" name="payment_date" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="mb-3">
                        <label for="principal_paid" class="form-label">মূলধন পরিশোধ (Principal Paid)</label>
                        <input type="number" step="0.01" class="form-control" id="principal_paid" name="principal_paid" min="0.01" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="interest_paid" class="form-label">সুদ পরিশোধ (Interest Paid)</label>
                        <input type="number" step="0.01" class="form-control" id="interest_paid" name="interest_paid" value="0.00" min="0">
                    </div>

                    <div class="mb-3">
                        <label for="payment_account_id" class="form-label">পরিশোধের মাধ্যম (Cash/Bank Account)</label>
                        <select class="form-control" id="payment_account_id" name="payment_account_id" required>
                            <option value="">নির্বাচন করুন</option>
                            {{-- $transactionalAccounts লুপ এখানে যুক্ত হবে --}}
                            @foreach($transactionalAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->account_code }} - {{ $account->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="alert alert-info mt-3">
                        মোট পরিশোধ: <strong id="total_payment_display">0.00</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">বন্ধ করুন</button>
                    <button type="submit" class="btn btn-primary">রেকর্ড করুন</button>
                </div>
            </form>
        </div>
    </div>
</div>