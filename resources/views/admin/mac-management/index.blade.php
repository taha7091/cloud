@extends('layouts.admin')

@section('title', 'MAC Address Management')

@section('content')
<div class="page-header">
    <h1>MAC Address Management</h1>
    <p>Search for a branch, then reset activated POS devices from the <code>pos_devices</code> table.</p>
</div>

<div class="content-card">
    <div class="card-header">
        <div>
            <h2>Branch Search</h2>
            <p class="card-subtitle">Use branch ID or branch name to load activated POS devices.</p>
        </div>
        <div class="search-controls">
            <input type="text" id="company-search" placeholder="Enter branch ID or branch name">
            <button onclick="refreshData()" class="btn btn-primary">Search</button>
        </div>
    </div>

    <div id="loading" class="loading-container" style="display: none;">
        <div class="loading-spinner"></div>
        <p>Loading POS device data...</p>
    </div>

    <div id="companies-container">
        <div class="empty-state">Search for a branch first to load its activated POS devices.</div>
    </div>
</div>

<div id="resetMacModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Reset POS Device MAC Address</h3>
            <span class="close" onclick="closeResetModal()">&times;</span>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to reset this POS device MAC address?</p>
            <div class="mac-info">
                <strong>Company:</strong> <span id="reset-company-name"></span><br>
                <strong>POS Device ID:</strong> <span id="reset-pos-device-id"></span><br>
                <strong>Workstation:</strong> <span id="reset-device-name"></span><br>
                <strong>Branch:</strong> <span id="reset-branch-name"></span><br>
                <strong>MAC Address:</strong> <span id="reset-mac-address"></span><br>
                <strong>Activated:</strong> <span id="reset-activated-date"></span>
            </div>
            <p class="warning">This resets the selected record from the <code>pos_devices</code> table and allows the device to be activated again.</p>
        </div>
        <div class="modal-footer">
            <button onclick="closeResetModal()" class="btn btn-secondary">Cancel</button>
            <button onclick="confirmResetMac()" class="btn btn-danger">Reset MAC Address</button>
        </div>
    </div>
</div>

<style>
.page-header {
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 2px solid rgba(255, 255, 255, 0.2);
}

.page-header h1 {
    font-size: 32px;
    font-weight: 700;
    color: #2d3748;
    margin: 0 0 8px 0;
}

.page-header p {
    color: #718096;
    margin: 0;
}

.content-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(20px);
    border-radius: 20px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    overflow: hidden;
}

.card-header {
    padding: 25px 30px;
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.8), rgba(255, 255, 255, 0.6));
}

.card-subtitle {
    margin: 6px 0 0;
    color: #718096;
}

.search-controls {
    display: flex;
    gap: 10px;
    align-items: center;
}

.search-controls input {
    min-width: 320px;
    padding: 10px 14px;
    border: 1px solid #cbd5e0;
    border-radius: 8px;
    font-size: 14px;
}

.company-section {
    border-bottom: 1px solid #e2e8f0;
    padding: 20px 30px;
}

.company-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 15px;
}

.company-name {
    font-size: 18px;
    font-weight: 600;
    color: #2d3748;
}

.company-meta {
    font-size: 12px;
    color: #718096;
    margin-top: 4px;
}

.company-status {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.status-active {
    background: #c6f6d5;
    color: #22543d;
}

.status-inactive {
    background: #fed7d7;
    color: #742a2a;
}

.mac-devices {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 15px;
}

.mac-device {
    background: #f7fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 15px;
    position: relative;
}

.mac-address {
    font-family: monospace;
    font-weight: 600;
    color: #2d3748;
    font-size: 14px;
}

.device-info {
    margin-top: 8px;
    font-size: 12px;
    color: #718096;
}

.reset-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #e53e3e;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 11px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.reset-btn:hover {
    background: #c53030;
    transform: translateY(-1px);
}

.loading-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 60px 20px;
    text-align: center;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #e2e8f0;
    border-top: 4px solid #667eea;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin-bottom: 20px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.modal {
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(5px);
}

.modal-content {
    background: white;
    margin: 10% auto;
    padding: 0;
    border-radius: 12px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
    padding: 20px 25px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    padding: 20px 25px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.mac-info {
    background: #f7fafc;
    padding: 15px;
    border-radius: 8px;
    margin: 15px 0;
    border-left: 4px solid #667eea;
}

.warning {
    color: #e53e3e;
    font-weight: 500;
    margin-top: 15px;
}

.close {
    font-size: 24px;
    font-weight: bold;
    cursor: pointer;
    color: #718096;
}

.close:hover {
    color: #2d3748;
}

.btn {
    padding: 10px 16px;
    border-radius: 8px;
    font-weight: 500;
    cursor: pointer;
    border: none;
    transition: all 0.3s ease;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #5a67d8, #6b46c1);
    transform: translateY(-1px);
}

.btn-secondary {
    background: #e2e8f0;
    color: #4a5568;
}

.btn-secondary:hover {
    background: #cbd5e0;
}

.btn-danger {
    background: #e53e3e;
    color: white;
}

.btn-danger:hover {
    background: #c53030;
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #718096;
    font-style: italic;
}

@media (max-width: 768px) {
    .content-card {
        margin: 10px;
        border-radius: 15px;
    }

    .card-header {
        padding: 20px 15px;
        flex-direction: column;
        align-items: stretch;
    }

    .search-controls {
        flex-direction: column;
    }

    .search-controls input {
        min-width: 100%;
    }

    .company-section {
        padding: 15px 20px;
    }

    .company-header {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
    }

    .company-name {
        font-size: 16px;
        text-align: center;
    }

    .company-status {
        align-self: center;
    }

    .mac-devices {
        grid-template-columns: 1fr;
    }

    .mac-device {
        padding: 12px;
    }

    .reset-btn {
        position: static;
        width: 100%;
        margin-top: 10px;
    }

    .modal-content {
        width: 95%;
        margin: 5% auto;
    }

    .modal-footer {
        flex-direction: column;
    }

    .modal-footer .btn {
        width: 100%;
    }
}
</style>

<script>
let currentResetData = null;

async function refreshData() {
    const loading = document.getElementById('loading');
    const container = document.getElementById('companies-container');
    const searchInput = document.getElementById('company-search');
    const searchValue = searchInput.value.trim();

    if (!searchValue) {
        container.innerHTML = '<div class="empty-state">Search for a branch first to load its activated POS devices.</div>';
        return;
    }

    loading.style.display = 'block';
    container.innerHTML = '';

    try {
        const params = new URLSearchParams({ search: searchValue });
        const response = await fetch(`/admin/mac-management/data?${params.toString()}`, {
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        });

        const data = await response.json();

        if (data.success) {
            displayCompanies(data.data);
        } else {
            container.innerHTML = '<div class="empty-state">Failed to load POS device data.</div>';
        }
    } catch (error) {
        console.error('Error loading POS device data:', error);
        container.innerHTML = '<div class="empty-state">Error loading POS device data.</div>';
    } finally {
        loading.style.display = 'none';
    }
}

function displayCompanies(companies) {
    const container = document.getElementById('companies-container');

    if (companies.length === 0) {
        container.innerHTML = '<div class="empty-state">No branches with activated POS devices found for this search.</div>';
        return;
    }

    let html = '';
    companies.forEach(company => {
        const statusClass = company.status === 'active' ? 'status-active' : 'status-inactive';

        html += `
            <div class="company-section">
                <div class="company-header">
                    <div>
                        <div class="company-name">${company.id} - ${company.name}</div>
                        <div class="company-meta">
                            ${company.activated_pos_device_count}/${company.device_limit} active POS devices
                            ${company.can_activate_more ? 'available slots remain' : 'device limit reached'}
                            (${company.remaining_slots} slots remaining)
                        </div>
                    </div>
                    <span class="company-status ${statusClass}">${company.status}</span>
                </div>
        `;

        if (company.activated_mac_addresses.length > 0) {
            html += '<div class="mac-devices">';
            company.activated_mac_addresses.forEach(device => {
                const activatedDate = device.activated_at ? new Date(device.activated_at).toLocaleDateString() : 'Unknown';
                const lastSeen = device.last_seen ? new Date(device.last_seen).toLocaleDateString() : 'Never';
                const workstationName = device.device_name || 'N/A';
                const branchName = device.branch_name || 'Unknown';

                html += `
                    <div class="mac-device">
                        <button class="reset-btn" onclick="openResetModal('${escapeJs(company.name)}', '${device.id}', '${escapeJs(device.formatted_mac || '')}', '${device.activated_at || ''}', '${escapeJs(workstationName)}', '${escapeJs(branchName)}')">
                            Reset
                        </button>
                        <div class="mac-address">${device.formatted_mac || 'No MAC Address'}</div>
                        <div class="device-info">
                            <div>POS Device ID: ${device.id}</div>
                            <div>Workstation: ${workstationName}</div>
                            <div>Branch: ${branchName}</div>
                            <div>Activated: ${activatedDate}</div>
                            <div>Last Seen: ${lastSeen}</div>
                            <div>App Version: ${device.app_version || 'Unknown'}</div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
        }

        html += '</div>';
    });

    container.innerHTML = html;
}

function escapeJs(value) {
    return String(value)
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '&quot;');
}

function openResetModal(companyName, posDeviceId, macAddress, activatedAt, deviceName, branchName) {
    currentResetData = {
        posDeviceId: posDeviceId
    };

    document.getElementById('reset-company-name').textContent = companyName;
    document.getElementById('reset-pos-device-id').textContent = posDeviceId;
    document.getElementById('reset-device-name').textContent = deviceName;
    document.getElementById('reset-branch-name').textContent = branchName;
    document.getElementById('reset-mac-address').textContent = macAddress || 'N/A';
    document.getElementById('reset-activated-date').textContent = activatedAt ? new Date(activatedAt).toLocaleString() : 'Unknown';
    document.getElementById('resetMacModal').style.display = 'block';
}

function closeResetModal() {
    document.getElementById('resetMacModal').style.display = 'none';
    currentResetData = null;
}

async function confirmResetMac() {
    if (!currentResetData) return;

    try {
        const response = await fetch('/admin/mac-management/reset-mac', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                pos_device_id: currentResetData.posDeviceId,
                reason: 'Admin reset from MAC Management'
            })
        });

        const data = await response.json();

        if (data.success) {
            alert('POS device MAC address reset successfully.');
            closeResetModal();
            refreshData();
        } else {
            alert('Failed to reset MAC address: ' + data.message);
        }
    } catch (error) {
        console.error('Error resetting MAC:', error);
        alert('Error resetting MAC address');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('company-search').addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            refreshData();
        }
    });
});

window.onclick = function(event) {
    const modal = document.getElementById('resetMacModal');
    if (event.target === modal) {
        closeResetModal();
    }
}
</script>
@endsection
