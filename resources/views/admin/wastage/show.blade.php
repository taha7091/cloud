@extends('layouts.admin')

@section('title', 'Wastage Details - ' . $wastage->number)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Wastage Details - {{ $wastage->number }}</h3>
                    <div>
                        <a href="{{ route('admin.wastage.edit', $wastage) }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-edit mr-1"></i> Edit
                        </a>
                        <a href="{{ route('admin.wastage.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back to Wastage
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-muted mb-3">Basic Information</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="font-weight-bold">Wastage Number:</td>
                                    <td>{{ $wastage->number }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Date:</td>
                                    <td>{{ $wastage->wastage_date->format('M d, Y') }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Recorded By:</td>
                                    <td>{{ $wastage->user->name ?? 'Unknown' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Created:</td>
                                    <td>{{ $wastage->created_at->format('M d, Y H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-muted mb-3">Item & Location</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="font-weight-bold">Item:</td>
                                    <td>{{ $wastage->inventoryItem->name ?? 'Unknown' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Item Code:</td>
                                    <td>{{ $wastage->inventoryItem->code ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Location:</td>
                                    <td>{{ $wastage->location->name ?? 'Unknown' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Reason:</td>
                                    <td>{{ $wastage->wastageReason->name ?? 'Unknown' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-muted mb-3">Quantity & Cost</h5>
                            <table class="table table-borderless">
                                <tr>
                                    <td class="font-weight-bold">Quantity:</td>
                                    <td>{{ number_format($wastage->quantity, 4) }} {{ $wastage->inventoryItem->stockUnit->name ?? 'units' }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Unit Cost:</td>
                                    <td>${{ number_format($wastage->unit_cost, 4) }}</td>
                                </tr>
                                <tr>
                                    <td class="font-weight-bold">Total Cost:</td>
                                    <td class="h5 text-danger">${{ number_format($wastage->total_cost, 4) }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-muted mb-3">Additional Information</h5>
                            @if($wastage->notes)
                                <p><strong>Notes:</strong></p>
                                <p class="text-muted">{{ $wastage->notes }}</p>
                            @else
                                <p class="text-muted">No additional notes provided.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line mr-2"></i>Impact Summary
                    </h5>
                </div>

                <div class="card-body">
                    <div class="text-center mb-3">
                        <h6 class="text-muted">Stock Reduction</h6>
                        <h2 class="text-danger">-{{ number_format($wastage->quantity, 4) }}</h2>
                        <small class="text-muted">{{ $wastage->inventoryItem->stockUnit->name ?? 'units' }}</small>
                    </div>

                    <hr>

                    <div class="text-center mb-3">
                        <h6 class="text-muted">Cost Impact</h6>
                        <h3 class="text-danger">${{ number_format($wastage->total_cost, 4) }}</h3>
                        <small class="text-muted">Lost value</small>
                    </div>

                    <hr>

                    <div class="alert alert-info">
                        <small>
                            <i class="fas fa-info-circle mr-1"></i>
                            This wastage reduced inventory stock and represents a cost to the business.
                        </small>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm mt-3">
                <div class="card-header bg-secondary text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-cogs mr-2"></i>Actions
                    </h5>
                </div>

                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('admin.wastage.edit', $wastage) }}" class="btn btn-primary">
                            <i class="fas fa-edit mr-1"></i> Edit Wastage
                        </a>
                        <a href="{{ route('admin.inventory.adjustments.index', ['item' => $wastage->inventoryItem->name]) }}" class="btn btn-info">
                            <i class="fas fa-history mr-1"></i> View Related Adjustments
                        </a>
                        <form action="{{ route('admin.wastage.destroy', $wastage) }}" method="POST" class="mt-2"
                              onsubmit="return confirm('Are you sure you want to delete this wastage record? This will restore the stock to inventory.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-block">
                                <i class="fas fa-trash mr-1"></i> Delete & Restore Stock
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
