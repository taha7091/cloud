@extends('layouts.admin')

@section('title', 'Cloud Reports')
@section('page-title', 'Cloud Reports')

@section('styles')
<style>
  .cr-wrap { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:16px; }
  .cr-grid { display:grid; grid-template-columns:260px 1fr; gap:14px; }
  .cr-menu { border:1px solid #e5e7eb; border-radius:8px; background:#fafafa; padding:12px; }
  .cr-menu h5 { margin:10px 0 6px; font-size:13px; color:#1f2937; }
  .cr-link { display:block; margin:4px 0; padding:7px 9px; border-radius:6px; text-decoration:none; color:#111827; border:1px solid transparent; }
  .cr-link.active { background:#eff6ff; border-color:#93c5fd; color:#1d4ed8; font-weight:600; }
  .cr-main { border:1px solid #e5e7eb; border-radius:8px; padding:12px; }
  .cr-filter { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; margin-bottom:12px; }
  .cr-input, .cr-select { width:100%; border:1px solid #d1d5db; border-radius:6px; padding:8px 10px; }
  .cr-btn { border:1px solid #2563eb; background:#2563eb; color:#fff; border-radius:6px; padding:8px 10px; font-weight:600; }
  .cr-export { display:flex; gap:8px; margin-bottom:10px; flex-wrap:wrap; }
  .cr-export a { display:inline-block; padding:7px 10px; border-radius:6px; text-decoration:none; font-size:12px; font-weight:600; border:1px solid #d1d5db; color:#111827; background:#fff; }
  .cr-export a:hover { background:#f3f4f6; }
  .cr-table { width:100%; border-collapse:collapse; }
  .cr-table th, .cr-table td { border-bottom:1px solid #e5e7eb; padding:8px; text-align:left; font-size:13px; }
  .cr-table th { background:#f9fafb; }
  .cr-summary { margin:10px 0; padding:10px; border:1px solid #e5e7eb; border-radius:8px; background:#f9fafb; }
  @media (max-width: 1000px) { .cr-grid { grid-template-columns:1fr; } .cr-filter { grid-template-columns:1fr 1fr; } }
</style>
@endsection

@section('content')
@php
  $normalizedRows = collect($tableData)->map(function ($row) {
      if ($row instanceof \Illuminate\Database\Eloquent\Model) {
          return $row->toArray();
      }
      if ($row instanceof \JsonSerializable) {
          return (array) $row->jsonSerialize();
      }
      if (is_object($row)) {
          return get_object_vars($row);
      }
      return (array) $row;
  });
  $columns = $normalizedRows->isNotEmpty() ? array_keys((array) $normalizedRows->first()) : ['No Data'];
  $rawIdentifierColumns = ['invoice_no', 'pos_receipt', 'sale_number'];
@endphp
<div class="container-fluid">
  <div class="cr-wrap">
    <div class="cr-grid">
      <aside class="cr-menu">
        <h5>Sales Reports</h5>
        <a class="cr-link {{ $report==='daily_sales' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'daily_sales'])) }}">Daily Sales</a>
        <a class="cr-link {{ $report==='weekly_sales' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'weekly_sales'])) }}">Weekly Sales</a>
        <a class="cr-link {{ $report==='monthly_sales' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'monthly_sales'])) }}">Monthly Sales</a>
        <a class="cr-link {{ $report==='sales_growth' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'sales_growth'])) }}">Sales Growth</a>
        <a class="cr-link {{ $report==='sales_by_item' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'sales_by_item'])) }}">Sales by Item</a>
        <a class="cr-link {{ $report==='sales_by_category' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'sales_by_category'])) }}">Sales by Category</a>
        <a class="cr-link {{ $report==='sales_by_branch' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'sales_by_branch'])) }}">Sales by Branch</a>
        <a class="cr-link {{ $report==='hourly_sales' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'hourly_sales'])) }}">Hourly Sales</a>
        <h5>Financial Reports</h5>
        <a class="cr-link {{ $report==='tax_summary' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'tax_summary'])) }}">Tax Summary</a>
        <a class="cr-link {{ $report==='payment_method' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'payment_method'])) }}">Payment Method</a>
        <h5>Staff Reports</h5>
        <a class="cr-link {{ $report==='cashier_sales' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'cashier_sales'])) }}">Cashier Sales</a>
        <h5>Product Reports</h5>
        <a class="cr-link {{ $report==='top_products' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'top_products'])) }}">Top Selling Products</a>
        <a class="cr-link {{ $report==='product_profit' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'product_profit'])) }}">Product Profit</a>
        <a class="cr-link {{ $report==='slow_moving_products' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'slow_moving_products'])) }}">Slow Moving Products</a>
        <a class="cr-link {{ $report==='unsold_products' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'unsold_products'])) }}">Unsold Products</a>
<a class="cr-link {{ $report==='refunds' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'refunds'])) }}">Refund / Return</a>
<h5>Department Reports</h5>
        <a class="cr-link {{ $report==='sales_by_department' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'sales_by_department'])) }}">Sales by Department</a>
        <a class="cr-link {{ $report==='sales_item_list' ? 'active' : '' }}" href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => 'sales_item_list'])) }}">Sales Item List</a>
      </aside>

<section class="cr-main">
        <form method="GET" action="{{ route('admin.reports.cloud') }}" class="cr-filter">
          <input type="hidden" name="report" value="{{ $report }}">
          <input type="hidden" name="date_range" value="{{ request('date_range') ?: 'eod_date' }}">
          <select class="cr-select" name="branch_id">
            <option value="">All Branches</option>
            @foreach($branches as $branch)
              <option value="{{ $branch->id }}" {{ (string)$branchId === (string)$branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
            @endforeach
          </select>
          <select class="cr-select" name="date_range" onchange="this.form.submit()">
            <option value="eod_date" {{ request('date_range') === 'eod_date' ? 'selected' : '' }}>Today</option>
            <option value="yesterday" {{ request('date_range') === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
            <option value="last_week" {{ request('date_range') === 'last_week' ? 'selected' : '' }}>Last Week</option>
            <option value="last_month" {{ request('date_range') === 'last_month' ? 'selected' : '' }}>Last Month</option>
            <option value="this_month" {{ request('date_range') === 'this_month' ? 'selected' : '' }}>This Month</option>
            <option value="1st_quarter" {{ request('date_range') === '1st_quarter' ? 'selected' : '' }}>Q1 (Jan-Mar)</option>
            <option value="2nd_quarter" {{ request('date_range') === '2nd_quarter' ? 'selected' : '' }}>Q2 (Apr-Jun)</option>
            <option value="3rd_quarter" {{ request('date_range') === '3rd_quarter' ? 'selected' : '' }}>Q3 (Jul-Sep)</option>
            <option value="4th_quarter" {{ request('date_range') === '4th_quarter' ? 'selected' : '' }}>Q4 (Oct-Dec)</option>
            <option value="this_year" {{ request('date_range') === 'this_year' ? 'selected' : '' }}>This Year</option>
            <option value="last_year" {{ request('date_range') === 'last_year' ? 'selected' : '' }}>Last Year</option>
            <option value="custom" {{ (request('date_range') === 'custom' || !request('date_range')) ? 'selected' : '' }}>Custom</option>
          </select>
          <input class="cr-input" type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
          <input class="cr-input" type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
          <button class="cr-btn" type="submit">Apply</button>
        </form>
        <div class="cr-export">
          <a href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => $report, 'export' => 'pdf'])) }}">Export PDF</a>
          <a href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => $report, 'export' => 'csv'])) }}">Export CSV</a>
          <a href="{{ route('admin.reports.cloud', array_merge(request()->query(), ['report' => $report, 'export' => 'excel'])) }}">Export Excel</a>
        </div>

@if(!empty($summary))
          <div class="cr-summary">
            @if(isset($summary['pos_refunds_synced']))
              <div>POS App Refunds Synced to Cloud: {{ $summary['pos_refunds_synced'] }}</div>
              <div>Total Refunds: {{ $summary['total_refunds'] }}</div>
              <div>Total Refund Amount: {{ $baseSymbol }}{{ number_format($summary['total_refund_amount'] ?? 0, 2) }}</div>
            @else
              <div>Total Sales: {{ $baseSymbol }}{{ number_format($summary['total_sales'] ?? 0, 2) }}</div>
              <div>Total Tax Collected: {{ $baseSymbol }}{{ number_format($summary['total_tax_collected'] ?? 0, 2) }}</div>
              <div>Net Revenue: {{ $baseSymbol }}{{ number_format($summary['net_revenue'] ?? 0, 2) }}</div>
            @endif
          </div>
        @endif

        <div style="overflow:auto;">
          <table class="cr-table">
            <thead>
            <tr>
              @foreach($columns as $col)
                <th>{{ ucwords(str_replace('_', ' ', $col)) }}</th>
              @endforeach
            </tr>
            </thead>
            <tbody>
            @forelse($normalizedRows as $row)
              <tr>
                @foreach($row as $col => $value)
                  @php
                    $displayValue = $value;
                    if (is_array($displayValue) || is_object($displayValue)) {
                        $displayValue = json_encode($displayValue, JSON_UNESCAPED_UNICODE);
                    } elseif (is_bool($displayValue)) {
                        $displayValue = $displayValue ? 'Yes' : 'No';
                    } elseif ($displayValue === null) {
                        $displayValue = '';
                    } elseif (in_array($col, $rawIdentifierColumns, true)) {
                        $displayValue = (string) $displayValue;
                    } elseif (is_numeric($displayValue)) {
                        $displayValue = number_format((float) $displayValue, 2);
                    }
                  @endphp
                  <td>{{ $displayValue }}</td>
                @endforeach
              </tr>
            @empty
              <tr><td colspan="20">No data found for selected filters.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</div>
@endsection
