@extends('layouts.admin')

@section('title', 'Restaurant Tables - ERP System')
@section('page-title', 'Restaurant Tables Management')
@section('breadcrumb', 'Home > Admin > Restaurant Tables')

@section('styles')
<style>
    .table-container { background: white; border-radius: 15px; padding: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-top: 20px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    thead { background: #667eea; color: white; }
    th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #e2e8f0; }
    tbody tr:hover { background: #f7f9fc; }
    .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .status-available { background: #c6f6d5; color: #22543d; }
    .status-occupied { background: #fed7d7; color: #742a2a; }
    .status-reserved { background: #fef3c7; color: #92400e; }
    .status-maintenance { background: #e2e8f0; color: #4a5568; }
    .header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
    .search-filters { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); margin-bottom: 20px; }
    .filter-row { display: grid; grid-template-columns: 1fr 1fr auto; gap: 15px; align-items: end; }
    .filter-group { display: flex; flex-direction: column; }
    .filter-group label { font-weight: 600; color: #2d3748; margin-bottom: 5px; }
    .filter-group select { width: 100%; padding: 10px; border-radius: 8px; border: 2px solid #e2e8f0; }
    .btn { padding: 8px 15px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 14px; text-decoration: none; border: none; }
    .btn-primary { background: linear-gradient(135deg,#667eea,#764ba2); color: #fff; }
    .btn-secondary { background: #f1f1f1; color: #2c3e50; border: 1px solid #ccc; }
    .btn-danger { background: #e74c3c; color: #fff; }
    .btn-sm { padding: 5px 10px; font-size: 12px; }
</style>
@endsection

@section('content')
<div class="header-actions">
    <a href="{{ route('admin.restaurant-tables.create') }}" class="btn btn-primary">
        <i style="margin-right: 8px;">＋</i> Add Table
    </a>
</div>

@if(session('success'))
    <div style="background: #c6f6d5; color: #22543d; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
        {{ session('success') }}
    </div>
@endif

<div class="search-filters">
    <form method="GET" action="{{ route('admin.restaurant-tables.index') }}">
        <div class="filter-row">
            <div class="filter-group">
                <label for="branch_id">Filter by Branch</label>
                <select id="branch_id" name="branch_id">
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>
                            {{ $branch->brand->name ?? '' }} - {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="filter-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All Status</option>
                    <option value="available" {{ request('status') == 'available' ? 'selected' : '' }}>Available</option>
                    <option value="occupied" {{ request('status') == 'occupied' ? 'selected' : '' }}>Occupied</option>
                    <option value="reserved" {{ request('status') == 'reserved' ? 'selected' : '' }}>Reserved</option>
                    <option value="maintenance" {{ request('status') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Filter</button>
        </div>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Table #</th>
                <th>Name</th>
                <th>Branch</th>
                <th>Capacity</th>
                <th>Location</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tables as $table)
                <tr>
                    <td><strong>{{ $table->table_number }}</strong></td>
                    <td>{{ $table->name ?? '-' }}</td>
                    <td>{{ $table->branch->name ?? 'N/A' }}</td>
                    <td>👥 {{ $table->capacity }}</td>
                    <td>{{ $table->location ?? '-' }}</td>
                    <td>
                        <span class="status-badge status-{{ $table->status }}">
                            {{ ucfirst($table->status) }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('admin.restaurant-tables.edit', $table->id) }}" class="btn btn-sm btn-primary">Edit</a>
                        <form action="{{ route('admin.restaurant-tables.destroy', $table->id) }}" method="POST" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this table?')">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; color:#718096;">No tables found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $tables->links() }}
@endsection

