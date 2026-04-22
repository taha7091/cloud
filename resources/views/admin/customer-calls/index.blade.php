@extends('layouts.admin')

@section('title', 'Customer Calls')
@section('page-title', 'Customer Calls')

@section('content')
<style>
    .calls-shell { background: #ececec; border: 1px solid #cfcfcf; padding: 10px; }
    .calls-top { display: flex; justify-content: space-between; gap: 12px; align-items: flex-end; margin-bottom: 10px; }
    .calls-search label { font-size: 12px; color: #444; display: block; margin-bottom: 4px; }
    .calls-search input { width: 250px; padding: 7px 10px; border: 1px solid #a9b8c7; border-radius: 2px; }
    .calls-actions { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
    .btn-mini { border: 1px solid #444; color: #fff; padding: 6px 10px; font-size: 12px; border-radius: 2px; text-decoration: none; cursor: pointer; }
    .btn-danger-mini { background: #e60000; }
    .btn-dark-mini { background: #243447; }
    .btn-teal-mini { background: #3d5e6d; }
    .btn-green-mini { background: #008500; }
    .calls-grid { display: grid; grid-template-columns: 58% 42%; border-top: 1px dashed #bcbcbc; min-height: 420px; }
    .calls-left { padding: 10px 8px 10px 0; border-right: 1px dashed #bcbcbc; }
    .calls-right { padding: 10px 0 10px 16px; }
    .field-label { display: block; font-size: 12px; margin-bottom: 4px; color: #222; }
    .field-input, .field-select, .field-textarea { width: 100%; border: 1px solid #bcbcbc; padding: 8px; border-radius: 2px; background: #fff; }
    .field-textarea { min-height: 102px; resize: vertical; }
    .pill-row { display: flex; gap: 6px; flex-wrap: wrap; margin: 8px 0 6px; }
    .pill-btn { border: 1px solid #8e8e8e; background: #9a9a9a; color: #fff; font-size: 12px; padding: 3px 8px; border-radius: 3px; cursor: pointer; }
    .calls-footer { margin-top: 10px; display: flex; gap: 8px; }
    .btn-reset { background: #4f2f2f; color: #fff; border: 1px solid #3b1f1f; padding: 6px 12px; border-radius: 2px; cursor: pointer; }
    .btn-save { background: #264a6d; color: #fff; border: 1px solid #1b354f; padding: 6px 12px; border-radius: 2px; cursor: pointer; }
    .info-table { width: 100%; border-collapse: collapse; font-size: 15px; }
    .info-table td { padding: 4px 0; vertical-align: top; }
    .info-table td:first-child { width: 42%; color: #111; font-weight: 600; }
    .info-muted { color: #3f3f3f; }
    .info-ok { color: #0c8b00; font-weight: 700; }
    .icon-btn { border: 1px solid #3a4b64; background: #2a3d59; color: #fff; width: 22px; height: 22px; border-radius: 2px; font-size: 12px; }

    .calls-modal-overlay { position: fixed; inset: 0; background: rgba(0, 0, 0, 0.22); display: none; align-items: center; justify-content: center; z-index: 2000; }
    .calls-modal-overlay.active { display: flex; }
    .calls-modal { width: min(920px, 94vw); background: #fff; border: 2px solid #4d6184; border-radius: 4px; }
    .calls-modal-head { display: flex; justify-content: space-between; align-items: center; padding: 14px 18px 10px; border-bottom: 1px solid #e1e1e1; }
    .calls-modal-title { font-size: 28px; color: #1f3350; line-height: 1.1; }
    .calls-modal-subtitle { color: #9a9a9a; font-size: 12px; margin-top: 2px; }
    .close-btn { border: none; background: transparent; font-size: 26px; cursor: pointer; color: #78879f; }
    .calls-modal-body { padding: 14px 14px 16px; }
    .renew-link-btn { float: right; margin-bottom: 8px; border: 1px solid #2c3f5a; background: #2f4668; color: #fff; padding: 8px 12px; border-radius: 3px; font-size: 13px; }
    .tabs { display: flex; gap: 2px; border-bottom: 1px solid #d7d7d7; margin-bottom: 14px; clear: both; }
    .tab { padding: 9px 14px; font-size: 14px; border: 1px solid transparent; border-bottom: none; background: #fff; cursor: pointer; color: #2157a6; }
    .tab.active { border-color: #d7d7d7; border-bottom-color: #fff; color: #111; background: #fff; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }
    .contact-grid { width: 100%; border-collapse: collapse; }
    .contact-grid td { padding: 6px 8px; border-bottom: 1px solid #ececec; font-size: 15px; }
    .contact-grid td:nth-child(1) { width: 25%; font-weight: 600; }
    .contact-grid td:nth-child(2) { width: 35%; }
    .contact-grid td:nth-child(3) { width: 18%; font-weight: 600; }
    .section-title { margin: 12px 0 8px; font-weight: 700; text-align: center; color: #333; }
    .mini-grid { width: 100%; border-collapse: collapse; }
    .mini-grid td { padding: 5px 8px; font-size: 14px; border-bottom: 1px solid #efefef; }
    .branch-table { width: 100%; border-collapse: collapse; font-size: 15px; }
    .branch-table th, .branch-table td { padding: 8px; border-bottom: 1px solid #e4e4e4; text-align: left; }
    .branch-table th { background: #f0f0f0; font-weight: 700; }
    .cloud-wrap { display: grid; grid-template-columns: 1fr 290px; gap: 12px; }
    .cloud-left { border-right: 1px solid #d7d7d7; padding-right: 10px; }
    .cloud-grid { width: 100%; border-collapse: collapse; font-size: 14px; }
    .cloud-grid td { padding: 6px 4px; border-bottom: 1px solid #ececec; vertical-align: middle; }
    .cloud-grid td:nth-child(1) { width: 55%; font-weight: 600; color: #111; }
    .cloud-grid td:nth-child(2) { width: 40%; }
    .cloud-grid td:nth-child(3) { width: 5%; text-align: right; }
    .cloud-edit-btn { border: 1px solid #3a4b64; background: #2f4568; color: #fff; border-radius: 2px; font-size: 11px; width: 22px; height: 18px; }
    .cloud-line-title { margin: 10px 0 4px; font-weight: 700; border-top: 1px solid #9b9b9b; padding-top: 8px; }
    .cloud-expiry { width: 100%; border-collapse: collapse; font-size: 14px; }
    .cloud-expiry td { padding: 4px 2px; }
    .cloud-expiry td:nth-child(1) { width: 55%; }
    .cloud-expiry td:nth-child(2) { width: 45%; }
    .cloud-actions { display: flex; flex-direction: column; gap: 8px; }
    .cloud-action-btn { border: 1px solid #1e2d47; background: linear-gradient(#3f4f69, #26374f); color: #fff; border-radius: 2px; padding: 9px 10px; font-size: 14px; text-align: center; font-weight: 600; }
    .cloud-action-btn.disabled { background: linear-gradient(#9aa3ae, #818a97); border-color: #758092; color: #e9edf3; }
    .cloud-master-row { font-weight: 700; }
    .live-txt { color: #199c2b; font-size: 12px; margin-left: 6px; }
    .cloud-red { color: #d00000; }
    .cloud-green { color: #0c8b00; }
    .cloud-acc-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
    .cloud-acc-table td { border-bottom: 1px solid #e8e8e8; padding: 6px 4px; vertical-align: top; }
    .cloud-acc-table td:first-child { width: 55%; font-weight: 700; }
    .branch-lines div { line-height: 1.6; }
    .request-box { border: 1px solid #d9d9d9; background: #fafafa; padding: 12px; border-radius: 3px; max-width: 680px; }
    .request-box .row { display: grid; grid-template-columns: 170px 1fr; gap: 8px; align-items: center; margin-bottom: 8px; }
    .request-box label { font-size: 13px; font-weight: 600; color: #222; }
    .request-box input, .request-box select { border: 1px solid #bcbcbc; padding: 6px 8px; border-radius: 2px; width: 100%; }
    .request-box .submit-row { margin-top: 10px; }
    .request-box .submit-btn { border: 1px solid #1e2d47; background: #2f4668; color: #fff; border-radius: 2px; padding: 8px 12px; font-size: 13px; }

    @media (max-width: 992px) {
        .calls-grid { grid-template-columns: 1fr; }
        .calls-left { border-right: none; border-bottom: 1px dashed #bcbcbc; padding-right: 0; }
        .calls-right { padding-left: 0; }
        .calls-search input { width: 100%; }
        .calls-top { flex-direction: column; align-items: stretch; }
        .cloud-wrap { grid-template-columns: 1fr; }
        .cloud-left { border-right: none; padding-right: 0; }
    }
</style>

<div class="calls-shell">
    @if(session('success'))
        <div style="margin-bottom:8px;padding:8px 10px;background:#e7f7e8;border:1px solid #9ed2a3;color:#155724;">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div style="margin-bottom:8px;padding:8px 10px;background:#fdeaea;border:1px solid #e5a1a1;color:#842029;">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div style="margin-bottom:8px;padding:8px 10px;background:#fdeaea;border:1px solid #e5a1a1;color:#842029;">
            {{ $errors->first() }}
        </div>
    @endif
    @if(!empty($invalidCustomerId))
        <div style="margin-bottom:8px;padding:8px 10px;background:#fdeaea;border:1px solid #e5a1a1;color:#842029;">
            Invalid company id
        </div>
    @endif

    <form method="GET" class="calls-top">
        <div class="calls-search">
            <label for="customer_id">Search By Branch Id</label>
            <input id="customer_id" name="customer_id" value="{{ $customerId ?? '' }}" placeholder="Enter branch id">
        </div>
        <div class="calls-actions">
            <button type="button" class="btn-mini btn-danger-mini">System Down {{ $systemDownCount }}</button>
            <button type="button" class="btn-mini btn-dark-mini">Preview</button>
            <button type="button" class="btn-mini btn-teal-mini">Create Service call</button>
            <button type="button" class="btn-mini btn-green-mini">Request Sales</button>
            <button type="submit" class="btn-mini btn-dark-mini">Search</button>
        </div>
    </form>

    <div class="calls-grid">
        <div class="calls-left">
            <form method="POST" action="{{ route('admin.customer-calls.store') }}">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $company?->id }}">
                <input type="hidden" name="branch_id" value="{{ $selectedBranch?->id }}">

                <label class="field-label">Question <span style="color:#c20000;">*</span></label>
                <div style="display:flex; gap:8px; align-items:center;">
                    <select class="field-select" id="questionSelect" name="question" required>
                        <option value="">Select Question</option>
                        @foreach($quickQuestions as $q)
                            <option value="{{ $q }}" {{ old('question') === $q ? 'selected' : '' }}>{{ $q }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="icon-btn" id="appendQuestionBtn">+</button>
                </div>

                <div class="pill-row">
                    @foreach($quickQuestions as $q)
                        <button type="button" class="pill-btn quick-question" data-question="{{ $q }}">{{ $q }}</button>
                    @endforeach
                </div>

                <label class="field-label">Answer</label>
                <textarea class="field-textarea" id="answerField" name="answer">{{ old('answer') }}</textarea>

                <label class="field-label" style="margin-top:8px;">Remarks</label>
                <input class="field-input" id="remarksField" name="remarks" value="{{ old('remarks') }}">

                <label class="field-label" style="margin-top:8px;">Status</label>
                <select class="field-select" name="status">
                    <option value="open" {{ old('status', 'open') === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="resolved" {{ old('status') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                    <option value="closed" {{ old('status') === 'closed' ? 'selected' : '' }}>Closed</option>
                </select>

                <div class="calls-footer">
                    <button type="button" class="btn-reset" id="resetFormBtn">Reset</button>
                    <button type="submit" class="btn-save" {{ $company ? '' : 'disabled' }}>Save</button>
                </div>
            </form>
        </div>

        <div class="calls-right">
            @if($company)
                <table class="info-table">
                    <tr>
                        <td>Customer:</td>
                        <td>{{ $company->id }} - {{ $company->name }} <button type="button" class="icon-btn" id="openContactBtn" style="float:right;">👤</button></td>
                    </tr>
                    <tr><td>Branch:</td><td>{{ $selectedBranch ? ($selectedBranch->id . ' - ' . $selectedBranch->name) : '-' }}</td></tr>
                    <tr><td>Customer Name:</td><td>{{ $company->name }}</td></tr>
                    <tr><td>Date Created:</td><td>{{ $company->created_at ? $company->created_at->format('F d, Y') : '-' }}</td></tr>
                    <tr><td>Partner:</td><td>{{ $partner ? ($partner->id . ' - ' . $partner->name) : '-' }}</td></tr>
                    <tr><td>Customer Balance:</td><td>{{ number_format((float) ($company->daily_sales_limit ?? 0), 2) }} $</td></tr>
                    <tr><td>Maintenance Type:</td><td>{{ $company->status === 'active' ? 'Free' : ucfirst((string) $company->status) }}</td></tr>
                    <tr>
                        <td>Maintenance Status:</td>
                        <td>
                            <span class="{{ $company->hasValidLicense() ? 'info-ok' : 'info-muted' }}">{{ $company->hasValidLicense() ? 'Available' : 'Expired' }}</span>
                            @if($company->license_expiry)
                                <span class="info-muted"> ({{ $company->license_expiry->format('F d, Y') }})</span>
                            @endif
                        </td>
                    </tr>
                    <tr><td>Last Operator:</td><td>{{ $lastOperator?->name ?? '-' }}</td></tr>
                </table>
                <div style="margin-top: 10px;">
                    <a href="{{ route('admin.customer-calls.dashboard', ['customer_id' => $company->id]) }}" class="btn-mini btn-dark-mini">Open Support Dashboard</a>
                </div>
            @else
                <div class="info-muted">No customer found. Search by branch id.</div>
            @endif

            @if(($recentCalls ?? collect())->count())
                <div style="margin-top:12px;border-top:1px dashed #bbb;padding-top:8px;">
                    <div style="font-weight:700;font-size:13px;margin-bottom:6px;">Recent Calls</div>
                    @foreach($recentCalls as $rc)
                        <div style="font-size:12px;padding:4px 0;border-bottom:1px solid #e3e3e3;">
                            <strong>#{{ $rc->id }}</strong> {{ $rc->customer?->name ?? '-' }}
                            - {{ $rc->question }}
                            <span style="color:#666;">({{ $rc->supportUser?->name ?? '-' }})</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<div id="contactModal" class="calls-modal-overlay">
    <div class="calls-modal">
        <div class="calls-modal-head">
            <div>
                <div class="calls-modal-title">Customer Contact Info</div>
                <div class="calls-modal-subtitle">Customer Contact Info</div>
            </div>
            <button type="button" class="close-btn" id="closeModalBtn">&times;</button>
        </div>
        <div class="calls-modal-body">
            <button type="button" class="renew-link-btn">Generate Renew Link</button>
            <div class="tabs" id="callsTabs">
                <button type="button" class="tab active" data-panel="tab-customer">Customer Info</button>
                <button type="button" class="tab" data-panel="tab-licenses">Available Licenses</button>
                <button type="button" class="tab" data-panel="tab-linked">Master & Linked Customers</button>
                <button type="button" class="tab" data-panel="tab-cloud">Omega Cloud</button>
                <button type="button" class="tab" data-panel="tab-omenu">O-Menu</button>
                <button type="button" class="tab" data-panel="tab-files">Files</button>
                <button type="button" class="tab" data-panel="tab-update">Update Customer Info</button>
            </div>

            <div id="tab-customer" class="tab-panel active">
                @if($company)
                    <table class="contact-grid">
                        <tr>
                            <td>Customer</td><td>{{ $company->id }} - {{ $company->name }}</td>
                            <td>Address</td><td>{{ $company->address ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Owner</td><td>{{ $lastOperator?->name ?? '-' }}</td>
                            <td>Email</td><td>{{ $company->contact_email ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td>Phone</td><td>{{ $company->contact_phone ?? '-' }}</td>
                            <td>Status</td><td>{{ ucfirst((string) $company->status) }}</td>
                        </tr>
                    </table>

                    <div class="section-title">Maintenance</div>
                    <table class="mini-grid">
                        <tr>
                            <td>Maintenance Valid:</td>
                            <td>{{ $company->license_expiry ? $company->license_expiry->format('F d, Y') : '-' }}</td>
                            <td>Days Online #:</td>
                            <td>{{ $company->created_at ? $company->created_at->diffInDays(now()) : 0 }}</td>
                        </tr>
                        <tr>
                            <td>Maintenance Last Price:</td><td>{{ number_format((float) ($company->per_transaction_limit ?? 0), 2) }} $</td>
                            <td>License Days Requested #:</td><td>{{ max(0, (int) ($company->license_expiry?->diffInDays(now(), false) ?? 0)) }}</td>
                        </tr>
                    </table>

                    <div class="section-title">SMS Balance</div>
                    <table class="mini-grid">
                        <tr><td>Omega SMS:</td><td>0 SMS</td><td>Merits SMS:</td><td>0 SMS</td></tr>
                    </table>
                @else
                    <div class="info-muted">No customer selected.</div>
                @endif
            </div>

            <div id="tab-licenses" class="tab-panel">
                <table class="mini-grid">
                    <tr><td>POS Limit</td><td>{{ $company?->pos_limit ?? 0 }}</td></tr>
                    <tr><td>Daily Sales Limit</td><td>{{ number_format((float) ($company?->daily_sales_limit ?? 0), 2) }}</td></tr>
                    <tr><td>Device Limit</td><td>{{ $company?->device_limit ?? 0 }}</td></tr>
                </table>
            </div>

            <div id="tab-linked" class="tab-panel">
                @if($company)
                    <table class="branch-table">
                        <thead>
                            <tr>
                                <th>Brand Name</th>
                                <th>Company Name</th>
                                <th>Branches</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($brands as $brand)
                                <tr>
                                    <td>{{ $brand->name }}</td>
                                    <td>{{ $company->name }}</td>
                                    <td>
                                        {{ $branches->where('brand_id', $brand->id)->pluck('name')->implode(' , ') ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3">No linked brands or branches.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @else
                    <div class="info-muted">No customer selected.</div>
                @endif
            </div>

            <div id="tab-cloud" class="tab-panel">
                @if($company)
                    @php
                        $mainBrand = $brands->first();
                        $mainBranch = $mainBrand ? $branches->firstWhere('brand_id', $mainBrand->id) : $branches->first();
                        $primaryExpiry = $company->license_expiry ? $company->license_expiry->format('d M Y') : '-';
                        $expiryAlt1 = $company->license_expiry ? $company->license_expiry->copy()->addMonths(6)->format('d M Y') : '-';
                        $expiryAlt2 = $company->license_expiry ? $company->license_expiry->copy()->addYear()->format('d M Y') : '-';
                    @endphp
                    <div class="cloud-wrap">
                        <div class="cloud-left">
                            <table class="cloud-grid">
                                <tr class="cloud-master-row">
                                    <td>Omega Cloud Master:</td>
                                    <td>{{ $company->id }} - {{ $company->name }} <span class="live-txt">(Live)</span></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td>Omega Cloud Brand:</td>
                                    <td>{{ $mainBrand?->name ?? '-' }}</td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                                <tr>
                                    <td>Omega Cloud Branch:</td>
                                    <td>{{ $mainBranch ? ($mainBranch->id . ' - ' . $mainBranch->name) : '-' }}</td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                                <tr>
                                    <td>Branch Other Name:</td>
                                    <td>{{ $mainBranch?->name ?? '-' }}</td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                                <tr>
                                    <td>Branch Phone Number:</td>
                                    <td>{{ $mainBranch?->phone ?? '-' }}</td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                                <tr>
                                    <td>Cloud Admin User:</td>
                                    <td>{{ $company->contact_email ?? '-' }}</td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                            </table>

                            <div class="cloud-line-title">Omega Cloud Branch Configurations:</div>
                            <table class="cloud-grid">
                                <tr>
                                    <td>Do not print Powered By on invoice</td>
                                    <td><span class="cloud-red">Disabled</span></td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                                <tr>
                                    <td>Olive POS Server:</td>
                                    <td><span class="cloud-green">{{ $company->status === 'active' ? 'Online Server' : 'Offline Server' }}</span></td>
                                    <td><button class="cloud-edit-btn" type="button">✎</button></td>
                                </tr>
                            </table>

                            <div class="cloud-line-title">Omega Cloud Expiry:</div>
                            <table class="cloud-expiry">
                                <tr><td>Table Reservation</td><td>{{ $primaryExpiry }}</td></tr>
                                <tr><td>Call Center Cloud</td><td>{{ $expiryAlt1 }}</td></tr>
                                <tr><td>Merits</td><td>{{ $expiryAlt2 }}</td></tr>
                                <tr><td>Customers Feedback And Surveys</td><td>{{ $expiryAlt2 }}</td></tr>
                                <tr><td>O-Club</td><td>{{ $expiryAlt1 }}</td></tr>
                                <tr><td>Omega Cloud Inventory Management</td><td>{{ $primaryExpiry }}</td></tr>
                                <tr><td>Digital Menu and Ordering Online</td><td>{{ $expiryAlt1 }}</td></tr>
                                <tr><td>Omega Cloud Back Office</td><td>{{ $primaryExpiry }}</td></tr>
                                <tr><td>Omega Accounting</td><td>{{ $expiryAlt1 }}</td></tr>
                            </table>

                            <div class="cloud-line-title">Omega Cloud Accounting Companies:</div>
                            <table class="cloud-acc-table">
                                @forelse($brands as $brand)
                                    <tr>
                                        <td>{{ $brand->name }}</td>
                                        <td class="branch-lines">
                                            @forelse($branches->where('brand_id', $brand->id) as $b)
                                                <div>{{ $b->id }} - {{ $b->name }}</div>
                                            @empty
                                                <div>-</div>
                                            @endforelse
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="2">No brands/branches available.</td></tr>
                                @endforelse
                            </table>
                        </div>

                        <div class="cloud-actions">
                            <button type="button" class="cloud-action-btn">⟳ Request Reset Key</button>
                            <button type="button" class="cloud-action-btn">⟳ Request Reset All Data</button>
                            <button type="button" class="cloud-action-btn">⟳ Request Reset Accounting Chart of Accounts</button>
                            <button type="button" class="cloud-action-btn">⟳ Request Reset Workstation</button>
                            <button type="button" class="cloud-action-btn">➕ Add Brand Default Data</button>
                            <button type="button" class="cloud-action-btn disabled">⇪ Request Copy Definitions Between Brands</button>
                            <button type="button" class="cloud-action-btn">👤 Request Support User Password</button>
                        </div>
                    </div>
                @else
                    <div class="info-muted">No customer selected.</div>
                @endif
            </div>
            <div id="tab-omenu" class="tab-panel"><div class="info-muted">O-Menu details are not configured yet.</div></div>
            <div id="tab-files" class="tab-panel"><div class="info-muted">No files uploaded.</div></div>
            <div id="tab-update" class="tab-panel">
                @if($company)
                    <div class="request-box">
                        <form method="POST" action="{{ route('admin.customer-calls.change-request') }}">
                            @csrf
                            <input type="hidden" name="customer_id" value="{{ $company->id }}">
                            <input type="hidden" name="branch_id" value="{{ $selectedBranch?->id }}">

                            <div class="row">
                                <label for="field_type">Request Type</label>
                                <select id="field_type" name="field_type" required>
                                    <option value="">Select request type</option>
                                    <option value="name">Change Customer Name</option>
                                    <option value="email">Change Email</option>
                                    <option value="phone">Change Phone Number</option>
                                    <option value="add_brand_default_data">Add Brand Default Data</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="requested_value">New Value</label>
                                <input id="requested_value" name="requested_value" placeholder="Required for name / email / phone">
                            </div>

                            <div class="row">
                                <label for="brand_id">Brand (Optional)</label>
                                <select id="brand_id" name="brand_id">
                                    <option value="">Default/New brand</option>
                                    @foreach($brands as $brand)
                                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="submit-row">
                                <button type="submit" class="submit-btn">Send Request For Master Admin Approval</button>
                            </div>
                        </form>
                    </div>
                @else
                    <div class="info-muted">Select a customer first, then send change requests.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        @if(session('refresh_after_save'))
        const refreshKey = 'customer-calls-refresh-once';
        if (!window.sessionStorage.getItem(refreshKey)) {
            window.sessionStorage.setItem(refreshKey, '1');
            window.location.replace(window.location.href);
            return;
        }
        window.sessionStorage.removeItem(refreshKey);
        @endif

        const modal = document.getElementById('contactModal');
        const openBtn = document.getElementById('openContactBtn');
        const closeBtn = document.getElementById('closeModalBtn');

        if (openBtn) {
            openBtn.addEventListener('click', function () { modal.classList.add('active'); });
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', function () { modal.classList.remove('active'); });
        }
        modal.addEventListener('click', function (e) {
            if (e.target === modal) { modal.classList.remove('active'); }
        });

        document.querySelectorAll('.tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('.tab').forEach(function (t) { t.classList.remove('active'); });
                document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
                tab.classList.add('active');
                document.getElementById(tab.dataset.panel).classList.add('active');
            });
        });

        document.querySelectorAll('.quick-question').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('questionSelect').value = btn.dataset.question;
                appendQuestion(btn.dataset.question);
            });
        });

        document.getElementById('appendQuestionBtn').addEventListener('click', function () {
            const selected = document.getElementById('questionSelect').value;
            appendQuestion(selected);
        });

        function appendQuestion(text) {
            if (!text) { return; }
            const answer = document.getElementById('answerField');
            answer.value = answer.value ? (answer.value + "\n- " + text) : ("- " + text);
        }

        document.getElementById('resetFormBtn').addEventListener('click', function () {
            document.getElementById('questionSelect').value = '';
            document.getElementById('answerField').value = '';
            document.getElementById('remarksField').value = '';
        });
    })();
</script>
@endsection
