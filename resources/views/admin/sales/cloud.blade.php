@extends('layouts.admin')

@section('title', 'Cloud Sales Interface')

@push('styles')
<style>
.cloud-sales-container {
    height: calc(100vh - 120px);
    overflow: hidden;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.sales-layout {
    height: 100%;
    display: flex;
    gap: 20px;
    padding: 0 10px;
}

.products-section {
    flex: 2;
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    border: 1px solid rgba(255,255,255,0.8);
}

.cart-section {
    flex: 1;
    background: white;
    border-radius: 16px;
    box-shadow: 0 8px 32px rgba(0,0,0,0.1);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    border: 1px solid rgba(255,255,255,0.8);
}

.section-header {
    padding: 20px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-bottom: 1px solid rgba(255,255,255,0.2);
    font-weight: 700;
    color: white;
    font-size: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.section-header-title {
    display: inline-flex;
    align-items: center;
    gap: 10px;
}

.section-header i {
    font-size: 20px;
}

.products-content {
    flex: 1;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.search-filter-bar {
    padding: 20px;
    border-bottom: 1px solid #e9ecef;
    background: rgba(248,249,250,0.8);
    backdrop-filter: blur(10px);
}

.search-filter-bar .form-control {
    border-radius: 12px;
    border: 2px solid #e9ecef;
    padding: 12px 15px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.search-filter-bar .form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.product-grid {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 20px;
}

/* Enhanced Product Card Design */
.product-card {
    background: white;
    border: 2px solid transparent;
    border-radius: 16px;
    padding: 20px 15px;
    text-align: center;
    cursor: pointer;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    position: relative;
    overflow: hidden;
}

.product-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    transform: scaleX(0);
    transition: transform 0.3s ease;
}

.product-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 12px 40px rgba(0,0,0,0.15);
    border-color: #667eea;
}

.product-card:hover::before {
    transform: scaleX(1);
}

.product-card.out-of-stock {
    opacity: 0.5;
    cursor: not-allowed;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.product-card.out-of-stock:hover {
    transform: none;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border-color: transparent;
}

.product-image {
    width: 90px;
    height: 90px;
    object-fit: cover;
    border-radius: 12px;
    margin: 0 auto 15px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 8px;
    border: 2px solid rgba(102, 126, 234, 0.1);
    transition: all 0.3s ease;
}

.product-card:hover .product-image {
    border-color: rgba(102, 126, 234, 0.3);
    transform: scale(1.05);
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 8px;
}

.product-name {
    font-size: 14px;
    font-weight: 700;
    margin-bottom: 8px;
    line-height: 1.4;
    color: #2d3748;
    min-height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-price {
    color: #48bb78;
    font-weight: 800;
    font-size: 18px;
    margin-bottom: 6px;
}

.product-stock {
    font-size: 12px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 20px;
    margin-top: 4px;
    display: inline-block;
}

.product-stock:not(.out-of-stock) {
    background: rgba(72, 187, 120, 0.1);
    color: #48bb78;
}

.product-stock.out-of-stock {
    background: rgba(229, 62, 62, 0.1);
    color: #e53e3e;
}

.product-stock.low-stock {
    background: rgba(237, 137, 54, 0.1);
    color: #ed8936;
}

/* Enhanced Cart Section */
.cart-content {
    flex: 1;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.customer-info {
    padding: 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid rgba(0,0,0,0.1);
}

.customer-display {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.customer-details {
    flex: 1;
}

.customer-name {
    font-weight: 700;
    color: #2d3748;
    font-size: 16px;
    margin-bottom: 4px;
}

.customer-balance {
    font-size: 13px;
    font-weight: 600;
}

.customer-balance.positive {
    color: #48bb78;
}

.customer-balance.negative {
    color: #e53e3e;
}

#selectCustomerBtn {
    border-radius: 12px;
    padding: 10px 15px;
    font-weight: 600;
    border: 2px solid #667eea;
    background: white;
    color: #667eea;
    transition: all 0.3s ease;
}

#selectCustomerBtn:hover {
    background: #667eea;
    color: white;
    transform: translateY(-2px);
}

.cart-items {
    flex: 1;
    overflow-y: auto;
    max-height: 400px;
    padding: 10px 0;
}

.cart-item {
    display: flex;
    align-items: center;
    padding: 15px 20px;
    border-bottom: 1px solid #f7fafc;
    transition: all 0.3s ease;
    background: white;
    margin: 5px 10px;
    border-radius: 12px;
    border: 2px solid transparent;
}

.cart-item:hover {
    background: #f8f9fa;
    border-color: rgba(102, 126, 234, 0.1);
    transform: translateX(5px);
}

.cart-item-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 10px;
    margin-right: 15px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5px;
    border: 2px solid rgba(102, 126, 234, 0.1);
}

.cart-item-details {
    flex: 1;
}

.cart-item-name {
    font-weight: 700;
    font-size: 14px;
    color: #2d3748;
    margin-bottom: 4px;
}

.cart-item-price {
    color: #718096;
    font-size: 13px;
    font-weight: 600;
}

.quantity-controls {
    display: flex;
    align-items: center;
    margin: 8px 0;
    gap: 5px;
}

.quantity-btn {
    width: 32px;
    height: 32px;
    border: 2px solid #e2e8f0;
    background: white;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    font-weight: 700;
    color: #4a5568;
    transition: all 0.3s ease;
}

.quantity-btn:hover {
    background: #667eea;
    border-color: #667eea;
    color: white;
    transform: scale(1.1);
}

.quantity-input {
    width: 60px;
    text-align: center;
    border: 2px solid #e2e8f0;
    border-left: none;
    border-right: none;
    height: 32px;
    font-weight: 700;
    color: #2d3748;
    background: #f7fafc;
}

.cart-item-total {
    font-weight: 800;
    color: #48bb78;
    font-size: 16px;
    min-width: 80px;
    text-align: right;
}

.remove-item {
    background: rgba(229, 62, 62, 0.1);
    border: 2px solid rgba(229, 62, 62, 0.2);
    color: #e53e3e;
    border-radius: 8px;
    padding: 6px;
    transition: all 0.3s ease;
}

.remove-item:hover {
    background: #e53e3e;
    color: white;
    transform: scale(1.1);
}

.cart-totals {
    padding: 20px;
    border-top: 2px solid #e2e8f0;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.total-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 15px;
    font-weight: 600;
    color: #4a5568;
}

.total-row.final {
    font-weight: 800;
    font-size: 20px;
    border-top: 2px solid #cbd5e0;
    padding-top: 15px;
    margin-top: 15px;
    color: #2d3748;
}

.payment-section {
    padding: 20px;
    border-top: 1px solid #e2e8f0;
    background: white;
}

.payment-methods {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}

.payment-method {
    padding: 15px;
    border: 3px solid #e2e8f0;
    border-radius: 12px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    font-weight: 700;
    color: #4a5568;
    background: white;
}

.payment-method:hover {
    border-color: #667eea;
    background: rgba(102, 126, 234, 0.05);
    transform: translateY(-3px);
}

.payment-method.active {
    border-color: #667eea;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
}

.discount-section {
    margin-bottom: 20px;
}

.discount-section label {
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 10px;
    display: block;
}

.discount-inputs {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.discount-inputs .form-control {
    border-radius: 10px;
    border: 2px solid #e2e8f0;
    padding: 10px 12px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.discount-inputs .form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.action-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr 2fr;
    gap: 12px;
}

.btn-process-sale {
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    border: none;
    padding: 15px 20px;
    border-radius: 12px;
    font-weight: 700;
    color: white;
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    font-size: 16px;
}

.btn-process-sale:hover:not(:disabled) {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(72, 187, 120, 0.3);
}

.btn-process-sale:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none;
}

.btn-clear-cart {
    background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
    border: none;
    padding: 12px 15px;
    border-radius: 10px;
    font-weight: 700;
    color: white;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
}

.btn-clear-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(229, 62, 62, 0.3);
}

#previewSale {
    border-radius: 10px;
    padding: 12px 15px;
    font-weight: 700;
    transition: all 0.3s ease;
    flex: 1;
}

#previewSale:hover:not(:disabled) {
    transform: translateY(-2px);
}

/* Enhanced Modal Styles */
.customer-modal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
    overflow: hidden;
}

.customer-modal .modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-bottom: none;
    padding: 25px 30px;
}

.customer-modal .modal-title {
    font-weight: 700;
    font-size: 20px;
}

.customer-search {
    position: relative;
    margin-bottom: 20px;
}

.customer-search input {
    width: 100%;
    padding: 15px 20px;
    border: 3px solid #e2e8f0;
    border-radius: 15px;
    font-size: 16px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.customer-search input:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.customer-results {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 2px solid #e2e8f0;
    border-radius: 15px;
    max-height: 300px;
    overflow-y: auto;
    z-index: 1100;
    box-shadow: 0 15px 35px rgba(0,0,0,0.15);
    margin-top: 5px;
}

.customer-result {
    padding: 15px 20px;
    border-bottom: 1px solid #f7fafc;
    cursor: pointer;
    transition: all 0.3s ease;
}

.customer-result:hover {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    transform: translateX(5px);
}

.customer-result:last-child {
    border-bottom: none;
}

.customer-result-name {
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 4px;
}

.customer-result-info {
    font-size: 13px;
    color: #718096;
    font-weight: 600;
}

.customer-result-balance {
    font-size: 13px;
    font-weight: 700;
    margin-top: 4px;
}

.customer-result-balance.positive {
    color: #48bb78;
}

.customer-result-balance.negative {
    color: #e53e3e;
}

/* Enhanced Preview Modal */
#salePreviewModal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
}

#salePreviewModal .modal-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border-bottom: none;
    padding: 25px 30px;
}

#salePreviewModal .modal-title {
    font-weight: 700;
    font-size: 22px;
}

.sale-preview {
    padding: 10px;
}

.preview-header {
    text-align: center;
    margin-bottom: 30px;
}

.preview-header h5 {
    font-weight: 800;
    color: #2d3748;
    font-size: 24px;
    margin-bottom: 8px;
}

.preview-header p {
    color: #718096;
    font-weight: 600;
}

.preview-customer {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 20px;
    border-radius: 15px;
    margin-bottom: 25px;
    border-left: 5px solid #667eea;
}

.preview-customer strong {
    color: #2d3748;
    font-weight: 700;
}

.preview-items {
    margin-bottom: 25px;
}

.preview-items h6 {
    font-weight: 800;
    color: #2d3748;
    margin-bottom: 15px;
    font-size: 18px;
    border-bottom: 3px solid #667eea;
    padding-bottom: 8px;
    display: inline-block;
}

.preview-item {
    display: flex;
    align-items: center;
    padding: 15px;
    background: white;
    border-radius: 12px;
    margin-bottom: 12px;
    border: 2px solid #f7fafc;
    transition: all 0.3s ease;
}

.preview-item:hover {
    border-color: rgba(102, 126, 234, 0.2);
    transform: translateX(5px);
}

.preview-item-image {
    width: 50px;
    height: 50px;
    border-radius: 10px;
    margin-right: 15px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 5px;
}

.preview-item-details {
    flex: 1;
}

.preview-item-name {
    font-weight: 700;
    color: #2d3748;
    margin-bottom: 4px;
}

.preview-item-meta {
    font-size: 13px;
    color: #718096;
    font-weight: 600;
}

.preview-item-total {
    font-weight: 800;
    color: #48bb78;
    font-size: 16px;
}

.preview-totals {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 25px;
    border-radius: 15px;
    border: 2px solid #e2e8f0;
}

.preview-totals .row {
    margin-bottom: 12px;
    padding: 8px 0;
    border-bottom: 1px solid #e2e8f0;
}

.preview-totals .row:last-child {
    border-bottom: none;
}

.preview-totals .row.final {
    border-top: 3px solid #cbd5e0;
    padding-top: 15px;
    margin-top: 10px;
    font-size: 18px;
}

/* Enhanced Success Modal */
#saleSuccessModal .modal-content {
    border-radius: 20px;
    border: none;
    box-shadow: 0 25px 50px rgba(0,0,0,0.25);
    text-align: center;
}

#saleSuccessModal .modal-header {
    border-bottom: none;
    padding: 30px 30px 0;
}

#saleSuccessModal .modal-title {
    font-weight: 800;
    color: #48bb78;
    font-size: 24px;
}

#saleSuccessModal .modal-body {
    padding: 20px 30px 30px;
}

#saleSuccessModal .fa-check-circle {
    font-size: 64px;
    margin-bottom: 20px;
    background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

#saleSuccessMessage {
    font-weight: 700;
    color: #2d3748;
    font-size: 18px;
    margin-bottom: 25px;
}

/* Responsive */
@media (max-width: 768px) {
    .sales-layout {
        flex-direction: column;
    }

    .products-section,
    .cart-section {
        flex: none;
        height: auto;
        max-height: 50vh;
    }

    .product-grid {
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 15px;
        padding: 15px;
    }

    .product-image {
        width: 70px;
        height: 70px;
    }
}

/* Loading states */
.loading {
    opacity: 0.6;
    pointer-events: none;
}

.spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(255,255,255,0.3);
    border-top: 3px solid white;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Empty states */
.empty-cart, .empty-products {
    text-align: center;
    padding: 60px 20px;
    color: #718096;
}

.empty-cart i, .empty-products i {
    font-size: 64px;
    margin-bottom: 20px;
    opacity: 0.3;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.empty-cart h5, .empty-products h5 {
    font-weight: 700;
    color: #4a5568;
    margin-bottom: 10px;
}

.empty-cart p, .empty-products p {
    font-weight: 600;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
}
</style>
@endpush

@section('content')
<div class="container-fluid cloud-sales-container">
    <div class="sales-layout">
        <!-- Products Section -->
        <div class="products-section">
            <div class="section-header">
                <div class="section-header-title">
                    <i class="fas fa-boxes"></i>Products
                </div>
                <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#receiptHeaderSettingsModal">
                    <i class="fas fa-cog"></i> Receipt Header
                </button>
            </div>

            <div class="products-content">
                <!-- Search and Filter Bar -->
                <div class="search-filter-bar">
                    <div class="row">
                        <div class="col-md-6">
                            <input type="text" class="form-control" id="productSearch" placeholder="🔍 Search products...">
                        </div>
                        <div class="col-md-6">
                            <select class="form-control" id="groupFilter">
                                <option value="">All Categories</option>
                                @foreach($groups as $group)
                                    <option value="{{ $group->id }}" style="background-color: {{ $group->color ?? '#f8f9fa' }}20">
                                        {{ $group->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Products Grid -->
                <div class="product-grid" id="productsGrid">
                    @forelse($products as $product)
                        <div class="product-card {{ $product->isOutOfStock() ? 'out-of-stock' : '' }}"
                             data-product-id="{{ $product->id }}"
                             data-group-id="{{ $product->group_id }}"
                             data-name="{{ strtolower($product->name) }}"
                             data-sku="{{ strtolower($product->sku ?? '') }}"
                             data-price="{{ $product->price }}"
                             data-stock="{{ $product->stock_quantity ?? 0 }}">
                            <div class="product-image">
                                @if($product->image_url)
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                                @else
                                    <i class="fas fa-box" style="font-size: 32px; color: #667eea;"></i>
                                @endif
                            </div>
                            <div class="product-name">{{ $product->name }}</div>
                            <div class="product-price">${{ number_format($product->price, 2) }}</div>
                            <div class="product-stock {{ $product->isOutOfStock() ? 'out-of-stock' : ($product->isLowStock() ? 'low-stock' : '') }}">
                                @if($product->isOutOfStock())
                                    Out of Stock
                                @elseif($product->isLowStock())
                                    Low Stock ({{ $product->stock_quantity }})
                                @else
                                    Stock: {{ $product->stock_quantity }}
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-products">
                            <i class="fas fa-box-open"></i>
                            <h5>No Products Found</h5>
                            <p>Add products to start selling</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Cart Section -->
        <div class="cart-section">
            <div class="section-header">
                <i class="fas fa-shopping-cart"></i>Current Sale
            </div>

            <div class="cart-content">
                <!-- Customer Info -->
                <div class="customer-info">
                    <div class="customer-display">
                        <div class="customer-details">
                            <div class="customer-name" id="selectedCustomerName">Walk-in Customer</div>
                            <div class="customer-balance" id="selectedCustomerBalance">No credit limit</div>
                        </div>
                        <div class="customer-actions">
                            <select class="form-control form-control-sm mb-2" id="customerDropdown">
                                <option value="">Walk-in Customer</option>
                                @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" data-balance="{{ $customer->balance }}">{{ $customer->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-outline-primary btn-sm" id="selectCustomerBtn">
                                <i class="fas fa-search"></i> Search Customer
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Cart Items -->
                <div class="cart-items" id="cartItems">
                    <div class="empty-cart">
                        <i class="fas fa-shopping-cart"></i>
                        <h5>Cart is Empty</h5>
                        <p>Click on products to add them to cart</p>
                    </div>
                </div>

                <!-- Cart Totals -->
                <div class="cart-totals">
                    <div class="total-row">
                        <span>Subtotal:</span>
                        <span id="subtotal">$0.00</span>
                    </div>
                    <div class="total-row">
                        <span>Tax ({{ $company->tax_rate ?? 0 }}%):</span>
                        <span id="tax">$0.00</span>
                    </div>
                    <div class="total-row">
                        <span>Discount:</span>
                        <span id="discount">$0.00</span>
                    </div>
                    <div class="total-row final">
                        <span>Total:</span>
                        <span id="total">$0.00</span>
                    </div>
                </div>

                <!-- Payment and Discount Section -->
                <div class="payment-section">
                    <!-- Discount Section -->
                    <div class="discount-section">
                        <label>Discount</label>
                        <div class="discount-inputs">
                            <select class="form-control form-control-sm" id="discountType">
                                <option value="fixed">Fixed Amount ($)</option>
                                <option value="percentage">Percentage (%)</option>
                            </select>
                            <input type="number" class="form-control form-control-sm" id="discountValue" placeholder="0.00" min="0" step="0.01">
                        </div>
                    </div>

                    <!-- Payment Methods -->
                    <div class="payment-methods">
                        <div class="payment-method" data-method="cash">
                            <i class="fas fa-money-bill-wave"></i><br>Cash
                        </div>
                        <div class="payment-method" data-method="card">
                            <i class="fas fa-credit-card"></i><br>Card
                        </div>
                        <div class="payment-method" data-method="bank">
                            <i class="fas fa-university"></i><br>Bank
                        </div>
                        <div class="payment-method" data-method="credit">
                            <i class="fas fa-hand-holding-usd"></i><br>Credit
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button class="btn-clear-cart" id="clearCart">
                            <i class="fas fa-trash"></i> Clear
                        </button>
                        <button class="btn btn-info" id="previewSale" disabled>
                            <i class="fas fa-eye"></i> Preview
                        </button>
                        <button class="btn-process-sale" id="processSale" disabled>
                            <i class="fas fa-check"></i> Process Sale
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Header Settings Modal -->
<div class="modal fade" id="receiptHeaderSettingsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.cloud-sales.receipt-settings.update') }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Cloud Receipt Header Settings</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label for="company_name">Company Name</label>
                        <input type="text" class="form-control" id="company_name" name="company_name" value="{{ old('company_name', $receiptConfig->company_name ?? $company->name) }}">
                    </div>
                    <div class="form-group">
                        <label for="street_address">Street Address</label>
                        <input type="text" class="form-control" id="street_address" name="street_address" value="{{ old('street_address', $receiptConfig->street_address ?? '') }}">
                    </div>
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" class="form-control" id="city" name="city" value="{{ old('city', $receiptConfig->city ?? '') }}">
                    </div>
                    <div class="form-group">
                        <label for="header_line_1">Header Line 1</label>
                        <input type="text" class="form-control" id="header_line_1" name="header_line_1" value="{{ old('header_line_1', $receiptConfig->header_line_1 ?? '') }}">
                    </div>
                    <div class="form-group">
                        <label for="header_line_2">Header Line 2</label>
                        <input type="text" class="form-control" id="header_line_2" name="header_line_2" value="{{ old('header_line_2', $receiptConfig->header_line_2 ?? '') }}">
                    </div>
                    <div class="form-group">
                        <label for="header_line_3">Header Line 3</label>
                        <input type="text" class="form-control" id="header_line_3" name="header_line_3" value="{{ old('header_line_3', $receiptConfig->header_line_3 ?? '') }}">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Header</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Customer Selection Modal -->
<div class="modal fade customer-modal" id="customerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Select Customer</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="customer-search">
                    <input type="text" id="customerSearch" placeholder="Search customers by name, email, or phone..." autocomplete="off">
                    <div class="customer-results" id="customerResults" style="display: none;"></div>
                </div>
                <div class="mt-3">
                    <button class="btn btn-outline-secondary btn-block" id="clearCustomer">
                        <i class="fas fa-times"></i> Clear Customer (Walk-in)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sale Success Modal -->
<div class="modal fade" id="saleSuccessModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-success">Sale Completed Successfully!</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <i class="fas fa-check-circle text-success"></i>
                <h6 id="saleSuccessMessage"></h6>
                <div class="mt-3">
                    <button class="btn btn-primary" id="printReceipt">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                    <button class="btn btn-outline-primary" data-dismiss="modal">
                        <i class="fas fa-plus"></i> New Sale
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sale Preview Modal -->
<div class="modal fade" id="salePreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Sale Preview</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="salePreviewContent">
                <!-- Preview content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fas fa-times"></i> Close
                </button>
                <button type="button" class="btn btn-primary" id="confirmSale" onclick="processSale()">
                    <i class="fas fa-check"></i> Confirm & Process Sale
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>


// Global variables
let cart = [];
let selectedCustomer = null;
let selectedPaymentMethod = null;
let taxRate = {{ $company->tax_rate ?? 0 }};

// Initialize when document is ready
$(document).ready(function() {
    initializeEventHandlers();
    initializeButtonInteractions(); // Add this line
    updateCustomerDisplay();
    updateCartDisplay();
    updateTotals();
    updateProcessButton();
});

// Initialize all event handlers
function initializeEventHandlers() {
    // Product card clicks
    $(document).on('click', '.product-card:not(.out-of-stock)', function() {
        const productId = $(this).data('product-id');
        const productName = $(this).find('.product-name').text();
        const productPrice = parseFloat($(this).data('price'));
        const productStock = parseInt($(this).data('stock'));

        addToCart(productId, productName, productPrice, productStock);
    });

    // Quantity controls
    $(document).on('click', '.quantity-btn', function() {
        const index = $(this).data('index');
        const action = $(this).data('action');

        if (action === 'increase') {
            cart[index].quantity++;
        } else if (action === 'decrease' && cart[index].quantity > 1) {
            cart[index].quantity--;
        }

        updateCartDisplay();
    });

    // Quantity input changes
    $(document).on('change', '.quantity-input', function() {
        const index = $(this).data('index');
        const newQuantity = parseInt($(this).val());

        if (newQuantity > 0) {
            cart[index].quantity = newQuantity;
        } else {
            $(this).val(cart[index].quantity);
        }

        updateCartDisplay();
    });

    // Remove item from cart
    $(document).on('click', '.remove-item', function() {
        const index = $(this).data('index');
        cart.splice(index, 1);
        updateCartDisplay();
    });

    // Payment method selection
    $('.payment-method').click(function() {
        $('.payment-method').removeClass('active');
        $(this).addClass('active');
        selectedPaymentMethod = $(this).data('method');
        updateProcessButton();
    });

    // Customer dropdown selection
    $('#customerDropdown').change(function() {
        const customerId = $(this).val();
        if (customerId) {
            selectCustomer(customerId);
        } else {
            selectedCustomer = null;
            updateCustomerDisplay();
        }
    });

    // Customer search button
    $('#selectCustomerBtn').click(function() {
        $('#customerModal').modal('show');
        $('#customerSearch').focus();
    });

    // Customer search input
    $('#customerSearch').on('input', function() {
        const query = $(this).val().trim();
        if (query.length >= 2) {
            searchCustomers(query);
        } else {
            $('#customerResults').hide();
        }
    });

    // Customer result selection
    $(document).on('click', '.customer-result', function() {
        const customerId = $(this).data('customer-id');
        selectCustomer(customerId);
        $('#customerModal').modal('hide');
    });

    // Clear customer
    $('#clearCustomer').click(function() {
        selectedCustomer = null;
        updateCustomerDisplay();
        $('#customerModal').modal('hide');
    });



    // Product search
    $('#productSearch').on('input', function() {
        filterProducts();
    });

    // Group filter
    $('#groupFilter').change(function() {
        filterProducts();
    });
}

// Initialize button interactions
function initializeButtonInteractions() {
    // Button hover effects and interactions
    $('.btn').hover(
        function() {
            $(this).addClass('btn-hover');
        },
        function() {
            $(this).removeClass('btn-hover');
        }
    );

    // Action button interactions
    $('#clearCart').click(function() {
        if (confirm('Are you sure you want to clear the cart?')) {
            cart = [];
            selectedPaymentMethod = null;
            $('.payment-method').removeClass('active');
            updateCartDisplay();
            updateProcessButton();
        }
    });

    // Preview button interaction
    $('#previewSale').click(function() {
        if ($(this).prop('disabled')) return;
        previewSale();
    });

    // Process sale button interaction
    $('#processSale').click(function() {
        if ($(this).prop('disabled')) return;
        if (confirm('Are you sure you want to process this sale?')) {
            processSale();
        }
    });
}

// Add product to cart
function addToCart(productId, name, price, stock) {
    const existingItem = cart.find(item => item.productId === productId);

    if (existingItem) {
        if (existingItem.quantity < stock) {
            existingItem.quantity++;
        } else {
            alert('Cannot add more items. Stock limit reached.');
            return;
        }
    } else {
        cart.push({
            productId: productId,
            name: name,
            price: price,
            quantity: 1,
            discount: 0,
            stock: stock
        });
    }

    updateCartDisplay();
}

// Update cart display
function updateCartDisplay() {
    const cartContainer = $('#cartItems');

    if (cart.length === 0) {
        cartContainer.html(`
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h5>Cart is Empty</h5>
                <p>Click on products to add them to cart</p>
            </div>
        `);
    } else {
        let cartHtml = '';
        cart.forEach((item, index) => {
            const itemTotal = (item.price * item.quantity) - item.discount;
            cartHtml += `
                <div class="cart-item">
                    <div class="cart-item-image">
                        <i class="fas fa-box" style="color: #667eea;"></i>
                    </div>
                    <div class="cart-item-details">
                        <div class="cart-item-name">${item.name}</div>
                        <div class="cart-item-price">$${item.price.toFixed(2)} each</div>
                        <div class="quantity-controls">
                            <button class="quantity-btn" data-index="${index}" data-action="decrease">-</button>
                            <input type="number" class="quantity-input" data-index="${index}" value="${item.quantity}" min="1" max="${item.stock}">
                            <button class="quantity-btn" data-index="${index}" data-action="increase">+</button>
                            <button class="btn btn-sm remove-item" data-index="${index}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="cart-item-total">$${itemTotal.toFixed(2)}</div>
                </div>
            `;
        });
        cartContainer.html(cartHtml);
    }

    updateTotals();
    updateProcessButton();
}

// Update totals display
function updateTotals() {
    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const itemDiscounts = cart.reduce((sum, item) => sum + item.discount, 0);
    const discountType = $('#discountType').val();
    const discountValue = parseFloat($('#discountValue').val()) || 0;

    let overallDiscount = 0;
    if (discountValue > 0) {
        if (discountType === 'percentage') {
            overallDiscount = (subtotal - itemDiscounts) * (discountValue / 100);
        } else {
            overallDiscount = discountValue;
        }
    }

    const totalDiscount = itemDiscounts + overallDiscount;
    const taxableAmount = subtotal - totalDiscount;
    const tax = taxableAmount * (taxRate / 100);
    const total = taxableAmount + tax;

    $('#subtotal').text('$' + subtotal.toFixed(2));
    $('#tax').text('$' + tax.toFixed(2));
    $('#discount').text('$' + totalDiscount.toFixed(2));
    $('#total').text('$' + total.toFixed(2));
}

// Update process button state
function updateProcessButton() {
    const hasItems = cart.length > 0;
    const hasPaymentMethod = selectedPaymentMethod !== null;
    const requiresCustomer = selectedPaymentMethod === 'credit';
    const hasCustomer = selectedCustomer !== null;

    const canProcess = hasItems && hasPaymentMethod && (!requiresCustomer || hasCustomer);

    $('#previewSale').prop('disabled', !hasItems || !hasPaymentMethod);
    $('#processSale').prop('disabled', !canProcess);
}

// Search customers
function searchCustomers(query) {
    $.ajax({
        url: '{{ route("admin.cloud-sales.customers.search") }}',
        method: 'GET',
        data: { q: query },
        success: function(response) {
            if (response.success) {
                displayCustomerResults(response.data);
            }
        },
        error: function() {
            alert('Error searching customers');
        }
    });
}

// Display customer search results
function displayCustomerResults(customers) {
    const resultsContainer = $('#customerResults');

    if (customers.length === 0) {
        resultsContainer.hide();
        return;
    }

    let html = '';
    customers.forEach(customer => {
        const balanceClass = customer.balance >= 0 ? 'positive' : 'negative';
        const balanceText = customer.balance >= 0 ?
            `Credit: $${customer.balance}` :
            `Owing: $${Math.abs(customer.balance)}`;

        html += `
            <div class="customer-result" data-customer-id="${customer.id}">
                <div class="customer-result-name">${customer.name}</div>
                <div class="customer-result-info">
                    ${customer.email || customer.phone || customer.code}
                </div>
                <div class="customer-result-balance ${balanceClass}">
                    ${balanceText}
                </div>
            </div>
        `;
    });

    resultsContainer.html(html).show();
}

// Select customer
function selectCustomer(customerId) {
    $.ajax({
        url: '{{ route("admin.cloud-sales.customers.show", ":id") }}'.replace(':id', customerId),
        method: 'GET',
        success: function(response) {
            if (response.success) {
                selectedCustomer = response.data;
                updateCustomerDisplay();
            }
        },
        error: function() {
            alert('Error loading customer details');
        }
    });
}

// Update customer display
function updateCustomerDisplay() {
    if (selectedCustomer) {
        $('#selectedCustomerName').text(selectedCustomer.name);
        const balanceText = selectedCustomer.balance >= 0 ?
            `Credit Balance: $${selectedCustomer.balance}` :
            `Outstanding: $${Math.abs(selectedCustomer.balance)}`;
        $('#selectedCustomerBalance').text(balanceText)
            .removeClass('positive negative')
            .addClass(selectedCustomer.balance >= 0 ? 'positive' : 'negative');
    } else {
        $('#selectedCustomerName').text('Walk-in Customer');
        $('#selectedCustomerBalance').text('No credit limit').removeClass('positive negative');
    }
}

// Process sale
function processSale() {
    if (cart.length === 0 || !selectedPaymentMethod) {
        alert('Please add items to cart and select payment method');
        return;
    }

    // Check credit sale requirements
    if (selectedPaymentMethod === 'credit' && !selectedCustomer) {
        alert('Customer selection is required for credit sales');
        return;
    }

    const discountType = $('#discountType').val();
    const discountValue = parseFloat($('#discountValue').val()) || 0;

    const saleData = {
        customer_id: selectedCustomer ? selectedCustomer.id : null,
        items: cart.map(item => ({
            product_id: item.productId,
            quantity: item.quantity,
            unit_price: item.price,
            discount_amount: item.discount
        })),
        payment_method: selectedPaymentMethod,
        discount_type: discountType,
        discount_value: discountValue,
        tax_rate: taxRate,
        _token: '{{ csrf_token() }}'
    };

    // Show loading state
    $('#processSale').prop('disabled', true).html('<span class="spinner"></span> Processing...');

    $.ajax({
        url: '{{ route("admin.cloud-sales.process") }}',
        method: 'POST',
        data: saleData,
        success: function(response) {
            if (response.success) {
                // Show success modal
                $('#saleSuccessMessage').text(`Sale #${response.data.sale_number} processed successfully! Total: $${response.data.total_amount}`);
                $('#saleSuccessModal').modal('show');

                // Clear cart and reset form
                cart = [];
                selectedCustomer = null;
                selectedPaymentMethod = null;
                $('.payment-method').removeClass('active');
                $('#discountValue').val('');
                updateCartDisplay();
                updateCustomerDisplay();

                // Set up print receipt functionality
                $('#printReceipt').off('click').on('click', function() {
                    window.open('{{ route("admin.cloud-sales.receipt", ":id") }}'.replace(':id', response.data.sale_id), '_blank');
                });

                // Auto-open receipt right after finishing the order
                window.open('{{ route("admin.cloud-sales.receipt", ":id") }}'.replace(':id', response.data.sale_id), '_blank');
            } else {
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr) {
            let errorMessage = 'An error occurred while processing the sale';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMessage = xhr.responseJSON.message;
            }
            alert(errorMessage);
        },
        complete: function() {
            $('#processSale').prop('disabled', false).html('<i class="fas fa-check"></i> Process Sale');
        }
    });
}

// Preview sale
function previewSale() {
    if (cart.length === 0 || !selectedPaymentMethod) {
        alert('Please add items to cart and select payment method');
        return;
    }

    // Check credit sale requirements
    if (selectedPaymentMethod === 'credit' && !selectedCustomer) {
        alert('Customer selection is required for credit sales');
        return;
    }

    const discountType = $('#discountType').val();
    const discountValue = parseFloat($('#discountValue').val()) || 0;

    const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const itemDiscounts = cart.reduce((sum, item) => sum + item.discount, 0);
    let overallDiscount = 0;
    if (discountValue > 0) {
        if (discountType === 'percentage') {
            overallDiscount = (subtotal - itemDiscounts) * (discountValue / 100);
        } else {
            overallDiscount = discountValue;
        }
    }
    const totalDiscount = itemDiscounts + overallDiscount;
    const taxableAmount = subtotal - totalDiscount;
    const tax = taxableAmount * (taxRate / 100);
    const total = taxableAmount + tax;

    let previewHtml = `
        <div class="sale-preview">
            <div class="preview-header">
                <h5>Sale Preview</h5>
                <p>Please review the details below before processing</p>
            </div>

            <div class="preview-customer">
                <strong>Customer:</strong> ${selectedCustomer ? selectedCustomer.name : 'Walk-in Customer'}<br>
                <strong>Payment Method:</strong> ${selectedPaymentMethod.charAt(0).toUpperCase() + selectedPaymentMethod.slice(1)}
            </div>

            <div class="preview-items">
                <h6>Items</h6>
    `;

    cart.forEach(item => {
        const itemTotal = (item.price * item.quantity) - item.discount;
        previewHtml += `
            <div class="preview-item">
                <div class="preview-item-image">
                    <i class="fas fa-box" style="color: #667eea;"></i>
                </div>
                <div class="preview-item-details">
                    <div class="preview-item-name">${item.name}</div>
                    <div class="preview-item-meta">Qty: ${item.quantity} × $${item.price.toFixed(2)}</div>
                </div>
                <div class="preview-item-total">$${itemTotal.toFixed(2)}</div>
            </div>
        `;
    });

    previewHtml += `
            </div>

            <div class="preview-totals">
                <div class="row">
                    <div class="col-6">Subtotal:</div>
                    <div class="col-6 text-right">$${subtotal.toFixed(2)}</div>
                </div>
                <div class="row">
                    <div class="col-6">Tax (${taxRate}%):</div>
                    <div class="col-6 text-right">$${tax.toFixed(2)}</div>
                </div>
                <div class="row">
                    <div class="col-6">Discount:</div>
                    <div class="col-6 text-right">$${totalDiscount.toFixed(2)}</div>
                </div>
                <div class="row final">
                    <div class="col-6"><strong>Total:</strong></div>
                    <div class="col-6 text-right"><strong>$${total.toFixed(2)}</strong></div>
                </div>
            </div>
        </div>
    `;

    $('#salePreviewContent').html(previewHtml);
    $('#salePreviewModal').modal('show');
}

// Filter products
function filterProducts() {
    const searchTerm = $('#productSearch').val().toLowerCase();
    const groupFilter = $('#groupFilter').val();

    $('.product-card').each(function() {
        const productName = $(this).data('name') || '';
        const productSku = $(this).data('sku') || '';

        const matchesSearch = productName.includes(searchTerm) || productSku.includes(searchTerm);
        const matchesGroup = !groupFilter || $(this).data('group-id') == groupFilter;

        if (matchesSearch && matchesGroup) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
}
</script>
@endpush
