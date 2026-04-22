@extends('layouts.admin')

@section('title', 'Customers Management - ERP System')
@section('page-title', 'Customers')
@section('breadcrumb', 'Home > Admin > Customers')

@section('styles')
<style>
    .table-container {
        background: white;
        border-radius: 15px;
        padding: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-top: 20px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    thead {
        background: #667eea;
        color: white;
    }

    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
        vertical-align: middle;
    }

    tbody tr:hover {
        background: #f7f9fc;
    }

    .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-active {
        background: #c6f6d5;
        color: #22543d;
    }

    .status-inactive {
        background: #fed7d7;
        color: #742a2a;
    }

    .header-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
    }

    .search-filters {
        background: white;
        padding: 20px;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-bottom: 20px;
    }

    .filter-row {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        gap: 15px;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
    }

    .filter-group label {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 5px;
    }

    .filter-group select,
    .filter-group input {
        width: 100%;
        padding: 10px;
        border-radius: 8px;
        border: 2px solid #e2e8f0;
        font-size: 14px;
    }

    .btn {
        padding: 8px 15px;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        font-size: 14px;
        text-decoration: none;
        border: none;
    }

    .btn-primary {
        background: linear-gradient(135deg,#667eea,#764ba2);
        color: #fff;
    }

    .btn-secondary {
        background: #f1f1f1;
        color: #2c3e50;
        border: 1px solid #ccc;
    }

    .btn-sm {
        padding: 5px 10px;
        font-size: 12px;
    }

    @media (max-width: 768px) {
        .filter-row {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    /* Modal styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1050;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.4);
    }

    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 0;
        border: 1px solid #888;
        width: 90%;
        max-width: 800px;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    .modal-header {
        padding: 15px 20px;
        background: #667eea;
        color: white;
        border-radius: 15px 15px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-body {
        padding: 20px;
        max-height: 60vh;
        overflow-y: auto;
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover,
    .close:focus {
        color: black;
        text-decoration: none;
    }

    .sales-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    .sales-table th,
    .sales-table td {
        padding: 8px 12px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
    }

    .sales-table th {
        background: #f7f9fc;
        font-weight: 600;
    }

    /* Payment modal styles */
    .form-group {
        margin-bottom: 1rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: #2d3748;
    }

    .form-control {
        width: 100%;
        padding: 0.5rem;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        font-size: 14px;
    }

    .form-control:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .form-control[readonly] {
        background-color: #f7f9fc;
        cursor: not-allowed;
    }
</style>
@endsection

@section('content')
<div class="header-actions">
    <a href="{{ route('admin.customers.create') }}" class="btn btn-primary">
        <i style="margin-right: 8px;">ï¼‹</i> New Customer
    </a>
    @include('components.import-action-panel', ['entityKey' => 'customers', 'entityLabel' => 'Customers'])
</div>

<div class="search-filters">
    <form method="GET" action="{{ route('admin.customers.index') }}">
        <div class="filter-row">
            <div class="filter-group">
                <label for="search">Search</label>
                <input type="text" id="search" name="search" placeholder="Name, Email, Phone, Code" value="{{ request('search') }}">
            </div>
            <div class="filter-group">
                <label for="group_id">Group</label>
                <select id="group_id" name="group_id">
                    <option value="">All Groups</option>
                    @foreach($groups as $group)
                        <option value="{{ $group->id }}" {{ request('group_id') == $group->id ? 'selected' : '' }}>
                            {{ $group->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-secondary">Clear</a>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </div>
    </form>
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Group</th>
                <th>Contact</th>
                <th>Balance</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td>
                        <a href="{{ route('admin.customers.show', $customer) }}" class="font-weight-bold">{{ $customer->name }}</a>
                        <div class="small text-muted">Code: {{ $customer->code ?? '-' }}</div>
                    </td>
                    <td>{{ optional($customer->group)->name ?? '-' }}</td>
                    <td>
                        <div>{{ $customer->email ?? '-' }}</div>
                        <div class="small text-muted">{{ $customer->phone ?? '' }}</div>
                    </td>
                    <td><strong>${{ number_format($customer->balance, 2) }}</strong></td>
                    <td>
                        <span class="status-badge {{ $customer->is_active ? 'status-active' : 'status-inactive' }}">
                            {{ $customer->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td>
                        <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-secondary">View</a>
                        <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-sm btn-primary">Edit</a>
                        <button class="btn btn-sm btn-info" onclick="viewCustomerSales({{ $customer->id }})">
                            <i class="fas fa-eye"></i> Sales
                        </button>
                        @if($customer->balance < 0)
                            <button class="btn btn-sm btn-success" onclick="showPaymentModal({{ $customer->id }}, '{{ $customer->name }}', {{ $customer->balance }})">
                                <i class="fas fa-dollar-sign"></i> Pay
                            </button>
                        @endif
                        <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" style="display:inline;" onsubmit="return confirm('Delete this customer?');">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; color:#718096;">No customers found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="d-flex justify-content-center mt-4">
    {{ $customers->appends(request()->query())->links() }}
</div>

<!-- Sales History Modal -->
<div id="salesModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="mb-0">Customer Sales History</h5>
            <span class="close" onclick="closeSalesModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="salesContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p>Loading sales history...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="mb-0">Process Customer Payment</h5>
            <span class="close" onclick="closePaymentModal()">&times;</span>
        </div>
        <div class="modal-body">
            <form id="paymentForm">
                @csrf
                <div class="form-group mb-3">
                    <label for="customerName">Customer:</label>
                    <input type="text" id="customerName" class="form-control" readonly>
                </div>
                <div class="form-group mb-3">
                    <label for="currentBalance">Current Balance:</label>
                    <input type="text" id="currentBalance" class="form-control" readonly>
                </div>
                <div class="form-group mb-3">
                    <label for="amount">Payment Amount:</label>
                    <input type="number" id="amount" name="amount" class="form-control" step="0.01" min="0.01" required>
                </div>
                <div class="form-group mb-3">
                    <label for="method">Payment Method:</label>
                    <select id="method" name="method" class="form-control" required>
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="wallet">Digital Wallet</option>
                    </select>
                </div>
                <div class="form-group mb-3">
                    <label for="payment_date">Payment Date:</label>
                    <input type="date" id="payment_date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="form-group mb-3">
                    <label for="notes">Notes:</label>
                    <textarea id="notes" name="notes" class="form-control" rows="3"></textarea>
                </div>
                <div class="text-end">
                    <button type="button" class="btn btn-secondary" onclick="closePaymentModal()">Cancel</button>
                    <button type="submit" class="btn btn-success">Process Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function viewCustomerSales(customerId) {
    const modal = document.getElementById('salesModal');
    const content = document.getElementById('salesContent');

    modal.style.display = 'block';

    // Fetch sales data
    fetch(`/admin/cloud-sales/customers/${customerId}/sales-history`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySalesHistory(data.data);
            } else {
                content.innerHTML = '<p class="text-danger">Error loading sales history.</p>';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            content.innerHTML = '<p class="text-danger">Error loading sales history.</p>';
        });
}

function displaySalesHistory(sales) {
    const content = document.getElementById('salesContent');

    if (!sales || sales.length === 0) {
        content.innerHTML = '<p class="text-muted">No sales found for this customer.</p>';
        return;
    }

    let html = '<table class="sales-table">';
    html += '<thead>';
    html += '<tr>';
    html += '<th>Sale #</th>';
    html += '<th>Date</th>';
    html += '<th>Total Amount</th>';
    html += '<th>Payment Method</th>';
    html += '<th>Status</th>';
    html += '</tr>';
    html += '</thead>';
    html += '<tbody>';

    sales.forEach(sale => {
        const amountClass = sale.type === 'payment' ? 'text-success' : 'text-danger';
        const amountPrefix = sale.type === 'payment' ? '+' : '';
        const statusText = sale.type === 'payment' ? 'Payment' : sale.payment_status;

        html += '<tr>';
        html += `<td>${sale.sale_number}</td>`;
        html += `<td>${new Date(sale.sale_date).toLocaleDateString()}</td>`;
        html += `<td class="${amountClass}">${amountPrefix}$${Math.abs(parseFloat(sale.total_amount)).toFixed(2)}</td>`;
        html += `<td>${sale.payment_method}</td>`;
        html += `<td>${statusText}</td>`;
        html += '</tr>';
    });

    html += '</tbody>';
    html += '</table>';

    content.innerHTML = html;
}

function closeSalesModal() {
    const modal = document.getElementById('salesModal');
    modal.style.display = 'none';
}

function showPaymentModal(customerId, customerName, balance) {
    document.getElementById('customerName').value = customerName;
    document.getElementById('currentBalance').value = '$' + Math.abs(balance).toFixed(2);
    document.getElementById('amount').value = Math.abs(balance).toFixed(2);
    document.getElementById('paymentModal').style.display = 'block';

    // Store customer ID for form submission
    document.getElementById('paymentForm').setAttribute('data-customer-id', customerId);
}

function closePaymentModal() {
    document.getElementById('paymentModal').style.display = 'none';
    document.getElementById('paymentForm').reset();
    // Clear stored customer ID
    document.getElementById('paymentForm').removeAttribute('data-customer-id');
}

// Handle payment form submission
document.getElementById('paymentForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const customerId = this.getAttribute('data-customer-id');
    const formData = new FormData(this);

    // Add CSRF token
    formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));

    // Debug: Log form data
    console.log('Form data:');
    for (let [key, value] of formData.entries()) {
        console.log(key, value);
    }

    fetch(`/admin/cloud-sales/customers/${customerId}/payments`, {
        method: 'POST',
        body: formData,
        headers: {
            'Accept': 'application/json'
        }
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            alert('Payment processed successfully!');
            closePaymentModal();
            location.reload(); // Refresh to update balance
        } else {
            alert('Error: ' + (data.message || 'Failed to process payment'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error processing payment: ' + error.message);
    });
});

// Close modal when clicking outside
window.onclick = function(event) {
    const salesModal = document.getElementById('salesModal');
    const paymentModal = document.getElementById('paymentModal');

    if (event.target == salesModal) {
        salesModal.style.display = 'none';
    }
    if (event.target == paymentModal) {
        paymentModal.style.display = 'none';
    }
}
</script>
@endsection


