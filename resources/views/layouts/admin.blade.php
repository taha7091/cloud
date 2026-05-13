<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ERP System')</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        :root {
            --bg-primary: #f5f7fa;
            --bg-secondary: #ffffff;
            --bg-gradient: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            --text-primary: #2d3748;
            --text-secondary: #718096;
            --border-color: #e2e8f0;
            --sidebar-bg: linear-gradient(180deg, #1a202c 0%, #2d3748 50%, #1a202c 100%);
            --sidebar-text: #ffffff;
            --card-bg: #ffffff;
            --card-shadow: rgba(0,0,0,0.1);
            --backdrop-color: rgba(0, 0, 0, 0.5);
        }
        .theme-dark {
            --bg-primary: #1a202c;
            --bg-secondary: #2d3748;
            --bg-gradient: linear-gradient(135deg, #1a202c 0%, #2d3748 100%);
            --text-primary: #f7fafc;
            --text-secondary: #a0aec0;
            --border-color: #4a5568;
            --sidebar-bg: linear-gradient(180deg, #0d1117 0%, #1a202c 50%, #0d1117 100%);
            --sidebar-text: #f7fafc;
            --card-bg: #2d3748;
            --card-shadow: rgba(0,0,0,0.3);
            --backdrop-color: rgba(0, 0, 0, 0.7);
        }
        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-gradient);
            color: var(--text-primary);
            overflow-x: hidden;
            line-height: 1.6;
            transition: all 0.3s ease;
        }
        body.mobile-menu-open {
            overflow: hidden;
            position: fixed;
            width: 100%;
            height: 100%;
        }
        /* Sidebar Base */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100%;
            background: var(--sidebar-bg);
            overflow-y: auto;
            z-index: 1001;
            transition: transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94), width 0.3s ease;
            -webkit-overflow-scrolling: touch;
            box-shadow: 2px 0 20px rgba(0,0,0,0.2);
        }
        .sidebar.collapsed {
            width: 0;
            overflow: hidden;
            padding: 0;
        }
        /* Mobile off-canvas */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            [dir="rtl"] .sidebar {
                transform: translateX(100%);
                left: auto;
                right: 0;
            }
            .sidebar.active {
                transform: translateX(0) !important;
            }
            .sidebar.collapsed {
                width: 280px;
            }
            .sidebar-toggle-external {
                display: none !important;
            }
        }
        .sidebar-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: var(--backdrop-color);
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
            backdrop-filter: blur(3px);
        }
        .sidebar-backdrop.active {
            opacity: 1;
            visibility: visible;
        }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.1); }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); border-radius: 3px; }
        .sidebar-search { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .search-container { position: relative; display: flex; align-items: center; }
        .search-icon { position: absolute; left: 12px; color: #718096; font-size: 14px; }
        .search-input { width: 100%; padding: 8px 12px 8px 35px; border: 1px solid rgba(255,255,255,0.2); border-radius: 6px; background: rgba(255,255,255,0.1); color: white; }
        .menu-section-header { display: flex; align-items: center; padding: 15px 20px; background: rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.1); }
        .section-icon { font-size: 16px; margin-right: 10px; }
        .section-title { flex: 1; font-weight: 600; font-size: 14px; color: white; }
        .collapsible-section { margin-bottom: 5px; }
        .collapsible-header { display: flex; align-items: center; justify-content: space-between; padding: 12px 20px; background: rgba(255,255,255,0.03); cursor: pointer; color: white; font-weight: 500; }
        .collapsible-header:hover { background: rgba(255,255,255,0.08); }
        .toggle-icon { font-size: 16px; transition: transform 0.3s ease; }
        .collapsible-header.active .toggle-icon { transform: rotate(45deg); }
        .collapsible-content { max-height: 0; overflow: hidden; transition: max-height 0.3s ease; background: rgba(0,0,0,0.1); }
        .collapsible-content.active { max-height: 600px; }
        .sidebar-header { padding: 20px 25px; text-align: center; border-bottom: 2px solid rgba(255,255,255,0.15); background: linear-gradient(135deg, rgba(0,0,0,0.2), rgba(255,255,255,0.05)); }
        .sidebar-header h2 { font-size: 28px; font-weight: 800; background: linear-gradient(135deg, #ffffff, #e2e8f0); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .sidebar-menu { padding: 15px 0; }
        .menu-section-title { padding: 0 30px 20px; font-size: 10px; text-transform: uppercase; letter-spacing: 2px; opacity: 0.7; font-weight: 800; color: #a0aec0; }
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
        }
        .menu-item:hover { background: rgba(255,255,255,0.1); border-left-color: #4299e1; transform: translateX(5px); }
        .menu-item.active { background: linear-gradient(90deg, rgba(66,153,225,0.2), rgba(66,153,225,0.1)); border-left-color: #4299e1; color: #ffffff; }
        .menu-item i { width: 24px; margin-right: 12px; text-align: center; font-size: 18px; }
        .sidebar.collapsed .menu-item span { opacity: 0; visibility: hidden; display: none; }
        .sidebar.collapsed .menu-item { justify-content: center; padding: 15px 0; }
        .sidebar.collapsed .menu-item i { margin-right: 0; font-size: 22px; }
        .main-content { margin-left: 260px; min-height: 100vh; background: var(--bg-primary); transition: margin-left 0.4s; }
        .main-content.expanded { margin-left: 0; }
        @media (max-width: 768px) { .main-content { margin-left: 0 !important; } }
        .top-bar { background: linear-gradient(135deg, #ffffff, #f8fafc); padding: 18px 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        .page-title { font-size: 24px; font-weight: 800; color: #2d3748; }
        .brand-pill { display: inline-flex; align-items: center; gap: 8px; background: rgba(66,153,225,0.12); border: 1px solid rgba(66,153,225,0.25); color: #1f4d7a; padding: 6px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .brand-pill .brand-label { font-weight: 800; opacity: 0.9; }
        .brand-pill .brand-name { font-weight: 900; }
        .mobile-toggle { display: none; background: linear-gradient(135deg, #667eea, #764ba2); border: none; color: white; width: 44px; height: 44px; border-radius: 12px; font-size: 24px; cursor: pointer; align-items: center; justify-content: center; margin-right: 12px; }
        @media (max-width: 768px) { .mobile-toggle { display: inline-flex; } .top-bar { padding: 12px 16px; } .page-title { font-size: 18px; } .brand-pill { font-size: 12px; padding: 5px 10px; } }

        .sidebar-toggle-external { position: fixed; top: 20px; left: 250px; z-index: 2001; background: linear-gradient(135deg, #667eea, #764ba2); width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; cursor: pointer; color: white; transition: left 0.3s ease; }
        .sidebar.collapsed ~ .sidebar-toggle-external { left: 10px; }
        .header-user-section { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
        .language-switcher select { background: rgba(255,255,255,0.9); border-radius: 8px; padding: 8px 12px; cursor: pointer; }
        .notification-dropdown { position: relative; }
        .notification-icon { background: linear-gradient(135deg, #667eea, #764ba2); color: white; width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; position: relative; cursor: pointer; border: none; }
        .notification-badge { position: absolute; top: -5px; right: -5px; background: #e53e3e; border-radius: 50%; min-width: 20px; height: 20px; padding: 0 5px; font-size: 11px; display: flex; align-items: center; justify-content: center; border: 2px solid white; }
        .notification-badge.hidden { display: none; }
        .notification-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 360px;
            max-width: min(360px, calc(100vw - 32px));
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 35px rgba(0,0,0,0.2);
            border: 1px solid #e5e7eb;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px);
            transition: all 0.2s ease;
            z-index: 1100;
            overflow: hidden;
        }
        .notification-dropdown.active .notification-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .notification-menu-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid #eef2f7;
            background: #f8fafc;
        }
        .notification-menu-title {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
        }
        .notification-menu-action {
            background: none;
            border: none;
            color: #2563eb;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }
        .notification-list {
            max-height: 420px;
            overflow-y: auto;
        }
        .notification-item {
            display: block;
            padding: 14px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: inherit;
            text-decoration: none;
            transition: background 0.2s ease;
        }
        .notification-item:hover {
            background: #f8fafc;
        }
        .notification-item.unread {
            background: linear-gradient(90deg, rgba(37, 99, 235, 0.08), rgba(37, 99, 235, 0.02));
        }
        .notification-item:last-child {
            border-bottom: none;
        }
        .notification-item-title {
            font-size: 13px;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 4px;
        }
        .notification-item-message {
            font-size: 12px;
            color: #475569;
            line-height: 1.5;
            margin-bottom: 6px;
        }
        .notification-item-time {
            font-size: 11px;
            color: #94a3b8;
        }
        .notification-empty {
            padding: 28px 16px;
            text-align: center;
            color: #64748b;
            font-size: 13px;
        }
        .notification-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #2563eb;
            margin-right: 8px;
            vertical-align: middle;
        }
        .user-dropdown { position: relative; }
        .user-dropdown-toggle { display: flex; align-items: center; gap: 12px; background: white; border: 2px solid #e2e8f0; border-radius: 12px; padding: 6px 16px; cursor: pointer; }
        .user-avatar-small { width: 35px; height: 35px; border-radius: 10px; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; }
        .user-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 12px;
            min-width: 240px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s;
            z-index: 1000;
            box-shadow: 0 20px 35px rgba(0,0,0,0.2);
        }
        .user-dropdown.active .user-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .dropdown-header {
            padding: 16px;
            text-align: center;
            background: #f8fafc;
            border-bottom: 1px solid #eef0f2;
        }
        .dropdown-avatar {
            width: 42px;
            height: 42px;
            margin: 0 auto 8px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .dropdown-name {
            font-weight: 600;
            font-size: 14px;
            color: #2c3e50;
        }
        .dropdown-role {
            font-size: 11.5px;
            color: #7f8c8d;
            margin-top: 3px;
        }
        .dropdown-menu-items {
            padding: 6px 0;
        }
        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            font-size: 13px;
            color: #2c3e50;
            text-decoration: none;
            transition: background 0.2s ease;
        }
        .dropdown-item:hover {
            background: #f1f5f9;
        }
        .dropdown-item i {
            font-style: normal;
            font-size: 14px;
        }
        .dropdown-logout {
            border-top: 1px solid #eef0f2;
            padding: 12px;
        }
        /* FIXED: Logout button centered and full width */
        .logout-btn-dropdown {
            display: block;
            width: 90%;
            margin: 0 auto;
            background: linear-gradient(135deg, #e53e3e, #c53030);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-align: center;
            transition: all 0.2s ease;
        }
        .logout-btn-dropdown:hover {
            background: linear-gradient(135deg, #c53030, #9c2626);
            transform: translateY(-1px);
        }
        .content-area { padding: 30px; }
        @media (max-width: 768px) { .content-area { padding: 16px; } }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; }
        .btn { padding: 8px 16px; border-radius: 8px; cursor: pointer; display: inline-block; }
        @yield('styles')
    </style>
    @stack('styles')
</head>
<body class="theme-{{ Session::get('theme', 'light') }}">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <!-- ===== SIDEBAR – FULL ORIGINAL MENU STRUCTURE ===== -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-search">
            <div class="search-container">
                <i class="search-icon">🔍</i>
                <input type="text" placeholder="{{ __('app.search') }}" class="search-input" id="sidebarSearch">
            </div>
        </div>
        <div class="sidebar-menu">
            @php
                $u = Auth::user();
                $roleLabels = [
                    'master_admin' => __('app.master_admin'),
                    'admin' => __('app.company_admin'),
                    'manager' => __('app.manager'),
                    'pos_user' => __('app.pos_user'),
                    'customer_support' => __('app.customer_support'),
                ];
                $currentRoleLabel = $roleLabels[$u->role] ?? ucfirst(str_replace('_', ' ', $u->role));
                $visibleSections = ($u && $u->companyRole && is_array($u->companyRole->visible_sections)) ? $u->companyRole->visible_sections : null;
                $hasScopedSections = is_array($visibleSections) && count($visibleSections) > 0;
                $showSection = function (string $section, bool $default = false) use ($visibleSections, $hasScopedSections) {
                    if (!$hasScopedSections) return $default;
                    return in_array($section, $visibleSections, true);
                };
                $canViewProducts = $u?->hasPrivilege('can_view_products') || $u?->hasPrivilege('can_add_products') || $u?->hasPrivilege('can_edit_products');
                $canViewReports = $u?->hasPrivilege('can_view_reports') || $u?->hasPrivilege('can_view_daily_reports');
                $canManageInventory = $u?->hasPrivilege('can_manage_inventory');
                $canAccessSettings = $u?->hasPrivilege('can_access_settings');
                $canViewSupportCalls = $u?->hasPrivilege('can_manage_customer_calls') || $u?->hasSupportPermission('customer_calls');
                $canViewSupportDashboard = $u?->hasPrivilege('can_view_customer_call_dashboard') || $u?->hasSupportPermission('support_dashboard');
                $canViewSupportSection = $canViewSupportCalls || $canViewSupportDashboard;
                $canViewSupportPages = $u?->hasSupportPermission('companies') || $u?->hasSupportPermission('brands') || $u?->hasSupportPermission('branches') || $u?->hasSupportPermission('mac_management') || $u?->hasSupportPermission('change_requests') || $u?->hasSupportPermission('settings');
            @endphp

            {{-- 1. MASTER ADMIN --}}
            @if(Auth::user()->isMasterAdmin())
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.dashboard') }}</div>
                    <a href="{{ route('admin.master-dashboard') }}" class="menu-item {{ request()->routeIs('admin.master-dashboard') ? 'active' : '' }}">
                        <i>👑</i> <span>{{ __('app.master_dashboard') }}</span>
                    </a>
                </div>
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.master_management') }}</div>
                    <a href="{{ route('admin.companies.index') }}" class="menu-item"><i>🏢</i> <span>{{ __('app.companies') }}</span></a>
                    <a href="{{ route('admin.brands.index') }}" class="menu-item"><i>🏷️</i> <span>{{ __('app.brands') }}</span></a>
                    <a href="{{ route('admin.branches.index') }}" class="menu-item"><i>🏪</i> <span>{{ __('app.branches') }}</span></a>
                    <a href="{{ route('admin.customer-calls.index') }}" class="menu-item"><i>📞</i> <span>{{ __('app.customer_calls') }}</span></a>
                    <a href="{{ route('admin.customer-calls.dashboard') }}" class="menu-item"><i>📋</i> <span>{{ __('app.support_dashboard') }}</span></a>
                    <a href="{{ route('admin.customer-support-privileges.index') }}" class="menu-item"><i>🛡️</i> <span>{{ __('app.support_privileges') }}</span></a>
                    <a href="{{ route('admin.mac-management.index') }}" class="menu-item"><i>💻</i> <span>{{ __('app.mac_management') }}</span></a>
                    <a href="{{ route('admin.company-change-requests.index') }}" class="menu-item"><i>🔄</i> <span>{{ __('app.change_requests') }}</span></a>
                    <a href="{{ route('admin.settings.index') }}" class="menu-item"><i>⚙️</i> <span>{{ __('app.settings') }}</span></a>
                    <a href="{{ route('admin.users.index') }}" class="menu-item"><i>👥</i> <span>{{ __('app.all_users') }}</span></a>
                </div>

            {{-- 2. COMPANY ADMIN --}}
            @elseif(Auth::user()->isAdmin())
                <div class="menu-section-header">
                    <div class="section-icon">🏢</div>
                    <div class="section-title">{{ __('app.back_office') }}</div>
                </div>
                <div class="menu-section-content">
                    <a href="{{ route('layouts.admin') }}" class="menu-item"><i>📊</i> <span>{{ __('app.dashboard') }}</span></a>
                    <a href="{{ route('admin.reports.index') }}" class="menu-item"><i>📈</i> <span>{{ __('app.reports') }}</span></a>
                </div>

                <div class="collapsible-section">
                    <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.setup') }}</span><i class="toggle-icon">+</i></div>
                    <div class="collapsible-content">
                        <a href="{{ route('admin.categories.index') }}" class="menu-item">📂 <span>{{ __('app.categories') }}</span></a>
                        <a href="{{ route('admin.divisions.index') }}" class="menu-item">📋 <span>{{ __('app.divisions') }}</span></a>
                        <a href="{{ route('admin.groups.index') }}" class="menu-item">👥 <span>{{ __('app.groups') }}</span></a>
                        <a href="{{ route('admin.products.index') }}" class="menu-item">📦 <span>{{ __('app.sales_items') }}</span></a>
                        <a href="{{ route('admin.departments.index') }}" class="menu-item">🏪 <span>{{ __('app.departments') }}</span></a>
                        <a href="{{ route('admin.restaurant-tables.index') }}" class="menu-item">🍽️ <span>{{ __('app.tables') }}</span></a>
                        <a href="{{ route('admin.screens.index') }}" class="menu-item">🖥️ <span>{{ __('app.screen_setup') }}</span></a>
                        <a href="{{ route('admin.discounts.index') }}" class="menu-item">💸 <span>{{ __('app.discounts') }}</span></a>
                        <a href="{{ route('admin.payment-types.index') }}" class="menu-item">💳 <span>{{ __('app.payment_types') }}</span></a>
                        <a href="{{ route('admin.currencies.index') }}" class="menu-item">💰 <span>{{ __('app.currencies') }}</span></a>
                    </div>
                </div>

                <div class="collapsible-section">
                    <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.employee_management') }}</span><i class="toggle-icon">+</i></div>
                    <div class="collapsible-content">
                        <a href="{{ route('admin.roles.index') }}" class="menu-item">🎭 <span>{{ __('app.role_setup') }}</span></a>
                        <a href="{{ route('admin.cashier-privileges.index') }}" class="menu-item">🛡️ <span>{{ __('app.privileges') }}</span></a>
                        <a href="{{ route('admin.users.index') }}" class="menu-item">☁️ <span>{{ __('app.users') }}</span></a>
                    </div>
                </div>

                <div class="collapsible-section">
                    <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.customer_management') }}</span><i class="toggle-icon">+</i></div>
                    <div class="collapsible-content">
                        <a href="{{ route('admin.customers.index') }}" class="menu-item">👤 <span>{{ __('app.customers') }}</span></a>
                        <a href="{{ route('admin.customer-groups.index') }}" class="menu-item">👥 <span>{{ __('app.customer_groups') }}</span></a>
                    </div>
                </div>

                <div class="menu-section-header">
                    <div class="section-icon">📦</div>
                    <div class="section-title">{{ __('app.inventory') }}</div>
                </div>
                <div class="menu-section-content">
                    <a href="{{ route('admin.inventory.dashboard') }}" class="menu-item">📊 <span>{{ __('app.inv_dashboard') }}</span></a>
                    <a href="{{ route('admin.reports.inventory-status') }}" class="menu-item">📋 <span>{{ __('app.inventory_report') }}</span></a>
                    <div class="collapsible-section">
                        <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.actions') }}</span><i class="toggle-icon">+</i></div>
                        <div class="collapsible-content">
                            <a href="{{ route('admin.inventory.index') }}" class="menu-item">📋 <span>{{ __('app.inventory') }}</span></a>
                            <a href="{{ route('admin.recipes.index') }}" class="menu-item">📖 <span>{{ __('app.recipes') }}</span></a>
                            <a href="{{ route('admin.inventory-purchases.index') }}" class="menu-item">🧾 <span>{{ __('app.purchases') }}</span></a>
                            <a href="{{ route('admin.inventory-adjustments.count') }}" class="menu-item">🛠️ <span>{{ __('app.stock_count') }}</span></a>
                            <a href="{{ route('admin.wastage.index') }}" class="menu-item">🗑️ <span>{{ __('app.wastage') }}</span></a>
                            <a href="{{ route('admin.sales.index') }}" class="menu-item">💰 <span>{{ __('app.sales') }}</span></a>
                            <a href="{{ route('admin.cloud-sales.index') }}" class="menu-item">☁️ <span>{{ __('app.cloud_sales') }}</span></a>
                        </div>
                    </div>
                    <div class="collapsible-section">
                        <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.setup') }}</span><i class="toggle-icon">+</i></div>
                        <div class="collapsible-content">
                            <a href="{{ route('admin.inventory-units.index') }}" class="menu-item">📏 <span>{{ __('app.units') }}</span></a>
                            <a href="{{ route('admin.inventory-locations.index') }}" class="menu-item">📍 <span>{{ __('app.locations') }}</span></a>
                            <a href="{{ route('admin.inventory-suppliers.index') }}" class="menu-item">🏷️ <span>{{ __('app.suppliers') }}</span></a>
                            <a href="{{ route('admin.inv-categories.index') }}" class="menu-item">🗂️ <span>{{ __('app.categories') }}</span></a>
                            <a href="{{ route('admin.inv-divisions.index') }}" class="menu-item">🧩 <span>{{ __('app.divisions') }}</span></a>
                            <a href="{{ route('admin.inv-groups.index') }}" class="menu-item">📚 <span>{{ __('app.groups') }}</span></a>
                            <a href="{{ route('admin.inventory-items.index') }}" class="menu-item">🧰 <span>{{ __('app.products') }}</span></a>
                        </div>
                    </div>
                </div>
                <a href="{{ route('admin.settings.index') }}" class="menu-item"><i>⚙️</i> <span>{{ __('app.settings') }}</span></a>

            {{-- 3. MANAGER --}}
            @elseif(Auth::user()->isManager())
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.back_office_setup') }}</div>
                    <a href="{{ route('admin.reports.index') }}" class="menu-item"><i>📈</i> <span>{{ __('app.reports') }}</span></a>
                    <a href="{{ route('admin.categories.index') }}" class="menu-item">📂 <span>{{ __('app.categories') }}</span></a>
                    <a href="{{ route('admin.divisions.index') }}" class="menu-item">📋 <span>{{ __('app.divisions') }}</span></a>
                    <a href="{{ route('admin.groups.index') }}" class="menu-item">👥 <span>{{ __('app.groups') }}</span></a>
                    <a href="{{ route('admin.products.index') }}" class="menu-item">📦 <span>{{ __('app.sales_items') }}</span></a>
                </div>
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.inventory') }}</div>
                    <a href="{{ route('admin.inventory.dashboard') }}" class="menu-item">📊 <span>{{ __('app.inv_dashboard') }}</span></a>
                    <a href="{{ route('admin.reports.inventory-status') }}" class="menu-item">📋 <span>{{ __('app.inv_report') }}</span></a>
                    <div class="collapsible-section">
                        <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.inv_setup') }}</span><i class="toggle-icon">+</i></div>
                        <div class="collapsible-content">
                            <a href="{{ route('admin.inventory-items.index') }}" class="menu-item">🧰 <span>{{ __('app.inv_items') }}</span></a>
                        </div>
                    </div>
                </div>

            {{-- 4. CUSTOMER SUPPORT --}}
            @elseif($u->isCustomerSupport())
                @if($canViewSupportSection)
                <div class="collapsible-section">
                    <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.customer_support') }}</span><i class="toggle-icon">+</i></div>
                    <div class="collapsible-content">
                        @if($canViewSupportCalls)
                        <a href="{{ route('admin.customer-calls.index') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.index') ? 'active' : '' }}"><span>{{ __('app.customer_calls') }}</span></a>
                        @endif
                        @if($canViewSupportDashboard)
                        <a href="{{ route('admin.customer-calls.dashboard') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.dashboard') ? 'active' : '' }}"><span>{{ __('app.support_dashboard') }}</span></a>
                        @endif
                    </div>
                </div>
                @endif
                @if($canViewSupportPages)
                <div class="collapsible-section">
                    <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.support_access') }}</span><i class="toggle-icon">+</i></div>
                    <div class="collapsible-content">
                        @if($u->hasSupportPermission('companies'))
                        <a href="{{ route('admin.customer-support-pages.companies') }}" class="menu-item"><span>{{ __('app.companies') }}</span></a>
                        @endif
                        @if($u->hasSupportPermission('brands'))
                        <a href="{{ route('admin.customer-support-pages.brands') }}" class="menu-item"><span>{{ __('app.brands') }}</span></a>
                        @endif
                        @if($u->hasSupportPermission('branches'))
                        <a href="{{ route('admin.customer-support-pages.branches') }}" class="menu-item"><span>{{ __('app.branches') }}</span></a>
                        @endif
                        @if($u->hasSupportPermission('mac_management'))
                        <a href="{{ route('admin.customer-support-pages.mac-management') }}" class="menu-item"><span>{{ __('app.mac_management') }}</span></a>
                        @endif
                        @if($u->hasSupportPermission('change_requests'))
                        <a href="{{ route('admin.customer-support-pages.change-requests') }}" class="menu-item"><span>{{ __('app.change_requests') }}</span></a>
                        @endif
                        @if($u->hasSupportPermission('settings'))
                        <a href="{{ route('admin.customer-support-pages.settings') }}" class="menu-item"><span>{{ __('app.settings') }}</span></a>
                        @endif
                    </div>
                </div>
                @endif

            {{-- 5. CASHIER / CUSTOM ROLE --}}
            @else
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.back_office_setup') }}</div>
                    @if($canViewReports)
                    <a href="{{ route('admin.reports.index') }}" class="menu-item"><i>📈</i> <span>{{ __('app.reports') }}</span></a>
                    @endif
                    @if($canViewProducts && $showSection('setup', true))
                    <a href="{{ route('admin.products.index') }}" class="menu-item">📦 <span>{{ __('app.sales_items') }}</span></a>
                    @endif
                </div>
                @if($canManageInventory)
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.inventory') }}</div>
                    <a href="{{ route('admin.inventory.dashboard') }}" class="menu-item">📊 <span>{{ __('app.inv_dashboard') }}</span></a>
                    <a href="{{ route('admin.inventory-items.index') }}" class="menu-item">🧰 <span>{{ __('app.inv_items') }}</span></a>
                </div>
                @endif
                @if($canAccessSettings)
                <div class="menu-section">
                    <div class="menu-section-title">{{ __('app.settings') }}</div>
                    <a href="{{ route('admin.settings.index') }}" class="menu-item"><i>⚙️</i> <span>{{ __('app.settings') }}</span></a>
                </div>
                @endif
            @endif

            {{-- 6. Additional Customer Support section for roles that have permission but not covered above --}}
            @if($canViewSupportSection && !$u->isAdmin() && !$u->isCustomerSupport() && $showSection('customer_support', true))
            <div class="collapsible-section">
                <div class="collapsible-header" onclick="toggleSection(this)"><span>{{ __('app.customer_support') }}</span><i class="toggle-icon">+</i></div>
                <div class="collapsible-content">
                    @if($canViewSupportCalls)
                    <a href="{{ route('admin.customer-calls.index') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.index') ? 'active' : '' }}"><i>📞</i> <span>{{ __('app.customer_calls') }}</span></a>
                    @endif
                    @if($canViewSupportDashboard)
                    <a href="{{ route('admin.customer-calls.dashboard') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.dashboard') ? 'active' : '' }}"><i>📋</i> <span>{{ __('app.support_dashboard') }}</span></a>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Desktop collapse toggle -->
    <button class="sidebar-toggle-external" id="sidebarToggle" onclick="toggleSidebarCollapse()">
        <span id="toggle-icon">‹</span>
    </button>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <div class="top-bar">
            <div style="display: flex; align-items: center; gap: 12px;">
                <button class="mobile-toggle" id="mobileHamburgerBtn" aria-label="Menu">☰</button>
                <span class="page-title">@yield('page-title', __('app.dashboard'))</span>
                @php($selectedBrandName = Auth::user()->selectedBrand?->name ?? null)
                @if(!empty($selectedBrandName))
                    <div class="brand-pill" title="Selected brand">
                        <span class="brand-label">Brand:</span>
                        <span class="brand-name">{{ $selectedBrandName }}</span>
                    </div>
                @endif
            </div>
            <div class="header-user-section">
                <div class="language-switcher">
                    <select id="quick-language-switcher" onchange="changeLanguage(this.value)">
                        <option value="en" {{ app()->getLocale() === 'en' ? 'selected' : '' }}>🇺🇸 EN</option>
                        <option value="es" {{ app()->getLocale() === 'es' ? 'selected' : '' }}>🇪🇸 ES</option>
                        <option value="fr" {{ app()->getLocale() === 'fr' ? 'selected' : '' }}>🇫🇷 FR</option>
                        <option value="de" {{ app()->getLocale() === 'de' ? 'selected' : '' }}>🇩🇪 DE</option>
                        <option value="ar" {{ app()->getLocale() === 'ar' ? 'selected' : '' }}>🇸🇦 AR</option>
                    </select>
                </div>
                <div class="notification-dropdown" id="notificationDropdown">
                    <button class="notification-icon" type="button" onclick="toggleNotifications(event)" aria-label="Notifications">
                        🔔
                        <span
                            class="notification-badge {{ ($headerUnreadNotificationsCount ?? 0) > 0 ? '' : 'hidden' }}"
                            id="notificationBadge"
                        >{{ min($headerUnreadNotificationsCount ?? 0, 99) }}</span>
                    </button>
                    <div class="notification-menu" id="notificationMenu">
                        <div class="notification-menu-header">
                            <span class="notification-menu-title">{{ __('app.notifications') }}</span>
                            <button type="button" class="notification-menu-action" onclick="markAllNotificationsRead()">
                                {{ __('app.mark_all_read') }}
                            </button>
                        </div>
                        <div class="notification-list" id="notificationList">
                            @forelse(($headerNotifications ?? collect()) as $notification)
                                <a
                                    href="{{ $notification->action_url ?: '#' }}"
                                    class="notification-item {{ $notification->is_read ? '' : 'unread' }}"
                                    data-notification-id="{{ $notification->id }}"
                                    onclick="handleNotificationClick(event, this)"
                                >
                                    <div class="notification-item-title">
                                        @unless($notification->is_read)<span class="notification-dot"></span>@endunless
                                        {{ $notification->title ?: __('app.notification') }}
                                    </div>
                                    <div class="notification-item-message">{{ $notification->message }}</div>
                                    <div class="notification-item-time">{{ optional($notification->created_at)->diffForHumans() }}</div>
                                </a>
                            @empty
                                <div class="notification-empty" id="notificationEmptyState">{{ __('app.no_notifications_yet') }}</div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="user-dropdown" id="userDropdown">
                    <div class="user-dropdown-toggle" onclick="toggleUserDropdown()">
                        <div class="user-avatar-small">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</div>
                        <div class="user-info-text">
                            <div class="user-name-small">{{ Auth::user()->name }}</div>
                            <div class="user-role-small">{{ $currentRoleLabel }}</div>
                        </div>
                        <div class="dropdown-arrow">▼</div>
                    </div>
                    <div class="user-dropdown-menu">
                        <div class="dropdown-header">
                            <div class="dropdown-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</div>
                            <div class="dropdown-name">{{ Auth::user()->name }}</div>
                            <div class="dropdown-role">
                                @if(Auth::user()->isMasterAdmin())
                                    {{ __('app.master_administrator') }}
                                @else
                                    {{ $currentRoleLabel }} - {{ Auth::user()->company->name ?? __('app.no_company') }}
                                @endif
                            </div>
                        </div>
                        <div class="dropdown-menu-items">
                            @if(Auth::user()->isAdmin())
                            <a href="{{ route('admin.company-info.index') }}" class="dropdown-item"><i>🏢</i> {{ __('app.company_info') }}</a>
                            @endif
                            <a href="{{ route('admin.profile-settings.index') }}" class="dropdown-item"><i>👤</i> {{ __('app.profile_settings') }}</a>
                            <a href="#" class="dropdown-item"><i>🔔</i> {{ __('app.notifications') }}</a>
                            <a href="#" class="dropdown-item"><i>❓</i> {{ __('app.help_support') }}</a>
                        </div>
                        <div class="dropdown-logout">
                            <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="logout-btn-dropdown">🚪 {{ __('app.logout') }}</button></form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="content-area">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger"><strong>Please fix the following errors:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // ======================== MOBILE HAMBURGER MENU ========================
        const sidebarEl = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const hamburger = document.getElementById('mobileHamburgerBtn');

        function openMobileMenu() {
            sidebarEl.classList.add('active');
            backdrop.classList.add('active');
            document.body.classList.add('mobile-menu-open');
        }
        function closeMobileMenu() {
            sidebarEl.classList.remove('active');
            backdrop.classList.remove('active');
            document.body.classList.remove('mobile-menu-open');
        }
        function toggleMobileMenu() {
            if (sidebarEl.classList.contains('active')) closeMobileMenu();
            else openMobileMenu();
        }
        if (hamburger) hamburger.addEventListener('click', toggleMobileMenu);
        if (backdrop) backdrop.addEventListener('click', closeMobileMenu);

        // CRITICAL: Close mobile menu when ANY menu item (link) is clicked
        document.querySelectorAll('.menu-item').forEach(item => {
            item.addEventListener('click', (e) => {
                // Only close if we are on mobile and the menu is open
                if (window.innerWidth <= 768 && sidebarEl.classList.contains('active')) {
                    // Small delay to allow the link navigation to start, but close the menu
                    e.preventDefault(); // prevent immediate navigation? No, we want to navigate.
                    // Actually we should let the link work but close the menu.
                    // Use setTimeout to close after the click event bubbles but before page unload.
                    setTimeout(() => {
                        closeMobileMenu();
                    }, 50);
                }
            });
        });

        // Handle window resize: if screen becomes desktop, ensure mobile menu is closed
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                closeMobileMenu();
                // Also ensure desktop collapsed state is respected
                if (sidebarEl.classList.contains('collapsed')) {
                    sidebarEl.classList.remove('collapsed');
                    document.getElementById('main-content').classList.remove('expanded');
                    localStorage.setItem('sidebarCollapsed', 'false');
                }
            } else {
                // On mobile, if sidebar was collapsed from desktop, revert it
                if (sidebarEl.classList.contains('collapsed')) {
                    sidebarEl.classList.remove('collapsed');
                    document.getElementById('main-content').classList.remove('expanded');
                    localStorage.setItem('sidebarCollapsed', 'false');
                }
            }
        });

        // ======================== DESKTOP SIDEBAR COLLAPSE ========================
        function toggleSidebarCollapse() {
            const toggleIcon = document.getElementById('toggle-icon');
            sidebarEl.classList.toggle('collapsed');
            document.getElementById('main-content').classList.toggle('expanded');
            if (sidebarEl.classList.contains('collapsed')) {
                toggleIcon.textContent = '›';
                localStorage.setItem('sidebarCollapsed', 'true');
            } else {
                toggleIcon.textContent = '‹';
                localStorage.setItem('sidebarCollapsed', 'false');
            }
        }
        function restoreSidebarState() {
            if (window.innerWidth > 768) {
                const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                if (isCollapsed) {
                    sidebarEl.classList.add('collapsed');
                    document.getElementById('main-content').classList.add('expanded');
                    document.getElementById('toggle-icon').textContent = '›';
                } else {
                    sidebarEl.classList.remove('collapsed');
                    document.getElementById('main-content').classList.remove('expanded');
                    document.getElementById('toggle-icon').textContent = '‹';
                }
            } else {
                sidebarEl.classList.remove('collapsed');
                document.getElementById('main-content').classList.remove('expanded');
            }
        }

        // ======================== USER DROPDOWN ========================
        const notificationDropdown = document.getElementById('notificationDropdown');
        const notificationList = document.getElementById('notificationList');
        const notificationBadge = document.getElementById('notificationBadge');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        function toggleUserDropdown() {
            document.getElementById('userDropdown').classList.toggle('active');
        }
        function changeLanguage(lang) {
            fetch('/admin/settings/display', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ language: lang, timezone: 'UTC', date_format: 'Y-m-d', time_format: 'H:i:s' })
            }).then(() => window.location.reload());
        }
        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function updateNotificationBadge(count) {
            if (!notificationBadge) return;

            const unreadCount = Number(count) || 0;
            notificationBadge.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
            notificationBadge.classList.toggle('hidden', unreadCount <= 0);
        }

        function renderNotifications(notifications) {
            if (!notificationList) return;

            if (!notifications || notifications.length === 0) {
                notificationList.innerHTML = '<div class="notification-empty" id="notificationEmptyState">{{ e(__('app.no_notifications_yet')) }}</div>';
                return;
            }

            notificationList.innerHTML = notifications.map((notification) => {
                const actionUrl = notification.action_url || '#';
                const unreadClass = notification.is_read ? '' : 'unread';
                const dot = notification.is_read ? '' : '<span class="notification-dot"></span>';
                const title = escapeHtml(notification.title || @json(__('app.notification')));
                const message = escapeHtml(notification.message || '');
                const time = escapeHtml(notification.created_at_human || '');

                return `
                    <a
                        href="${actionUrl}"
                        class="notification-item ${unreadClass}"
                        data-notification-id="${notification.id}"
                        onclick="handleNotificationClick(event, this)"
                    >
                        <div class="notification-item-title">${dot}${title}</div>
                        <div class="notification-item-message">${message}</div>
                        <div class="notification-item-time">${time}</div>
                    </a>
                `;
            }).join('');
        }

        async function fetchNotifications() {
            const response = await fetch('{{ route('admin.notifications.index') }}', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to load notifications.');
            }

            const payload = await response.json();
            renderNotifications(payload.notifications || []);
            updateNotificationBadge(payload.unread_count || 0);
        }

        async function toggleNotifications(event) {
            if (event) {
                event.stopPropagation();
            }

            if (!notificationDropdown) return;

            const willOpen = !notificationDropdown.classList.contains('active');
            notificationDropdown.classList.toggle('active');

            if (willOpen) {
                await fetchNotifications().catch(console.error);
            }
        }

        async function handleNotificationClick(event, element) {
            event.preventDefault();

            const notificationId = element?.dataset?.notificationId;
            const targetUrl = element?.getAttribute('href');

            if (!notificationId) {
                if (targetUrl && targetUrl !== '#') {
                    window.location.href = targetUrl;
                }
                return;
            }

            try {
                const response = await fetch(`{{ url('/admin/notifications') }}/${notificationId}/read`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (response.ok) {
                    const payload = await response.json();
                    updateNotificationBadge(payload.unread_count || 0);
                }
            } catch (error) {
                console.error(error);
            }

            if (targetUrl && targetUrl !== '#') {
                window.location.href = targetUrl;
            }
        }

        async function markAllNotificationsRead() {
            try {
                const response = await fetch('{{ route('admin.notifications.mark-all-read') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error('Failed to mark notifications as read.');
                }

                updateNotificationBadge(0);
                await fetchNotifications();
            } catch (error) {
                console.error(error);
            }
        }

        function toggleSection(header) {
            const content = header.nextElementSibling;
            const icon = header.querySelector('.toggle-icon');
            header.classList.toggle('active');
            content.classList.toggle('active');
            icon.textContent = content.classList.contains('active') ? '−' : '+';
        }

        // ======================== SEARCH ========================
        document.addEventListener('DOMContentLoaded', () => {
            restoreSidebarState();
            const searchInput = document.getElementById('sidebarSearch');
            if (searchInput) {
                searchInput.addEventListener('input', function(e) {
                    const term = e.target.value.toLowerCase();
                    document.querySelectorAll('.menu-item').forEach(item => {
                        const text = item.textContent.toLowerCase();
                        item.style.display = text.includes(term) ? 'flex' : 'none';
                        if (term && text.includes(term)) {
                            let parent = item.closest('.collapsible-content');
                            if (parent && !parent.classList.contains('active')) {
                                parent.classList.add('active');
                                const prev = parent.previousElementSibling;
                                if (prev && prev.classList.contains('collapsible-header')) {
                                    prev.classList.add('active');
                                    const icon = prev.querySelector('.toggle-icon');
                                    if (icon) icon.textContent = '−';
                                }
                            }
                        }
                    });
                    if (term === '') document.querySelectorAll('.menu-item').forEach(item => item.style.display = 'flex');
                });
            }
            // Close user dropdown when clicking outside
            document.addEventListener('click', function(e) {
                const dd = document.getElementById('userDropdown');
                if (dd && !dd.contains(e.target)) dd.classList.remove('active');
                if (notificationDropdown && !notificationDropdown.contains(e.target)) {
                    notificationDropdown.classList.remove('active');
                }
            });
        });
    </script>
    @yield('scripts')
    @stack('scripts')
</body>
</html>
