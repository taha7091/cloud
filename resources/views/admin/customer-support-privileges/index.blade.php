@extends('layouts.admin')

@section('title', 'Customer Support Privileges')
@section('page-title', 'Customer Support Privileges')

@section('content')
<div style="background:#fff;border:1px solid #dde3eb;border-radius:10px;padding:16px;">
    <h3 style="margin:0 0 12px;">Customer Support Users</h3>
    <table style="width:100%;border-collapse:collapse;">
        <thead>
            <tr style="background:#f3f6fa;">
                <th style="text-align:left;padding:8px;border-bottom:1px solid #dbe2ea;">Name</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid #dbe2ea;">Email</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid #dbe2ea;">Company</th>
                <th style="text-align:left;padding:8px;border-bottom:1px solid #dbe2ea;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($supports as $support)
                <tr>
                    <td style="padding:8px;border-bottom:1px solid #eef2f7;">{{ $support->name }}</td>
                    <td style="padding:8px;border-bottom:1px solid #eef2f7;">{{ $support->email }}</td>
                    <td style="padding:8px;border-bottom:1px solid #eef2f7;">{{ $support->company?->name ?? 'Global (No Company)' }}</td>
                    <td style="padding:8px;border-bottom:1px solid #eef2f7;">
                        <a href="{{ route('admin.customer-support-privileges.edit', $support) }}" style="background:#2f4668;color:#fff;padding:6px 10px;border-radius:6px;text-decoration:none;">Configure</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" style="padding:10px;text-align:center;color:#667;">No customer support users found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

