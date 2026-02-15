@extends('layouts.admin')

@section('title', 'Edit Table - ERP System')
@section('page-title', 'Edit Restaurant Table')
@section('breadcrumb', 'Home > Admin > Restaurant Tables > Edit')

@section('styles')
<style>
    .form-container { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); max-width: 600px; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #2d3748; }
    .form-group input, .form-group select { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 14px; }
    .form-group input:focus, .form-group select:focus { border-color: #667eea; outline: none; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .checkbox-group { display: flex; align-items: center; gap: 10px; }
    .checkbox-group input[type="checkbox"] { width: 20px; height: 20px; }
    .btn { padding: 12px 24px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 14px; text-decoration: none; border: none; }
    .btn-primary { background: linear-gradient(135deg,#667eea,#764ba2); color: #fff; }
    .btn-secondary { background: #f1f1f1; color: #2c3e50; }
    .form-actions { display: flex; gap: 15px; margin-top: 30px; }
</style>
@endsection

@section('content')
<div class="form-container">
    <form method="POST" action="{{ route('admin.restaurant-tables.update', $restaurantTable->id) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="branch_id">Branch *</label>
            <select id="branch_id" name="branch_id" required>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" {{ $restaurantTable->branch_id == $branch->id ? 'selected' : '' }}>
                        {{ $branch->brand->name ?? '' }} - {{ $branch->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="table_number">Table Number *</label>
                <input type="text" id="table_number" name="table_number" value="{{ old('table_number', $restaurantTable->table_number) }}" required>
            </div>

            <div class="form-group">
                <label for="name">Display Name</label>
                <input type="text" id="name" name="name" value="{{ old('name', $restaurantTable->name) }}">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="capacity">Capacity *</label>
                <input type="number" id="capacity" name="capacity" value="{{ old('capacity', $restaurantTable->capacity) }}" required min="1">
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" value="{{ old('location', $restaurantTable->location) }}">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    <option value="available" {{ $restaurantTable->status == 'available' ? 'selected' : '' }}>Available</option>
                    <option value="occupied" {{ $restaurantTable->status == 'occupied' ? 'selected' : '' }}>Occupied</option>
                    <option value="reserved" {{ $restaurantTable->status == 'reserved' ? 'selected' : '' }}>Reserved</option>
                    <option value="maintenance" {{ $restaurantTable->status == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                </select>
            </div>

            <div class="form-group">
                <label for="sort_order">Sort Order</label>
                <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $restaurantTable->sort_order) }}" min="0">
            </div>
        </div>

        <div class="form-group">
            <div class="checkbox-group">
                <input type="checkbox" id="is_active" name="is_active" value="1" {{ $restaurantTable->is_active ? 'checked' : '' }}>
                <label for="is_active" style="margin:0;">Active</label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Table</button>
            <a href="{{ route('admin.restaurant-tables.index') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

