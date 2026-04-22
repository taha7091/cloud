@extends('layouts.admin')

@section('title', 'Customer Support Dashboard')
@section('page-title', 'Customer Support Dashboard')

@section('content')
<style>
    .csd-wrap { background: #fff; border: 1px solid #dfe3ea; border-radius: 10px; padding: 16px; }
    .csd-filters { display: grid; grid-template-columns: repeat(6, minmax(120px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .csd-filters input, .csd-filters select { width: 100%; border: 1px solid #cfd6df; border-radius: 6px; padding: 8px; }
    .csd-actions { display: flex; gap: 8px; align-items: end; }
    .csd-btn { border: 1px solid #2c3f5a; background: #2f4668; color: #fff; border-radius: 6px; padding: 8px 12px; text-decoration: none; }
    .csd-btn.secondary { background: #e9edf3; color: #223; border-color: #cfd6df; }
    .csd-stats { display: grid; grid-template-columns: repeat(4, minmax(140px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .csd-card { border: 1px solid #e3e8ef; border-radius: 8px; padding: 12px; background: #f8fafc; }
    .csd-card h4 { margin: 0; font-size: 12px; color: #546170; text-transform: uppercase; }
    .csd-card .num { margin-top: 6px; font-size: 24px; font-weight: 700; color: #1f2f46; }
    .csd-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 12px; }
    .csd-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .csd-table th, .csd-table td { border-bottom: 1px solid #e8ecf2; padding: 8px 6px; text-align: left; vertical-align: top; }
    .csd-table th { background: #f1f4f8; font-weight: 700; }
    .csd-badge { display: inline-block; padding: 2px 8px; border-radius: 99px; font-size: 11px; font-weight: 700; }
    .st-open { background: #ffe8a3; color: #6b5300; }
    .st-in_progress { background: #cce1ff; color: #0f3f7f; }
    .st-resolved { background: #ccf0d8; color: #15622c; }
    .st-closed { background: #e4e8ed; color: #364252; }
    @media (max-width: 1100px) {
        .csd-filters { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
        .csd-grid { grid-template-columns: 1fr; }
        .csd-stats { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
    }
</style>

<div class="csd-wrap">
    <form method="GET" class="csd-filters">
        <select name="customer_id">
            <option value="">All Customers</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}" {{ (string) request('customer_id') === (string) $customer->id ? 'selected' : '' }}>
                    {{ $customer->name }}
                </option>
            @endforeach
        </select>
        <select name="support_user_id">
            <option value="">All Support Users</option>
            @foreach($supportUsers as $supportUser)
                <option value="{{ $supportUser->id }}" {{ (string) request('support_user_id') === (string) $supportUser->id ? 'selected' : '' }}>
                    {{ $supportUser->name }}
                </option>
            @endforeach
        </select>
        <select name="status">
            <option value="">All Statuses</option>
            <option value="open" {{ request('status') === 'open' ? 'selected' : '' }}>Open</option>
            <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
            <option value="resolved" {{ request('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
            <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Closed</option>
        </select>
        <input type="date" name="date_from" value="{{ request('date_from') }}">
        <input type="date" name="date_to" value="{{ request('date_to') }}">
        <div class="csd-actions">
            <button type="submit" class="csd-btn">Filter</button>
            <a href="{{ route('admin.customer-calls.dashboard') }}" class="csd-btn secondary">Clear</a>
        </div>
    </form>

    <div class="csd-stats">
        <div class="csd-card">
            <h4>Total Calls</h4>
            <div class="num">{{ $calls->total() }}</div>
        </div>
        <div class="csd-card">
            <h4>Open</h4>
            <div class="num">{{ (int) ($statusStats['open'] ?? 0) }}</div>
        </div>
        <div class="csd-card">
            <h4>In Progress</h4>
            <div class="num">{{ (int) ($statusStats['in_progress'] ?? 0) }}</div>
        </div>
        <div class="csd-card">
            <h4>Resolved + Closed</h4>
            <div class="num">{{ (int) (($statusStats['resolved'] ?? 0) + ($statusStats['closed'] ?? 0)) }}</div>
        </div>
    </div>

    <div class="csd-grid">
        <div>
            <table class="csd-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Customer</th>
                        <th>Question</th>
                        <th>Support</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($calls as $call)
                        <tr>
                            <td>{{ $call->id }}</td>
                            <td>{{ $call->customer?->name ?? '-' }}</td>
                            <td>
                                <div><strong>{{ $call->question }}</strong></div>
                                <div style="color:#5f6b78;">{{ \Illuminate\Support\Str::limit((string) $call->answer, 80) }}</div>
                            </td>
                            <td>{{ $call->supportUser?->name ?? '-' }}</td>
                            <td><span class="csd-badge st-{{ $call->status }}">{{ str_replace('_', ' ', $call->status) }}</span></td>
                            <td>{{ $call->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;color:#667;">No customer calls found.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top: 10px;">{{ $calls->links() }}</div>
        </div>
        <div>
            <table class="csd-table">
                <thead>
                    <tr>
                        <th>Support User</th>
                        <th>Calls</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($supportStats as $row)
                        <tr>
                            <td>{{ $row->name }}</td>
                            <td><strong>{{ $row->total }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="2" style="text-align:center;color:#667;">No support activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top:10px;">
                <a class="csd-btn" href="{{ route('admin.customer-calls.index') }}">Open Customer Calls Page</a>
            </div>
        </div>
    </div>
</div>
@endsection

