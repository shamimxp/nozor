@extends('layouts.branch')
@section('title', 'Deposit Expense Fund')
@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 10px;">
    <div>
        <h2 class="mb-0 font-weight-bold" style="color: #111c38;">Deposit Money (Expense Fund)</h2>
        <small class="text-muted">Add fund into the branch expense wallet to cover operational expenses</small>
    </div>
    <a href="{{ route('branch.expenses.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
        <i data-feather="arrow-left" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
        <span>Back to Expenses</span>
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form action="{{ route('branch.expenses.deposit.store') }}" method="POST">
            @csrf
            <div class="row">
                @if($isMainBranch)
                <div class="col-md-6 form-group">
                    <label for="branch_id">Target Branch <span class="text-danger">*</span></label>
                    <select class="form-control select2" id="branch_id" name="branch_id" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) old('branch_id', auth('branch')->user()->branch_id) === (string) $b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @endif

                <div class="col-md-6 form-group">
                    <label for="date">Deposit Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date" name="date" value="{{ old('date', date('Y-m-d')) }}" required>
                </div>

                <div class="col-md-6 form-group">
                    <label for="amount">Amount (৳) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" value="{{ old('amount') }}" placeholder="0.00" required>
                </div>

                <div class="col-md-6 form-group">
                    <label for="payment_method">Payment Method</label>
                    <select class="form-control" id="payment_method" name="payment_method">
                        <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="bank" {{ old('payment_method') === 'bank' ? 'selected' : '' }}>Bank</option>
                        <option value="cheque" {{ old('payment_method') === 'cheque' ? 'selected' : '' }}>Cheque</option>
                        <option value="mobile_banking" {{ old('payment_method') === 'mobile_banking' ? 'selected' : '' }}>Mobile Banking</option>
                    </select>
                </div>

                <div class="col-md-12 form-group">
                    <label for="description">Description / Note</label>
                    <textarea class="form-control" id="description" name="description" rows="3" placeholder="Optional note or source of fund">{{ old('description') }}</textarea>
                </div>

                <div class="col-md-12 mt-1 d-flex justify-content-end" style="gap: 8px;">
                    <a href="{{ route('branch.expenses.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success">Save Deposit</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
