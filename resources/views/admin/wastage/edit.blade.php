@extends('layouts.admin')

@section('title', 'Edit Wastage - ' . $wastage->number)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Edit Wastage - {{ $wastage->number }}</h3>
                    <div>
                        <a href="{{ route('admin.wastage.show', $wastage) }}" class="btn btn-info btn-sm">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                        <a href="{{ route('admin.wastage.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Wastage
                        </a>
                    </div>
                </div>

                <form action="{{ route('admin.wastage.update', $wastage) }}" method="POST" id="wastageForm">
                    @csrf
                    @method('PUT')

                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="inventory_item_id" class="font-weight-bold">Inventory Item <span class="text-danger">*</span></label>
                                    <select name="inventory_item_id" id="inventory_item_id" class="form-control form-control-lg @error('inventory_item_id') is-invalid @enderror" required>
                                        <option value="">Select Item...</option>
                                        @foreach($inventoryItems as $item)
                                            <option value="{{ $item->id }}" data-cost="{{ $item->cost_price }}" data-stock="{{ $item->current_stock }}" data-factor="{{ $item->buy_to_stock_factor }}"
                                                    @selected($wastage->inventory_item_id == $item->id)>
                                                {{ $item->name }} ({{ $item->code }}) - Stock: {{ number_format($item->current_stock, 4) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('inventory_item_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="location_id" class="font-weight-bold">Location <span class="text-danger">*</span></label>
                                    <select name="location_id" id="location_id" class="form-control form-control-lg @error('location_id') is-invalid @enderror" required>
                                        <option value="">Select Location...</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}" @selected($wastage->location_id == $location->id)>{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('location_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="wastage_reason_id" class="font-weight-bold">Wastage Reason <span class="text-danger">*</span></label>
                                    <select name="wastage_reason_id" id="wastage_reason_id" class="form-control form-control-lg @error('wastage_reason_id') is-invalid @enderror" required>
                                        <option value="">Select Reason...</option>
                                        @foreach($wastageReasons as $reason)
                                            <option value="{{ $reason->id }}" @selected($wastage->wastage_reason_id == $reason->id)>{{ $reason->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('wastage_reason_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="wastage_date" class="font-weight-bold">Wastage Date <span class="text-danger">*</span></label>
                                    <input type="date" name="wastage_date" id="wastage_date" class="form-control form-control-lg @error('wastage_date') is-invalid @enderror"
                                           value="{{ old('wastage_date', $wastage->wastage_date->format('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                                    @error('wastage_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="quantity" class="font-weight-bold">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" id="quantity" class="form-control form-control-lg @error('quantity') is-invalid @enderror"
                                           value="{{ old('quantity', $wastage->quantity) }}" min="0.0001" step="0.0001" required placeholder="e.g., 1.5000">
                                    @error('quantity')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">Available stock: <span id="available-stock">-</span></small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold">Cost Information</label>
                                    <div class="card p-3 bg-light">
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted">Unit Cost:</small>
                                                <div class="h6 mb-0" id="unit-cost-display">$0.0000</div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Total Cost:</small>
                                                <div class="h6 mb-0" id="total-cost-display">$0.0000</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="notes" class="font-weight-bold">Notes (Optional)</label>
                            <textarea name="notes" id="notes" class="form-control @error('notes') is-invalid @enderror"
                                      rows="3" placeholder="Add any additional details about this wastage...">{{ old('notes', $wastage->notes) }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="card-footer text-right">
                        <a href="{{ route('admin.wastage.show', $wastage) }}" class="btn btn-secondary">
                            <i class="fas fa-times mr-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save mr-1"></i> Update Wastage
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Edit Warning
                    </h5>
                </div>

                <div class="card-body">
                    <div class="alert alert-warning">
                        <strong>Stock Impact:</strong> Changing the quantity will automatically adjust the inventory stock levels.
                    </div>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-plus text-success mr-2"></i>
                            <strong>Increasing quantity:</strong> Will reduce stock further
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-minus text-danger mr-2"></i>
                            <strong>Decreasing quantity:</strong> Will restore stock to inventory
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-calculator text-primary mr-2"></i>
                            <strong>Cost Recalculation:</strong> Total cost will be recalculated based on current item cost
                        </li>
                    </ul>
                </div>
            </div>

            <div class="card shadow-sm mt-3">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-info-circle mr-2"></i>Current Values
                    </h5>
                </div>

                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td class="font-weight-bold">Current Quantity:</td>
                            <td>{{ number_format($wastage->quantity, 4) }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-bold">Current Total Cost:</td>
                            <td>${{ number_format($wastage->total_cost, 4) }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-bold">Date:</td>
                            <td>{{ $wastage->wastage_date->format('M d, Y') }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    function updateCostDisplay() {
        const selectedOption = $('#inventory_item_id option:selected');
        const buyingCost = parseFloat(selectedOption.data('cost')) || 0;
        const buyToStockFactor = parseFloat(selectedOption.data('factor')) || 1;
        const unitCost = buyToStockFactor > 0 ? buyingCost / buyToStockFactor : 0;
        const availableStock = parseFloat(selectedOption.data('stock')) || 0;
        const quantity = parseFloat($('#quantity').val()) || 0;

        $('#unit-cost-display').text('$' + unitCost.toFixed(4));
        $('#available-stock').text(availableStock.toFixed(4));

        const totalCost = unitCost * quantity;
        $('#total-cost-display').text('$' + totalCost.toFixed(4));
    }

    $('#inventory_item_id').on('change', updateCostDisplay);
    $('#quantity').on('input', updateCostDisplay);

    // Initialize on page load
    updateCostDisplay();
});
</script>
@endpush
@endsection
