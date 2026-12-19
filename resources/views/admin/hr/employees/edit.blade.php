@extends('layouts.admin')
@section('title', 'Edit Employee')

@section('content-header-right')
<a href="{{ route('admin.hr.employees.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center text-nowrap" style="gap: 6px;">
    <i data-feather="arrow-left" style="width: 15px; height: 15px; flex-shrink: 0;"></i>
    <span>Back to Employees</span>
</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.hr.employees.update', $employee->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Branch <span class="text-danger">*</span></label>
                    <select name="branch_id" class="form-control select2" required>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ (string) old('branch_id', $employee->branch_id) === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Employee Code <span class="text-danger">*</span></label>
                    <input type="text" name="employee_code" class="form-control" value="{{ old('employee_code', $employee->employee_code) }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-control" required>
                        <option value="active" {{ old('status', $employee->status) === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $employee->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                <div class="col-md-4 form-group">
                    <label>Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $employee->name) }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $employee->phone) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}">
                </div>

                <div class="col-md-4 form-group">
                    <label>Designation</label>
                    <input type="text" name="designation" class="form-control" value="{{ old('designation', $employee->designation) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Department</label>
                    <input type="text" name="department" class="form-control" value="{{ old('department', $employee->department) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Joining Date</label>
                    <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', $employee->joining_date?->format('Y-m-d')) }}">
                </div>

                <div class="col-md-4 form-group">
                    <label>Assigned Monthly Salary (৳) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="monthly_salary" class="form-control" value="{{ old('monthly_salary', $employee->monthly_salary) }}" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $employee->bank_name) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Bank Account No.</label>
                    <input type="text" name="bank_account_no" class="form-control" value="{{ old('bank_account_no', $employee->bank_account_no) }}">
                </div>

                <div class="col-md-4 form-group">
                    <label>NID Number</label>
                    <input type="text" name="nid_number" class="form-control" value="{{ old('nid_number', $employee->nid_number) }}">
                </div>
                <div class="col-md-4 form-group">
                    <label>Photo</label>
                    <input type="file" name="photo" class="form-control-file" accept="image/*">
                    @if($employee->photo)
                        <div class="mt-50">
                            <img src="{{ asset('storage/' . ltrim($employee->photo, '/')) }}" style="width:56px;height:56px;border-radius:8px;object-fit:cover;border:1px solid #e2e8f0;" alt="">
                        </div>
                    @endif
                </div>
                <div class="col-md-12 form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="2">{{ old('address', $employee->address) }}</textarea>
                </div>

                <div class="col-md-12 d-flex justify-content-end" style="gap: 8px;">
                    <a href="{{ route('admin.hr.employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Employee</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
