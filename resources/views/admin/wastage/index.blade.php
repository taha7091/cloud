@extends('layouts.admin')

@section('title', 'Wastage Management')

@section('content')
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Wastage Management</h2>
    <a href="{{ route('admin.wastage.create') }}" class="btn btn-primary">Record New Wastage</a>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.wastage.index') }}" class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Location</label>
          <select name="location_id" class="form-select">
            <option value="">All locations</option>
            @foreach($locations as $loc)
              <option value="{{ $loc->id }}" @selected(request('location_id')==$loc->id)>{{ $loc->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Item name/code</label>
          <input type="text" name="item" value="{{ request('item') }}" class="form-control" placeholder="Search item name or code">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date from</label>
          <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date to</label>
          <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
        </div>
        <div class="col-md-2">
          <label class="form-label">&nbsp;</label>
          <div class="d-flex gap-2">
            <button class="btn btn-outline-primary">Filter</button>
            <a href="{{ route('admin.wastage.index') }}" class="btn btn-light">Reset</a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-striped table-hover mb-0">
          <thead>
            <tr>
              <th>WST #</th>
              <th>Date</th>
              <th>Item</th>
              <th>Location</th>
              <th>Reason</th>
              <th class="text-end">Quantity</th>
              <th class="text-end">Unit Cost</th>
              <th class="text-end">Total Cost</th>
              <th>User</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @forelse($wastages as $wastage)
              <tr>
                <td><a href="{{ route('admin.wastage.show', $wastage) }}">{{ $wastage->number }}</a></td>
                <td>{{ $wastage->wastage_date->format('Y-m-d') }}</td>
                <td>{{ $wastage->inventoryItem->name ?? '#' }}</td>
                <td>{{ $wastage->location->name ?? '-' }}</td>
                <td>{{ $wastage->wastageReason->name ?? '-' }}</td>
                <td class="text-end">{{ number_format($wastage->quantity, 4) }}</td>
                <td class="text-end">${{ number_format($wastage->unit_cost, 4) }}</td>
                <td class="text-end">${{ number_format($wastage->total_cost, 4) }}</td>
                <td>{{ $wastage->user->name ?? '-' }}</td>
                <td>
                  <div class="btn-group" role="group">
                    <a href="{{ route('admin.wastage.show', $wastage) }}" class="btn btn-sm btn-outline-secondary">View</a>
                    <a href="{{ route('admin.wastage.edit', $wastage) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    <form action="{{ route('admin.wastage.destroy', $wastage) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Are you sure you want to delete this wastage record? This will restore the stock.');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="10" class="text-center p-4">No wastage records found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="p-3">
        {{ $wastages->links() }}
      </div>
    </div>
  </div>
</div>
@endsection
