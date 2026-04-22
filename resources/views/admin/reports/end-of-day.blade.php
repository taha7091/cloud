@extends('layouts.admin')

@section('title', 'End of Day Reports')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-calendar-day mr-2"></i>
                        End of Day Historical Sales
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-tool" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Filter Section -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-filter mr-2"></i>
                                Filter Options
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('admin.reports.end-of-day') }}" class="row g-3">
                                <div class="col-md-3">
                                    <label for="days" class="form-label">Time Period</label>
                                    <select name="days" id="days" class="form-control">
                                        <option value="7" {{ request('days') == '7' ? 'selected' : '' }}>Last 7 Days</option>
                                        <option value="30" {{ request('days') == '30' || !request('days') ? 'selected' : '' }}>Last 30 Days</option>
                                        <option value="90" {{ request('days') == '90' ? 'selected' : '' }}>Last 90 Days</option>
                                        <option value="all" {{ request('days') == 'all' ? 'selected' : '' }}>All Time</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="start_date" class="form-label">Start Date</label>
                                    <input type="date" name="start_date" id="start_date" class="form-control"
                                           value="{{ request('start_date') }}">
                                </div>
                                <div class="col-md-3">
                                    <label for="end_date" class="form-label">End Date</label>
                                    <input type="date" name="end_date" id="end_date" class="form-control"
                                           value="{{ request('end_date') }}">
                                </div>
                                <div class="col-md-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary mr-2">
                                        <i class="fas fa-search mr-1"></i>
                                        Apply Filters
                                    </button>
                                    <a href="{{ route('admin.reports.end-of-day') }}" class="btn btn-secondary">
                                        <i class="fas fa-times mr-1"></i>
                                        Clear
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    @if($historicalSales->count() > 0)
                        <!-- Summary Statistics -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="small-box bg-info">
                                    <div class="inner">
                                        <h3>{{ $historicalSales->sum('total_sales') }}</h3>
                                        <p>Total Transactions</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-shopping-cart"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="small-box bg-success">
                                    <div class="inner">
                                        <h3>{{ $baseSymbol }}{{ number_format($historicalSales->sum('total_amount'), 2) }}</h3>
                                        <p>Total Revenue</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-dollar-sign"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="small-box bg-warning">
                                    <div class="inner">
                                        <h3>{{ $historicalSales->sum('total_items_sold') }}</h3>
                                        <p>Total Items Sold</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-boxes"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="small-box bg-danger">
                                    <div class="inner">
                                        <h3>{{ $baseSymbol }}{{ number_format($historicalSales->avg('average_sale'), 2) }}</h3>
                                        <p>Average Sale</p>
                                    </div>
                                    <div class="icon">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Daily Sales List -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    Daily Sales Breakdown
                                </h5>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-striped mb-0">
                                        <thead class="bg-light">
                                            <tr>
                                                <th>Date</th>
                                                <th>Transactions</th>
                                                <th>Revenue</th>
                                                <th>Items Sold</th>
                                                <th>Average Sale</th>
                                                <th>Payment Methods</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($historicalSales as $day)
                                            <tr>
                                                <td>
                                                    <strong>{{ \Carbon\Carbon::parse($day['date'])->format('M j, Y') }}</strong>
                                                    <br>
                                                    <small class="text-muted">{{ \Carbon\Carbon::parse($day['date'])->format('l') }}</small>
                                                </td>
                                                <td>
                                                    <span class="badge badge-primary">{{ $day['total_sales'] }}</span>
                                                </td>
                                                <td>
                                                    <strong class="text-success">{{ $baseSymbol }}{{ number_format($day['total_amount'], 2) }}</strong>
                                                </td>
                                                <td>{{ $day['total_items_sold'] }}</td>
                                                <td>{{ $baseSymbol }}{{ number_format($day['average_sale'], 2) }}</td>
                                                <td>
                                                    @if(count($day['payment_methods']) > 0)
                                                        @foreach($day['payment_methods'] as $method => $amount)
                                                            <span class="badge badge-secondary mr-1">
                                                                {{ ucfirst($method) }}: {{ $baseSymbol }}{{ number_format($amount, 2) }}
                                                            </span>
                                                        @endforeach
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- No Data Message -->
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-chart-line fa-4x text-muted mb-3"></i>
                                <h4>No Sales Data Found</h4>
                                <p class="text-muted">There are no sales records for the selected time period.</p>
                                <a href="{{ route('admin.reports.end-of-day') }}?days=all" class="btn btn-primary">
                                    <i class="fas fa-search mr-1"></i>
                                    View All Time Data
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Auto-submit form when date inputs change
    $('#start_date, #end_date').change(function() {
        if ($('#start_date').val() && $('#end_date').val()) {
            $('#days').val(''); // Clear days filter when using custom dates
            $('form').submit();
        }
    });

    // Clear date inputs when days filter changes
    $('#days').change(function() {
        if ($(this).val() !== '') {
            $('#start_date, #end_date').val('');
        }
    });
});
</script>
@endsection
