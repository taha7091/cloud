@extends('layouts.admin')

@section('content')
<style>
/* Full Pure CSS Styles for Company Info Page - Updated Spacing */

/* Container */
.container-fluid {
    width: 100%;
    padding: 2.5rem; /* Increased from 1.5rem for better outer breathing room */
    box-sizing: border-box;
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2.5rem; /* Increased from 1.5rem */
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
    padding: 1rem 1.25rem; /* Increased from 0.75rem */
    margin-bottom: 2rem; /* Increased from 1rem */
    border: 1px solid transparent;
    border-radius: 0.5rem; /* Smoother radius */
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
    gap: 2rem; /* Increased gap from 1.5rem for column separation */
    flex-wrap: wrap;
}

.col-lg-6 {
    flex: 1 1 45%;
    min-width: 300px;
}

/* Cards */
.card {
    border: 1px solid #dee2e6;
    border-radius: 0.5rem; /* Increased from 0.375rem */
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.05); /* Softer shadow */
    height: 100%;
    display: flex;
    flex-direction: column;
}

.card-header {
    padding: 1.25rem 1.5rem; /* Increased from 0.75rem 1rem */
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    font-weight: 600;
    border-top-left-radius: 0.5rem;
    border-top-right-radius: 0.5rem;
}

.card-body {
    padding: 1.5rem; /* Increased from 1rem */
    flex: 1;
}

/* Form Elements */
.form-label {
    margin-bottom: 0.75rem; /* Increased from 0.5rem */
    font-size: 0.875rem;
    color: #6c757d;
}

.form-control {
    display: block;
    width: 100%;
    padding: 0.5rem 0.875rem; /* Increased vertical/horizontal padding */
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
    padding: 0.5rem 1rem; /* Increased from 0.375rem 0.75rem */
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

.mb-3 {
    margin-bottom: 1.5rem; /* Increased from 1rem */
}

.mb-4 {
    margin-bottom: 2rem; /* Increased from 1.5rem */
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
    margin: 2.5rem auto; /* Increased vertical margin */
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
    border-radius: 0.5rem; /* Increased from 0.3rem */
    outline: 0;
}

.modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding: 1.5rem; /* Increased from 1rem */
    border-bottom: 1px solid #dee2e6;
    border-top-left-radius: 0.5rem;
    border-top-right-radius: 0.5rem;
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
    padding: 1.5rem; /* Increased from 1rem */
}

.modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    padding: 1.25rem; /* Increased from 0.75rem */
    border-top: 1px solid #dee2e6;
    border-bottom-right-radius: 0.5rem;
    border-bottom-left-radius: 0.5rem;
    gap: 0.5rem;
}

/* Tab Styles */
.tabs-container {
    width: 100%;
}

.tabs-header {
    display: flex;
    background: #f8f9fa;
    border-radius: 12px 12px 0 0; /* More rounded */
    border: 1px solid #dee2e6;
    border-bottom: none;
    overflow: hidden;
    padding: 0.25rem 0.25rem 0 0.25rem; /* Small internal header spacing */
}

.tab-button {
    flex: 1;
    padding: 14px 24px; /* Increased from 12px 20px */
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
    gap: 10px; /* Increased from 8px */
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
    border-radius: 0 0 12px 12px;
    background: white;
}

.tab-pane {
    display: none;
    padding: 2.5rem; /* Increased from 20px for content breathing room */
}

.tab-pane.active {
    display: block;
}

/* Stat Card Styles */
.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 2.5rem 1.5rem; /* Increased vertical padding */
    border-radius: 12px;
    text-align: center;
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.3);
}

.stat-number {
    font-size: 2.75rem; /* Slightly larger */
    font-weight: bold;
    margin-bottom: 10px; /* Increased from 5px */
}

.stat-label {
    font-size: 1rem;
    opacity: 0.9;
    margin-bottom: 15px; /* Increased from 10px */
}

.stat-description {
    font-size: 0.875rem;
    opacity: 0.8;
}

/* Company Info Tab */
.company-info-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
    gap: 1.5rem;
    align-items: stretch;
}

.company-profile-card {
    position: relative;
    overflow: hidden;
    background:
        radial-gradient(circle at top right, rgba(255, 255, 255, 0.18), transparent 28%),
        linear-gradient(145deg, #123c7a 0%, #0b6aa9 52%, #18a999 100%);
    color: #fff;
    border: none;
    box-shadow: 0 20px 45px rgba(18, 60, 122, 0.22);
}

.company-profile-card::after {
    content: '';
    position: absolute;
    inset: auto -60px -90px auto;
    width: 220px;
    height: 220px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.08);
}

.company-profile-body {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.company-profile-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    align-self: flex-start;
    padding: 0.5rem 0.85rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.18);
    font-size: 0.85rem;
    font-weight: 600;
    letter-spacing: 0.02em;
}

.company-profile-hero {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.company-avatar {
    width: 72px;
    height: 72px;
    border-radius: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.24);
    font-size: 1.5rem;
    font-weight: 700;
    text-transform: uppercase;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12);
}

.company-profile-title {
    margin: 0 0 0.35rem;
    font-size: 1.75rem;
    line-height: 1.15;
    font-weight: 700;
}

.company-profile-subtitle {
    margin: 0;
    color: rgba(255, 255, 255, 0.82);
    font-size: 0.95rem;
}

.company-profile-note {
    margin: 0;
    max-width: 44ch;
    color: rgba(255, 255, 255, 0.9);
    line-height: 1.7;
}

.company-profile-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
}

.company-profile-stat {
    padding: 1rem;
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.12);
    backdrop-filter: blur(6px);
}

.company-profile-stat-label {
    display: block;
    margin-bottom: 0.35rem;
    color: rgba(255, 255, 255, 0.72);
    font-size: 0.76rem;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

.company-profile-stat-value {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.5;
    word-break: break-word;
}

.info-card {
    border: 1px solid #dbe5ee;
    border-radius: 18px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.06);
}

.info-card .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.4rem;
    background: linear-gradient(180deg, #f8fbff 0%, #f2f6fa 100%);
    border-bottom: 1px solid #e3eaf1;
}

.info-card-header-copy {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.info-card-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    color: #17324d;
}

.info-card-subtitle {
    margin: 0;
    color: #6b7a89;
    font-size: 0.86rem;
}

.header-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 0.8rem;
    border-radius: 999px;
    background: #e9f3ff;
    color: #0a66c2;
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
}

.field-stack {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.field-card {
    padding: 1rem;
    border-radius: 14px;
    background: #f7fafc;
    border: 1px solid #e6edf3;
}

.field-card.readonly-card {
    background: linear-gradient(180deg, #f9fbfd 0%, #f4f8fb 100%);
}

.field-card.editable-card {
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
}

.field-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 0.75rem;
}

.field-title {
    margin: 0;
    font-size: 0.92rem;
    font-weight: 700;
    color: #203347;
}

.field-hint {
    margin: 0;
    color: #7a8794;
    font-size: 0.82rem;
}

.field-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.35rem 0.7rem;
    border-radius: 999px;
    background: #eef6ff;
    color: #0d63b8;
    font-size: 0.75rem;
    font-weight: 700;
}

.field-value-row {
    display: flex;
    align-items: stretch;
    gap: 0.75rem;
}

.field-value-row .input-group {
    width: 100%;
}

.field-value-row .form-control {
    background: #fff;
}

.section-note {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    margin-top: 1.25rem;
    padding: 1rem 1.1rem;
    border-radius: 14px;
    background: #f5f9fc;
    border: 1px solid #e2eaf2;
    color: #546272;
    line-height: 1.6;
}

.section-note i {
    margin-top: 0.15rem;
    color: #0a66c2;
}

.contact-form-grid {
    display: grid;
    gap: 1rem;
}

.contact-field label {
    display: block;
    margin-bottom: 0.6rem;
}

.contact-field .form-control {
    min-height: 48px;
}

.form-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 1.25rem;
}

.tab-shell {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.panel-card {
    border: 1px solid #dbe5ee;
    border-radius: 18px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.06);
    overflow: hidden;
}

.panel-card .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.4rem;
    background: linear-gradient(180deg, #f8fbff 0%, #f2f6fa 100%);
    border-bottom: 1px solid #e3eaf1;
}

.panel-header-copy {
    display: flex;
    flex-direction: column;
    gap: 0.2rem;
}

.panel-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    color: #17324d;
}

.panel-subtitle {
    margin: 0;
    color: #6b7a89;
    font-size: 0.86rem;
}

.panel-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.45rem 0.8rem;
    border-radius: 999px;
    background: #edf6ff;
    color: #1264b0;
    font-size: 0.78rem;
    font-weight: 700;
    white-space: nowrap;
}

.summary-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
}

.summary-tile {
    padding: 1rem 1.1rem;
    border-radius: 16px;
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
    border: 1px solid #e3edf5;
}

.summary-tile-label {
    display: block;
    margin-bottom: 0.35rem;
    color: #6b7a89;
    font-size: 0.76rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}

.summary-tile-value {
    color: #16324a;
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.45;
}

.summary-tile-value.large {
    font-size: 1.75rem;
    line-height: 1.1;
}

.empty-state-card {
    padding: 1.5rem;
    border-radius: 16px;
    border: 1px dashed #cfdbe6;
    background: linear-gradient(180deg, #fbfdff 0%, #f5f9fc 100%);
    text-align: center;
    color: #6b7a89;
}

.empty-state-card i {
    font-size: 1.5rem;
    color: #8aa4be;
    margin-bottom: 0.75rem;
}

.empty-state-title {
    margin: 0 0 0.35rem;
    color: #203347;
    font-size: 1rem;
    font-weight: 700;
}

.empty-state-text {
    margin: 0;
    line-height: 1.6;
}

.branch-grid,
.hours-fields,
.workstation-stats,
.reset-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

.reset-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

.message-stack {
    display: grid;
    gap: 0.65rem;
}

.hours-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 1rem;
    align-items: end;
}

.action-block {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.1rem 1.2rem;
    border-radius: 16px;
    border: 1px solid #e3edf5;
    background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
}

.action-copy {
    flex: 1;
}

.action-title {
    margin: 0 0 0.2rem;
    font-size: 0.96rem;
    font-weight: 700;
    color: #1d344d;
}

.action-text {
    margin: 0;
    color: #6b7a89;
    line-height: 1.55;
}

.workstation-stat-card {
    padding: 1.4rem;
    border-radius: 18px;
    color: #fff;
}

.workstation-stat-card.primary {
    background: linear-gradient(145deg, #0f4c81 0%, #1479a7 100%);
}

.workstation-stat-card.secondary {
    background: linear-gradient(145deg, #0f766e 0%, #16a34a 100%);
}

.workstation-stat-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
}

.workstation-stat-title {
    margin: 0 0 0.35rem;
    font-size: 0.95rem;
    font-weight: 700;
}

.workstation-stat-copy {
    margin: 0;
    color: rgba(255, 255, 255, 0.82);
    line-height: 1.55;
    font-size: 0.88rem;
}

.workstation-stat-value {
    font-size: 2.25rem;
    line-height: 1;
    font-weight: 800;
}

.table-panel {
    border: 1px solid #e3edf5;
    border-radius: 16px;
    overflow: hidden;
    background: #fff;
}

.table-panel-header {
    padding: 1rem 1.2rem;
    background: #f8fbff;
    border-bottom: 1px solid #e3edf5;
}

.table-panel-header h5,
.table-panel-header h6 {
    margin: 0 0 0.2rem;
    color: #17324d;
    font-weight: 700;
}

.table-panel-header p {
    margin: 0;
    color: #6b7a89;
    font-size: 0.86rem;
}

.table-responsive table {
    margin-bottom: 0;
}

.table-responsive th {
    background: #f5f9fc;
    color: #516170;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.table-responsive td,
.table-responsive th {
    padding: 0.95rem 1rem;
    vertical-align: middle;
}

.danger-banner {
    display: flex;
    align-items: flex-start;
    gap: 0.85rem;
    padding: 1.1rem 1.2rem;
    border-radius: 16px;
    background: linear-gradient(180deg, #fff6f5 0%, #fff0ee 100%);
    border: 1px solid #f5d2cb;
    color: #7d2c1f;
}

.reset-card {
    border-radius: 18px;
    padding: 1.35rem;
    background: #fff;
    border: 1px solid #e3edf5;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
}

.reset-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

.reset-icon.danger {
    background: #fff1ef;
    color: #d1432f;
}

.reset-icon.warning {
    background: #fff8e8;
    color: #b7791f;
}

.reset-icon.dark {
    background: #edf2f7;
    color: #2d3748;
}

.reset-card h5,
.reset-card p {
    margin: 0;
}

.reset-card p {
    color: #6b7a89;
    line-height: 1.6;
}

/* Responsive */
@media (max-width: 768px) {
    .container-fluid {
        padding: 1.25rem;
    }
    .row {
        flex-direction: column;
        gap: 1.5rem;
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
        margin-bottom: 1.5rem;
    }
    
    .tab-pane {
        padding: 1.5rem;
    }

    .company-info-layout {
        grid-template-columns: 1fr;
    }

    .company-profile-hero {
        align-items: flex-start;
        flex-direction: column;
    }

    .company-profile-grid {
        grid-template-columns: 1fr;
    }

    .branch-grid,
    .hours-fields,
    .workstation-stats,
    .reset-grid,
    .hours-layout {
        grid-template-columns: 1fr;
    }

    .info-card .card-header,
    .field-meta,
    .field-value-row,
    .panel-card .card-header,
    .action-block {
        flex-direction: column;
        align-items: flex-start;
    }

    .header-chip {
        white-space: normal;
    }

    .form-actions {
        justify-content: stretch;
    }

    .form-actions .btn {
        width: 100%;
    }

    .panel-chip {
        white-space: normal;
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
                <div class="tab-shell">
                    <div class="summary-strip">
                        <div class="summary-tile">
                            <span class="summary-tile-label">Total Branches</span>
                            <div class="summary-tile-value large">{{ $branches->count() }}</div>
                        </div>
                        <div class="summary-tile">
                            <span class="summary-tile-label">Editable Here</span>
                            <div class="summary-tile-value">Phone, registration, receipt lines, and branch receipt messages.</div>
                        </div>
                        <div class="summary-tile">
                            <span class="summary-tile-label">Approval Flow</span>
                            <div class="summary-tile-value">Branch name changes still require a request.</div>
                        </div>
                    </div>

                    <div class="card panel-card">
                    <div class="card-header">
                        <div class="panel-header-copy">
                            <h5 class="panel-title">
                                <i class="fas fa-map-marker-alt me-2"></i>
                                Branch Information
                            </h5>
                            <p class="panel-subtitle">Select a branch to review and update its operational details.</p>
                        </div>
                        <span class="panel-chip">
                            <i class="fas fa-code-branch"></i>
                            {{ $branches->count() }} Branches
                        </span>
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
                                            data-receipt-line-1="{{ $branch->receipt_line_1 }}"
                                            data-receipt-line-2="{{ $branch->receipt_line_2 }}"
                                            data-receipt-line-3="{{ $branch->receipt_line_3 }}"
                                            data-receipt-line-4="{{ $branch->receipt_line_4 }}"
                                            data-currency="{{ $baseCurrency ? trim($baseCurrency->code . ' - ' . $baseCurrency->name . ($baseCurrency->symbol ? ' (' . $baseCurrency->symbol . ')' : '')) : '' }}"
                                            data-secondary-currency="{{ $branch->secondary_currency }}"
                                            data-has-sales="{{ $branch->sales_count > 0 ? '1' : '0' }}"
                                            data-opening-hours="{{ $branch->opening_hours }}"
                                            data-messages="{{ $branch->messages }}">
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="branchDetails" style="display: none;">
                            <form action="{{ route('admin.company-info.branch.update') }}" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="branch_id" id="branchIdInput">
                            <div class="branch-grid">
                                <div>
                                    <div class="field-card readonly-card">
                                        <label class="form-label text-muted small">Branch Name</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="branchName" readonly>
                                            <button class="btn btn-outline-secondary"
                                                    type="button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#requestChangeModal"
                                                    data-field="branch_name">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="field-card readonly-card">
                                        <label class="form-label text-muted small">Address</label>
                                        <input type="text" class="form-control" id="branchAddress" readonly>
                                    </div>
                                    <div class="field-card editable-card">
                                        <label class="form-label text-muted small">Phone Number</label>
                                        <input type="text" class="form-control" id="branchPhone" name="phone">
                                    </div>
                                    <div class="field-card editable-card">
                                        <label class="form-label text-muted small">Registration Number</label>
                                        <input type="text" class="form-control" id="branchRegistration" name="registration_number">
                                    </div>
                                    <div class="field-card editable-card">
                                        <label class="form-label text-muted small">Receipt Line 1</label>
                                        <input type="text" class="form-control" id="branchReceiptLine1" name="receipt_line_1">
                                    </div>
                                    <div class="field-card editable-card">
                                        <label class="form-label text-muted small">Receipt Line 2</label>
                                        <input type="text" class="form-control" id="branchReceiptLine2" name="receipt_line_2">
                                    </div>
                                </div>
                                <div>
                                    <div class="field-card">
                                        <label class="form-label text-muted small">Branch Currencies</label>
                                        <div class="currency-display" id="branchCurrencyDisplay">
                                            Select branch to see currencies
                                        </div>
                                    </div>
                                    <div class="field-card readonly-card">
                                        <label class="form-label text-muted small">Secondary Currency</label>
                                        <select class="form-control" id="branchSecondaryCurrency" name="secondary_currency">
                                            <option value="">No secondary currency</option>
                                            @foreach($currencies->where('is_active', true) as $currency)
                                                @continue($baseCurrency && $currency->id === $baseCurrency->id)
                                                <option value="{{ $currency->code }}">{{ $currency->code }} - {{ $currency->name }}{{ $currency->symbol ? ' (' . $currency->symbol . ')' : '' }}</option>
                                            @endforeach
                                        </select>
                                        <small id="branchSecondaryCurrencyHelp" class="text-muted small">You can choose a secondary currency until this branch has sales transactions.</small>
                                    </div>
                                    <div class="field-card editable-card">
                                        <label class="form-label text-muted small">Receipt Line 3</label>
                                        <input type="text" class="form-control" id="branchReceiptLine3" name="receipt_line_3">
                                    </div>
                                    <div class="field-card editable-card">
                                        <label class="form-label text-muted small">Receipt Line 4</label>
                                        <input type="text" class="form-control" id="branchReceiptLine4" name="receipt_line_4">
                                    </div>
                                    <div class="field-card readonly-card">
                                        <label class="form-label text-muted small">Messages</label>
                                        <div id="branchMessages" class="message-stack">
                                            <input type="text" class="form-control" id="message1" readonly placeholder="Message 1">
                                            <input type="text" class="form-control" id="message2" readonly placeholder="Message 2">
                                            <input type="text" class="form-control" id="message3" readonly placeholder="Message 3">
                                            <input type="text" class="form-control" id="message4" readonly placeholder="Message 4">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="section-note">
                                <i class="fas fa-info-circle"></i>
                                <div>Selecting a branch fills in the full record below so updates can be saved in one pass.</div>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save me-1"></i>
                                    Save Branch Info
                                </button>
                            </div>
                            </form>
                        </div>
                        @if($branches->count() === 0)
                            <div class="empty-state-card">
                                <i class="fas fa-store"></i>
                                <p class="empty-state-title">No branches found</p>
                                <p class="empty-state-text">Create a branch first to manage receipt details, registration data, and contact information here.</p>
                            </div>
                        @endif
                    </div>
                    </div>
                </div>
            </div>

            {{-- Company Info Tab --}}
            <div id="company-info" class="tab-pane">
                <div class="company-info-layout">
                    <div class="card company-profile-card">
                        <div class="card-body company-profile-body">
                            <div class="company-profile-badge">
                                <i class="fas fa-building"></i>
                                Company Profile
                            </div>

                            <div class="company-profile-hero">
                                <div class="company-avatar">
                                    {{ strtoupper(substr(trim($company->name ?? 'C'), 0, 2)) }}
                                </div>
                                <div>
                                    <h4 class="company-profile-title">{{ $company->name }}</h4>
                                    <p class="company-profile-subtitle">Your core company identity and contact record in one place.</p>
                                </div>
                            </div>

                            <p class="company-profile-note">
                                Review protected identity details on the left and update editable contact details on the right without leaving the page.
                            </p>

                            <div class="company-profile-grid">
                                <div class="company-profile-stat">
                                    <span class="company-profile-stat-label">Primary Phone</span>
                                    <div class="company-profile-stat-value">{{ $company->contact_phone ?: 'Not provided' }}</div>
                                </div>
                                <div class="company-profile-stat">
                                    <span class="company-profile-stat-label">Email</span>
                                    <div class="company-profile-stat-value">{{ $company->email ?: 'Not provided' }}</div>
                                </div>
                                <div class="company-profile-stat">
                                    <span class="company-profile-stat-label">Address</span>
                                    <div class="company-profile-stat-value">{{ $company->address ?: 'Not provided' }}</div>
                                </div>
                                <div class="company-profile-stat">
                                    <span class="company-profile-stat-label">Changes</span>
                                    <div class="company-profile-stat-value">Protected fields need approval before they are updated.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card info-card h-100">
                                <div class="card-header">
                                    <div class="info-card-header-copy">
                                        <h5 class="info-card-title">
                                            <i class="fas fa-shield-alt me-2"></i>
                                            Protected Identity
                                        </h5>
                                        <p class="info-card-subtitle">These details are locked and submitted as approval requests.</p>
                                    </div>
                                    <span class="header-chip">
                                        <i class="fas fa-user-check"></i>
                                        Approval Required
                                    </span>
                                </div>

                                <div class="card-body">
                                    <div class="field-stack">
                                        <div class="field-card readonly-card">
                                            <div class="field-meta">
                                                <div>
                                                    <p class="field-title">Company Name</p>
                                                    <p class="field-hint">Legal company identity shown across the system.</p>
                                                </div>
                                                <span class="field-badge">Locked</span>
                                            </div>
                                            <div class="field-value-row">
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
                                        </div>

                                        <div class="field-card readonly-card">
                                            <div class="field-meta">
                                                <div>
                                                    <p class="field-title">Phone Number</p>
                                                    <p class="field-hint">Main support or administrative phone on record.</p>
                                                </div>
                                                <span class="field-badge">Locked</span>
                                            </div>
                                            <div class="field-value-row">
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
                                        </div>
                                    </div>

                                    <div class="section-note">
                                        <i class="fas fa-info-circle"></i>
                                        <div>Submit a change request when these records need to be corrected. This keeps identity changes reviewed and traceable.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="card info-card h-100">
                                <div class="card-header">
                                    <div class="info-card-header-copy">
                                        <h5 class="info-card-title">
                                            <i class="fas fa-edit me-2"></i>
                                            Contact Information
                                        </h5>
                                        <p class="info-card-subtitle">Update operational details that can be edited directly.</p>
                                    </div>
                                    <span class="header-chip">
                                        <i class="fas fa-check-circle"></i>
                                        Direct Edit
                                    </span>
                                </div>

                                <div class="card-body">
                                    <form action="{{ route('admin.company-info.update') }}" method="POST">
                                        @csrf
                                        @method('PUT')

                                        <div class="contact-form-grid">
                                            <div class="field-card editable-card contact-field">
                                                <label for="address" class="form-label text-muted small">Address</label>
                                                <input type="text"
                                                       class="form-control"
                                                       id="address"
                                                       name="address"
                                                       value="{{ $company->address }}"
                                                       placeholder="Enter company address">
                                            </div>

                                            <div class="field-card editable-card contact-field">
                                                <label for="email" class="form-label text-muted small">Email</label>
                                                <input type="email"
                                                       class="form-control"
                                                       id="email"
                                                       name="email"
                                                       value="{{ $company->email }}"
                                                       placeholder="Enter company email">
                                            </div>
                                        </div>

                                        <div class="section-note">
                                            <i class="fas fa-bolt"></i>
                                            <div>Changes here are applied directly, so this area is intended for day-to-day contact updates.</div>
                                        </div>

                                        <div class="form-actions">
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
            </div>

            {{-- Opening Hours Tab --}}
            <div id="opening-hours" class="tab-pane">
                <div class="tab-shell">
                    <div class="card panel-card">
                    <div class="card-header">
                        <div class="panel-header-copy">
                            <h5 class="panel-title">
                                <i class="fas fa-clock me-2"></i>
                                Opening Hours Management
                            </h5>
                            <p class="panel-subtitle">Request opening-hours changes for the branch selected in Branch Info.</p>
                        </div>
                        <span class="panel-chip">
                            <i class="fas fa-calendar-alt"></i>
                            Change Request
                        </span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            First select a branch in the <strong>Branch Info</strong> tab, then submit an opening-hours change request.
                        </p>

                        @if($branches->count() > 0)
                            <div class="hours-layout">
                                <div class="hours-fields">
                                    <div class="field-card readonly-card">
                                        <label class="form-label text-muted small">Selected Branch</label>
                                        <input type="text" class="form-control" id="openingHoursSelectedBranch" value="No branch selected" readonly>
                                    </div>

                                    <div class="field-card readonly-card">
                                        <label class="form-label text-muted small">Current Opening Hours</label>
                                        <input type="text" class="form-control" id="openingHoursCurrentValue" value="Select a branch first" readonly>
                                    </div>
                                </div>

                                <div class="action-block">
                                    <div class="action-copy">
                                        <p class="action-title">Need to update branch timings?</p>
                                        <p class="action-text">Send a request with the new opening hours after choosing the correct branch.</p>
                                    </div>
                                    <button class="btn btn-outline-secondary btn-sm"
                                            type="button"
                                            id="requestOpeningHoursChangeBtn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#requestChangeModal"
                                            data-field="branch_opening_hours"
                                            disabled>
                                        <i class="fas fa-pen"></i>
                                        Request Opening Hours Change
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="empty-state-card">
                                <i class="fas fa-clock"></i>
                                <p class="empty-state-title">No branches available</p>
                                <p class="empty-state-text">Opening hours depend on an existing branch record, so this tab becomes useful once branches are created.</p>
                            </div>
                        @endif
                    </div>
                    </div>
                </div>
            </div>

            {{-- Workstation Tab --}}
            <div id="workstation" class="tab-pane">
                <div class="tab-shell">
                    <div class="workstation-stats">
                        <div class="workstation-stat-card primary">
                            <div class="workstation-stat-top">
                                <div>
                                    <h5 class="workstation-stat-title">Active POS Devices</h5>
                                    <p class="workstation-stat-copy">Currently activated workstations across the company.</p>
                                </div>
                                <div class="workstation-stat-value">{{ $company->active_device_count }}</div>
                            </div>
                            <p class="workstation-stat-copy" style="margin-top: 1rem;">
                                Total: {{ $company->active_device_count }}/{{ $company->device_limit }}
                                @if($company->can_activate_more)
                                    Can activate more
                                @else
                                    Limit reached
                                @endif
                            </p>
                        </div>
                        <div class="workstation-stat-card secondary">
                            <div class="workstation-stat-top">
                                <div>
                                    <h5 class="workstation-stat-title">Remaining Slots</h5>
                                    <p class="workstation-stat-copy">Available capacity for new device activations.</p>
                                </div>
                                <div class="workstation-stat-value">{{ $company->remaining_device_slots }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="card panel-card">
                        <div class="card-header">
                            <div class="panel-header-copy">
                                <h5 class="panel-title">
                                    <i class="fas fa-desktop me-2"></i>
                                    Workstation Information
                                </h5>
                                <p class="panel-subtitle">Review how devices are distributed across your branches.</p>
                            </div>
                            <span class="panel-chip">
                                <i class="fas fa-laptop-house"></i>
                                Device Overview
                            </span>
                        </div>
                        <div class="card-body">
                            @if($branches->count() > 0)
                                <div class="table-panel">
                                    <div class="table-panel-header">
                                        <h5>Devices by Branch</h5>
                                        <p>Track total devices, active devices, and branch activity at a glance.</p>
                                    </div>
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
                            @else
                                <div class="empty-state-card">
                                    <i class="fas fa-desktop"></i>
                                    <p class="empty-state-title">No workstation branch data yet</p>
                                    <p class="empty-state-text">Once branches and POS devices exist, this tab will show utilization and activation status by branch.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Data Management Tab --}}
            <div id="data-management" class="tab-pane">
                <div class="tab-shell">
                    <div class="danger-banner">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div><strong>Warning:</strong> These operations are irreversible and require admin approval. Please use them with extreme caution and only for the correct branch.</div>
                    </div>

                    <div class="card panel-card">
                        <div class="card-header">
                            <div class="panel-header-copy">
                                <h5 class="panel-title">
                                    <i class="fas fa-database me-2"></i>
                                    Data Management & Reset Requests
                                </h5>
                                <p class="panel-subtitle">Submit controlled reset requests and review request history.</p>
                            </div>
                            <span class="panel-chip">
                                <i class="fas fa-shield-alt"></i>
                                Approval Controlled
                            </span>
                        </div>
                        <div class="card-body">
                            <div class="reset-grid">
                                <div class="reset-card">
                                    <div class="reset-icon danger"><i class="fas fa-shopping-cart"></i></div>
                                    <h5>Reset Sales Data</h5>
                                    <p>Reset sales transactions for the selected branch.</p>
                                    <button class="btn btn-outline-danger btn-sm"
                                            onclick="openResetRequestModal('sales')">
                                        <i class="fas fa-paper-plane me-1"></i>
                                        Request Sales Reset
                                    </button>
                                </div>

                                <div class="reset-card">
                                    <div class="reset-icon warning"><i class="fas fa-boxes"></i></div>
                                    <h5>Reset Inventory Data</h5>
                                    <p>Reset inventory transactions and stock for the selected branch.</p>
                                    <button class="btn btn-outline-warning btn-sm"
                                            onclick="openResetRequestModal('inventory')">
                                        <i class="fas fa-paper-plane me-1"></i>
                                        Request Inventory Reset
                                    </button>
                                </div>

                                <div class="reset-card">
                                    <div class="reset-icon dark"><i class="fas fa-trash-alt"></i></div>
                                    <h5>Reset All Data</h5>
                                    <p>Complete reset for the selected branch including sales, inventory, and related records.</p>
                                    <button class="btn btn-outline-dark btn-sm"
                                            onclick="openResetRequestModal('all')">
                                        <i class="fas fa-paper-plane me-1"></i>
                                        Request Full Reset
                                    </button>
                                </div>
                            </div>

                            <div class="table-panel" style="margin-top: 1.5rem;">
                                <div class="table-panel-header">
                                    <h6>Reset Request History</h6>
                                    <p>Recent reset requests and their current approval status.</p>
                                </div>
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

{{-- Data Reset Request Modal --}}
<div class="modal" id="resetRequestModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Submit Data Reset Request</h5>
                <button type="button" class="btn-close" onclick="closeResetRequestModal()"></button>
            </div>
            <form id="resetRequestForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="reset_type" id="resetTypeInput">

                    <div class="mb-3">
                        <label class="form-label text-muted small">Reset Type</label>
                        <input type="text" class="form-control" id="resetTypeDisplay" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="resetBranchInput" class="form-label text-muted small">Branch</label>
                        <select class="form-control" id="resetBranchInput" name="branch_id" required>
                            <option value="">Choose a branch...</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="resetReasonInput" class="form-label text-muted small">Reason</label>
                        <textarea class="form-control" id="resetReasonInput" name="reason" rows="3" required placeholder="Explain why this reset is needed"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="idPhotoInput" class="form-label text-muted small">ID Photo</label>
                        <input type="file" class="form-control" id="idPhotoInput" name="id_photo" accept=".jpg,.jpeg,.png" required>
                    </div>

                    <div class="mb-3">
                        <label for="resetProofInput" class="form-label text-muted small">Proof of Reset</label>
                        <input type="file" class="form-control" id="resetProofInput" name="reset_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" onclick="closeResetRequestModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function showTab(tabId) {
        const tabPanes = document.querySelectorAll('.tab-pane');
        tabPanes.forEach(pane => pane.classList.remove('active'));

        const tabButtons = document.querySelectorAll('.tab-button');
        tabButtons.forEach(button => button.classList.remove('active'));

        const selectedTab = document.getElementById(tabId);
        if (selectedTab) selectedTab.classList.add('active');

        const clickedButton = document.querySelector(`[onclick="showTab('${tabId}')"]`);
        if (clickedButton) clickedButton.classList.add('active');
    }

    function getSelectedBranchOption() {
        const branchSelect = document.getElementById('branchSelect');
        if (!branchSelect || !branchSelect.value) return null;
        return branchSelect.options[branchSelect.selectedIndex];
    }

    function updateBranchDependentControls() {
        const selectedOption = getSelectedBranchOption();
        const branchDetails = document.getElementById('branchDetails');
        const openingHoursBranch = document.getElementById('openingHoursSelectedBranch');
        const openingHoursValue = document.getElementById('openingHoursCurrentValue');
        const openingHoursBtn = document.getElementById('requestOpeningHoursChangeBtn');

        if (!selectedOption) {
            if (branchDetails) branchDetails.style.display = 'none';
            const branchIdInput = document.getElementById('branchIdInput');
            if (branchIdInput) branchIdInput.value = '';
            if (openingHoursBranch) openingHoursBranch.value = 'No branch selected';
            if (openingHoursValue) openingHoursValue.value = 'Select a branch first';
            if (openingHoursBtn) openingHoursBtn.disabled = true;
            return;
        }

        document.getElementById('branchName').value = selectedOption.getAttribute('data-name') || '';
        const branchIdInput = document.getElementById('branchIdInput');
        if (branchIdInput) branchIdInput.value = selectedOption.value || '';
        document.getElementById('branchAddress').value = selectedOption.getAttribute('data-address') || '';
        document.getElementById('branchPhone').value = selectedOption.getAttribute('data-phone') || '';
        document.getElementById('branchRegistration').value = selectedOption.getAttribute('data-registration') || '';
        document.getElementById('branchReceiptLine1').value = selectedOption.getAttribute('data-receipt-line-1') || '';
        document.getElementById('branchReceiptLine2').value = selectedOption.getAttribute('data-receipt-line-2') || '';
        document.getElementById('branchReceiptLine3').value = selectedOption.getAttribute('data-receipt-line-3') || '';
        document.getElementById('branchReceiptLine4').value = selectedOption.getAttribute('data-receipt-line-4') || '';
        const primaryCurrency = selectedOption.getAttribute('data-currency') || '';
        const secondaryCurrency = selectedOption.getAttribute('data-secondary-currency') || '';
        const hasSales = selectedOption.getAttribute('data-has-sales') === '1';
        const branchCurrencyDisplay = document.getElementById('branchCurrencyDisplay');
        if (branchCurrencyDisplay) {
            branchCurrencyDisplay.textContent = primaryCurrency || 'No primary currency set';
        }
        const branchSecondaryCurrency = document.getElementById('branchSecondaryCurrency');
        if (branchSecondaryCurrency) {
            branchSecondaryCurrency.value = secondaryCurrency;
            branchSecondaryCurrency.disabled = hasSales;
        }
        const branchSecondaryCurrencyHelp = document.getElementById('branchSecondaryCurrencyHelp');
        if (branchSecondaryCurrencyHelp) {
            branchSecondaryCurrencyHelp.textContent = hasSales
                ? 'Locked because this branch already has sales transactions.'
                : 'You can choose a secondary currency until this branch has sales transactions.';
        }

        const messages = selectedOption.getAttribute('data-messages') || '';
        const messageLines = messages.split(/[\n|]/).slice(0, 4);
        for (let i = 1; i <= 4; i++) {
            const messageInput = document.getElementById('message' + i);
            messageInput.value = messageLines[i - 1] ? messageLines[i - 1].trim() : '';
        }

        if (branchDetails) branchDetails.style.display = 'block';
        if (openingHoursBranch) openingHoursBranch.value = selectedOption.getAttribute('data-name') || '';
        if (openingHoursValue) openingHoursValue.value = selectedOption.getAttribute('data-opening-hours') || 'Not set';
        if (openingHoursBtn) openingHoursBtn.disabled = false;
    }

    document.getElementById('branchSelect').addEventListener('change', updateBranchDependentControls);
    updateBranchDependentControls();

    function openResetRequestModal(type) {
        const labels = {
            sales: 'Sales Data Reset (Branch-based)',
            inventory: 'Inventory Data Reset (Branch-based)',
            all: 'Full Data Reset (Branch-based)',
        };

        document.getElementById('resetTypeInput').value = type;
        document.getElementById('resetTypeDisplay').value = labels[type] || type;
        const selectedBranch = getSelectedBranchOption();
        document.getElementById('resetBranchInput').value = selectedBranch ? selectedBranch.value : '';
        document.getElementById('resetReasonInput').value = '';
        document.getElementById('idPhotoInput').value = '';
        document.getElementById('resetProofInput').value = '';
        document.getElementById('resetRequestModal').classList.add('show');
    }

    function closeResetRequestModal() {
        document.getElementById('resetRequestModal').classList.remove('show');
    }

    document.getElementById('resetRequestForm').addEventListener('submit', function (event) {
        event.preventDefault();

        const form = event.currentTarget;
        const formData = new FormData(form);

        fetch('/admin/company-info/request-data-reset', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const firstError = data?.errors
                    ? Object.values(data.errors).flat()[0]
                    : (data?.message || 'Failed to submit data reset request.');
                throw new Error(firstError);
            }
            return data;
        })
        .then(data => {
            if (data.success) {
                alert('Data reset request submitted successfully. It will be reviewed by an administrator.');
                closeResetRequestModal();
                location.reload();
            } else {
                alert(data.message || 'Failed to submit data reset request.');
            }
        })
        .catch(error => {
            console.error('Error submitting data reset request:', error);
            alert(error.message || 'An error occurred while submitting the request. Please try again.');
        });
    });

    document.querySelectorAll('[data-bs-toggle="modal"][data-bs-target="#requestChangeModal"]').forEach(button => {
        button.addEventListener('click', function() {
            const field = this.getAttribute('data-field');
            let entityId = this.getAttribute('data-entity-id') || '';
            let currentValue = this.getAttribute('data-current-value') || '';

            if (field === 'branch_name' || field === 'branch_opening_hours') {
                const selectedOption = getSelectedBranchOption();
                if (!selectedOption) {
                    alert('Please select a branch first in the Branch Info tab.');
                    showTab('branch-info');
                    return;
                }

                entityId = selectedOption.value || '';
                currentValue = field === 'branch_name'
                    ? (selectedOption.getAttribute('data-name') || '')
                    : (selectedOption.getAttribute('data-opening-hours') || 'Not set');
            }

            document.getElementById('modalField').value = field;
            document.getElementById('modalEntityId').value = entityId;
            document.getElementById('modalCurrentValue').value = currentValue;
            document.getElementById('modalCurrentValueDisplay').value = currentValue;
            document.getElementById('modalValue').value = '';

            let title = 'Request Change - ' + field.charAt(0).toUpperCase() + field.slice(1);
            if (field === 'brand_name') {
                title = 'Request Change - Brand Name';
            } else if (field === 'branch_name') {
                title = 'Request Change - Branch Name';
            } else if (field === 'branch_opening_hours') {
                title = 'Request Change - Branch Opening Hours';
            }

            document.querySelector('#requestChangeModal .modal-title').textContent = title;
            document.getElementById('requestChangeModal').classList.add('show');
        });
    });

    document.querySelectorAll('[data-bs-dismiss="modal"]').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('requestChangeModal').classList.remove('show');
        });
    });

    document.getElementById('requestChangeModal').addEventListener('click', function(event) {
        if (event.target === this) {
            this.classList.remove('show');
        }
    });

    document.getElementById('resetRequestModal').addEventListener('click', function(event) {
        if (event.target === this) {
            closeResetRequestModal();
        }
    });
</script>
@endpush

