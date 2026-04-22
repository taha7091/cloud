@extends('layouts.admin')

@section('title', 'Payment Types Management - ERP System')
@section('page-title', 'Payment Types')
@section('breadcrumb', 'Home > Admin > Payment Types')

@section('styles')
<style>
    .card-box {
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        padding: 20px;
        margin-bottom: 20px;
    }
    .grid-5 {
        display: grid;
        grid-template-columns: 2fr 2fr 1fr 1fr auto;
        gap: 10px;
        align-items: end;
    }
    .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #d9d9d9;
        border-radius: 8px;
    }
    .btn {
        border: none;
        border-radius: 8px;
        padding: 10px 14px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .btn-secondary { background: #374151; color: #fff; }
    .status-active { color: #166534; font-weight: 700; }
    .status-inactive { color: #991b1b; font-weight: 700; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 10px; border-bottom: 1px solid #ececec; text-align: left; vertical-align: top; }
    .actions { display: flex; gap: 8px; }
    @media (max-width: 900px) {
        .grid-5 { grid-template-columns: 1fr; }
        .actions { flex-direction: column; }
    }
</style>
@endsection

@section('content')
<div class="card-box">
    <h4 style="margin-top: 0;">Create Payment Type</h4>
    <form method="POST" action="{{ route('admin.payment-types.store') }}">
        @csrf
        <div class="grid-5">
            <div>
                <label>Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Ticket Restaurant" required>
            </div>
            <div>
                <label>Code</label>
                <input type="text" name="code" class="form-control" placeholder="e.g. ticket_restaurant" required>
            </div>
            <div>
                <label>Flow Type</label>
                <select name="flow_type" class="form-control" required>
                    <option value="cash">Cash (+)</option>
                    <option value="credit">Credit (-)</option>
                </select>
            </div>
            <div>
                <label>Sort Order</label>
                <input type="number" name="sort_order" class="form-control" min="0" value="0">
            </div>
            <div>
                <label style="display:block;">&nbsp;</label>
                <button type="submit" class="btn btn-primary">Create</button>
            </div>
        </div>
        <div style="margin-top: 10px;">
            <label>
                <input type="checkbox" name="is_active" value="1" checked>
                Active
            </label>
        </div>
    </form>
</div>

<div class="card-box">
    <h4 style="margin-top: 0;">Payment Types</h4>
    @if($paymentTypes->count() > 0)
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Code</th>
                    <th>Flow</th>
                    <th>Sort</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($paymentTypes as $type)
                    <tr>
                        <td>{{ $type->name }}</td>
                        <td>{{ $type->code }}</td>
                        <td>{{ $type->flow_type === 'credit' ? 'Credit (-)' : 'Cash (+)' }}</td>
                        <td>{{ $type->sort_order }}</td>
                        <td>
                            <span class="{{ $type->is_active ? 'status-active' : 'status-inactive' }}">
                                {{ $type->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <form method="POST" action="{{ route('admin.payment-types.update', $type) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="name" value="{{ $type->name }}">
                                    <input type="hidden" name="code" value="{{ $type->code }}">
                                    <input type="hidden" name="flow_type" value="{{ $type->flow_type }}">
                                    <input type="hidden" name="sort_order" value="{{ $type->sort_order }}">
                                    <input type="hidden" name="is_active" value="{{ $type->is_active ? 0 : 1 }}">
                                    <button type="submit" class="btn btn-secondary">
                                        {{ $type->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.payment-types.destroy', $type) }}" onsubmit="return confirm('Delete this payment type?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div style="margin-top: 14px;">
            {{ $paymentTypes->links() }}
        </div>
    @else
        <p>No payment types yet.</p>
    @endif
</div>
@endsection
