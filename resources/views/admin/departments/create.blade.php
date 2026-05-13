@extends('layouts.admin')

@section('title', 'Create Department - ERP System')
@section('page-title', 'Create Department')
@section('breadcrumb', 'Home > Admin > Departments > Create')

@section('styles')
<style>
    .form-container {
        background: white; border-radius: 15px; padding: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08); max-width: 700px;
    }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #2d3748; }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%; padding: 12px; border: 2px solid #e2e8f0;
        border-radius: 8px; font-size: 14px;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        border-color: #667eea; outline: none;
    }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .checkbox-group { display: flex; align-items: center; gap: 10px; }
    .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; }
    .btn {
        padding: 12px 24px; border-radius: 8px; font-weight: 600;
        cursor: pointer; font-size: 14px; text-decoration: none; border: none;
    }
    .btn-primary { background: linear-gradient(135deg,#667eea,#764ba2); color: #fff; }
    .btn-secondary { background: #f1f1f1; color: #2c3e50; }
    .form-actions { display: flex; gap: 15px; margin-top: 30px; }
    .color-input-wrapper { display: flex; align-items: center; gap: 15px; }
    .color-input-wrapper input[type="color"] {
        width: 60px; height: 40px; padding: 0; border: 2px solid #e2e8f0; cursor: pointer;
    }
    .help-text { font-size: 12px; color: #718096; margin-top: 4px; }
</style>
@endsection

@section('content')
<div class="form-container">
    <form method="POST" action="{{ route('admin.departments.store') }}">
        @csrf

        <div class="form-group">
            <label for="branch_id">Branch *</label>
            @if($selectedBranch)
                <select id="branch_id" name="branch_id" required disabled>
                    <option value="{{ $selectedBranch->id }}" selected>
                        {{ $selectedBranch->name }} (Assigned Branch)
                    </option>
                </select>
                <input type="hidden" name="branch_id" value="{{ $selectedBranch->id }}">
                <p class="help-text">Department will be created for your assigned branch: <strong>{{ $selectedBranch->name }}</strong></p>
            @else
                <select id="branch_id" name="branch_id" required>
                    <option value="">Select Branch</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }}@if($branch->brand) - {{ $branch->brand->name }}@endif
                        </option>
                    @endforeach
                </select>
                <p class="help-text">Choose the branch this department should be created for.</p>
            @endif
            @error('branch_id')<span style="color:red;font-size:12px;">{{ $message }}</span>@enderror
        </div>

        <div class="form-group">
            <label for="name">Department Name *</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g., Restaurant, Cafe, Takeaway">
            @error('name')<span style="color:red;font-size:12px;">{{ $message }}</span>@enderror
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3" placeholder="Optional description...">{{ old('description') }}</textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price_mode">Price Mode *</label>
                <select id="price_mode" name="price_mode" required>
                    <option value="1" {{ old('price_mode', 1) == 1 ? 'selected' : '' }}>Mode 1 (Default Price)</option>
                    <option value="2" {{ old('price_mode') == 2 ? 'selected' : '' }}>Mode 2 (Price 2)</option>
                    <option value="3" {{ old('price_mode') == 3 ? 'selected' : '' }}>Mode 3 (Price 3)</option>
                    <option value="4" {{ old('price_mode') == 4 ? 'selected' : '' }}>Mode 4 (Price 4)</option>
                </select>
                <p class="help-text">Products will show the corresponding price tier in POS when this department is selected.</p>
            </div>

            <div class="form-group">
                <label for="sort_order">Sort Order</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', 0) }}" min="0">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="icon">Icon Name</label>
                <select id="icon" name="icon">
                    <option value="default">Default</option>
                    <option value="restaurant">Restaurant</option>
                    <option value="cafe">Cafe</option>
                    <option value="bar">Bar</option>
                    <option value="retail">Retail</option>
                    <option value="takeaway">Takeaway</option>
                    <option value="delivery">Delivery</option>
                </select>
            </div>

            <div class="form-group">
                <label for="color">Color</label>
                <div class="color-input-wrapper">
                    <input type="color" id="color" name="color" value="{{ old('color', '#3b82f6') }}">
                    <span id="color-hex">{{ old('color', '#3b82f6') }}</span>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="order_type_slug">POS Order Type</label>
                <select id="order_type_slug" name="order_type_slug" class="form-control">
                    <option value="quick-service" {{ old('order_type_slug', 'quick-service') == 'quick-service' ? 'selected' : '' }}>Quick Service (POS immediately opens)</option>
                    <option value="table-management" {{ old('order_type_slug') == 'table-management' ? 'selected' : '' }}>Table Management (Asks for Table/Guests)</option>
                    <option value="delivery" {{ old('order_type_slug') == 'delivery' ? 'selected' : '' }}>Delivery (Asks for Customer Info)</option>
                </select>
                <p class="help-text">Defines the primary order flow for this department in the POS app.</p>
                @error('order_type_slug')<span style="color:red;font-size:12px;">{{ $message }}</span>@enderror
            </div>
            <div></div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="pos_order_type_enabled" name="pos_order_type_enabled" value="1" {{ old('pos_order_type_enabled', true) ? 'checked' : '' }}>
                    <label for="pos_order_type_enabled" style="margin:0;">Enable Order Type Selection</label>
                </div>
                <p class="help-text">Show Dine-in/Takeaway/Delivery selection in POS.</p>
            </div>

            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                    <label for="is_active" style="margin:0;">Active</label>
                </div>
                <p class="help-text">Only active departments appear in POS.</p>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create Department</button>
            <a href="{{ route('admin.departments.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
document.getElementById('color').addEventListener('input', function() {
    document.getElementById('color-hex').textContent = this.value;
});
</script>
@endsection
