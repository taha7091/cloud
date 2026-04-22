@extends('layouts.admin')

@section('title', 'Sales Dashboard')
@section('page-title', 'Sales Dashboard')

@php
    $user = Auth::user();
    $today = now();
    $todayLabel = $today->format('l, F j, Y');
    $isMaster = $user->isMasterAdmin();
    $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
    $selectedBrand = $user->selectedBrand;
    $selectedBranchId = request('branch_id');

    if ($isMaster) {
        $branches = \App\Models\Branch::query()
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $selectedBranchId = $branches->contains('id', (int) $selectedBranchId) ? (int) $selectedBranchId : null;

        $salesBaseQuery = \App\Models\Sale::query()
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->whereHas('branch', function ($branchQuery) use ($selectedBrandId) {
                    $branchQuery->where('brand_id', $selectedBrandId);
                });
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('branch_id', $selectedBranchId);
            });
        $itemsBaseQuery = \App\Models\SaleItem::query()
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->whereHas('sale.branch', function ($branchQuery) use ($selectedBrandId) {
                    $branchQuery->where('brand_id', $selectedBrandId);
                });
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->whereHas('sale', function ($saleQuery) use ($selectedBranchId) {
                    $saleQuery->where('branch_id', $selectedBranchId);
                });
            });
        $recentSales = \App\Models\Sale::with(['branch', 'user'])->latest()->take(8)->get();
        $recentSales = $recentSales
            ->when($selectedBrandId, function ($collection) use ($selectedBrandId) {
                return $collection->filter(fn($sale) => optional($sale->branch)->brand_id == $selectedBrandId);
            })
            ->when($selectedBranchId, function ($collection) use ($selectedBranchId) {
                return $collection->filter(fn($sale) => (int) $sale->branch_id === (int) $selectedBranchId);
            })
            ->take(8);
        $topLocations = \App\Models\Branch::select('branches.id', 'branches.name')
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('id', $selectedBranchId);
            })
            ->withCount(['sales as sales_count' => function ($query) {
                $query->whereDate('created_at', today());
            }])
            ->withSum(['sales as sales_total' => function ($query) {
                $query->whereDate('created_at', today());
            }], 'total_amount')
            ->orderByDesc('sales_total')
            ->take(6)
            ->get();
        $entityLabel = 'Active Branches';
        $entityCount = \App\Models\Branch::count();
        $entitySubtitle = 'selling locations across the platform';
        $headerBadge = 'Platform sales view';
        $actions = [
            ['label' => 'Open Sales', 'route' => route('admin.sales.index'), 'class' => 'primary'],
            ['label' => 'Cloud Sales', 'route' => route('admin.cloud-sales.index'), 'class' => 'secondary'],
            ['label' => 'Manage Companies', 'route' => route('admin.companies.index'), 'class' => 'ghost'],
        ];
    } else {
        $companyId = $user->company_id;
        $branches = \App\Models\Branch::where('company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $selectedBranchId = $branches->contains('id', (int) $selectedBranchId) ? (int) $selectedBranchId : null;

        $salesBaseQuery = \App\Models\Sale::whereHas('branch', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->when($selectedBrandId, function ($query) use ($selectedBrandId) {
            $query->whereHas('branch', function ($branchQuery) use ($selectedBrandId) {
                $branchQuery->where('brand_id', $selectedBrandId);
            });
        })->when($selectedBranchId, function ($query) use ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        });
        $itemsBaseQuery = \App\Models\SaleItem::whereHas('sale.branch', function ($query) use ($companyId) {
            $query->where('company_id', $companyId);
        })->when($selectedBrandId, function ($query) use ($selectedBrandId) {
            $query->whereHas('sale.branch', function ($branchQuery) use ($selectedBrandId) {
                $branchQuery->where('brand_id', $selectedBrandId);
            });
        })->when($selectedBranchId, function ($query) use ($selectedBranchId) {
            $query->whereHas('sale', function ($saleQuery) use ($selectedBranchId) {
                $saleQuery->where('branch_id', $selectedBranchId);
            });
        });
        $recentSales = \App\Models\Sale::with(['branch', 'user'])
            ->whereHas('branch', function ($query) use ($companyId) {
                $query->where('company_id', $companyId);
            })
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->whereHas('branch', function ($branchQuery) use ($selectedBrandId) {
                    $branchQuery->where('brand_id', $selectedBrandId);
                });
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('branch_id', $selectedBranchId);
            })
            ->latest()
            ->take(8)
            ->get();
        $topLocations = \App\Models\Branch::where('company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('id', $selectedBranchId);
            })
            ->select('branches.id', 'branches.name')
            ->withCount(['sales as sales_count' => function ($query) {
                $query->whereDate('created_at', today());
            }])
            ->withSum(['sales as sales_total' => function ($query) {
                $query->whereDate('created_at', today());
            }], 'total_amount')
            ->orderByDesc('sales_total')
            ->take(6)
            ->get();
        $entityLabel = 'Branches';
        $entityCount = $user->company ? $user->company->branches()->count() : 0;
        $entitySubtitle = 'store locations connected to this company';
        $headerBadge = ($user->company->name ?? 'Company') . ' sales view';
        $actions = [
            ['label' => 'Open Sales', 'route' => route('admin.sales.index'), 'class' => 'primary'],
            ['label' => 'POS Screen', 'route' => route('admin.sales.pos'), 'class' => 'secondary'],
            ['label' => 'Inventory Dashboard', 'route' => route('admin.inventory.dashboard'), 'class' => 'ghost'],
        ];
    }

    $todaysSalesCount = (clone $salesBaseQuery)->whereDate('created_at', $today)->count();
    $todaysRevenue = (clone $salesBaseQuery)->whereDate('created_at', $today)->sum('total_amount');
    $todaysItemsSold = (clone $itemsBaseQuery)->whereHas('sale', function ($query) use ($today) {
        $query->whereDate('created_at', $today);
    })->sum('quantity');
    $averageSale = $todaysSalesCount > 0 ? $todaysRevenue / $todaysSalesCount : 0;
    $paymentBreakdown = (clone $salesBaseQuery)
        ->whereDate('created_at', $today)
        ->selectRaw("COALESCE(NULLIF(payment_method, ''), 'unknown') as payment_method, SUM(total_amount) as total_amount")
        ->groupBy('payment_method')
        ->orderByDesc('total_amount')
        ->get();
    $totalPaymentAmount = $paymentBreakdown->sum('total_amount');
@endphp

@section('content')
    <div class="sales-dashboard-shell">
        <section class="sales-hero">
            <div class="sales-hero-main">
                <div class="sales-kicker">Backoffice Dashboard</div>
                <h1>Sales Dashboard</h1>
                <p>{{ $todayLabel }} @if($selectedBrand) / {{ $selectedBrand->name }} @endif</p>
            </div>
            <div class="sales-hero-meta">
                <span>{{ $headerBadge }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="sales-logout-button">Logout</button>
                </form>
            </div>
        </section>

        <section class="sales-filter-strip">
            @if($selectedBrand)
                <div class="sales-context-pill">Brand: {{ $selectedBrand->name }}</div>
            @endif
            <form method="GET" action="{{ route('layouts.admin') }}" class="sales-filter-form">
                <select name="branch_id" onchange="this.form.submit()">
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ (int) $selectedBranchId === (int) $branch->id ? 'selected' : '' }}>
                            {{ $branch->name }}
                        </option>
                    @endforeach
                </select>
            </form>
        </section>

        <section class="sales-stats-grid">
            <article class="sales-stat-card">
                <span class="sales-stat-label">Today's Sales</span>
                <strong>{{ number_format($todaysSalesCount) }}</strong>
                <small>transactions completed today</small>
            </article>
            <article class="sales-stat-card sales-stat-card-highlight">
                <span class="sales-stat-label">Revenue</span>
                <strong>${{ number_format($todaysRevenue, 2) }}</strong>
                <small>gross sales booked today</small>
            </article>
            <article class="sales-stat-card">
                <span class="sales-stat-label">Average Sale</span>
                <strong>${{ number_format($averageSale, 2) }}</strong>
                <small>average ticket value</small>
            </article>
            <article class="sales-stat-card">
                <span class="sales-stat-label">Items Sold</span>
                <strong>{{ number_format($todaysItemsSold) }}</strong>
                <small>units sold across today's orders</small>
            </article>
            <article class="sales-stat-card">
                <span class="sales-stat-label">{{ $entityLabel }}</span>
                <strong>{{ number_format($entityCount) }}</strong>
                <small>{{ $entitySubtitle }}</small>
            </article>
        </section>

        <section class="sales-panel-grid">
            <article class="sales-panel">
                <div class="sales-panel-head">
                    <h2>Payment Methods</h2>
                    <span>Today's split</span>
                </div>
                @if($paymentBreakdown->isEmpty())
                    <div class="sales-empty-state">No payment activity yet for today.</div>
                @else
                    <div class="payment-grid">
                        @foreach($paymentBreakdown as $payment)
                            @php
                                $percentage = $totalPaymentAmount > 0 ? ($payment->total_amount / $totalPaymentAmount) * 100 : 0;
                            @endphp
                            <div class="payment-card">
                                <div class="payment-card-top">
                                    <span>{{ strtoupper($payment->payment_method) }}</span>
                                    <strong>${{ number_format($payment->total_amount, 2) }}</strong>
                                </div>
                                <div class="payment-bar">
                                    <span style="width: {{ min(100, $percentage) }}%;"></span>
                                </div>
                                <small>{{ number_format($percentage, 1) }}% of today's revenue</small>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>

            <article class="sales-panel">
                <div class="sales-panel-head">
                    <h2>Quick Actions</h2>
                    <span>Common backoffice tasks</span>
                </div>
                <div class="sales-actions">
                    @foreach($actions as $action)
                        <a href="{{ $action['route'] }}" class="sales-action-button {{ $action['class'] }}">
                            {{ $action['label'] }}
                        </a>
                    @endforeach
                </div>
            </article>
        </section>

        <section class="sales-panel-grid">
            <article class="sales-panel">
                <div class="sales-panel-head">
                    <h2>Recent Transactions</h2>
                    <span>Latest completed sales</span>
                </div>
                @if($recentSales->isEmpty())
                    <div class="sales-empty-state">No sales found yet.</div>
                @else
                    <div class="sales-table-wrap">
                        <table class="sales-table">
                            <thead>
                                <tr>
                                    <th>Sale</th>
                                    <th>Branch</th>
                                    <th>Cashier</th>
                                    <th>Payment</th>
                                    <th class="text-right">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentSales as $sale)
                                    <tr>
                                        <td>
                                            <strong>{{ $sale->sale_number ?: ('Sale #' . $sale->id) }}</strong>
                                            <small>{{ optional($sale->created_at)->format('M d, Y h:i A') }}</small>
                                        </td>
                                        <td>{{ $sale->branch->name ?? 'Unknown Branch' }}</td>
                                        <td>{{ $sale->user->name ?? 'Unknown User' }}</td>
                                        <td>{{ strtoupper($sale->payment_method ?: 'unknown') }}</td>
                                        <td class="text-right">${{ number_format((float) $sale->total_amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </article>

            <article class="sales-panel">
                <div class="sales-panel-head">
                    <h2>Top Locations</h2>
                    <span>Sales performance today</span>
                </div>
                @if($topLocations->isEmpty())
                    <div class="sales-empty-state">No location activity available.</div>
                @else
                    <div class="location-list">
                        @php
                            $maxLocationTotal = max(1, (float) $topLocations->max('sales_total'));
                        @endphp
                        @foreach($topLocations as $location)
                            @php
                                $width = ((float) ($location->sales_total ?? 0) / $maxLocationTotal) * 100;
                            @endphp
                            <div class="location-row">
                                <div class="location-row-copy">
                                    <strong>{{ $location->name }}</strong>
                                    <small>{{ number_format($location->sales_count ?? 0) }} sales</small>
                                </div>
                                <div class="location-row-bar">
                                    <span style="width: {{ min(100, $width) }}%;"></span>
                                </div>
                                <div class="location-row-total">
                                    ${{ number_format((float) ($location->sales_total ?? 0), 2) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </article>
        </section>
    </div>
@endsection

@section('styles')
    <style>
        .sales-dashboard-shell {
            background:
                radial-gradient(circle at top right, rgba(29, 78, 216, 0.18), transparent 28%),
                linear-gradient(180deg, #08111f 0%, #0f172a 40%, #132238 100%);
            border-radius: 28px;
            padding: 28px;
            color: #e2e8f0;
            box-shadow: 0 30px 60px rgba(8, 15, 30, 0.22);
        }

        .sales-hero {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            align-items: center;
            padding: 10px 6px 26px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.16);
            margin-bottom: 26px;
        }

        .sales-kicker {
            display: inline-flex;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(59, 130, 246, 0.14);
            color: #93c5fd;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.12em;
            margin-bottom: 12px;
        }

        .sales-hero h1 {
            margin: 0;
            font-size: 34px;
            line-height: 1.05;
            color: #f8fafc;
        }

        .sales-hero p,
        .sales-hero-meta span {
            margin: 6px 0 0;
            color: #94a3b8;
        }

        .sales-hero-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .sales-logout-button {
            border: 0;
            background: #dc2626;
            color: #fff;
            border-radius: 12px;
            padding: 10px 16px;
            cursor: pointer;
            font-weight: 600;
        }

        .sales-stats-grid,
        .sales-panel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 18px;
        }

        .sales-filter-strip {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        .sales-context-pill {
            display: inline-flex;
            align-items: center;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(59, 130, 246, 0.16);
            color: #dbeafe;
            font-weight: 600;
        }

        .sales-filter-form select {
            border: 1px solid rgba(148, 163, 184, 0.2);
            background: rgba(15, 23, 42, 0.82);
            color: #e2e8f0;
            border-radius: 12px;
            padding: 10px 12px;
            min-width: 180px;
        }

        .sales-panel-grid {
            grid-template-columns: minmax(0, 1.5fr) minmax(320px, 1fr);
        }

        .sales-stat-card,
        .sales-panel {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.14);
            border-radius: 22px;
            padding: 22px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.03);
        }

        .sales-stat-card-highlight {
            background: linear-gradient(135deg, rgba(4, 120, 87, 0.72), rgba(6, 95, 70, 0.94));
            border-color: rgba(52, 211, 153, 0.24);
        }

        .sales-stat-label {
            display: block;
            color: #94a3b8;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 10px;
        }

        .sales-stat-card strong {
            display: block;
            font-size: 31px;
            line-height: 1.1;
            color: #f8fafc;
            margin-bottom: 8px;
        }

        .sales-stat-card small,
        .payment-card small,
        .location-row-copy small,
        .sales-table td small {
            color: #94a3b8;
        }

        .sales-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 16px;
            margin-bottom: 18px;
        }

        .sales-panel-head h2 {
            margin: 0;
            color: #f8fafc;
            font-size: 22px;
        }

        .sales-panel-head span {
            color: #94a3b8;
            font-size: 13px;
        }

        .payment-grid,
        .sales-actions {
            display: grid;
            gap: 14px;
        }

        .payment-grid {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .payment-card {
            background: rgba(30, 41, 59, 0.9);
            border-radius: 18px;
            padding: 16px;
            border: 1px solid rgba(148, 163, 184, 0.12);
        }

        .payment-card-top {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            margin-bottom: 12px;
            color: #f8fafc;
        }

        .payment-bar,
        .location-row-bar {
            height: 10px;
            background: rgba(51, 65, 85, 0.95);
            border-radius: 999px;
            overflow: hidden;
            margin-bottom: 10px;
        }

        .payment-bar span,
        .location-row-bar span {
            display: block;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, #38bdf8, #22c55e);
        }

        .sales-action-button {
            text-decoration: none;
            padding: 14px 16px;
            border-radius: 14px;
            font-weight: 700;
            text-align: center;
            border: 1px solid transparent;
        }

        .sales-action-button.primary {
            background: #2563eb;
            color: #fff;
        }

        .sales-action-button.secondary {
            background: #0f766e;
            color: #ecfeff;
        }

        .sales-action-button.ghost {
            background: rgba(30, 41, 59, 0.9);
            color: #cbd5e1;
            border-color: rgba(148, 163, 184, 0.14);
        }

        .sales-table-wrap {
            overflow-x: auto;
        }

        .sales-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sales-table th,
        .sales-table td {
            padding: 14px 12px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            text-align: left;
            vertical-align: top;
        }

        .sales-table th {
            color: #94a3b8;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .sales-table td {
            color: #e2e8f0;
        }

        .text-right {
            text-align: right !important;
        }

        .location-list {
            display: grid;
            gap: 14px;
        }

        .location-row {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(120px, 1fr) auto;
            gap: 14px;
            align-items: center;
        }

        .location-row-copy {
            display: grid;
        }

        .location-row-copy strong,
        .location-row-total {
            color: #f8fafc;
        }

        .sales-empty-state {
            padding: 28px;
            border-radius: 18px;
            background: rgba(30, 41, 59, 0.72);
            color: #94a3b8;
            text-align: center;
        }

        @media (max-width: 980px) {
            .sales-panel-grid,
            .location-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sales-dashboard-shell {
                padding: 18px;
                border-radius: 20px;
            }

            .sales-hero {
                flex-direction: column;
                align-items: flex-start;
            }

            .sales-hero-meta {
                justify-content: flex-start;
            }
        }
    </style>
@endsection
