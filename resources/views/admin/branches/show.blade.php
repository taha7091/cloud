@extends('layouts.admin')

@section('title', 'Branch Details - ERP System')

@section('page-title', 'Branch Details: ' . $branch->name)

@section('breadcrumb', 'Home > Admin > Branches > ' . $branch->name)

@section('styles')
<style>
    .details-container {
        background: #fff;
        padding: 30px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }

    .detail-row {
        display: flex;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #f1f3f4;
    }

    .detail-row:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .detail-label {
        font-weight: 600;
        color: #333;
        min-width: 150px;
        flex-shrink: 0;
    }

    .detail-value {
        color: #666;
        flex: 1;
    }

    .actions-bar {
        display: flex;
        gap: 15px;
        margin-bottom: 30px;
        align-items: center;
        flex-wrap: wrap;
    }

    .btn {
        padding: 10px 15px;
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

    .btn-warning {
        background-color: #ffc107;
        color: #212529;
    }

    .btn-warning:hover {
        background-color: #e0a800;
    }

    .btn-danger {
        background-color: #dc3545;
        color: white;
    }

    .btn-danger:hover {
        background-color: #c82333;
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #545b62;
    }

    .table-container {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow-x: auto;
        margin-bottom: 30px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #f1f3f4;
    }

    th {
        background: #f8f9fa;
        font-weight: 600;
        font-size: 13px;
        text-transform: uppercase;
    }

    .stats-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        text-align: center;
    }

    .stat-number {
        font-size: 28px;
        font-weight: bold;
        color: #007bff;
    }

    .stat-label {
        font-size: 13px;
        color: #6c757d;
        text-transform: uppercase;
        margin-top: 5px;
    }

    .section-title {
        font-size: 18px;
        font-weight: 600;
        color: #333;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #007bff;
    }
</style>
@endsection

@section('content')
<div class="actions-bar">
    <a href="{{ route('admin.branches.index') }}" class="btn btn-secondary">← Back to Branches</a>
    <a href="{{ route('admin.branches.edit', $branch) }}" class="btn btn-warning">Edit Branch</a>
    <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this branch? This action cannot be undone.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-danger">Delete Branch</button>
    </form>
</div>

<div class="details-container">
    <h3 class="section-title">Branch Information</h3>

    <div class="detail-row">
        <div class="detail-label">Branch Name:</div>
        <div class="detail-value">{{ $branch->name }}</div>
    </div>

    <div class="detail-row">
        <div class="detail-label">Company:</div>
        <div class="detail-value">{{ $branch->company->name }}</div>
    </div>

    <div class="detail-row">
        <div class="detail-label">Brand:</div>
        <div class="detail-value">{{ $branch->brand ? $branch->brand->name : 'Not assigned' }}</div>
    </div>

    @if($branch->address)
    <div class="detail-row">
        <div class="detail-label">Address:</div>
        <div class="detail-value">{{ $branch->address }}</div>
    </div>
    @endif

    @if($branch->phone)
    <div class="detail-row">
        <div class="detail-label">Phone:</div>
        <div class="detail-value">{{ $branch->phone }}</div>
    </div>
    @endif

    @if($branch->email)
    <div class="detail-row">
        <div class="detail-label">Email:</div>
        <div class="detail-value"><a href="mailto:{{ $branch->email }}">{{ $branch->email }}</a></div>
    </div>
    @endif

    @if($branch->manager_name)
    <div class="detail-row">
        <div class="detail-label">Manager:</div>
        <div class="detail-value">{{ $branch->manager_name }}</div>
    </div>
    @endif

    @if($branch->opening_hours)
    <div class="detail-row">
        <div class="detail-label">Opening Hours:</div>
        <div class="detail-value">{{ $branch->opening_hours }}</div>
    </div>
    @endif

    @if($branch->notes)
    <div class="detail-row">
        <div class="detail-label">Notes:</div>
        <div class="detail-value">{{ $branch->notes }}</div>
    </div>
    @endif

    <div class="detail-row">
        <div class="detail-label">Created:</div>
        <div class="detail-value">{{ $branch->created_at->format('M d, Y \a\t g:i A') }}</div>
    </div>

    <div class="detail-row">
        <div class="detail-label">Last Updated:</div>
        <div class="detail-value">{{ $branch->updated_at->format('M d, Y \a\t g:i A') }}</div>
    </div>
</div>

<!-- Statistics -->
<div class="stats-cards">
    <div class="stat-card">
        <div class="stat-number">{{ $stats['total_users'] }}</div>
        <div class="stat-label">Total Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">{{ $stats['total_pos_devices'] }}</div>
        <div class="stat-label">POS Devices</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">{{ $stats['active_pos_devices'] }}</div>
        <div class="stat-label">Active POS Devices</div>
    </div>
    <div class="stat-card">
        <div class="stat-number">{{ $stats['total_sales'] }}</div>
        <div class="stat-label">Total Sales</div>
    </div>
</div>

<!-- POS Devices -->
@if($branch->posDevices->count() > 0)
<div class="table-container">
    <h3 class="section-title">POS Devices ({{ $branch->posDevices->count() }})</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Device Name</th>
                <th>Status</th>
                <th>Last Sync</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach($branch->posDevices as $device)
                <tr>
                    <td>{{ $device->id }}</td>
                    <td>{{ $device->name }}</td>
                    <td>
                        <span class="badge {{ $device->is_active ? 'badge-success' : 'badge-secondary' }}">
                            {{ $device->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>{{ $device->last_sync_at ? $device->last_sync_at->format('M d, Y g:i A') : 'Never' }}</td>
                    <td>{{ $device->created_at->format('M d, Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Users -->
@if($branch->users->count() > 0)
<div class="table-container">
    <h3 class="section-title">Users ({{ $branch->users->count() }})</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            @foreach($branch->users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ ucfirst(str_replace('_', ' ', $user->role)) }}</td>
                    <td>
                        <span class="badge badge-success">Active</span>
                    </td>
                    <td>{{ $user->created_at->format('M d, Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Recent Sales -->
@if($branch->sales->count() > 0)
<div class="table-container">
    <h3 class="section-title">Recent Sales ({{ $branch->sales->count() }} total)</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Date</th>
                <th>Total Amount</th>
                <th>Items</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($branch->sales as $sale)
                <tr>
                    <td>{{ $sale->id }}</td>
                    <td>{{ $sale->created_at->format('M d, Y g:i A') }}</td>
                    <td>${{ number_format($sale->total_amount, 2) }}</td>
                    <td>{{ $sale->saleItems->count() }}</td>
                    <td>
                        <span class="badge badge-success">Completed</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<style>
.badge {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
}

.badge-success {
    background-color: #28a745;
    color: white;
}

.badge-secondary {
    background-color: #6c757d;
    color: white;
}
</style>
@endsection
