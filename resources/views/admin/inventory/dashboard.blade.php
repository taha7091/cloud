@extends('layouts.admin')

@section('title', 'Inventory Dashboard')
@section('page-title', 'Inventory Dashboard')

@section('content')
    <div class="inventory-shell">
        <section class="inventory-header">
            <div>
                <h1>Inventory Dashboard</h1>
                <p>Home / Inventory Dashboard @if($selectedBrand) / {{ $selectedBrand->name }} @endif</p>
            </div>
            <div class="inventory-header-actions">
                @if($selectedBrand)
                    <span class="inventory-context-pill">Brand: {{ $selectedBrand->name }}</span>
                @endif
                <a href="{{ route('admin.inventory-items.index') }}" class="inventory-manage-link">Manage Items</a>
            </div>
        </section>

        <form method="GET" action="{{ route('admin.inventory.dashboard') }}" class="inventory-filters">
            <select name="branch_id">
                <option value="">All Branches</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" {{ (string) $selectedBranchId === (string) $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }}
                    </option>
                @endforeach
            </select>
            <select name="currency">
                @foreach($availableCurrencies as $currency)
                    <option value="{{ $currency }}" {{ $selectedCurrency === $currency ? 'selected' : '' }}>
                        {{ $currency }}
                    </option>
                @endforeach
            </select>
            <select name="year">
                @foreach($yearOptions as $year)
                    <option value="{{ $year }}" {{ (int) $selectedYear === (int) $year ? 'selected' : '' }}>
                        {{ $year }}
                    </option>
                @endforeach
            </select>
            <select name="month">
                @foreach($monthOptions as $monthNumber => $monthName)
                    <option value="{{ $monthNumber }}" {{ (int) $selectedMonth === (int) $monthNumber ? 'selected' : '' }}>
                        {{ $monthName }}
                    </option>
                @endforeach
            </select>
            <button type="submit">Refresh</button>
        </form>

        @if($expiryWarningCount > 0)
            <section class="inventory-warning">
                <div>
                    <strong>Expiry Warning</strong>
                    <p>You have {{ number_format($expiryWarningCount) }} items below safe stock levels or already out of stock.</p>
                </div>
            </section>
        @endif

        <section class="inventory-summary-cards">
            <article class="summary-card muted">
                <span>Sales</span>
                <strong>{{ $selectedCurrencySymbol }}{{ number_format($salesAmount, 2) }}</strong>
            </article>
            <article class="summary-card sand">
                <span>Purchase</span>
                <strong>{{ $selectedCurrencySymbol }}{{ number_format($purchaseAmount, 2) }}</strong>
            </article>
            <article class="summary-card coral">
                <span>Wastage</span>
                <strong>{{ $selectedCurrencySymbol }}{{ number_format($wastageAmount, 2) }}</strong>
            </article>
            <article class="summary-card amber">
                <span>Variance</span>
                <strong>{{ $selectedCurrencySymbol }}{{ number_format($varianceAmount, 2) }}</strong>
            </article>
            <article class="summary-card mint">
                <span>Current Stock Value</span>
                <strong>{{ $selectedCurrencySymbol }}{{ number_format($totalInventoryValue, 2) }}</strong>
            </article>
        </section>

        <section class="inventory-tabs">
            <button type="button" class="inventory-tab active" data-tab-target="general-tab">General</button>
            <button type="button" class="inventory-tab" data-tab-target="comparative-tab">Comparative</button>
            <button type="button" class="inventory-tab" data-tab-target="cost-tab">Cost</button>
            <button type="button" class="inventory-tab" data-tab-target="stock-tab">Stock</button>
        </section>

        <section id="general-tab" class="inventory-tab-panel active">
            <div class="inventory-card">
                <div class="inventory-card-head">
                    <h2>Transactions by Category</h2>
                    <span>{{ $periodLabel }}</span>
                </div>
                <div class="inventory-split-grid">
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Inventory Category</th>
                                    <th class="text-right">Sales</th>
                                    <th class="text-right">Purchase</th>
                                    <th class="text-right">Wastage</th>
                                    <th class="text-right">Variance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categoryPerformance as $row)
                                    <tr>
                                        <td>{{ $row['name'] }}</td>
                                        <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format($row['sales'], 2) }}</td>
                                        <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format($row['purchase'], 2) }}</td>
                                        <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format($row['wastage'], 2) }}</td>
                                        <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format($row['variance'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="empty-cell">No category activity for this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="chart-panel">
                        <canvas id="transactionsChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="inventory-card">
                <div class="inventory-card-head">
                    <h2>Purchase by Category</h2>
                    <span>Branch comparison</span>
                </div>
                <div class="inventory-split-grid">
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Branch</th>
                                    @forelse($topPurchaseCategories as $category)
                                        <th class="text-right">{{ $category['name'] }}</th>
                                    @empty
                                        <th class="text-right">No Data</th>
                                    @endforelse
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($branchPurchaseMatrix as $branchName => $branchValues)
                                    <tr>
                                        <td>{{ $branchName }}</td>
                                        @forelse($topPurchaseCategories as $category)
                                            <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format($branchValues[$category['name']] ?? 0, 2) }}</td>
                                        @empty
                                            <td class="empty-cell">No branch purchase data.</td>
                                        @endforelse
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ max(2, count($topPurchaseCategories) + 1) }}" class="empty-cell">No branch purchase data for this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="chart-panel">
                        <canvas id="purchaseChart"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section id="comparative-tab" class="inventory-tab-panel">
            <div class="inventory-grid-2">
                <div class="inventory-card">
                    <div class="inventory-card-head">
                        <h2>Stock Value by Division</h2>
                        <span>Current stock</span>
                    </div>
                    <div class="chart-panel tall">
                        <canvas id="divisionChart"></canvas>
                    </div>
                </div>
                <div class="inventory-card">
                    <div class="inventory-card-head">
                        <h2>Items Count by Group</h2>
                        <span>Current stock</span>
                    </div>
                    <div class="chart-panel tall">
                        <canvas id="groupChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="inventory-grid-2">
                <div class="inventory-card">
                    <div class="inventory-card-head">
                        <h2>Stock Value by Location</h2>
                        <span>Current stock</span>
                    </div>
                    <div class="chart-panel tall">
                        <canvas id="locationChart"></canvas>
                    </div>
                </div>
                <div class="inventory-card">
                    <div class="inventory-card-head">
                        <h2>Adjustments Trend</h2>
                        <span>Last 30 days</span>
                    </div>
                    <div class="chart-panel tall">
                        <canvas id="adjustmentsChart"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section id="cost-tab" class="inventory-tab-panel">
            <div class="inventory-card">
                <div class="inventory-card-head">
                    <h2>Top 10 Items by Value</h2>
                    <span>Current stock holdings</span>
                </div>
                <div class="inventory-table-wrap">
                    <table class="inventory-table">
                        <thead>
                            <tr>
                                <th>Item Name</th>
                                <th class="text-right">Current Stock</th>
                                <th class="text-right">Cost Price</th>
                                <th class="text-right">Total Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topItemsByValue as $item)
                                <tr>
                                    <td>{{ $item->name }}</td>
                                    <td class="text-right">{{ number_format((float) $item->current_stock, 2) }} {{ $item->stockUnit->name ?? '' }}</td>
                                    <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format((float) $item->cost_price, 2) }}</td>
                                    <td class="text-right">{{ $selectedCurrencySymbol }}{{ number_format((float) $item->total_value, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="empty-cell">No inventory items found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="stock-tab" class="inventory-tab-panel">
            <div class="inventory-grid-2">
                <div class="inventory-card">
                    <div class="inventory-card-head">
                        <h2>Low Stock Items</h2>
                        <span>{{ number_format($lowStockItems) }} items need attention</span>
                    </div>
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-right">Current</th>
                                    <th class="text-right">Minimum</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($lowStockList as $item)
                                    <tr>
                                        <td>{{ $item->name }}</td>
                                        <td class="text-right">{{ number_format((float) $item->current_stock, 2) }}</td>
                                        <td class="text-right">{{ number_format((float) $item->minimum_stock, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="empty-cell">No low stock items.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="inventory-card">
                    <div class="inventory-card-head">
                        <h2>Out of Stock Items</h2>
                        <span>{{ number_format($outOfStockItems) }} items exhausted</span>
                    </div>
                    <div class="inventory-table-wrap">
                        <table class="inventory-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Location</th>
                                    <th class="text-right">Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($outOfStockList as $item)
                                    <tr>
                                        <td>{{ $item->name }}</td>
                                        <td>{{ $item->location->name ?? 'No Location' }}</td>
                                        <td class="text-right">{{ number_format((float) $item->current_stock, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="empty-cell">No out-of-stock items.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('styles')
    <style>
        .inventory-shell {
            background: #ffffff;
            border-radius: 22px;
            padding: 20px;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
        }

        .inventory-header,
        .inventory-filters,
        .inventory-card-head,
        .inventory-tabs {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .inventory-header {
            margin-bottom: 14px;
        }

        .inventory-header h1,
        .inventory-card-head h2 {
            margin: 0;
            color: #12263f;
        }

        .inventory-header p,
        .inventory-card-head span {
            margin: 4px 0 0;
            color: #6b7a90;
            font-size: 13px;
        }

        .inventory-manage-link {
            background: #1d4ed8;
            color: #fff;
            text-decoration: none;
            padding: 11px 14px;
            border-radius: 10px;
            font-weight: 600;
        }

        .inventory-context-pill {
            display: inline-flex;
            align-items: center;
            padding: 10px 12px;
            border-radius: 10px;
            background: #eef4fb;
            color: #22415f;
            font-weight: 600;
        }

        .inventory-filters {
            border-top: 1px solid #e5edf7;
            border-bottom: 1px solid #e5edf7;
            padding: 14px 0;
            margin-bottom: 16px;
        }

        .inventory-filters select,
        .inventory-filters button {
            border: 1px solid #c9d6e5;
            border-radius: 8px;
            padding: 10px 12px;
            min-width: 140px;
            background: #fff;
            color: #24364b;
        }

        .inventory-filters button {
            background: #24364b;
            color: #fff;
            cursor: pointer;
            min-width: auto;
        }

        .inventory-warning {
            background: #f79a8e;
            border-radius: 10px;
            color: #3d140d;
            padding: 14px 18px;
            margin-bottom: 14px;
        }

        .inventory-warning strong,
        .inventory-warning p {
            display: block;
            margin: 0;
        }

        .inventory-summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }

        .summary-card {
            border-radius: 12px;
            padding: 16px;
        }

        .summary-card span {
            display: block;
            font-size: 13px;
            color: #2f4159;
            margin-bottom: 8px;
        }

        .summary-card strong {
            font-size: 28px;
            color: #091423;
        }

        .summary-card.muted { background: #d8e0d8; }
        .summary-card.sand { background: #ffd49a; }
        .summary-card.coral { background: #f79a68; }
        .summary-card.amber { background: #f3bf7e; }
        .summary-card.mint { background: #c7efc7; }

        .inventory-tabs {
            justify-content: flex-start;
            border-bottom: 1px solid #d9e2ee;
            margin-bottom: 14px;
        }

        .inventory-tab {
            border: 1px solid transparent;
            border-bottom: 0;
            background: transparent;
            padding: 10px 14px;
            cursor: pointer;
            color: #35506e;
            border-radius: 8px 8px 0 0;
        }

        .inventory-tab.active {
            background: #fff;
            border-color: #d9e2ee;
            color: #0f3f7a;
        }

        .inventory-tab-panel {
            display: none;
        }

        .inventory-tab-panel.active {
            display: block;
        }

        .inventory-card,
        .inventory-grid-2 {
            margin-bottom: 14px;
        }

        .inventory-card {
            border: 1px solid #d9e2ee;
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
        }

        .inventory-card-head {
            padding: 14px 18px;
            border-bottom: 1px solid #e5edf7;
        }

        .inventory-split-grid,
        .inventory-grid-2 {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, 1fr);
            gap: 0;
        }

        .inventory-grid-2 {
            gap: 14px;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        }

        .inventory-table-wrap {
            overflow-x: auto;
        }

        .inventory-table {
            width: 100%;
            border-collapse: collapse;
        }

        .inventory-table th,
        .inventory-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #edf2f7;
            text-align: left;
            color: #24364b;
        }

        .inventory-table th {
            font-size: 12px;
            color: #536579;
            text-transform: uppercase;
        }

        .chart-panel {
            min-height: 320px;
            padding: 18px;
            border-left: 1px solid #e5edf7;
        }

        .chart-panel.tall {
            min-height: 360px;
        }

        .text-right {
            text-align: right !important;
        }

        .empty-cell {
            color: #7a8899;
            text-align: center !important;
        }

        @media (max-width: 960px) {
            .inventory-split-grid,
            .inventory-grid-2 {
                grid-template-columns: 1fr;
            }

            .chart-panel {
                border-left: 0;
                border-top: 1px solid #e5edf7;
            }
        }
    </style>
@endsection

@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.inventory-tab').forEach(function (tabButton) {
                tabButton.addEventListener('click', function () {
                    var target = tabButton.getAttribute('data-tab-target');

                    document.querySelectorAll('.inventory-tab').forEach(function (button) {
                        button.classList.remove('active');
                    });
                    document.querySelectorAll('.inventory-tab-panel').forEach(function (panel) {
                        panel.classList.remove('active');
                    });

                    tabButton.classList.add('active');
                    document.getElementById(target).classList.add('active');
                });
            });

            var transactionsContext = document.getElementById('transactionsChart');
            if (transactionsContext) {
                new Chart(transactionsContext, {
                    type: 'line',
                    data: {
                        labels: @json($categoryChartLabels),
                        datasets: [
                            {
                                label: 'Sales',
                                data: @json($categorySalesValues),
                                borderColor: '#9bd1f5',
                                backgroundColor: 'rgba(155, 209, 245, 0.18)',
                                tension: 0.3
                            },
                            {
                                label: 'Purchase',
                                data: @json($categoryPurchaseValues),
                                borderColor: '#c6e3b6',
                                backgroundColor: 'rgba(198, 227, 182, 0.16)',
                                tension: 0.3
                            },
                            {
                                label: 'Wastage',
                                data: @json($categoryWastageValues),
                                borderColor: '#f59e0b',
                                backgroundColor: 'rgba(245, 158, 11, 0.16)',
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            var purchaseContext = document.getElementById('purchaseChart');
            if (purchaseContext) {
                new Chart(purchaseContext, {
                    type: 'line',
                    data: {
                        labels: @json(array_keys($branchPurchaseMatrix)),
                        datasets: @json($purchaseChartDatasets)
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            var divisionContext = document.getElementById('divisionChart');
            if (divisionContext) {
                new Chart(divisionContext, {
                    type: 'bar',
                    data: {
                        labels: @json($divisionLabels),
                        datasets: [{
                            label: 'Stock Value',
                            data: @json($divisionValues),
                            backgroundColor: '#93c5fd'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            var groupContext = document.getElementById('groupChart');
            if (groupContext) {
                new Chart(groupContext, {
                    type: 'bar',
                    data: {
                        labels: @json($groupLabels),
                        datasets: [{
                            label: 'Items Count',
                            data: @json($groupValues),
                            backgroundColor: '#c7efc7'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            var locationContext = document.getElementById('locationChart');
            if (locationContext) {
                new Chart(locationContext, {
                    type: 'doughnut',
                    data: {
                        labels: @json($locationLabels),
                        datasets: [{
                            data: @json($locationValues),
                            backgroundColor: ['#9bd1f5', '#c7efc7', '#ffd49a', '#f79a8e', '#c4b5fd', '#fde68a']
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }

            var adjustmentsContext = document.getElementById('adjustmentsChart');
            if (adjustmentsContext) {
                new Chart(adjustmentsContext, {
                    type: 'line',
                    data: {
                        labels: @json($adjustmentDates),
                        datasets: [{
                            label: 'Adjustments',
                            data: @json($adjustmentValues),
                            borderColor: '#60a5fa',
                            backgroundColor: 'rgba(96, 165, 250, 0.14)',
                            fill: true,
                            tension: 0.25
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        });
    </script>
@endsection
