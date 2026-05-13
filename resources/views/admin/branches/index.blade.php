@extends('layouts.admin')

@section('title', 'Branch Management - ERP System')

@section('page-title', 'Branch Management')

@section('breadcrumb', 'Home > Admin > Branches')

@section('styles')
<style>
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
        transition: transform 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
    }

    .stat-number {
        font-size: 28px;
        font-weight: bold;
        color: #007bff;
        margin-bottom: 5px;
    }

    .stat-label {
        font-size: 13px;
        color: #6c757d;
        text-transform: uppercase;
        font-weight: 600;
    }

    .filters-section {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }

    .filters-row {
        display: flex;
        gap: 20px;
        align-items: end;
        flex-wrap: wrap;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-label {
        display: block;
        font-weight: 600;
        color: #333;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .filter-input, .filter-select {
        width: 100%;
        padding: 10px 15px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s ease;
    }

    .filter-input:focus, .filter-select:focus {
        outline: none;
        border-color: #007bff;
    }

    .btn {
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        border: none;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-block;
        font-size: 14px;
    }

    .btn-primary {
        background-color: #007bff;
        color: white;
    }

    .btn-primary:hover {
        background-color: #0056b3;
        transform: translateY(-1px);
    }

    .btn-secondary {
        background-color: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background-color: #545b62;
    }

    .btn-success {
        background-color: #28a745;
        color: white;
    }

    .btn-success:hover {
        background-color: #1e7e34;
    }

    .table-container {
        background: white;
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
        color: #495057;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    tr:hover {
        background-color: #f8f9fa;
    }

    .branch-name {
        font-weight: 600;
        color: #007bff;
        text-decoration: none;
    }

    .branch-name:hover {
        text-decoration: underline;
    }

    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }

    .status-active {
        background-color: #d4edda;
        color: #155724;
    }

    .status-inactive {
        background-color: #f8d7da;
        color: #721c24;
    }

    .actions-column {
        white-space: nowrap;
    }

    .action-menu {
        position: relative;
        display: inline-block;
    }

    .action-toggle {
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        border: none;
        color: #fff;
        background: #243b53;
        cursor: pointer;
    }

    .action-dropdown {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        min-width: 180px;
        background: #fff;
        border: 1px solid #d9e2ec;
        border-radius: 10px;
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.12);
        padding: 8px;
        display: none;
        z-index: 40;
    }

    .action-dropdown.is-open {
        display: block;
    }

    .action-item {
        display: block;
        width: 100%;
        text-align: left;
        padding: 9px 12px;
        border: none;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #1f2937;
        text-decoration: none;
        background: transparent;
        cursor: pointer;
    }

    .action-item:hover {
        background: #f4f7fb;
    }

    .action-item.danger {
        color: #c0392b;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #6c757d;
    }

    .empty-state h3 {
        font-size: 24px;
        margin-bottom: 10px;
        color: #495057;
    }

    .empty-state p {
        font-size: 16px;
        margin-bottom: 30px;
    }

    .pagination-container {
        display: flex;
        justify-content: between;
        align-items: center;
        padding: 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    .pagination-info {
        font-size: 14px;
        color: #6c757d;
    }

    .pagination-links {
        display: flex;
        gap: 5px;
    }

    .page-link {
        padding: 8px 12px;
        border: 1px solid #dee2e6;
        border-radius: 4px;
        text-decoration: none;
        color: #007bff;
        transition: all 0.3s ease;
    }

    .page-link:hover, .page-link.active {
        background-color: #007bff;
        color: white;
        border-color: #007bff;
    }

    @media (max-width: 768px) {
        .filters-row {
            flex-direction: column;
        }

        .filter-group {
            min-width: auto;
        }

        .stats-cards {
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        }

        .table-container {
            font-size: 14px;
        }

        th, td {
            padding: 10px;
        }
    }
</style>
@endsection

@section('content')
<div class="stats-cards">
    <div class="stat-card">
        <div class="stat-label">Total Branches</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Active Branches</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Companies</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">POS Devices</div>
    </div>
</div>

<div class="filters-section">
    <form method="GET" action="{{ route('admin.branches.index') }}" id="filters-form">
        <div class="filters-row">
            <div class="filter-group">
                <label class="filter-label">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search branches..." class="filter-input">
            </div>

            <div class="filter-group">
                <label class="filter-label">Company</label>
                <select name="company_id" class="filter-select" id="company-select">
                    <option value="">All Companies</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Brand</label>
                <select name="brand_id" class="filter-select" id="brand-select">
                    <option value="">All Brands</option>
                    @if(request('company_id'))
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" {{ request('brand_id') == $brand->id ? 'selected' : '' }}>
                                {{ $brand->name }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">Status</label>
                <select name="status" class="filter-select">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>Closed</option>
                </select>
            </div>

            <div class="filter-group" style="flex: 0 0 auto;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('admin.branches.index') }}" class="btn btn-secondary" style="margin-left: 10px;">Clear</a>
            </div>
        </div>
    </form>
</div>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <h3 style="margin: 0; color: #333;">Branches ({{ $branches->total() }})</h3>
    <a href="{{ route('admin.branches.create') }}" class="btn btn-success">+ Add New Branch</a>
</div>

@if($branches->count() > 0)
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Branch Name</th>
                    <th>Company</th>
                    <th>Brand</th>
                    <th>Manager</th>
                    <th>POS Devices</th>
                    <th>Users</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($branches as $branch)
                    <tr>
                        <td>{{ $branch->id }}</td>
                        <td>
                            <a href="{{ route('admin.branches.show', $branch) }}" class="branch-name">
                                {{ $branch->name }}
                            </a>
                        </td>
                        <td>{{ $branch->company ? $branch->company->name : 'Not assigned' }}</td>
                        <td>{{ $branch->brand ? $branch->brand->name : 'Not assigned' }}</td>
                        <td>{{ $branch->manager_name ?: 'Not assigned' }}</td>
                        <td>
                            <span class="status-badge status-active">{{ $branch->posDevices->count() }}</span>
                        </td>
                        <td>
                            <span class="status-badge status-active">{{ $branch->users->count() }}</span>
                        </td>
                        <td>
                            @php
                                $branchStatus = strtolower($branch->status ?: 'active');
                                $statusClass = $branchStatus === 'active' ? 'status-active' : 'status-inactive';
                            @endphp
                            <span class="status-badge {{ $statusClass }}">{{ ucfirst($branchStatus) }}</span>
                        </td>
                        <td>{{ $branch->created_at->format('M d, Y') }}</td>
                        <td class="actions-column">
                            <div class="action-menu">
                                <button type="button" class="action-toggle" data-action-toggle>Actions</button>
                                <div class="action-dropdown" data-action-dropdown>
                                    <a href="{{ route('admin.branches.show', $branch) }}" class="action-item">View</a>
                                    <a href="{{ route('admin.branches.edit', $branch) }}" class="action-item">Edit</a>
                                    <form method="POST" action="{{ route('admin.branches.destroy', $branch) }}" onsubmit="return confirm('Are you sure you want to delete this branch? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="action-item danger">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="pagination-container">
        <div class="pagination-info">
            Showing {{ $branches->firstItem() }} to {{ $branches->lastItem() }} of {{ $branches->total() }} branches
        </div>
        <div class="pagination-links">
            {{ $branches->appends(request()->query())->links() }}
        </div>
    </div>
@else
    <div class="empty-state">
        <h3>No Branches Found</h3>
        <p>There are no branches matching your current filters. Try adjusting your search criteria or create a new branch.</p>
        <a href="{{ route('admin.branches.create') }}" class="btn btn-success">Create First Branch</a>
    </div>
@endif

<script>
document.addEventListener('click', function (event) {
    const toggle = event.target.closest('[data-action-toggle]');
    const openMenus = document.querySelectorAll('[data-action-dropdown].is-open');

    openMenus.forEach(function (menu) {
        if (!toggle || !menu.parentElement.contains(toggle)) {
            menu.classList.remove('is-open');
        }
    });

    if (toggle) {
        const dropdown = toggle.parentElement.querySelector('[data-action-dropdown]');
        if (dropdown) {
            dropdown.classList.toggle('is-open');
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    const companySelect = document.getElementById('company-select');
    const brandSelect = document.getElementById('brand-select');

    companySelect.addEventListener('change', function() {
        const companyId = this.value;

        brandSelect.value = '';

        if (companyId) {
            // Fetch brands for the selected company
            fetch(`/admin/company-brands/${companyId}`)
                .then(response => response.json())
                .then(data => {
                    brandSelect.innerHTML = '<option value="">All Brands</option>';
                    data.forEach(brand => {
                        const option = document.createElement('option');
                        option.value = brand.id;
                        option.textContent = brand.name;
                        brandSelect.appendChild(option);
                    });
                })
                .catch(error => {
                    console.error('Error fetching brands:', error);
                    brandSelect.innerHTML = '<option value="">All Brands</option>';
                });
        } else {
            brandSelect.innerHTML = '<option value="">All Brands</option>';
        }
    });

    // Auto-submit form on filter changes (optional)
    const filterSelects = document.querySelectorAll('.filter-select');
    filterSelects.forEach(select => {
        select.addEventListener('change', function() {
            document.getElementById('filters-form').submit();
        });
    });
});
</script>
@endsection
