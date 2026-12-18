@extends('layouts.branch')
@section('title', 'Edit Expense')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 10px;">
    <div>
        <h2 class="mb-0 font-weight-bold" style="color: #111c38;">Edit Expense</h2>
        <small class="text-muted">Update expense entry details or replace receipt attachment</small>
    </div>
    <a href="{{ route('branch.expenses.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="arrow-left" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Back to Expenses</span>
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form action="{{ route('branch.expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row">
                @if($isMainBranch)
                <div class="col-md-6 form-group">
                    <label for="branch_id">Branch <span class="text-danger">*</span></label>
                    <select class="form-control select2" id="branch_id" name="branch_id" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) old('branch_id', $expense->branch_id) === (string) $b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="col-md-6 form-group">
                    <label for="expense_type_id">Expense Type <span class="text-danger">*</span></label>
                    <select class="form-control select2" id="expense_type_id" name="expense_type_id" required>
                        <option value="">Select Expense Type</option>
                        @foreach($expenseTypes as $type)
                            <option value="{{ $type->id }}" {{ (string) old('expense_type_id', $expense->expense_type_id) === (string) $type->id ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6 form-group">
                    <label for="date">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date" name="date" value="{{ old('date', $expense->date?->format('Y-m-d')) }}" required>
                </div>

                <div class="col-md-6 form-group">
                    <label for="amount">Amount (৳) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" value="{{ old('amount', $expense->amount) }}" required>
                </div>

                <div class="col-md-6 form-group">
                    <label for="payment_type">Payment Method <span class="text-danger">*</span></label>
                    <select class="form-control" id="payment_type" name="payment_type" required>
                        <option value="cash" {{ old('payment_type', $expense->payment_type) === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank" {{ old('payment_type', $expense->payment_type) === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="cheque" {{ old('payment_type', $expense->payment_type) === 'cheque' ? 'selected' : '' }}>Cheque</option>
                        <option value="mobile_banking" {{ old('payment_type', $expense->payment_type) === 'mobile_banking' ? 'selected' : '' }}>Mobile Banking</option>
                    </select>
                </div>

                <!-- Dynamic Payment Fields -->
                <div class="col-md-6 form-group payment-field" id="bank_name_wrapper" style="display: none;">
                    <label>Bank Name</label>
                    <input type="text" class="form-control" name="bank_name" value="{{ old('bank_name', $expense->bank_name) }}" placeholder="Bank Name">
                </div>
                <div class="col-md-6 form-group payment-field" id="bank_branch_wrapper" style="display: none;">
                    <label>Bank Branch</label>
                    <input type="text" class="form-control" name="bank_branch" value="{{ old('bank_branch', $expense->bank_branch) }}" placeholder="Branch Name">
                </div>
                <div class="col-md-6 form-group payment-field" id="account_holder_wrapper" style="display: none;">
                    <label>Account Holder</label>
                    <input type="text" class="form-control" name="account_holder" value="{{ old('account_holder', $expense->account_holder) }}" placeholder="Account Holder Name">
                </div>
                <div class="col-md-6 form-group payment-field" id="cheque_number_wrapper" style="display: none;">
                    <label>Cheque Number</label>
                    <input type="text" class="form-control" name="cheque_number" value="{{ old('cheque_number', $expense->cheque_number) }}" placeholder="Cheque Number">
                </div>
                <div class="col-md-6 form-group payment-field" id="account_type_wrapper" style="display: none;">
                    <label>Provider (Bkash / Nagad / Rocket)</label>
                    <input type="text" class="form-control" name="account_type" value="{{ old('account_type', $expense->account_type) }}" placeholder="e.g. Bkash">
                </div>
                <div class="col-md-6 form-group payment-field" id="account_number_wrapper" style="display: none;">
                    <label>Account / Mobile Number</label>
                    <input type="text" class="form-control" name="account_number" value="{{ old('account_number', $expense->account_number) }}" placeholder="Account or Mobile Number">
                </div>
                <div class="col-md-6 form-group payment-field" id="transaction_number_wrapper" style="display: none;">
                    <label>Transaction ID</label>
                    <input type="text" class="form-control" name="transaction_number" value="{{ old('transaction_number', $expense->transaction_number) }}" placeholder="Transaction ID">
                </div>

                <div class="col-md-12 form-group">
                    <label>Description</label>
                    <textarea class="form-control" name="description" rows="3" placeholder="Expense details or purpose">{{ old('description', $expense->description) }}</textarea>
                </div>

                <div class="col-md-6 form-group">
                    <label>Attachment (JPG, PNG, PDF — max 2MB)</label>
                    <input type="file" class="form-control-file" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
                    @if($expense->attachment)
                        <div class="mt-50">
                            <a href="{{ asset('storage/' . ltrim($expense->attachment, '/')) }}" target="_blank" class="badge badge-light-primary">
                                View Current Attachment
                            </a>
                        </div>
                    @endif
                </div>

                <div class="col-md-12 mt-1 d-flex justify-content-end" style="gap: 8px;">
                    <a href="{{ route('branch.expenses.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Expense</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    function togglePaymentFields() {
        var method = $('#payment_type').val();
        $('.payment-field').hide();
        if (method === 'bank') {
            $('#bank_name_wrapper, #bank_branch_wrapper, #account_holder_wrapper, #account_number_wrapper, #transaction_number_wrapper').show();
        } else if (method === 'cheque') {
            $('#bank_name_wrapper, #bank_branch_wrapper, #cheque_number_wrapper').show();
        } else if (method === 'mobile_banking') {
            $('#account_type_wrapper, #account_number_wrapper, #transaction_number_wrapper').show();
        }
    }
    $('#payment_type').on('change', togglePaymentFields);
    togglePaymentFields();
});
</script>
@endpush
