@extends('layouts.admin')

@section('title', 'Edit Support Privileges')
@section('page-title', 'Edit Support Privileges')

@section('content')
<div style="background:#fff;border:1px solid #dde3eb;border-radius:10px;padding:16px;max-width:780px;">
    <h3 style="margin:0 0 8px;">{{ $user->name }} ({{ $user->email }})</h3>
    <p style="margin:0 0 14px;color:#607080;">Enable/disable page access for this customer support user.</p>

    <form method="POST" action="{{ route('admin.customer-support-privileges.update', $user) }}">
        @csrf
        @method('PUT')

        @php
            $labels = [
                'customer_calls' => 'Customer Calls Page',
                'support_dashboard' => 'Support Dashboard',
                'companies' => 'Companies Page',
                'brands' => 'Brands Page',
                'branches' => 'Branches Page',
                'mac_management' => 'MAC Management Page',
                'change_requests' => 'Change Requests Page',
                'settings' => 'Settings Page',
            ];
        @endphp

        <div style="display:grid;grid-template-columns:repeat(2,minmax(220px,1fr));gap:10px;">
            @foreach($labels as $key => $label)
                <label style="display:flex;align-items:center;gap:8px;border:1px solid #e4eaf1;border-radius:8px;padding:10px;">
                    <input type="checkbox" name="{{ $key }}" value="1" {{ !empty($permissions[$key]) ? 'checked' : '' }}>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <div style="margin-top:16px;display:flex;gap:8px;">
            <button type="submit" style="background:#2f4668;color:#fff;border:1px solid #23344d;padding:8px 14px;border-radius:6px;">Save</button>
            <a href="{{ route('admin.customer-support-privileges.index') }}" style="background:#eef2f7;color:#223;border:1px solid #d2dbe7;padding:8px 14px;border-radius:6px;text-decoration:none;">Cancel</a>
        </div>
    </form>
</div>
@endsection

