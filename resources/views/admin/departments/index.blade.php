@extends('layouts.admin')

@section('title', 'Departments Management - ERP System')
@section('page-title', 'Departments Management')
@section('breadcrumb', 'Home > Admin > Departments')

@section('styles')
<style>
    .table-container {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-top: 20px;
    }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    thead { background: #667eea; color: white; }
    th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    tbody tr:hover { background: #f7f9fc; }
    .status-badge {
        padding: 5px 12px; border-radius: 20px; font-size: 12px;
        font-weight: 600; text-transform: uppercase;
    }
    .status-active { background: #c6f6d5; color: #22543d; }
    .status-inactive { background: #fed7d7; color: #742a2a; }
    .header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
    .color-preview {
        width: 30px; height: 30px; border-radius: 8px; display: inline-block;
        border: 2px solid rgba(0,0,0,0.1);
    }
    .price-mode-badge {
        background: #667eea; color: white; padding: 4px 10px;
        border-radius: 12px; font-size: 12px; font-weight: 600;
    }
    .btn {
        padding: 8px 15px; border-radius: 8px; font-weight: 600;
        cursor: pointer; font-size: 14px; text-decoration: none; border: none;
    }
    .btn-primary { background: linear-gradient(135deg,#667eea,#764ba2); color: #fff; }
    .btn-secondary { background: #f1f1f1; color: #2c3e50; border: 1px solid #ccc; }
    .btn-danger { background: #e74c3c; color: #fff; }
    .btn-sm { padding: 5px 10px; font-size: 12px; }
    .info-box {
        background: #e0f2fe; border-left: 4px solid #0ea5e9;
        padding: 15px 20px; border-radius: 0 10px 10px 0; margin-bottom: 20px;
    }
    .info-box p { margin: 0; color: #0c4a6e; }
</style>
@endsection

@section('content')
<div class="info-box">
    <p><strong>💡 Tip:</strong> Departments are synced to POS devices. Each department can have a different price mode (1-4) that determines which price tier is used for products.</p>
</div>

<div class="header-actions">
    <a href="{{ route('admin.departments.create') }}" class="btn btn-primary">
        <i style="margin-right: 8px;">＋</i> Create Department
    </a>
</div>

@if(session('success'))
    <div style="background: #c6f6d5; color: #22543d; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
        {{ session('success') }}
    </div>
@endif

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Color</th>
                <th>Name</th>
                <th>Price Mode</th>
                <th>Order Type</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($departments as $department)
                <tr>
                    <td><span class="color-preview" style="background-color: {{ $department->color }};"></span></td>
                    <td>
                        <strong>{{ $department->name }}</strong>
                        @if($department->description)
                            <br><small style="color:#718096;">{{ Str::limit($department->description, 50) }}</small>
                        @endif
                    </td>
                    <td><span class="price-mode-badge">Mode {{ $department->price_mode }}</span></td>
                    <td>
                        @if($department->pos_order_type_enabled)
                            <span style="color:#22c55e;">✓ Enabled</span>
                        @else
                            <span style="color:#ef4444;">✗ Disabled</span>
                        @endif
                    </td>
                    <td>
                        <span class="status-badge {{ $department->is_active ? 'status-active' : 'status-inactive' }}">
                            {{ $department->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('admin.departments.edit', $department->id) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('admin.departments.destroy', $department->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#718096;">No departments found. Create one to get started.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $departments->links() }}
@endsection

