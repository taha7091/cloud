@extends('layouts.admin')

@section('content')
<div class="container">
    <h1>Company Change Requests</h1>

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="requests-container">
        @php
            $viewer = auth()->user();
            $isSupportViewer = $viewer
                && !$viewer->isMasterAdmin()
                && (
                    $viewer->hasSupportPermission('change_requests')
                    || (bool) data_get($viewer->support_permissions, 'change_requests', false)
                );
        @endphp

        @foreach ($changeRequests as $request)
            <div class="request-card">
                <div class="request-header">
                    <h5>{{ $request->company->name }}</h5>
                    <span class="status status-{{ $request->status }}">{{ ucfirst($request->status) }}</span>
                </div>
                <div class="request-body">
                    @php
                        $fieldLabels = [
                            'name' => 'Customer Name',
                            'email' => 'Customer Email',
                            'phone' => 'Customer Phone',
                            'brand_name' => 'Brand Name',
                            'branch_name' => 'Branch Name',
                            'add_brand_default_data' => 'Add Brand Default Data',
                        ];
                    @endphp
                    <p><strong>Requester:</strong> {{ $request->requester->name }}</p>
                    <p><strong>Field:</strong> {{ $fieldLabels[$request->field_type] ?? $request->field_type }}</p>
                    <p><strong>Current Value:</strong> {{ $request->current_value }}</p>
                    <p><strong>Requested Value:</strong> {{ $request->requested_value }}</p>
                    @if(str_starts_with($request->field_type, 'data_reset_'))
                        <p><strong>Reason:</strong> {{ $request->request_reason ?? 'N/A' }}</p>
                        <p>
                            <strong>ID Photo:</strong>
                            @if($request->id_photo_path)
                                <a href="{{ asset('storage/' . $request->id_photo_path) }}" target="_blank" rel="noopener">View</a>
                            @else
                                N/A
                            @endif
                        </p>
                        <p>
                            <strong>Reset Proof:</strong>
                            @if($request->reset_proof_path)
                                <a href="{{ asset('storage/' . $request->reset_proof_path) }}" target="_blank" rel="noopener">View</a>
                            @else
                                N/A
                            @endif
                        </p>
                    @endif
                </div>
                <div class="request-actions">
                    @if ($request->status === 'pending')
<form action="{{ $isSupportViewer ? route('admin.customer-support-pages.change-requests.approve', $request) : route('admin.company-change-requests.approve', $request) }}" method="POST" style="display: inline-block;">
                            @csrf
                            <button type="submit" class="btn-approve">Approve</button>
                        </form>
                        <button type="button" class="btn-reject" data-bs-toggle="modal" data-bs-target="#rejectModal-{{ $request->id }}">
                            Reject
                        </button>
                    @endif
                </div>
            </div>

            <!-- Reject Modal -->
            <div class="modal fade" id="rejectModal-{{ $request->id }}" tabindex="-1" aria-labelledby="rejectModalLabel-{{ $request->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="rejectModalLabel-{{ $request->id }}">Reject Change Request</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="{{ $isSupportViewer ? route('admin.customer-support-pages.change-requests.reject', $request) : route('admin.company-change-requests.reject', $request) }}" method="POST">
                            @csrf
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="review_notes-{{ $request->id }}" class="form-label">Reason for Rejection</label>
                                    <textarea class="form-control" id="review_notes-{{ $request->id }}" name="review_notes" rows="3" required></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-danger">Reject</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('styles')
<style>
.requests-container {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    padding: 20px;
}

.request-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    width: calc(33.333% - 20px);
    min-width: 300px;
    padding: 20px;
    box-sizing: border-box;
}

.request-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.request-header h5 {
    margin: 0;
    color: #333;
}

.status {
    padding: 5px 10px;
    border-radius: 4px;
    font-size: 0.9em;
    font-weight: bold;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-approved {
    background: #d4edda;
    color: #155724;
}

.status-rejected {
    background: #f8d7da;
    color: #721c24;
}

.request-body p {
    margin: 5px 0;
    color: #555;
}

.request-actions {
    margin-top: 15px;
    text-align: right;
}

.btn-approve, .btn-reject {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 0.9em;
    margin-left: 10px;
}

.btn-approve {
    background: #28a745;
    color: white;
}

.btn-approve:hover {
    background: #218838;
}

.btn-reject {
    background: #dc3545;
    color: white;
}

.btn-reject:hover {
    background: #c82333;
}
</style>
@endpush
