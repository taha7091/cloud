@extends('layouts.admin')

@section('title', 'Reports')
@section('page-title', 'Reports')

@section('styles')
<style>
    .sales-reports-page {
        background: #f3f4f6;
        min-height: 100vh;
        padding: 24px 0;
    }

    .sr-shell {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        overflow: hidden;
    }

    .sr-top {
        padding: 18px 20px;
        border-bottom: 1px solid #e5e7eb;
        background: #fafafa;
    }

    .sr-title {
        font-size: 34px;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 10px;
    }

    .sr-tabs {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .sr-tab {
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        color: #1d4ed8;
        text-decoration: none;
        font-size: 14px;
        padding: 8px 14px;
        border-radius: 4px;
    }

    .sr-tab.active {
        background: #e5e7eb;
        color: #111827;
        font-weight: 600;
    }

    .sr-layout {
        display: grid;
        grid-template-columns: 280px 1fr;
        min-height: 620px;
    }

    .sr-left {
        border-right: 1px solid #e5e7eb;
        background: #f9fafb;
        padding: 14px;
    }

    .sr-box {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #fff;
        margin-bottom: 12px;
        padding: 12px;
    }

    .sr-box-title {
        font-size: 13px;
        font-weight: 600;
        color: #2563eb;
        margin-bottom: 10px;
    }

    .sr-search {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 8px 10px;
    }

    .sr-list {
        display: grid;
        gap: 8px;
    }

    .sr-link {
        display: block;
        border: 1px solid #e5e7eb;
        border-radius: 4px;
        background: #fff;
        color: #1f2937;
        text-decoration: none;
        padding: 9px 10px;
        font-size: 14px;
    }

    .sr-link.active {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
        font-weight: 600;
    }

    .sr-main {
        background: #fff;
        padding: 14px;
    }

    .sr-filter-bar {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #f9fafb;
        padding: 12px;
        margin-bottom: 12px;
    }

    .sr-filter-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
    }

    .sr-input,
    .sr-select {
        width: 100%;
        border: 1px solid #d1d5db;
        border-radius: 4px;
        padding: 8px 10px;
        background: #fff;
    }

    .sr-btn {
        border: 1px solid #2563eb;
        border-radius: 4px;
        background: #2563eb;
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        padding: 8px 12px;
    }

    .sr-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 12px;
    }

    .sr-stat {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        background: #fff;
        padding: 10px;
    }

    .sr-stat-label {
        font-size: 12px;
        color: #6b7280;
        margin-bottom: 4px;
        text-transform: uppercase;
    }

    .sr-stat-value {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
    }

    .sr-stat-secondary {
        margin-left: 6px;
        font-size: 14px;
        color: #6b7280;
    }

    .sr-content {
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        overflow: hidden;
    }

    .sr-table {
        width: 100%;
        border-collapse: collapse;
    }

    .sr-table th,
    .sr-table td {
        border-bottom: 1px solid #e5e7eb;
        padding: 10px;
        text-align: left;
        font-size: 14px;
    }

    .sr-table th {
        background: #f9fafb;
        color: #374151;
        font-weight: 700;
    }

    .sr-empty {
        padding: 24px;
        color: #6b7280;
        text-align: center;
    }

    .sr-pagination {
        padding: 10px;
        background: #fff;
    }

    @media (max-width: 1100px) {
        .sr-layout {
            grid-template-columns: 1fr;
        }

        .sr-left {
            border-right: 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .sr-filter-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .sr-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
</style>
@endsection

@section('content')
<div class="sales-reports-page">
    <div class="container-fluid">
        <div class="sr-shell">
            <div class="sr-top">
                <h1 class="sr-title">Reports</h1>
                <div class="sr-tabs">
                    <a class="sr-tab active" href="{{ route('admin.reports.index') }}">Report Index</a>
                    <a class="sr-tab" href="{{ route('admin.reports.cloud') }}">Sales Reports</a>
                    <a class="sr-tab" href="{{ route('admin.reports.inventory-status') }}">Inventory Reports</a>
                    <a class="sr-tab" href="{{ route('admin.reports.end-of-day') }}">Today &amp; History</a>
                </div>
            </div>

            <div class="sr-layout">
                <aside class="sr-left">
                    <div class="sr-box">
                        <div class="sr-box-title">Search Reports</div>
                        <input class="sr-search" type="text" placeholder="Search..." form="salesReportsFilter" name="search" value="{{ $search }}">
                    </div>

                    <div class="sr-box">
                        <div class="sr-box-title">Recently Viewed</div>
                        <div class="sr-list">
<a class="sr-link {{ $reportType === 'transactions_by_date' ? 'active' : '' }}" href="{{ route('admin.reports.index', array_merge(request()->query(), ['report_type' => 'transactions_by_date'])) }}">Transactions by Date</a>
                            <a class="sr-link {{ $reportType === 'sales_by_item' ? 'active' : '' }}" href="{{ route('admin.reports.index', array_merge(request()->query(), ['report_type' => 'sales_by_item'])) }}">Sales by Item</a>
<a class="sr-link" href="{{ route('admin.reports.cloud', ['report' => 'sales_by_department']) }}">Sales by Department</a>
                        </div>
                    </div>
                </aside>

                <main class="sr-main">
                    <form id="salesReportsFilter" method="GET" action="{{ route('admin.reports.index') }}" class="sr-filter-bar">
                        <div class="sr-filter-grid">
                            <select class="sr-select" name="report_type">
                                <option value="transactions_by_date" {{ $reportType === 'transactions_by_date' ? 'selected' : '' }}>Transactions by Date</option>
                                <option value="sales_by_item" {{ $reportType === 'sales_by_item' ? 'selected' : '' }}>Sales by Item</option>
                            </select>

                            <select class="sr-select" name="branch_id">
                                <option value="">All Branches</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>

                            @if(isset($currencies) && $currencies->count() > 1)
                            <select class="sr-select" name="currency_id">
                                <option value="">Base Currency</option>
                                @foreach($currencies as $currency)
                                    <option value="{{ $currency->id }}" {{ (string) $currencyId === (string) $currency->id ? 'selected' : '' }}>
                                        {{ $currency->symbol }} {{ $currency->name }} ({{ $currency->code }})
                                    </option>
                                @endforeach
                            </select>
                            @else
                            <div></div>
                            @endif

                            <input class="sr-input" type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
                            <input class="sr-input" type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
                            <button class="sr-btn" type="submit">Apply</button>
                        </div>
                    </form>

                    <div class="sr-summary">

                        {{-- Redirect button for End of Day Report --}}
                        <div class="mb-3">
                            <a href="{{ route('admin.reports.end-of-day-report') }}" class="btn btn-outline-primary">
                                <i class="fas fa-redo mr-1"></i>
                                Go to End of Day Page
                            </a>
                        </div>

                        <div class="sr-stat">
                            <div class="sr-stat-label">Transactions</div>
                            <div class="sr-stat-value">{{ number_format($totalTransactions) }}</div>
                        </div>
                        <div class="sr-stat">
                            <div class="sr-stat-label">Sales Amount</div>
                            <div class="sr-stat-value">
                                {{ $currencySymbol ?? '$' }}{{ number_format($totalSales, 2) }}
                                @if(!empty($secondarySymbolForTotals) && !empty($secondaryRateForTotals))
                                    <span class="sr-stat-secondary">({{ $secondarySymbolForTotals }}{{ number_format($totalSales * $secondaryRateForTotals, 2) }})</span>
                                @endif
                            </div>
                        </div>
                        <div class="sr-stat">
                            <div class="sr-stat-label">Items Sold</div>
                            <div class="sr-stat-value">{{ number_format($totalItemsSold) }}</div>
                        </div>
                        <div class="sr-stat">
                            <div class="sr-stat-label">Average Ticket</div>
                            <div class="sr-stat-value">{{ $currencySymbol ?? '$' }}{{ number_format($avgTransactionValue, 2) }}</div>
                        </div>
                    </div>

                    <div class="sr-content">
                        @if($reportType === 'sales_by_item')
                            @if($salesByItem->count())
                                <table class="sr-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>SKU</th>
                                            <th>Qty Sold</th>
                                            <th>Sales</th>
                                            <th>Avg. Price</th>
                                            <th>Transactions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($salesByItem as $row)
                                            <tr>
                                                <td>{{ $row->name }}</td>
                                                <td>{{ $row->sku ?? '-' }}</td>
                                                <td>{{ number_format($row->total_quantity) }}</td>
                                                <td>{{ ($currencySymbol ?? '$') }}{{ number_format($row->total_sales, 2) }}</td>
                                                <td>{{ ($currencySymbol ?? '$') }}{{ number_format($row->avg_price, 2) }}</td>
                                                <td>{{ number_format($row->transaction_count) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="sr-pagination">
                                    {{ $itemsPaginator?->links() }}
                                </div>
                            @else
                                <div class="sr-empty">No item sales found for this filter.</div>
                            @endif
                        @else
                            @if($transactionsByDate->count())
                                <table class="sr-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Transactions</th>
                                            <th>Items Sold</th>
                                            <th>Total Sales</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($transactionsByDate as $row)
                                            <tr>
                                                <td>{{ \Carbon\Carbon::parse($row->report_date)->format('Y-m-d') }}</td>
                                                <td>{{ number_format($row->transaction_count) }}</td>
                                                <td>{{ number_format($row->items_sold) }}</td>
                                                <td>{{ ($currencySymbol ?? '$') }}{{ number_format($row->total_sales, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <div class="sr-pagination">
                                    {{ $transactionsPaginator?->links() }}
                                </div>
                            @else
                                <div class="sr-empty">No transactions found for this filter.</div>
                            @endif
                        @endif
                    </div>
                </main>
            </div>
        </div>
    </div>
</div>
@endsection
