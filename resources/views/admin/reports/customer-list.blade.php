@extends('layouts.admin')

@section('title', 'Customer List Report')
@section('page-title', 'Customer List Report')

@section('styles')
<style>
    .customer-reports-page {
        background: #f3f4f6;
        min-height: 100vh;
        padding: 24px 0;
    }

    .cr-shell {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
    }

    .cr-top {
        padding: 18px 20px;
        border-bottom: 1px solid #e5e7eb;
        background: #fafafa;
    }

    .cr-title {
        font-size: 34px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 10px;
    }

    .cr-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .cr-tab {
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        color: #1d4ed8;
        text-decoration: none;
        font-size: 14px;
        padding: 8px 14px;
        border-radius: 4px;
    }

    .cr-tab.active {
        background: #e5e7eb;
        color: #111827;
        font-weight: 600;
    }

    .cr-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        min-height: 620px;
    }

    .cr-left {
        border-right: 1px solid #e5e7eb;
        background: #f9fafb;
        padding: 14px;
    }

    .cr-box {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #fff;
        margin-bottom: 12px;
        padding: 12px;
    }

    .cr-box-title {
        font-size: 13px;
        font-weight: 600;
        color: #2563eb;
        margin-bottom: 10px;
    }

    .cr-search {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 8px 10px;
    }

    .cr-list {
        display: grid;
        gap: 8px;
    }

    .cr-link {
        display: block;
        border: 1px solid #e5e7eb;
        border-radius: 4px;
        background: #fff;
        color: #1f2937;
        text-decoration: none;
        padding: 9px 10px;
        font-size: 14px;
    }

    .cr-link.active {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
        font-weight: 600;
    }

    .cr-main {
        background: #fff;
        padding: 14px;
    }

    .cr-filter-bar {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #f9fafb;
        padding: 12px;
        margin-bottom: 12px;
    }

    .cr-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
    }

    .cr-input,
    .cr-select {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 8px 10px;
        background: #fff;
    }

    .cr-btn {
        border: 1px solid #2563eb;
        border-radius: 4px;
        background: #2563eb;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        padding: 8px 12px;
    }

.cr-summary {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        margin-bottom: 12px;
    }

    .cr-stat {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #fff;
        padding: 10px;
    }

    .cr-stat-label {
        font-size: 12px;
        color: #6b7280;
        margin-bottom: 4px;
        text-transform: uppercase;
    }

    .cr-stat-value {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
    }

    .cr-content {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        overflow: hidden;
    }

    .cr-table {
        width: 100%;
        border-collapse: collapse;
    }

    .cr-table th,
    .cr-table td {
        border-bottom: 1px solid #e5e7eb;
        padding: 10px;
        text-align: left;
        font-size: 14px;
    }

    .cr-table th {
        background: #f9fafb;
        color: #374151;
        font-weight: 700;
    }

    .cr-empty {
        padding: 24px;
        color: #6b7280;
        text-align: center;
    }

    .cr-pagination {
        padding: 10px;
        background: #fff;
    }

    @media (max-width: 1100px) {
        .cr-layout {
            grid-template-columns: 1fr;
        }

        .cr-left {
            border-right: 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .cr-filter-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .cr-summary {
            grid-template-columns: repeat(1, 1fr);
        }
    }
</style>
@endsection

@section('content')
<div class="customer-reports-page">
    <div class="container-fluid">
        <div class="cr-shell">
            <div class="cr-top">
                <h1 class="cr-title">Customer List Report</h1>
                <div class="cr-tabs">
                    <a class="cr-tab" href="{{ route('admin.reports.index') }}">Report Index</a>
                    <a class="cr-tab" href="{{ route('admin.reports.cloud') }}">Sales Reports</a>
                    <a class="cr-tab" href="{{ route('admin.reports.customer-list') }}">Customer List</a>
                    <a class="cr-tab" href="{{ route('admin.reports.inventory-status') }}">Inventory Reports</a>
                </div>
            </div>

            <div class="cr-layout">
                <aside class="cr-left">
                    <div class="cr-box">
                        <div class="cr-box-title">Search</div>
                        <form method="GET" action="{{ route('admin.reports.customer-list') }}">
                            <input class="cr-search" type="text" placeholder="Search customers..." name="search" value="{{ $search }}">
                            <input type="hidden" name="brand_id" value="{{ $brandId }}">
                            <input type="hidden" name="sort_by" value="{{ $sortBy }}">
                            <input type="hidden" name="status" value="{{ $status }}">
                        </form>
                    </div>

                    <div class="cr-box">
                        <div class="cr-box-title">Quick Links</div>
                        <div class="cr-list">
                            <a class="cr-link" href="{{ route('admin.reports.customer-list') }}">All Customers</a>
                            <a class="cr-link {{ $status === 'active' ? 'active' : '' }}" href="{{ route('admin.reports.customer-list', array_merge(request()->query(), ['status' => 'active'])) }}">Active</a>
                            <a class="cr-link {{ $status === 'inactive' ? 'active' : '' }}" href="{{ route('admin.reports.customer-list', array_merge(request()->query(), ['status' => 'inactive'])) }}">Inactive</a>
                        </div>
                    </div>
                </aside>

                <main class="cr-main">
                    <form method="GET" action="{{ route('admin.reports.customer-list') }}" class="cr-filter-bar">
                        <div class="cr-filter-grid">
                            <select class="cr-select" name="brand_id" onchange="this.form.submit()">
                                <option value="">All Brands</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}" {{ (string) $brandId === (string) $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                                @endforeach
                            </select>

                            <select class="cr-select" name="sort_by" onchange="this.form.submit()">
                                <option value="name_asc" {{ $sortBy === 'name_asc' ? 'selected' : '' }}>Name (A-Z)</option>
                                <option value="name_desc" {{ $sortBy === 'name_desc' ? 'selected' : '' }}>Name (Z-A)</option>
                                <option value="created_desc" {{ $sortBy === 'created_desc' ? 'selected' : '' }}>Newest First</option>
                                <option value="created_asc" {{ $sortBy === 'created_asc' ? 'selected' : '' }}>Oldest First</option>
                            </select>

                            <select class="cr-select" name="status" onchange="this.form.submit()">
                                <option value="">All Status</option>
                                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>

                            <button class="cr-btn" type="submit">Apply</button>
                        </div>
                    </form>

                    <div class="cr-summary">
                        @foreach($summaryCards as $card)
                        <div class="cr-stat">
                            <div class="cr-stat-label">{{ $card['label'] }}</div>
                            <div class="cr-stat-value">{{ $card['value'] }}</div>
                        </div>
                        @endforeach
                    </div>

                    <div class="cr-content">
                        @if($customersData->count())
                            <table class="cr-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Company</th>
                                        <th>First Name</th>
                                        <th>Last Name</th>
                                        <th>Mobile</th>
                                        <th>Email</th>
                                        <th>Tags</th>
                                        <th>Country</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($customersData as $customer)
                                    <tr>
                                        <td>{{ $customer->title ?? '-' }}</td>
                                        <td>{{ $customer->company?->name ?? '-' }}</td>
                                        <td>{{ $customer->first_name ?? '-' }}</td>
                                        <td>{{ $customer->last_name ?? '-' }}</td>
                                        <td>{{ $customer->phone ?? '-' }}</td>
                                        <td>{{ $customer->email ?? '-' }}</td>
                                        <td>{{ $customer->group?->name ?? '-' }}</td>
                                        <td>{{ $customer->country ?? '-' }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div class="cr-pagination">
                                {{ $customersData->links() }}
                            </div>
                        @else
                            <div class="cr-empty">No customers found for this filter.</div>
                        @endif
                    </div>
                </main>
            </div>
        </div>
    </div>
</div>
@endsection
