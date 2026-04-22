@extends('layouts.admin')

@section('title', 'Sales by Department - Reports')

@section('page-title', 'Sales by Department')

@section('styles')
<style>
    .report-page {
        background: #f8fafc;
    }
    .report-header {
        background: white;
        border-radius: 12px;
        padding: 30px;
        margin-bottom: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    .report-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat-card {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 25px;
        border-radius: 12px;
        text-align: center;
    }
    .stat-number {
        font-size: 36px;
        font-weight: 800;
        margin-bottom: 5px;
    }
    .stat-label {
        font-size: 14px;
        opacity: 0.9;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .filters {
        background: white;
        border-radius: 12px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    .filter-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    .table-container {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    .table-header {
        background: #f8fafc;
        padding: 20px;
        border-bottom: 2px solid #e2e8f0;
    }
    .table-title {
        font-size: 22px;
        font-weight: 700;
        color: #1f2937;
        margin: 0;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th {
        background: #f8fafc;
        padding: 18px 15px;
        text-align: left;
        font-weight: 600;
        color: #374151;
        border-bottom: 2px solid #e2e8f0;
        font-size: 14px;
    }
    td {
        padding: 18px 15px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 14px;
    }
    tr:hover td {
        background: #f8fafc;
    }
    .icon-cell {
        width: 50px;
        text-align: center;
    }
    .department-icon {
        font-size: 24px;
    }
    .btn-export {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
    }
    .pagination {
        padding: 20px;
        text-align: center;
    }
</style>
@endsection

@section('content')
<div class="report-page">
    <div class="container-fluid">
        <div class="report-header">
            <h1>Sales by Department Report</h1>
            <p class="text-muted">View sales performance by department with date and branch filters</p>
        </div>

        <div class="filters">
            <form method="GET" action="{{ route('admin.reports.sales-by-department') }}">
                <div class="filter-row">
                    <div>
                        <label>Branch</label>
                        <select name="branch_id" class="form-control">
                            <option value="">All Branches</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ $branchId == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>Date Range</label>
                        <select name="date_range" class="form-control">
                            <option value="today" {{ $dateRange == 'today' ? 'selected' : '' }}>Today</option>
                            <option value="yesterday" {{ $dateRange == 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                            <option value="last_week" {{ $dateRange == 'last_week' ? 'selected' : '' }}>Last Week</option>
                            <option value="this_month" {{ $dateRange == 'this_month' ? 'selected' : '' }}>This Month</option>
                            <option value="last_month" {{ $dateRange == 'last_month' ? 'selected' : '' }}>Last Month</option>
                        </select>
                    </div>
                    <div>
                        <label>Sort By</label>
                        <select name="sort_by" class="form-control">
                            <option value="revenue_desc" {{ $sortBy == 'revenue_desc' ? 'selected' : '' }}>Revenue (High to Low)</option>
                            <option value="orders_desc" {{ $sortBy == 'orders_desc' ? 'selected' : '' }}>Orders (High to Low)</option>
                        </select>
                    </div>
                    <div style="align-self: end;">
                        <button type="submit" class="btn-export">Apply Filters</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="report-stats">
            <div class="stat-card">
                <div class="stat-number">{{ number_format($totalRevenue ?? 0, 2) }}</div>
                <div class="stat-label">Total Revenue {{ $baseSymbol }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ number_format($totalOrders ?? 0) }}</div>
                <div class="stat-label">Total Orders</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ number_format($totalDepartments ?? 0) }}</div>
                <div class="stat-label">Active Departments</div>
            </div>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h2 class="table-title">Sales by Department</h2>
                <a href="{{ route('admin.reports.sales-by-department') }}?{{ http_build_query(request()->query()) }}&export=excel" class="btn-export float-end">Export Excel</a>
            </div>
            @if($departmentsData->count() > 0)
                <table>
                    <thead>
                        <tr>
                            <th>Icon</th>
                            <th>Department</th>
                            <th>Orders</th>
                            <th>Items Sold</th>
                            <th>Revenue {{ $baseSymbol }}</th>
                            <th>Tax {{ $baseSymbol }}</th>
                            <th>Net {{ $baseSymbol }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($departmentsData as $dept)
                            <tr>
                                <td class="icon-cell">
                                    <span class="department-icon">{{ $dept->icon ?: '🏪' }}</span>
                                </td>
                                <td>
                                    <strong>{{ $dept->name }}</strong>
                                </td>
                                <td>{{ number_format($dept->total_orders) }}</td>
                                <td>{{ number_format($dept->total_items) }}</td>
                                <td>{{ number_format($dept->total_revenue, 2) }}</td>
                                <td>{{ number_format($dept->total_tax, 2) }}</td>
                                <td>{{ number_format($dept->net_revenue, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="pagination">
                    {{ $departmentsData->appends(request()->query())->links() }}
                </div>
            @else
                <div style="padding: 60px; text-align: center; color: #6b7280;">
                    <div style="font-size: 48px; margin-bottom: 20px;">📊</div>
                    <h3>No sales data found</h3>
                    <p>Try adjusting your date range or branch filter.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

