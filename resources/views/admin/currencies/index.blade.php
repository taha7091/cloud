@extends('layouts.admin')

@section('title', 'Currencies')
@section('page-title', 'Currencies')

@section('styles')
<style>
    .currency-page {
        display: grid;
        gap: 20px;
    }
    .currency-grid {
        display: grid;
        grid-template-columns: 1.1fr 1fr;
        gap: 20px;
    }
    .card-box {
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
        padding: 20px;
    }
    .card-box h3, .card-box h4 {
        margin-top: 0;
        margin-bottom: 14px;
    }
    .context-note {
        color: #64748b;
        font-size: 14px;
        margin-bottom: 6px;
    }
    .grid-form {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        align-items: end;
    }
    .grid-form.rate {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .form-group {
        display: grid;
        gap: 6px;
    }
    .form-control {
        width: 100%;
        border: 1px solid #d7deea;
        border-radius: 10px;
        padding: 10px 12px;
        background: #fff;
    }
    .checkbox-row {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-top: 10px;
        flex-wrap: wrap;
    }
    .btn {
        border: 0;
        border-radius: 10px;
        padding: 10px 14px;
        cursor: pointer;
        font-weight: 600;
    }
    .btn-primary { background: #2563eb; color: #fff; }
    .btn-secondary { background: #334155; color: #fff; }
    .btn-danger { background: #dc2626; color: #fff; }
    .tag {
        display: inline-flex;
        padding: 4px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }
    .tag-base { background: #dbeafe; color: #1d4ed8; }
    .tag-active { background: #dcfce7; color: #166534; }
    .tag-inactive { background: #fee2e2; color: #991b1b; }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th, td {
        padding: 12px 10px;
        border-bottom: 1px solid #e8edf5;
        text-align: left;
        vertical-align: top;
    }
    th {
        color: #64748b;
        font-size: 12px;
        text-transform: uppercase;
    }
    .inline-actions {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .rate-meta {
        color: #64748b;
        font-size: 12px;
    }
    @media (max-width: 1100px) {
        .currency-grid,
        .grid-form,
        .grid-form.rate {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection

@section('content')
<div class="currency-page">
    <div class="card-box">
        <h3>Currency Setup</h3>
        <p class="context-note">
            Create company currencies and define exchange rates.
            @if($selectedBrand)
                Current brand context: <strong>{{ $selectedBrand->name }}</strong>.
            @endif
        </p>
    </div>

    <div class="currency-grid">
        <div class="card-box">
            <h4>Create Currency</h4>
            <form method="POST" action="{{ route('admin.currencies.store') }}">
                @csrf
                <div class="grid-form">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control" placeholder="US Dollar" required>
                    </div>
                    <div class="form-group">
                        <label>Code</label>
                        <input type="text" name="code" class="form-control" placeholder="USD" required>
                    </div>
                    <div class="form-group">
                        <label>Symbol</label>
                        <input type="text" name="symbol" class="form-control" placeholder="$">
                    </div>
                    <div class="form-group">
                        <label>Decimal Places</label>
                        <input type="number" name="decimal_places" class="form-control" min="0" max="6" value="2">
                    </div>
                    <div class="form-group">
                        <label>Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">Create Currency</button>
                    </div>
                </div>
                <div class="checkbox-row">
                    <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
                    <label><input type="checkbox" name="is_base" value="1"> Base Currency</label>
                </div>
            </form>
        </div>

        <div class="card-box">
            <h4>Create Currency Rate</h4>
            <form method="POST" action="{{ route('admin.currencies.rates.store') }}">
                @csrf
                <div class="grid-form rate">
                    <div class="form-group">
                        <label>From Currency</label>
                        <select name="from_currency_id" class="form-control" required>
                            <option value="">Select currency</option>
                            @foreach($currencyOptions as $currency)
                                <option value="{{ $currency->id }}">{{ $currency->code }} - {{ $currency->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>To Currency</label>
                        <select name="to_currency_id" class="form-control" required>
                            <option value="">Select currency</option>
                            @foreach($currencyOptions as $currency)
                                <option value="{{ $currency->id }}">{{ $currency->code }} - {{ $currency->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Rate</label>
                        <input type="number" name="rate" class="form-control" step="0.000001" min="0.000001" placeholder="1.000000" required>
                    </div>
                    <div class="form-group">
                        <label>Effective Date</label>
                        <input type="date" name="effective_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label>Notes</label>
                        <input type="text" name="notes" class="form-control" placeholder="Optional note about this rate">
                    </div>
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary">Create Rate</button>
                    </div>
                </div>
                <div class="checkbox-row">
                    <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
                </div>
            </form>
        </div>
    </div>

    <div class="card-box">
        <h4>Currencies</h4>
        @if($currencies->count())
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Symbol</th>
                        <th>Decimals</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($currencies as $currency)
                        <tr>
                            <td>
                                <strong>{{ $currency->name }}</strong>
                                @if($currency->is_base)
                                    <span class="tag tag-base">Base</span>
                                @endif
                            </td>
                            <td>{{ $currency->code }}</td>
                            <td>{{ $currency->symbol ?: '-' }}</td>
                            <td>{{ $currency->decimal_places }}</td>
                            <td>
                                <span class="tag {{ $currency->is_active ? 'tag-active' : 'tag-inactive' }}">
                                    {{ $currency->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="inline-actions">
                                    <form method="POST" action="{{ route('admin.currencies.update', $currency) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="name" value="{{ $currency->name }}">
                                        <input type="hidden" name="code" value="{{ $currency->code }}">
                                        <input type="hidden" name="symbol" value="{{ $currency->symbol }}">
                                        <input type="hidden" name="decimal_places" value="{{ $currency->decimal_places }}">
                                        <input type="hidden" name="sort_order" value="{{ $currency->sort_order }}">
                                        <input type="hidden" name="is_base" value="{{ $currency->is_base ? 1 : 0 }}">
                                        <input type="hidden" name="is_active" value="{{ $currency->is_active ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-secondary">{{ $currency->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                    @unless($currency->is_base)
                                        <form method="POST" action="{{ route('admin.currencies.destroy', $currency) }}" onsubmit="return confirm('Delete this currency?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="margin-top: 14px;">{{ $currencies->links() }}</div>
        @else
            <p>No currencies yet.</p>
        @endif
    </div>

    <div class="card-box">
        <h4>Currency Rates</h4>
        @if($rates->count())
            <table>
                <thead>
                    <tr>
                        <th>Pair</th>
                        <th>Rate</th>
                        <th>Effective Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rates as $rate)
                        <tr>
                            <td>
                                <strong>{{ $rate->fromCurrency->code ?? 'N/A' }} → {{ $rate->toCurrency->code ?? 'N/A' }}</strong>
                                @if($rate->notes)
                                    <div class="rate-meta">{{ $rate->notes }}</div>
                                @endif
                            </td>
                            <td>{{ number_format((float) $rate->rate, 6) }}</td>
                            <td>{{ optional($rate->effective_date)->format('Y-m-d') }}</td>
                            <td>
                                <span class="tag {{ $rate->is_active ? 'tag-active' : 'tag-inactive' }}">
                                    {{ $rate->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div class="inline-actions">
                                    <form method="POST" action="{{ route('admin.currencies.rates.update', $rate) }}">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="from_currency_id" value="{{ $rate->from_currency_id }}">
                                        <input type="hidden" name="to_currency_id" value="{{ $rate->to_currency_id }}">
                                        <input type="hidden" name="rate" value="{{ $rate->rate }}">
                                        <input type="hidden" name="effective_date" value="{{ optional($rate->effective_date)->format('Y-m-d') }}">
                                        <input type="hidden" name="notes" value="{{ $rate->notes }}">
                                        <input type="hidden" name="is_active" value="{{ $rate->is_active ? 0 : 1 }}">
                                        <button type="submit" class="btn btn-secondary">{{ $rate->is_active ? 'Deactivate' : 'Activate' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.currencies.rates.destroy', $rate) }}" onsubmit="return confirm('Delete this currency rate?');">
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
            <div style="margin-top: 14px;">{{ $rates->links() }}</div>
        @else
            <p>No currency rates yet.</p>
        @endif
    </div>
</div>
@endsection
