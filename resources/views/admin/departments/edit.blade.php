@extends('layouts.admin')

@section('title', 'Edit Department - ERP System')
@section('page-title', 'Edit Department')
@section('breadcrumb', 'Home > Admin > Departments > Edit')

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
    <form method="POST" action="{{ route('admin.departments.update', $department->id) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="name">Department Name *</label>
            <input type="text" id="name" name="name" value="{{ old('name', $department->name) }}" required>
            @error('name')<span style="color:red;font-size:12px;">{{ $message }}</span>@enderror
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3">{{ old('description', $department->description) }}</textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price_mode">Price Mode *</label>
                <select id="price_mode" name="price_mode" required>
                    <option value="1" {{ old('price_mode', $department->price_mode) == 1 ? 'selected' : '' }}>Mode 1 (Default)</option>
                    <option value="2" {{ old('price_mode', $department->price_mode) == 2 ? 'selected' : '' }}>Mode 2</option>
                    <option value="3" {{ old('price_mode', $department->price_mode) == 3 ? 'selected' : '' }}>Mode 3</option>
                    <option value="4" {{ old('price_mode', $department->price_mode) == 4 ? 'selected' : '' }}>Mode 4</option>
                </select>
                <p class="help-text">Products will show the corresponding price tier in POS.</p>
            </div>

            <div class="form-group">
                <label for="sort_order">Sort Order</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $department->sort_order) }}" min="0">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="icon">Icon Name</label>
                <select id="icon" name="icon">
                    <option value="default" {{ $department->icon == 'default' ? 'selected' : '' }}>🏪 Default</option>
                    <option value="restaurant" {{ $department->icon == 'restaurant' ? 'selected' : '' }}>🍽️ Restaurant</option>
                    <option value="cafe" {{ $department->icon == 'cafe' ? 'selected' : '' }}>☕ Café</option>
                    <option value="bar" {{ $department->icon == 'bar' ? 'selected' : '' }}>🍺 Bar</option>
                    <option value="retail" {{ $department->icon == 'retail' ? 'selected' : '' }}>🛒 Retail</option>
                    <option value="takeaway" {{ $department->icon == 'takeaway' ? 'selected' : '' }}>📦 Takeaway</option>
                    <option value="delivery" {{ $department->icon == 'delivery' ? 'selected' : '' }}>🚗 Delivery</option>
                </select>
            </div>

            <div class="form-group">
                <label for="color">Color</label>
                <div class="color-input-wrapper">
                    <input type="color" id="color" name="color" value="{{ old('color', $department->color) }}">
                    <span id="color-hex">{{ old('color', $department->color) }}</span>
                </div>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="pos_order_type_enabled" name="pos_order_type_enabled" value="1" 
                        {{ old('pos_order_type_enabled', $department->pos_order_type_enabled) ? 'checked' : '' }}>
                    <label for="pos_order_type_enabled" style="margin:0;">Enable Order Type Selection</label>
                </div>
                <p class="help-text">Show Dine-in/Takeaway/Delivery in POS.</p>
            </div>

            <div class="form-group">
                <div class="checkbox-group">
                    <input type="checkbox" id="is_active" name="is_active" value="1" 
                        {{ old('is_active', $department->is_active) ? 'checked' : '' }}>
                    <label for="is_active" style="margin:0;">Active</label>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Department</button>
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

