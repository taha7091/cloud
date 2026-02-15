@extends('layouts.admin')

@section('title', 'Edit Discount')

@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Edit Discount</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.discounts.update', $discount) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="form-group mb-3">
            <label for="name">Discount Name</label>
            <input type="text" name="name" id="name" value="{{ old('name', $discount->name) }}" class="form-control" required>
        </div>

        <div class="form-group mb-3">
            <label for="discount_type">Discount Type</label>
            <select name="discount_type" id="discount_type" class="form-control" required>
                <option value="amount" {{ old('discount_type', $discount->discount_type) == 'amount' ? 'selected' : '' }}>Amount</option>
                <option value="percentage" {{ old('discount_type', $discount->discount_type) == 'percentage' ? 'selected' : '' }}>Percentage</option>
                <option value="item" {{ old('discount_type', $discount->discount_type) == 'item' ? 'selected' : '' }}>Item</option>
            </select>
        </div>

        <div class="form-group mb-3">
            <label for="is_fixed">Is Fixed</label>
            <select name="is_fixed" id="is_fixed" class="form-control" required>
                <option value="1" {{ old('is_fixed', $discount->is_fixed) == '1' ? 'selected' : '' }}>Yes</option>
                <option value="0" {{ old('is_fixed', $discount->is_fixed) == '0' ? 'selected' : '' }}>No</option>
            </select>
        </div>

        <div class="form-group mb-3">
            <label for="value">Value (Optional for Open)</label>
            <input type="number" step="0.01" name="value" id="value" value="{{ old('value', $discount->value) }}" class="form-control">
        </div>

        <button type="submit" class="btn btn-primary">Update Discount</button>
        <a href="{{ route('admin.discounts.index') }}" class="btn btn-secondary">Cancel</a>
    </form>
</div>
@endsection
