@extends('layouts.admin')

@section('title', 'Discounts')

@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Discounts</h1>

    <a href="{{ route('admin.discounts.create') }}" class="btn btn-primary mb-3">Add New Discount</a>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($discounts->isEmpty())
        <p>No discounts found.</p>
    @else
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Fixed</th>
                    <th>Value</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($discounts as $discount)
                <tr>
                    <td>{{ $discount->name }}</td>
                    <td>{{ ucfirst($discount->discount_type) }}</td>
                    <td>{{ $discount->is_fixed ? 'Yes' : 'No' }}</td>
                    <td>{{ $discount->value ?? '-' }}</td>
                    <td>
                        <a href="{{ route('admin.discounts.edit', $discount) }}" class="btn btn-sm btn-warning">Edit</a>
                        <form action="{{ route('admin.discounts.destroy', $discount) }}" method="POST" style="display:inline-block;" 
                              onsubmit="return confirm('Are you sure you want to delete this discount?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
