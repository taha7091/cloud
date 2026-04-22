@extends('layouts.admin')

@section('title', 'Create Branch - ERP System')

@section('page-title', 'Create New Branch')

@section('breadcrumb', 'Home > Admin > Branches > Create')

@section('styles')
<style>
    .form-container {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        max-width: 800px;
        margin: 0 auto;
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #333;
    }

    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid #ced4da;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: #007bff;
        box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
    }

    .form-text {
        color: #6c757d;
        font-size: 12px;
        margin-top: 5px;
    }

    .btn {
        padding: 12px 24px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s ease;
        cursor: pointer;
        border: none;
        display: inline-block;
    }

    .btn-primary {
        background-color: #007bff;
        color: white;
    }

    .btn-primary:hover {
        background-color: #0056b3;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #545b62;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        justify-content: flex-end;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e9ecef;
    }

    .required {
        color: #dc3545;
    }
</style>
@endsection

@section('content')
<div class="form-container">
    <form method="POST" action="{{ route('admin.branches.store') }}">
        @csrf

        <div class="form-group">
            <label for="name">Branch Name <span class="required">*</span></label>
            <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
            @error('name')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="company_id">Company <span class="required">*</span></label>
            <select name="company_id" id="company_id" class="form-control" required onchange="updateBrands()">
                <option value="">Select Company</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }} {{ $selectedCompany == $company->id ? 'selected' : '' }}>
                        {{ $company->name }}
                    </option>
                @endforeach
            </select>
            @error('company_id')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="brand_id">Brand</label>
            <select name="brand_id" id="brand_id" class="form-control">
                <option value="">Select Brand</option>
                @foreach($companies->where('id', old('company_id', $selectedCompany))->first()?->brands ?? collect() as $brand)
                    <option value="{{ $brand->id }}" {{ old('brand_id') == $brand->id ? 'selected' : '' }}>
                        {{ $brand->name }}
                    </option>
                @endforeach
            </select>
            <div class="form-text">Select a company first to load available brands. If no brands are available, you can leave this empty.</div>
            @error('brand_id')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <textarea name="address" id="address" class="form-control" rows="3">{{ old('address') }}</textarea>
            @error('address')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="phone">Phone</label>
            <input type="text" name="phone" id="phone" class="form-control" value="{{ old('phone') }}">
            @error('phone')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}">
            @error('email')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="pos_limit">POS Device Limit <span class="required">*</span></label>
            <input type="number" name="pos_limit" id="pos_limit" class="form-control" value="{{ old('pos_limit', 1) }}" min="1" required>
            <div class="form-text">This limit applies to this branch only.</div>
            @error('pos_limit')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="receipt_line_1">Receipt Header Line 1</label>
            <input type="text" name="receipt_line_1" id="receipt_line_1" class="form-control" value="{{ old('receipt_line_1') }}">
            @error('receipt_line_1')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="receipt_line_2">Receipt Header Line 2</label>
            <input type="text" name="receipt_line_2" id="receipt_line_2" class="form-control" value="{{ old('receipt_line_2') }}">
            @error('receipt_line_2')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="receipt_line_3">Receipt Header Line 3</label>
            <input type="text" name="receipt_line_3" id="receipt_line_3" class="form-control" value="{{ old('receipt_line_3') }}">
            @error('receipt_line_3')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="receipt_line_4">Receipt Header Line 4</label>
            <input type="text" name="receipt_line_4" id="receipt_line_4" class="form-control" value="{{ old('receipt_line_4') }}">
            @error('receipt_line_4')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="manager_name">Manager Name</label>
            <input type="text" name="manager_name" id="manager_name" class="form-control" value="{{ old('manager_name') }}">
            @error('manager_name')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="opening_hours">Opening Hours</label>
            <input type="text" name="opening_hours" id="opening_hours" class="form-control" value="{{ old('opening_hours') }}" placeholder="e.g., Mon-Fri: 9AM-9PM, Sat-Sun: 10AM-8PM">
            @error('opening_hours')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="notes">Notes</label>
            <textarea name="notes" id="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
            @error('notes')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-actions">
            <a href="{{ route('admin.branches.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">Create Branch</button>
        </div>
    </form>
</div>

<script>
function updateBrands() {
    const companyId = document.getElementById('company_id').value;
    const brandSelect = document.getElementById('brand_id');

    // Clear current options
    brandSelect.innerHTML = '<option value="">Select Brand</option>';

    if (companyId) {
        // Fetch brands for the selected company via AJAX
        fetch(`/admin/company-brands/${companyId}`)
            .then(response => response.json())
            .then(data => {
                data.forEach(brand => {
                    const option = document.createElement('option');
                    option.value = brand.id;
                    option.textContent = brand.name;
                    brandSelect.appendChild(option);
                });
            })
            .catch(error => console.error('Error fetching brands:', error));
    }
}

// Initialize brands on page load if company is pre-selected
document.addEventListener('DOMContentLoaded', function() {
    const companySelect = document.getElementById('company_id');
    if (companySelect.value) {
        updateBrands();
    }
});
</script>
@endsection
