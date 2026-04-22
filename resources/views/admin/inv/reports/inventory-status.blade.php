@extends('layouts.admin')

@section('title', 'Inventory Reports')
@section('page-title', 'Inventory Reports')

@section('styles')
<style>
  .container-fluid { width:100%; padding:2.5rem; box-sizing:border-box; }
  .ir-page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; gap:1rem; }
  .ir-page-header h3 { margin:0; font-weight:700; font-size:1.5rem; }
  .ir-page-header small { color:#6c757d; }
  .ir-wrap { background:transparent; }
  .ir-grid { display:grid; grid-template-columns:280px 1fr; gap:2rem; align-items:start; }
  .ir-card { border:1px solid #dee2e6; border-radius:.5rem; box-shadow:0 .25rem .5rem rgba(0,0,0,.05); background:#fff; overflow:hidden; }
  .ir-card-header { padding:1.25rem 1.5rem; background:#f8f9fa; border-bottom:1px solid #dee2e6; font-weight:600; }
  .ir-card-body { padding:1.5rem; }
  .ir-menu h5 { margin:0 0 .75rem; font-size:.95rem; color:#495057; }
  .ir-link { display:block; margin:0 0 .45rem; padding:.75rem .9rem; border-radius:.375rem; text-decoration:none; color:#212529; border:1px solid transparent; transition:all .15s ease-in-out; }
  .ir-link:hover { background:#f8f9fa; border-color:#dee2e6; }
  .ir-link.active { background:#e7f1ff; border-color:#b6d4fe; color:#0d6efd; font-weight:600; }
  .ir-head { display:flex; justify-content:space-between; gap:1rem; align-items:flex-start; margin-bottom:1.5rem; }
  .ir-head h3 { margin:0; font-size:1.35rem; font-weight:700; }
  .ir-head p { margin:.35rem 0 0; color:#6c757d; }
  .ir-brand { padding:.55rem .85rem; border:1px solid #cfe2ff; background:#f8fbff; color:#0d6efd; border-radius:.375rem; font-size:.875rem; font-weight:600; }
  .ir-filter { display:grid; grid-template-columns:repeat(6, minmax(0,1fr)); gap:1rem; margin-bottom:1.5rem; }
  .ir-select, .ir-input { width:100%; border:1px solid #ced4da; border-radius:.375rem; padding:.5rem .875rem; background:#fff; font-size:1rem; color:#495057; }
  .ir-select:focus, .ir-input:focus { outline:0; border-color:#80bdff; box-shadow:0 0 0 .2rem rgba(0,123,255,.25); }
  .ir-actions { display:flex; gap:.5rem; flex-wrap:wrap; }
  .ir-btn { border:1px solid transparent; background:#007bff; color:#fff; border-radius:.375rem; padding:.5rem 1rem; font-weight:500; text-decoration:none; display:inline-flex; align-items:center; justify-content:center; transition:all .15s ease-in-out; }
  .ir-btn:hover { background:#0056b3; color:#fff; }
  .ir-btn.alt { background:#f8f9fa; color:#212529; border-color:#ced4da; }
  .ir-btn.alt:hover { background:#e2e6ea; color:#212529; }
  .ir-stats { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:1rem; margin:1.5rem 0; }
  .ir-stat { border:1px solid #dee2e6; border-radius:.5rem; padding:1.25rem; background:#fff; box-shadow:0 .25rem .5rem rgba(0,0,0,.04); }
  .ir-stat .label { font-size:.875rem; color:#6c757d; margin-bottom:.5rem; }
  .ir-stat .value { font-size:1.6rem; font-weight:700; color:#212529; }
  .ir-table-wrap { border:1px solid #dee2e6; border-radius:.5rem; overflow:auto; }
  .ir-table { width:100%; border-collapse:collapse; background:#fff; }
  .ir-table th, .ir-table td { border-bottom:1px solid #e9ecef; padding:.85rem .75rem; text-align:left; font-size:.92rem; vertical-align:top; }
  .ir-table th { background:#f8f9fa; white-space:nowrap; font-weight:600; color:#495057; }
  .ir-muted { color:#6c757d; }
  .ir-badge { display:inline-block; padding:.25rem .6rem; border-radius:999px; font-size:.75rem; font-weight:700; }
  .ir-badge.ok { background:#dcfce7; color:#166534; }
  .ir-badge.low { background:#fef3c7; color:#92400e; }
  .ir-badge.out { background:#fee2e2; color:#991b1b; }
  .ir-foot { margin-top:1rem; }
  @media (max-width: 1100px) { .ir-grid { grid-template-columns:1fr; } .ir-filter, .ir-stats { grid-template-columns:1fr 1fr; } }
  @media (max-width: 700px) { .container-fluid { padding:1rem; } .ir-filter, .ir-stats { grid-template-columns:1fr; } .ir-head, .ir-page-header { flex-direction:column; align-items:flex-start; } }
</style>
@endsection

@section('content')
@php
  $reportLabels = [
    'stock_status' => 'Stock Status by Item',
    'purchase_list' => 'List of Purchases',
    'purchase_details' => 'Purchase with All Details',
    'division_list' => 'List of Inventory Divisions',
    'group_list' => 'List of Inventory Groups',
    'item_list' => 'List of Inventory Items',
    'supplier_list' => 'List of Suppliers',
    'sales_items_without_recipe' => 'Sales Items Without Recipe',
    'inventory_history' => 'Inventory History',
    'inventory_worksheet' => 'Inventory Work Sheet',
    'stock_movement_supplier' => 'Stock Movement by Supplier',
  ];
  $currentReportLabel = $reportLabels[$report] ?? 'Inventory Report';
  $normalizedRows = collect($tableData ?? [])->map(function ($row) {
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
  $columns = $normalizedRows->isNotEmpty() ? array_keys((array) $normalizedRows->first()) : [];
  $useDateFilter = in_array($report, ['purchase_list', 'purchase_details', 'inventory_history', 'stock_movement_supplier']);
  $useSupplierFilter = in_array($report, ['purchase_list', 'purchase_details', 'stock_movement_supplier']);
@endphp
<div class="container-fluid">
  <div class="ir-page-header">
    <div>
      <h3>Inventory Reports</h3>
      <small>Same visual style as Company Info, with inventory-focused reporting tools.</small>
    </div>
    <div class="ir-brand">Brand: {{ $selectedBrand?->name ?? 'All Brands' }}</div>
  </div>
  <div class="ir-wrap">
    <div class="ir-grid">
      <aside class="ir-menu ir-card">
        <div class="ir-card-header">Inventory Reports</div>
        <div class="ir-card-body">
          <h5>Available Reports</h5>
          @foreach($reportLabels as $key => $label)
            <a class="ir-link {{ $report === $key ? 'active' : '' }}" href="{{ route('admin.reports.inventory-status', array_merge(request()->query(), ['report' => $key])) }}">{{ $label }}</a>
          @endforeach
        </div>
      </aside>

      <section class="ir-main ir-card">
        <div class="ir-card-body">
        <div class="ir-head">
          <div>
            <h3>{{ $currentReportLabel }}</h3>
            <p>Inventory reporting follows the selected brand and can be narrowed by branch and the filters below.</p>
          </div>
        </div>

        <form method="GET" action="{{ route('admin.reports.inventory-status') }}" class="ir-filter">
          <input type="hidden" name="report" value="{{ $report }}">
          @if($brandId)
            <input type="hidden" name="brand_id" value="{{ $brandId }}">
          @endif
          <select class="ir-select" name="branch_id">
            <option value="">All Branches</option>
            @foreach($branches as $branch)
              <option value="{{ $branch->id }}" {{ (string) $branchId === (string) $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
            @endforeach
          </select>

          @if($report === 'stock_status' || $report === 'item_list' || $report === 'inventory_worksheet')
            <select class="ir-select" name="category_id">
              <option value="">All Categories</option>
              @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ (string) $categoryId === (string) $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
              @endforeach
            </select>
            <select class="ir-select" name="location_id">
              <option value="">All Locations</option>
              @foreach($locations as $location)
                <option value="{{ $location->id }}" {{ (string) $locationId === (string) $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
              @endforeach
            </select>
          @endif

          @if($report === 'stock_status')
            <select class="ir-select" name="stock_status">
              <option value="">All Stock Status</option>
              <option value="in_stock" {{ $stockStatus === 'in_stock' ? 'selected' : '' }}>In Stock</option>
              <option value="low_stock" {{ $stockStatus === 'low_stock' ? 'selected' : '' }}>Low Stock</option>
              <option value="out_of_stock" {{ $stockStatus === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
            </select>
            <select class="ir-select" name="sort_by">
              <option value="stock_asc" {{ $sortBy === 'stock_asc' ? 'selected' : '' }}>Stock Asc</option>
              <option value="stock_desc" {{ $sortBy === 'stock_desc' ? 'selected' : '' }}>Stock Desc</option>
              <option value="value_desc" {{ $sortBy === 'value_desc' ? 'selected' : '' }}>Highest Value</option>
              <option value="name_asc" {{ $sortBy === 'name_asc' ? 'selected' : '' }}>Name A-Z</option>
            </select>
          @endif

          @if($useSupplierFilter)
            <select class="ir-select" name="supplier_id">
              <option value="">All Suppliers</option>
              @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" {{ (string) $supplierId === (string) $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}</option>
              @endforeach
            </select>
          @endif

          @if($useDateFilter)
            <input class="ir-input" type="date" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
            <input class="ir-input" type="date" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
          @endif

          <div class="ir-actions">
            <button class="ir-btn" type="submit">Apply</button>
            <a class="ir-btn alt" href="{{ route('admin.reports.inventory-status', ['report' => $report, 'brand_id' => $brandId]) }}">Reset</a>
            @if($report === 'stock_status')
              <a class="ir-btn alt" href="{{ route('admin.reports.inventory-status.excel', request()->query()) }}">Export Excel</a>
              <a class="ir-btn alt" href="{{ route('admin.reports.inventory-status.pdf', request()->query()) }}">Export PDF</a>
            @endif
          </div>
        </form>

        @if(!empty($summaryCards))
          <div class="ir-stats" style="grid-template-columns:repeat({{ max(1, min(4, count($summaryCards))) }}, minmax(0,1fr));">
            @foreach($summaryCards as $card)
              <div class="ir-stat">
                <div class="label">{{ $card['label'] }}</div>
                <div class="value">{{ $card['value'] }}</div>
              </div>
            @endforeach
          </div>
        @endif

        @if($report === 'stock_status')
          <div class="ir-table-wrap">
            <table class="ir-table">
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Branch</th>
                  <th>Category</th>
                  <th>Location</th>
                  <th>Stock</th>
                  <th>Min Stock</th>
                  <th>Status</th>
                  <th>Cost</th>
                  <th>Value</th>
                </tr>
              </thead>
              <tbody>
                @forelse($inventoryData as $item)
                  @php
                    $statusClass = 'ok';
                    $statusLabel = 'In Stock';
                    if ((float) $item->current_stock <= 0) {
                        $statusClass = 'out';
                        $statusLabel = 'Out of Stock';
                    } elseif ((float) $item->current_stock <= (float) ($item->minimum_stock ?? 0)) {
                        $statusClass = 'low';
                        $statusLabel = 'Low Stock';
                    }
                    $itemValue = (float) $item->current_stock * (float) $item->cost_price;
                  @endphp
                  <tr>
                    <td><div><strong>{{ $item->name }}</strong></div><div class="ir-muted">{{ $item->code ?: 'No code' }}</div></td>
                    <td>{{ $item->branch?->name ?? $item->location?->branch?->name ?? '-' }}</td>
                    <td>{{ $item->category?->name ?? '-' }}</td>
                    <td>{{ $item->location?->name ?? '-' }}</td>
                    <td>{{ number_format((float) $item->current_stock, 2) }} {{ $item->stockUnit?->symbol ?? '' }}</td>
                    <td>{{ number_format((float) ($item->minimum_stock ?? 0), 2) }}</td>
                    <td><span class="ir-badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                    <td>{{ number_format((float) $item->cost_price, 2) }}</td>
                    <td>{{ number_format($itemValue, 2) }}</td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="ir-muted">No inventory data found for the current brand and filters.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="ir-foot">{{ $inventoryData->appends(request()->query())->links() }}</div>
        @else
          <div class="ir-table-wrap">
            <table class="ir-table">
              <thead>
                <tr>
                  @forelse($columns as $column)
                    <th>{{ ucwords(str_replace('_', ' ', $column)) }}</th>
                  @empty
                    <th>Report Data</th>
                  @endforelse
                </tr>
              </thead>
              <tbody>
                @forelse($normalizedRows as $row)
                  <tr>
                    @foreach($row as $value)
                      @php
                        $displayValue = $value;
                        if (is_array($displayValue) || is_object($displayValue)) {
                            $displayValue = json_encode($displayValue, JSON_UNESCAPED_UNICODE);
                        } elseif (is_bool($displayValue)) {
                            $displayValue = $displayValue ? 'Yes' : 'No';
                        } elseif ($displayValue === null || $displayValue === '') {
                            $displayValue = '-';
                        } elseif (is_numeric($displayValue)) {
                            $displayValue = number_format((float) $displayValue, 2);
                        }
                      @endphp
                      <td>{{ $displayValue }}</td>
                    @endforeach
                  </tr>
                @empty
                  <tr><td colspan="{{ max(1, count($columns)) }}" class="ir-muted">No data found for this report and the current filters.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        @endif
        </div>
      </section>
    </div>
  </div>
</div>
@endsection
