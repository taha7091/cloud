@extends('layouts.admin')

@section('content')
<style>
/* Pure CSS Styles for Company Info Page */

/* Container */
.container-fluid {
    width: 100%;
    padding: 1.5rem;
    box-sizing: border-box;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
}

.page-header h3 {
    margin: 0;
    font-weight: bold;
    font-size: 1.5rem;
}

.page-header small {
    color: #6c757d;
}

/* Alert */
.alert {
    padding: 0.75rem 1rem;
    margin-bottom: 1rem;
    border: 1px solid transparent;
    border-radius: 0.375rem;
    display: flex;
    align-items: center;
}

.alert-success {
    color: #155724;
    background-color: #d4edda;
    border-color: #c3e6cb;
}

.alert-dismissible .btn-close {
    background: none;
    border: none;
    font-size: 1.25rem;
    cursor: pointer;
    padding: 0;
    margin-left: auto;
}

/* Row and Columns */
.row {
    display: flex;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.col-lg-6 {
    flex: 1 1 45%;
    min-width: 300px;
}

/* Cards */
.card {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    height: 100%;
    display: flex;
    flex-direction: column;
}

.card-header {
    padding: 0.75rem 1rem;
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    font-weight: 600;
    border-top-left-radius: 0.375rem;
    border-top-right-radius: 0.375rem;
}

.card-body {
    padding: 1rem;
    flex: 1;
}

/* Form Elements */
.form-label {
    margin-bottom: 0.5rem;
    font-size: 0.875rem;
    color: #6c757d;
}

.form-control {
    display: block;
    width: 100%;
    padding: 0.375rem 0.75rem;
    font-size: 1rem;
    line-height: 1.5;
    color: #495057;
    background-color: #fff;
    background-clip: padding-box;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.form-control:focus {
    color: #495057;
    background-color: #fff;
    border-color: #80bdff;
    outline: 0;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.input-group {
    display: flex;
}

.input-group .form-control {
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}

.input-group .btn {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
}

/* Buttons */
.btn {
    display: inline-block;
    font-weight: 400;
    line-height: 1.5;
    color: #212529;
    text-align: center;
    text-decoration: none;
    vertical-align: middle;
    cursor: pointer;
    user-select: none;
    background-color: transparent;
    border: 1px solid transparent;
    padding: 0.375rem 0.75rem;
    font-size: 1rem;
    border-radius: 0.375rem;
    transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}

.btn-outline-secondary {
    color: #6c757d;
    border-color: #6c757d;
}

.btn-outline-secondary:hover {
    color: #fff;
    background-color: #6c757d;
    border-color: #6c757d;
}

.btn-primary {
    color: #fff;
    background-color: #007bff;
    border-color: #007bff;
}

.btn-primary:hover {
    color: #fff;
    background-color: #0056b3;
    border-color: #004085;
}

.btn-light {
    color: #212529;
    background-color: #f8f9fa;
    border-color: #f8f9fa;
}

.btn-light:hover {
    color: #212529;
    background-color: #e2e6ea;
    border-color: #dae0e5;
}

.text-end {
    text-align: right;
}

.mb-3, .mb-4 {
    margin-bottom: 1rem;
}

.mb-4 {
    margin-bottom: 1.5rem;
}

.text-muted {
    color: #6c757d;
}

.small {
    font-size: 0.875rem;
}

.fw-bold {
    font-weight: bold;
}

.fw-semibold {
    font-weight: 600;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 1050;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0, 0, 0, 0.5);
}

.modal.show {
    display: block;
}

.modal-dialog {
    position: relative;
    width: auto;
    margin: 1.75rem auto;
    max-width: 500px;
}

.modal-content {
    position: relative;
    display: flex;
    flex-direction: column;
    width: 100%;
    pointer-events: auto;
    background-color: #fff;
    background-clip: padding-box;
    border: 1px solid rgba(0, 0, 0, 0.2);
    border-radius: 0.3rem;
    outline: 0;
}

.modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding: 1rem;
    border-bottom: 1px solid #dee2e6;
    border-top-left-radius: calc(0.3rem - 1px);
    border-top-right-radius: calc(0.3rem - 1px);
}

.modal-title {
    margin-bottom: 0;
    line-height: 1.5;
}

.btn-close {
    padding: 0.5rem;
    margin: -0.5rem -0.5rem -0.5rem auto;
    background: none;
    border: none;
    font-size: 1.25rem;
    cursor: pointer;
}

.modal-body {
    position: relative;
    flex: 1 1 auto;
    padding: 1rem;
}

.modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 0.75rem;
    border-top: 1px solid #dee2e6;
    border-bottom-right-radius: calc(0.3rem - 1px);
    border-bottom-left-radius: calc(0.3rem - 1px);
}

/* Tab Styles */
.tabs-container {
    width: 100%;
}

.tabs-header {
    display: flex;
    background: #f8f9fa;
    border-radius: 8px 8px 0 0;
    border: 1px solid #dee2e6;
    border-bottom: none;
    overflow: hidden;
}

.tab-button {
    flex: 1;
    padding: 12px 20px;
    background: none;
    border: none;
    border-right: 1px solid #dee2e6;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    color: #6c757d;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.tab-button:last-child {
    border-right: none;
}

.tab-button:hover {
    background: rgba(0, 123, 255, 0.1);
    color: #007bff;
}

.tab-button.active {
    background: #007bff;
    color: white;
    font-weight: 600;
}

.tab-button i {
    font-size: 16px;
}

.tabs-content {
    border: 1px solid #dee2e6;
    border-top: none;
    border-radius: 0 0 8px 8px;
    background: white;
}

.tab-pane {
    display: none;
    padding: 20px;
}

.tab-pane.active {
    display: block;
}

/* Stat Card Styles */
.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 1rem;
    opacity: 0.9;
    margin-bottom: 10px;
}

.stat-description {
    font-size: 0.875rem;
    opacity: 0.8;
}

/* Responsive */
@media (max-width: 768px) {
    .row {
        flex-direction: column;
    }
    .col-lg-6 {
        flex: 1 1 100%;
    }

    .tabs-header {
        flex-direction: column;
    }

    .tab-button {
        border-right: none;
        border-bottom: 1px solid #dee2e6;
    }

    .tab-button:last-child {
        border-bottom: none;
    }

    .stat-card {
        margin-bottom: 15px;
    }
}
</style>
<div class="container-fluid">

    {{-- Page Header --}}
    <div class="page-header">
        <div>
            <h3 class="fw-bold">Company Information</h3>
            <small class="text-muted">Manage your company's basic details</small>
        </div>
    </div>

    {{-- Success Message --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Tab Navigation --}}
    <div class="tabs-container">
        <div class="tabs-header">
            <button class="tab-button active" onclick="showTab('branch-info')">
                <i class="fas fa-map-marker-alt"></i>
                Branch Info
            </button>
            <button class="tab-button" onclick="showTab('company-info')">
                <i class="fas fa-building"></i>
                Company Info
            </button>
            <button class="tab-button" onclick="showTab('opening-hours')">
                <i class="fas fa-clock"></i>
                Opening Hours
            </button>
            <button class="tab-button" onclick="showTab('workstation')">
                <i class="fas fa-desktop"></i>
                Workstation
            </button>
            <button class="tab-button" onclick="showTab('data-management')">
                <i class="fas fa-database"></i>
                Data Management
            </button>
        </div>

        {{-- Tab Content --}}
        <div class="tabs-content">
            {{-- Branch Info Tab --}}
            <div id="branch-info" class="tab-pane active">
                <div class="card">
                    <div class="card-header fw-semibold">
                        <i class="fas fa-map-marker-alt"></i>
                        Branch Information
                    </div>
                    <div class="card-body">
                        <div class="mb-4">
                            <label for="branchSelect" class="form-label text-muted small">Select Branch</label>
                            <select class="form-control" id="branchSelect">
                                <option value="">Choose a branch...</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}"
                                            data-name="{{ $branch->name }}"
                                            data-address="{{ $branch->address }}"
                                            data-phone="{{ $branch->phone }}"
                                            data-registration="{{ $branch->registration_number }}"
                                            data-currency="{{ $branch->currency }}"
                                            data-secondary-currency="{{ $branch->secondary_currency }}"
                                            data-messages="{{ $branch->messages }}">
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="branchDetails" style="display: none;">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Branch Name</label>
                                        <input type="text" class="form-control" id="branchName" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Address</label>
                                        <input type="text" class="form-control" id="branchAddress" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Phone Number</label>
                                        <input type="text" class="form-control" id="branchPhone" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Registration Number</label>
                                        <input type="text" class="form-control" id="branchRegistration" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Main Currency</label>
                                        <input type="text" class="form-control" id="branchCurrency" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Secondary Currency</label>
                                        <input type="text" class="form-control" id="branchSecondaryCurrency" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted small">Messages</label>
                                        <div id="branchMessages">
                                            <input type="text" class="form-control mb-2" id="message1" readonly placeholder="Message 1">
                                            <input type="text" class="form-control mb-2" id="message2" readonly placeholder="Message 2">
                                            <input type="text" class="form-control mb-2" id="message3" readonly placeholder="Message 3">
                                            <input type="text" class="form-control mb-2" id="message4" readonly placeholder="Message 4">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Company Info Tab --}}
            <div id="company-info" class="tab-pane">
                <div class="row">
                    {{-- Read-only / Request Change Section --}}
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header fw-semibold">
                                <i class="fas fa-building"></i>
                                Company Identity
                            </div>

                            <div class="card-body">
                                {{-- Company Name --}}
                                <div class="mb-4">
                                    <label class="form-label text-muted small">Company Name</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="{{ $company->name }}" readonly>
                                        <button class="btn btn-outline-secondary"
                                                type="button"
                                                data-bs-toggle="modal"
                                                data-bs-target="#requestChangeModal"
                                                data-field="name">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- Phone --}}
                                <div class="mb-3">
                                    <label class="form-label text-muted small">Phone Number</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="{{ $company->contact_phone }}" readonly>
                                        <button class="btn btn-outline-secondary"
                                                type="button"
                                                data-bs-toggle="modal"
                                                data-bs-target="#requestChangeModal"
                                                data-field="phone">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    </div>
                                </div>

                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    These fields require admin approval to change.
                                </small>
                            </div>
                        </div>
                    </div>

                    {{-- Editable Info Section --}}
                    <div class="col-lg-6">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-light fw-semibold">
                                <i class="fas fa-edit me-2"></i>
                                Contact Information
                            </div>

                            <div class="card-body">
                                <form action="{{ route('admin.company-info.update') }}" method="POST">
                                    @csrf
                                    @method('PUT')

                                    <div class="mb-3">
                                        <label for="address" class="form-label text-muted small">Address</label>
                                        <input type="text"
                                               class="form-control"
                                               id="address"
                                               name="address"
                                               value="{{ $company->address }}">
                                    </div>

                                    <div class="mb-4">
                                        <label for="email" class="form-label text-muted small">Email</label>
                                        <input type="email"
                                               class="form-control"
                                               id="email"
                                               name="email"
                                               value="{{ $company->email }}">
                                    </div>

                                    <div class="text-end">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-save me-1"></i>
                                            Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Opening Hours Tab --}}
            <div id="opening-hours" class="tab-pane">
                <div class="card">
                    <div class="card-header fw-semibold">
                        <i class="fas fa-clock"></i>
                        Opening Hours Management
                    </div>
                    <div class="card-body">
                        @if($branches->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Branch Name</th>
                                            <th>Opening Hours</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($branches as $branch)
                                            <tr>
                                                <td>{{ $branch->name }}</td>
                                                <td>{{ $branch->opening_hours ?? 'Not set' }}</td>
                                                <td>
                                                    <button class="btn btn-outline-secondary btn-sm"
                                                            type="button"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#requestChangeModal"
                                                            data-field="branch_opening_hours"
                                                            data-entity-id="{{ $branch->id }}"
                                                            data-current-value="{{ $branch->opening_hours }}">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted">No branches found.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Workstation Tab --}}
            <div id="workstation" class="tab-pane">
                <div class="card">
                    <div class="card-header fw-semibold">
                        <i class="fas fa-desktop"></i>
                        Workstation Information
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="stat-card mb-4">
                                    <div class="stat-number">{{ $company->active_device_count }}</div>
                                    <div class="stat-label">Active POS Devices</div>
                                    <div class="stat-description">
                                        Total: {{ $company->active_device_count }}/{{ $company->device_limit }}
                                        @if($company->can_activate_more)
                                            <span class="text-success">✅ Can activate more</span>
                                        @else
                                            <span class="text-danger">❌ Limit reached</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="stat-card mb-4">
                                    <div class="stat-number">{{ $company->remaining_device_slots }}</div>
                                    <div class="stat-label">Remaining Slots</div>
                                    <div class="stat-description">
                                        Available device slots for activation
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if($branches->count() > 0)
                            <div class="mt-4">
                                <h5 class="mb-3">Devices by Branch</h5>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Branch Name</th>
                                                <th>Total Devices</th>
                                                <th>Active Devices</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($branches as $branch)
                                                <tr>
                                                    <td>{{ $branch->name }}</td>
                                                    <td>{{ $branch->posDevices->count() }}</td>
                                                    <td>{{ $branch->posDevices->where('is_activated', true)->count() }}</td>
                                                    <td>
                                                        @if($branch->posDevices->where('is_activated', true)->count() > 0)
                                                            <span class="badge bg-success">Active</span>
                                                        @else
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Data Management Tab --}}
            <div id="data-management" class="tab-pane">
                <div class="card">
                    <div class="card-header fw-semibold">
                        <i class="fas fa-database"></i>
                        Data Management & Reset Requests
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Warning:</strong> These operations are irreversible and require admin approval. Please use with extreme caution.
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="card border-danger mb-4">
                                    <div class="card-body text-center">
                                        <i class="fas fa-shopping-cart fa-3x text-danger mb-3"></i>
                                        <h5 class="card-title">Reset Sales Data</h5>
                                        <p class="card-text text-muted small">
                                            Clear all sales transactions and related data. This will permanently delete all sales records.
                                        </p>
                                        <button class="btn btn-outline-danger btn-sm"
                                                onclick="requestDataReset('sales')">
                                            <i class="fas fa-paper-plane me-1"></i>
                                            Request Reset
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card border-warning mb-4">
                                    <div class="card-body text-center">
                                        <i class="fas fa-boxes fa-3x text-warning mb-3"></i>
                                        <h5 class="card-title">Reset Inventory</h5>
                                        <p class="card-text text-muted small">
                                            Reset all inventory transactions, stock levels, and purchase records to initial state.
                                        </p>
                                        <button class="btn btn-outline-warning btn-sm"
                                                onclick="requestDataReset('inventory')">
                                            <i class="fas fa-paper-plane me-1"></i>
                                            Request Reset
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="card border-dark mb-4">
                                    <div class="card-body text-center">
                                        <i class="fas fa-trash-alt fa-3x text-dark mb-3"></i>
                                        <h5 class="card-title">Reset All Data</h5>
                                        <p class="card-text text-muted small">
                                            Complete system reset. This will clear ALL data including users, settings, and configurations.
                                        </p>
                                        <button class="btn btn-outline-dark btn-sm"
                                                onclick="requestDataReset('all')">
                                            <i class="fas fa-paper-plane me-1"></i>
                                            Request Reset
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <h6 class="fw-bold mb-3">Reset Request History</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Request Type</th>
                                            <th>Status</th>
                                            <th>Requested By</th>
                                        </tr>
                                    </thead>
                                    <tbody id="resetRequestsTable">
                                        <!-- Reset requests will be loaded here -->
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                No reset requests found
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Request Change Modal --}}
<div class="modal" id="requestChangeModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Request Change</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <form action="{{ route('admin.company-info.request-change') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <input type="hidden" name="field" id="modalField">
                    <input type="hidden" name="entity_id" id="modalEntityId">
                    <input type="hidden" name="current_value" id="modalCurrentValue">

                    <div class="mb-3">
                        <label class="form-label text-muted small">Current Value</label>
                        <input type="text"
                               class="form-control"
                               id="modalCurrentValueDisplay"
                               readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small">New Value</label>
                        <input type="text"
                               class="form-control"
                               id="modalValue"
                               name="value"
                               placeholder="Enter new value"
                               required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Tab switching functionality
    function showTab(tabId) {
        // Hide all tab panes
        const tabPanes = document.querySelectorAll('.tab-pane');
        tabPanes.forEach(pane => {
            pane.classList.remove('active');
        });

        // Remove active class from all tab buttons
        const tabButtons = document.querySelectorAll('.tab-button');
        tabButtons.forEach(button => {
            button.classList.remove('active');
        });

        // Show selected tab pane
        const selectedTab = document.getElementById(tabId);
        if (selectedTab) {
            selectedTab.classList.add('active');
        }

        // Add active class to clicked tab button
        const clickedButton = document.querySelector(`[onclick="showTab('${tabId}')"]`);
        if (clickedButton) {
            clickedButton.classList.add('active');
        }
    }

    // Branch selection functionality
    document.getElementById('branchSelect').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const branchDetails = document.getElementById('branchDetails');

        if (this.value === '') {
            branchDetails.style.display = 'none';
            return;
        }

        // Populate branch details
        document.getElementById('branchName').value = selectedOption.getAttribute('data-name') || '';
        document.getElementById('branchAddress').value = selectedOption.getAttribute('data-address') || '';
        document.getElementById('branchPhone').value = selectedOption.getAttribute('data-phone') || '';
        document.getElementById('branchRegistration').value = selectedOption.getAttribute('data-registration') || '';
        document.getElementById('branchCurrency').value = selectedOption.getAttribute('data-currency') || '';
        document.getElementById('branchSecondaryCurrency').value = selectedOption.getAttribute('data-secondary-currency') || '';

        // Handle messages (split by newlines or pipes)
        const messages = selectedOption.getAttribute('data-messages') || '';
        const messageLines = messages.split(/[\n|]/).slice(0, 4); // Split by newline or pipe, take first 4

        for (let i = 1; i <= 4; i++) {
            const messageInput = document.getElementById('message' + i);
            messageInput.value = messageLines[i - 1] ? messageLines[i - 1].trim() : '';
        }

        branchDetails.style.display = 'block';
    });

    // Data reset request functionality
    function requestDataReset(type) {
        if (!confirm(`Are you sure you want to request a ${type} data reset? This action requires admin approval and cannot be undone.`)) {
            return;
        }

        // Send AJAX request to submit data reset request
        fetch('/admin/company-info/request-data-reset', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                reset_type: type
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Data reset request submitted successfully. It will be reviewed by an administrator.');
                // Optionally reload the page or update the reset requests table
                location.reload();
            } else {
                alert('Failed to submit data reset request. Please try again.');
            }
        })
        .catch(error => {
            console.error('Error submitting data reset request:', error);
            alert('An error occurred while submitting the request. Please try again.');
        });
    }

    // Show modal
    document.querySelectorAll('[data-bs-toggle="modal"][data-bs-target="#requestChangeModal"]').forEach(button => {
        button.addEventListener('click', function() {
            const field = this.getAttribute('data-field');
            const entityId = this.getAttribute('data-entity-id') || '';
            const currentValue = this.getAttribute('data-current-value') || '';

            document.getElementById('modalField').value = field;
            document.getElementById('modalEntityId').value = entityId;
            document.getElementById('modalCurrentValue').value = currentValue;
            document.getElementById('modalCurrentValueDisplay').value = currentValue;
            document.getElementById('modalValue').value = '';

            let title = 'Request Change – ' + field.charAt(0).toUpperCase() + field.slice(1);
            if (field === 'brand_name') {
                title = 'Request Change – Brand Name';
            } else if (field === 'branch_name') {
                title = 'Request Change – Branch Name';
            }
            document.querySelector('#requestChangeModal .modal-title').textContent = title;
            document.getElementById('requestChangeModal').classList.add('show');
        });
    });

    // Hide modal
    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('requestChangeModal').classList.remove('show');
        });
    });

    // Hide modal on backdrop click
    document.getElementById('requestChangeModal').addEventListener('click', function(event) {
        if (event.target === this) {
            this.classList.remove('show');
        }
    });
</script>
@endpush
