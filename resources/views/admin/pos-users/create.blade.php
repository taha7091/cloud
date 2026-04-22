@extends('layouts.admin')

@section('title', 'Create POS User - ERP System')

@section('page-title', 'Create New POS User')

@section('breadcrumb', 'Home > Admin > POS Users > Create')

@section('styles')
<style>
    .form-container {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        padding: 30px;
        max-width: 800px;
        margin: 0 auto;
    }
    .form-group {
        margin-bottom: 25px;
    }
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2c3e50;
        font-size: 14px;
    }
    .form-group input, .form-group select, .form-group textarea {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e9ecef;
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.3s;
        background: #fff;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
        outline: none;
        border-color: #e67e22;
        box-shadow: 0 0 0 3px rgba(230,126,34,0.1);
    }
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    .form-row .form-group {
        margin-bottom: 0;
    }
    .checkbox-group {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 10px;
    }
    .checkbox-item {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f8f9fa;
        padding: 8px 12px;
        border-radius: 6px;
        border: 1px solid #e9ecef;
        transition: all 0.3s;
    }
    .checkbox-item:hover {
        background: #e9ecef;
    }
    .checkbox-item input[type="checkbox"] {
        width: auto;
        margin: 0;
    }
    .checkbox-item label {
        margin: 0;
        font-weight: 500;
        font-size: 13px;
        cursor: pointer;
    }
    .role-info {
        background: linear-gradient(135deg, #fff3cd, #ffeaa7);
        padding: 15px;
        border-radius: 8px;
        margin-top: 10px;
        border-left: 4px solid #f39c12;
    }
    .role-info h4 {
        margin: 0 0 8px 0;
        color: #2c3e50;
        font-size: 14px;
    }
    .role-info p {
        margin: 0;
        color: #666;
        font-size: 13px;
    }
    .required {
        color: #e74c3c;
        font-weight: bold;
    }
    .help-text {
        font-size: 12px;
        color: #7f8c8d;
        margin-top: 4px;
    }
    .pin-input {
        font-family: monospace;
        font-size: 16px;
        letter-spacing: 2px;
        text-align: center;
    }
    .pin-display {
        background: linear-gradient(135deg, #34495e, #2c3e50);
        color: white;
        padding: 8px 12px;
        border-radius: 6px;
        font-family: monospace;
        font-size: 14px;
        font-weight: bold;
        letter-spacing: 1px;
        display: inline-block;
        margin-top: 8px;
    }
    .branch-info {
        background: linear-gradient(135deg, #d5f4e6, #a8e6cf);
        padding: 12px;
        border-radius: 6px;
        margin-top: 8px;
        border-left: 3px solid #27ae60;
    }
    .branch-info p {
        margin: 0;
        color: #2c3e50;
        font-size: 13px;
    }
</style>
@endsection

@section('content')

<div class="form-container">
    <form method="POST" action="{{ route('admin.pos-users.store') }}" id="createPOSUserForm">
        @csrf

        <div class="form-row">
            <div class="form-group">
                <label for="name">Full Name <span class="required">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required
                       placeholder="Enter full name">
                @error('name')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required
                       placeholder="user@company.com">
                <div class="help-text">This email will be used for login and notifications</div>
                @error('email')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="phone">Phone / WhatsApp Number</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}"
                       placeholder="+961xxxxxxxx">
                <div class="help-text">Optional. Used for WhatsApp password reset codes.</div>
                @error('phone')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" required
                       placeholder="Enter password" minlength="6">
                <div class="help-text">Minimum 6 characters required</div>
                @error('password')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm Password <span class="required">*</span></label>
                <input type="password" id="password_confirmation" name="password_confirmation" required
                       placeholder="Confirm password">
                @error('password_confirmation')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="company_id">Company <span class="required">*</span></label>
                <select id="company_id" name="company_id" required onchange="loadCompanyData()">
                    <option value="">Select Company</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" {{ old('company_id', $selectedCompany) == $company->id ? 'selected' : '' }}>
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
                @error('company_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="branch_id">Branch <span class="required">*</span></label>
                <select id="branch_id" name="branch_id" required onchange="showBranchInfo()">
                    <option value="">Select Branch</option>
                    <!-- Branches will be loaded dynamically -->
                </select>
                <div id="branch-info" style="display: none;">
                    <div class="branch-info">
                        <p id="branch-description"></p>
                    </div>
                </div>
                @error('branch_id')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="role">Role <span class="required">*</span></label>
                <select id="role" name="role" required onchange="showRoleInfo()">
                    <option value="">Select Role</option>
                    @foreach($allowedRoles as $role)
                        <option value="{{ $role }}" {{ old('role') == $role ? 'selected' : '' }}>
                            {{ ucfirst(str_replace('_', ' ', $role)) }}
                        </option>
                    @endforeach
                </select>
                @error('role')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="pin">PIN Code <span class="required">*</span></label>
                <input type="text" id="pin" name="pin" class="pin-input" value="{{ old('pin') }}" required
                       placeholder="0000" maxlength="10" pattern="[0-9]+" inputmode="numeric">
                <div class="help-text">4-10 digit numeric PIN for POS device login</div>
                @error('pin')
                    <div class="text-danger">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div id="role-info" style="display: none;">
            <div class="role-info">
                <h4 id="role-title"></h4>
                <p id="role-description"></p>
            </div>
        </div>

        <div class="form-group">
            <label for="company_role_id">Company Role (Optional)</label>
            <select id="company_role_id" name="company_role_id">
                <option value="">Select Company Role</option>
                @if($companyRoles)
                    @foreach($companyRoles as $role)
                        <option value="{{ $role->id }}" {{ old('company_role_id') == $role->id ? 'selected' : '' }}>
                            {{ $role->icon }} {{ $role->name }}
                        </option>
                    @endforeach
                @endif
            </select>
            <div class="help-text">Custom company-specific roles with editable privileges</div>
            @error('company_role_id')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label>Brand Access (Optional)</label>
            <div class="checkbox-group" id="brand-access">
                <p style="width: 100%; margin: 0; color: #666; font-size: 13px;">
                    Select brands this POS user can access. Leave empty for full access.
                </p>
                <!-- Brands will be loaded dynamically -->
            </div>
            @error('brand_access')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label>Branch Access (Optional)</label>
            <div class="checkbox-group" id="branch-access">
                <p style="width: 100%; margin: 0; color: #666; font-size: 13px;">
                    Select additional branches this POS user can access. Leave empty for assigned branch only.
                </p>
                <!-- Branches will be loaded dynamically -->
            </div>
            @error('branch_access')
                <div class="text-danger">{{ $message }}</div>
            @enderror
        </div>

        <div style="display: flex; gap: 15px; margin-top: 30px;">
            <button type="submit" class="btn btn-warning" style="flex: 1;">
                <i style="margin-right: 8px;">🛒</i> Create POS User
            </button>
            <a href="{{ route('admin.pos-users.index') }}" class="btn btn-secondary">
                <i style="margin-right: 8px;">❌</i> Cancel
            </a>
        </div>
    </form>
</div>

@endsection

@section('scripts')
<script>
function showRoleInfo() {
    const role = document.getElementById('role').value;
    const roleInfo = document.getElementById('role-info');
    const roleTitle = document.getElementById('role-title');
    const roleDescription = document.getElementById('role-description');

    if (!role) {
        roleInfo.style.display = 'none';
        return;
    }

    roleInfo.style.display = 'block';

    const roleData = {
        'pos_user': {
            title: 'POS Device User',
            description: 'Can login to POS devices using email/password + PIN. Has access to POS operations based on assigned permissions.'
        },
        'cashier': {
            title: 'Cashier',
            description: 'Standard cashier role with basic POS operations. Can process sales, handle payments, and manage basic transactions.'
        }
    };

    if (roleData[role]) {
        roleTitle.textContent = roleData[role].title;
        roleDescription.textContent = roleData[role].description;
    }
}

function showBranchInfo() {
    const branchId = document.getElementById('branch_id').value;
    const branchInfo = document.getElementById('branch-info');
    const branchDescription = document.getElementById('branch-description');

    if (!branchId) {
        branchInfo.style.display = 'none';
        return;
    }

    // Find branch details
    const branchSelect = document.getElementById('branch_id');
    const selectedOption = branchSelect.options[branchSelect.selectedIndex];

    if (selectedOption && selectedOption.dataset.brand) {
        branchInfo.style.display = 'block';
        branchDescription.textContent = `This user will be assigned to: ${selectedOption.text} (Brand: ${selectedOption.dataset.brand})`;
    } else {
        branchInfo.style.display = 'none';
    }
}

function loadCompanyData() {
    const companyId = document.getElementById('company_id').value;

    if (!companyId) {
        document.getElementById('branch_id').innerHTML = '<option value="">Select Branch</option>';
        document.getElementById('company_role_id').innerHTML = '<option value="">Select Company Role</option>';
        return;
    }

    // Load branches
    loadCompanyBranches(companyId);

    // Load company roles
    loadCompanyRoles(companyId);

    // Load brands
    loadCompanyBrands(companyId);
}

function loadCompanyBranches(companyId) {
    const branchSelect = document.getElementById('branch_id');

    fetch(`/admin/companies/${companyId}/branches`)
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">Select Branch</option>';
            data.forEach(branch => {
                options += `<option value="${branch.id}" data-brand="${branch.brand ? branch.brand.name : 'N/A'}">${branch.name}</option>`;
            });
            branchSelect.innerHTML = options;
        })
        .catch(error => {
            console.error('Error loading company branches:', error);
        });
}

function loadCompanyRoles() {
    const companyId = document.getElementById('company_id').value;
    const roleSelect = document.getElementById('company_role_id');

    fetch(`/admin/companies/${companyId}/roles`)
        .then(response => response.json())
        .then(data => {
            let options = '<option value="">Select Company Role</option>';
            data.forEach(role => {
                options += `<option value="${role.id}">${role.icon} ${role.name}</option>`;
            });
            roleSelect.innerHTML = options;
        })
        .catch(error => {
            console.error('Error loading company roles:', error);
        });
}

function loadCompanyBrands(companyId) {
    const brandAccess = document.getElementById('brand-access');
    const branchAccess = document.getElementById('branch-access');

    fetch(`/admin/companies/${companyId}/brands`)
        .then(response => response.json())
        .then(data => {
            let brandCheckboxes = '<p style="width: 100%; margin: 0; color: #666; font-size: 13px;">Select brands this POS user can access. Leave empty for full access.</p>';

            if (data.length === 0) {
                brandCheckboxes += '<p style="width: 100%; margin: 10px 0; color: #999; font-style: italic;">No brands available for this company.</p>';
            } else {
                data.forEach(brand => {
                    brandCheckboxes += `
                        <div class="checkbox-item">
                            <input type="checkbox" id="brand_${brand.id}" name="brand_access[]" value="${brand.id}">
                            <label for="brand_${brand.id}">${brand.name}</label>
                        </div>
                    `;
                });
            }

            brandAccess.innerHTML = brandCheckboxes;

            // Also load branches for branch access
            loadBranchesForAccess(companyId);
        })
        .catch(error => {
            console.error('Error loading company brands:', error);
        });
}

function loadBranchesForAccess(companyId) {
    const branchAccess = document.getElementById('branch-access');

    fetch(`/admin/companies/${companyId}/branches`)
        .then(response => response.json())
        .then(data => {
            let branchCheckboxes = '<p style="width: 100%; margin: 0; color: #666; font-size: 13px;">Select additional branches this POS user can access. Leave empty for assigned branch only.</p>';

            if (data.length === 0) {
                branchCheckboxes += '<p style="width: 100%; margin: 10px 0; color: #999; font-style: italic;">No branches available for this company.</p>';
            } else {
                data.forEach(branch => {
                    branchCheckboxes += `
                        <div class="checkbox-item">
                            <input type="checkbox" id="branch_access_${branch.id}" name="branch_access[]" value="${branch.id}">
                            <label for="branch_access_${branch.id}">${branch.name}</label>
                        </div>
                    `;
                });
            }

            branchAccess.innerHTML = branchCheckboxes;
        })
        .catch(error => {
            console.error('Error loading company branches:', error);
        });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    showRoleInfo();
    const companyId = document.getElementById('company_id').value;
    if (companyId) {
        loadCompanyData();
    }
});

// PIN input validation
document.getElementById('pin').addEventListener('input', function(e) {
    // Remove any non-numeric characters
    this.value = this.value.replace(/[^0-9]/g, '');
});

// Password confirmation validation
document.getElementById('createPOSUserForm').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('password_confirmation').value;
    const pin = document.getElementById('pin').value;

    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match. Please try again.');
        return false;
    }

    if (pin.length < 4) {
        e.preventDefault();
        alert('PIN must be at least 4 digits long.');
        return false;
    }
});
</script>
@endsection
