@extends('layouts.admin')

@section('title', 'Master Admin Dashboard')
@section('page-title', 'Master Admin Dashboard')

@php
    $todayLabel = now()->format('l, F j, Y');
@endphp

@section('content')
<div class="master-dashboard-shell">
    <!-- Hero Header -->
    <section class="master-hero">
        <div class="master-hero-main">
            <div class="master-kicker">System-wide Overview</div>
            <h1>Master Dashboard</h1>
            <p>{{ $todayLabel }} | Multi-company management</p>
        </div>
        <div class="master-hero-actions">
            <a href="{{ route('admin.companies.index') }}" class="master-action primary">Manage Companies</a>
            <a href="{{ route('admin.pos-devices.index') }}" class="master-action secondary">POS Devices</a>
        </div>
    </section>

    <!-- Stats Grid -->
    <section class="master-stats-grid">
        <article class="master-stat-card">
            <div class="stat-icon">🏢</div>
            <span class="stat-label">Total Companies</span>
            <strong>{{ number_format($totalCompanies) }}</strong>
            <small>active client organizations</small>
        </article>
        
        <article class="master-stat-card">
            <div class="stat-icon">🏷️</div>
            <span class="stat-label">Total Brands</span>
            <strong>{{ number_format($totalBrands) }}</strong>
            <small>brands across all companies</small>
        </article>
        
        <article class="master-stat-card highlight">
            <div class="stat-icon">💻</div>
            <span class="stat-label">Active POS Devices</span>
            <strong>{{ number_format($activePosDevices) }}</strong>
            <small>online & ready terminals</small>
        </article>
        
        <article class="master-stat-card">
            <div class="stat-icon">📞</div>
            <span class="stat-label">Open Support Tickets</span>
            <strong>{{ number_format($openSupportTickets) }}</strong>
            <small>pending customer calls</small>
        </article>
        
        <article class="master-stat-card highlight">
            <div class="stat-icon">💰</div>
            <span class="stat-label">30-Day Revenue</span>
            <strong>${{ number_format($totalRevenue30Days / 100, 2) }}</strong>
            <small>platform-wide sales</small>
        </article>
        
        <article class="master-stat-card">
            <div class="stat-icon">📈</div>
            <span class="stat-label">Today's Revenue</span>
            <strong>${{ number_format($todaysRevenue / 100, 2) }}</strong>
            <small>daily platform total</small>
        </article>
    </section>

    <!-- Panels Grid -->
    <section class="master-panels-grid">
        <!-- Recent Companies -->
        <article class="master-panel">
            <div class="panel-head">
                <h2>Recent Companies</h2>
                <span>Latest registrations & activity</span>
            </div>
            @if($recentCompanies->isEmpty())
                <div class="empty-state">No companies yet.</div>
            @else
                <div class="companies-table-wrap">
                    <table class="companies-table">
                        <thead>
                            <tr>
                                <th>Company</th>
                                <th>Brands</th>
                                <th>Branches</th>
                                <th>POS Devices</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentCompanies as $company)
                                <tr>
                                    <td>
                                        <strong>{{ $company->name }}</strong>
                                        <small>ID: {{ $company->id }}</small>
                                    </td>
                                    <td>{{ $company->brands_count }}</td>
                                    <td>{{ $company->branches_count }}</td>
                                    <td>{{ $company->pos_devices_count }}</td>
                                    <td>
                                        <span class="status-badge active">{{ $company->license_expiry > now() ? 'Active' : 'Expired' }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>

        <!-- Recent Support Calls -->
        <article class="master-panel">
            <div class="panel-head">
                <h2>Recent Support Calls</h2>
                <span>Priority customer issues</span>
            </div>
            @if($recentSupportCalls->isEmpty())
                <div class="empty-state">No open support calls.</div>
            @else
                <div class="support-list">
                    @foreach($recentSupportCalls as $call)
                        <div class="support-item">
                            <div class="support-meta">
                                <strong>{{ $call->company->name ?? 'No Company' }}</strong>
                                <small>{{ $call->created_at->format('M d, h:i A') }}</small>
                            </div>
                            <div class="support-description">{{ Str::limit($call->description, 80) }}</div>
                            <span class="status-badge {{ $call->status === 'open' ? 'warning' : 'pending' }}">
                                {{ ucfirst($call->status) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>
    </section>

    <!-- Top Companies & Quick Actions -->
    <section class="master-panels-grid">
        <!-- Top Companies by Revenue -->
        <article class="master-panel full-width">
            <div class="panel-head">
                <h2>Top Companies (30 Days Revenue)</h2>
                <span>Platform revenue leaders</span>
            </div>
            @if($topCompanies->isEmpty())
                <div class="empty-state">No revenue data available.</div>
            @else
                <div class="top-companies-list">
                    @foreach($topCompanies as $index => $company)
                        @php $revenue = $company->branches_sales_sum_total_amount ?? 0; @endphp
                        <div class="company-rank-item">
                            <div class="rank-number">{{ $index + 1 }}</div>
                            <div class="company-info">
                                <strong>{{ $company->name }}</strong>
                                <small>${{ number_format($revenue / 100, 0) }} revenue</small>
                            </div>
                            <div class="rank-bar">
                                <span style="width: {{ ($revenue / max(1, $topCompanies->max('branches_sales_sum_total_amount') ?? 1)) * 90 }}%;"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </article>

        <!-- Quick Actions -->
        <article class="master-panel">
            <div class="panel-head">
                <h2>Quick Actions</h2>
                <span>Master admin shortcuts</span>
            </div>
            <div class="quick-actions-grid">
                <a href="{{ route('admin.companies.create') }}" class="quick-action">
                    <div class="action-icon">➕</div>
                    <span>New Company</span>
                </a>
                <a href="{{ route('admin.brands.index') }}" class="quick-action">
                    <div class="action-icon">🏷️</div>
                    <span>Manage Brands</span>
                </a>
                <a href="{{ route('admin.customer-calls.dashboard') }}" class="quick-action">
                    <div class="action-icon">📞</div>
                    <span>Support Dashboard</span>
                </a>
                <a href="{{ route('admin.mac-management.index') }}" class="quick-action">
                    <div class="action-icon">💻</div>
                    <span>MAC Management</span>
                </a>
             
                <a href="{{ route('admin.pos-devices.index') }}" class="quick-action">
                    <div class="action-icon">🖥️</div>
                    <span>All POS Devices</span>
                </a>
            </div>
        </article>
    </section>
</div>
@endsection

@section('styles')
<style>
.master-dashboard-shell {
    background: 
        radial-gradient(circle at top left, rgba(99, 102, 241, 0.15), transparent 50%),
        radial-gradient(circle at bottom right, rgba(16, 185, 129, 0.12), transparent 50%),
        linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border-radius: 28px;
    padding: 32px;
    color: #e2e8f0;
    box-shadow: 0 35px 70px rgba(0, 0, 0, 0.25);
    backdrop-filter: blur(12px);
}

.master-hero {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 24px;
    padding-bottom: 28px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.18);
    margin-bottom: 32px;
}

.master-kicker {
    display: inline-flex;
    padding: 8px 14px;
    border-radius: 999px;
    background: rgba(99, 102, 241, 0.2);
    color: #c7d2fe;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 0.15em;
    font-weight: 600;
}

.master-hero h1 {
    margin: 0 0 8px 0;
    font-size: 38px;
    line-height: 1.05;
    background: linear-gradient(135deg, #f8fafc, #e2e8f0);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.master-hero-actions {
    display: flex;
    gap: 12px;
}

.master-action {
    padding: 12px 24px;
    border-radius: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.master-action.primary {
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    box-shadow: 0 4px 20px rgba(99, 102, 241, 0.3);
}

.master-action.secondary { 
    background: rgba(16, 185, 129, 0.15);
    color: #34d399;
    border: 1px solid rgba(16, 185, 129, 0.3);
}

.master-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
    margin-bottom: 32px;
}

.master-stat-card {
    background: rgba(15, 23, 42, 0.8);
    border: 1px solid rgba(148, 163, 184, 0.15);
    border-radius: 24px;
    padding: 28px;
    text-align: center;
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.master-stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
}

.master-stat-card.highlight {
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.25), rgba(5, 150, 105, 0.35));
    border-color: rgba(16, 185, 129, 0.4);
}

.stat-icon {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin: 0 auto 16px;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
}

.master-stat-card.highlight .stat-icon {
    background: rgba(255, 255, 255, 0.2);
}

.stat-label {
    display: block;
    color: #94a3b8;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    margin-bottom: 12px;
}

.master-stat-card strong {
    display: block;
    font-size: 36px;
    line-height: 1.1;
    color: #f8fafc;
    margin-bottom: 8px;
    font-weight: 800;
}

.master-panels-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    margin-bottom: 32px;
}

.master-panel {
    background: rgba(15, 23, 42, 0.85);
    border: 1px solid rgba(148, 163, 184, 0.12);
    border-radius: 24px;
    padding: 32px;
    backdrop-filter: blur(12px);
}

.master-panel.full-width {
    grid-column: 1 / -1;
}

.panel-head {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.1);
}

.panel-head h2 {
    margin: 0;
    font-size: 24px;
    color: #f8fafc;
}

.panel-head span {
    color: #94a3b8;
    font-size: 14px;
}

.companies-table-wrap,
.support-list {
    max-height: 400px;
    overflow-y: auto;
}

.companies-table {
    width: 100%;
    border-collapse: collapse;
}

.companies-table th,
.companies-table td {
    padding: 16px 12px;
    text-align: left;
    border-bottom: 1px solid rgba(148, 163, 184, 0.08);
}

.companies-table th {
    color: #94a3b8;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 600;
}

.companies-table td {
    color: #e2e8f0;
}

.status-badge {
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-badge.active {
    background: rgba(16, 185, 129, 0.2);
    color: #34d399;
}

.support-item {
    padding: 20px 0;
    border-bottom: 1px solid rgba(148, 163, 184, 0.08);
}

.support-item:last-child {
    border-bottom: none;
}

.support-meta {
    display: flex;
    justify-content: space-between;
    align-items: baseline;
    margin-bottom: 8px;
}

.support-meta strong {
    color: #f8fafc;
}

.support-description {
    color: #cbd5e1;
    margin-bottom: 12px;
    line-height: 1.5;
}

.status-badge.warning {
    background: rgba(251, 191, 36, 0.2);
    color: #f59e0b;
}

.status-badge.pending {
    background: rgba(245, 158, 11, 0.2);
    color: #d97706;
}

.top-companies-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.company-rank-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    background: rgba(30, 41, 59, 0.6);
    border-radius: 16px;
    border: 1px solid rgba(148, 163, 184, 0.1);
}

.rank-number {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 800;
}

.company-info strong {
    color: #f8fafc;
    display: block;
}

.rank-bar {
    flex: 1;
    height: 8px;
    background: rgba(51, 65, 85, 0.6);
    border-radius: 4px;
    overflow: hidden;
    margin: 0 20px;
}

.rank-bar span {
    height: 100%;
    background: linear-gradient(90deg, #10b981, #34d399);
    border-radius: inherit;
    transition: width 1s ease;
}

.quick-actions-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 16px;
}

.quick-action {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 24px 16px;
    text-decoration: none;
    color: #e2e8f0;
    border: 1px solid rgba(148, 163, 184, 0.2);
    border-radius: 16px;
    transition: all 0.3s ease;
    text-align: center;
}

.quick-action:hover {
    background: rgba(99, 102, 241, 0.15);
    border-color: rgba(99, 102, 241, 0.4);
    transform: translateY(-2px);
    color: #f8fafc;
}

.action-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    margin-bottom: 12px;
}

.empty-state {
    padding: 48px 24px;
    text-align: center;
    color: #94a3b8;
}

@media (max-width: 1024px) {
    .master-panels-grid {
        grid-template-columns: 1fr;
    }
    
    .master-panels-grid .full-width {
        grid-column: 1;
    }
}

@media (max-width: 768px) {
    .master-dashboard-shell {
        padding: 20px;
        border-radius: 20px;
    }
    
    .master-hero {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }
    
    .master-hero-actions {
        width: 100%;
        justify-content: center;
    }
    
    .master-stats-grid {
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
    }
}
</style>
@endsection

