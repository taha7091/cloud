@extends('layouts.admin')

@section('title', 'Stock Management Dashboard')

@section('styles')
<style>
    .dashboard-container {
        padding: 20px;
        max-width: 1400px;
        margin: 0 auto;
    }

    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .page-header h1 {
        font-size: 28px;
        font-weight: 700;
        color: #2d3748;
        margin: 0;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .stat-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .stat-card-title {
        font-size: 14px;
        font-weight: 600;
        color: #718096;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stat-card-icon {
        width: 50px;
        height: 50px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }

    .stat-card-value {
        font-size: 32px;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 5px;
    }

    .stat-card-description {
        font-size: 13px;
        color: #a0aec0;
    }

    .charts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .chart-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }

    .chart-card-title {
        font-size: 18px;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }

    .chart-container {
        position: relative;
        height: 350px;
    }

    .table-card {
        background: white;
        border-radius: 15px;
        padding: 25px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    .table-card-title {
        font-size: 18px;
        font-weight: 700;
        color: #2d3748;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid #e2e8f0;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    thead {
        background: #f7fafc;
    }

    th {
        padding: 12px 15px;
        text-align: left;
        font-size: 13px;
        font-weight: 600;
        color: #4a5568;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e2e8f0;
    }

    td {
        padding: 12px 15px;
        border-bottom: 1px solid #e2e8f0;
        color: #2d3748;
    }

    tbody tr:hover {
        background: #f7fafc;
    }

    .text-end {
        text-align: right;
    }

    .btn {
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-block;
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
</style>
@endsection

@section('content')
<div class="dashboard-container">
    <div class="page-header">
        <h1>📊 Stock Management Dashboard</h1>
        <a href="{{ route('admin.inventory-items.index') }}" class="btn btn-primary">Manage Items</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <!-- Summary Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-title">Total Items</div>
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">📦</div>
            </div>
            <div class="stat-card-value">{{ number_format($totalItems) }}</div>
            <div class="stat-card-description">All inventory items</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-title">Active Items</div>
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">✅</div>
            </div>
            <div class="stat-card-value">{{ number_format($activeItems) }}</div>
            <div class="stat-card-description">Currently active</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-title">Low Stock</div>
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #fa709a, #fee140);">⚠️</div>
            </div>
            <div class="stat-card-value">{{ number_format($lowStockItems) }}</div>
            <div class="stat-card-description">Below minimum level</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-title">Out of Stock</div>
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">❌</div>
            </div>
            <div class="stat-card-value">{{ number_format($outOfStockItems) }}</div>
            <div class="stat-card-description">Zero quantity</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-header">
                <div class="stat-card-title">Total Value</div>
                <div class="stat-card-icon" style="background: linear-gradient(135deg, #4facfe, #00f2fe);">💰</div>
            </div>
            <div class="stat-card-value">${{ number_format($totalInventoryValue, 2) }}</div>
            <div class="stat-card-description">Current inventory value</div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-grid">
        <!-- Stock by Category Chart -->
        <div class="chart-card">
            <div class="chart-card-title">Stock Value by Category</div>
            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <!-- Stock by Division Chart -->
        <div class="chart-card">
            <div class="chart-card-title">Stock Value by Division</div>
            <div class="chart-container">
                <canvas id="divisionChart"></canvas>
            </div>
        </div>

        <!-- Stock by Group Chart -->
        <div class="chart-card">
            <div class="chart-card-title">Items Count by Group</div>
            <div class="chart-container">
                <canvas id="groupChart"></canvas>
            </div>
        </div>

        <!-- Stock by Location Chart -->
        <div class="chart-card">
            <div class="chart-card-title">Stock Value by Location</div>
            <div class="chart-container">
                <canvas id="locationChart"></canvas>
            </div>
        </div>

        <!-- Recent Adjustments Trend -->
        <div class="chart-card">
            <div class="chart-card-title">Stock Adjustments (Last 30 Days)</div>
            <div class="chart-container">
                <canvas id="adjustmentsChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Top Items by Value Table -->
    <div class="table-card">
        <div class="table-card-title">Top 10 Items by Value</div>
        <table>
            <thead>
                <tr>
                    <th>Item Name</th>
                    <th class="text-end">Current Stock</th>
                    <th class="text-end">Cost Price</th>
                    <th class="text-end">Total Value</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topItemsByValue as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td class="text-end">{{ number_format($item->current_stock, 2) }} {{ $item->stockUnit ? $item->stockUnit->name : '' }}</td>
                    <td class="text-end">${{ number_format($item->cost_price, 2) }}</td>
                    <td class="text-end">${{ number_format($item->total_value, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="text-align: center; padding: 30px; color: #a0aec0;">
                        No items found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Category Chart
    const categoryCtx = document.getElementById('categoryChart').getContext('2d');
    new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
            labels: @json($categoryLabels),
            datasets: [{
                data: @json($categoryValues),
                backgroundColor: [
                    '#667eea', '#764ba2', '#f093fb', '#f5576c',
                    '#4facfe', '#00f2fe', '#43e97b', '#38f9d7',
                    '#fa709a', '#fee140', '#a8edea', '#fed6e3'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                }
            }
        }
    });

    // Division Chart
    const divisionCtx = document.getElementById('divisionChart').getContext('2d');
    new Chart(divisionCtx, {
        type: 'pie',
        data: {
            labels: @json($divisionLabels),
            datasets: [{
                data: @json($divisionValues),
                backgroundColor: [
                    '#667eea', '#764ba2', '#f093fb', '#f5576c',
                    '#4facfe', '#00f2fe', '#43e97b', '#38f9d7'
                ],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                }
            }
        }
    });

    // Group Chart
    const groupCtx = document.getElementById('groupChart').getContext('2d');
    new Chart(groupCtx, {
        type: 'bar',
        data: {
            labels: @json($groupLabels),
            datasets: [{
                label: 'Item Count',
                data: @json($groupValues),
                backgroundColor: '#667eea',
                borderColor: '#5a67d8',
                borderWidth: 1,
                borderRadius: 4,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });

    // Location Chart
    const locationCtx = document.getElementById('locationChart').getContext('2d');
    new Chart(locationCtx, {
        type: 'horizontalBar',
        data: {
            labels: @json($locationLabels),
            datasets: [{
                label: 'Stock Value ($)',
                data: @json($locationValues),
                backgroundColor: '#43e97b',
                borderColor: '#38b46b',
                borderWidth: 1,
                borderRadius: 4,
                borderSkipped: false
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                y: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });

    // Adjustments Chart
    const adjustmentsCtx = document.getElementById('adjustmentsChart').getContext('2d');
    new Chart(adjustmentsCtx, {
        type: 'line',
        data: {
            labels: @json($adjustmentDates),
            datasets: [{
                label: 'Stock Adjustments',
                data: @json($adjustmentValues),
                borderColor: '#f5576c',
                backgroundColor: 'rgba(245, 87, 108, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#f5576c',
                pointBorderColor: '#ffffff',
                pointBorderWidth: 2,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>
@endsection

