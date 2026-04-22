<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ERP System')</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* CSS Variables for theming */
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
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-gradient);
            color: var(--text-primary);
            overflow-x: hidden;
            line-height: 1.6;
            transition: all 0.3s ease;
        }

        /* ===== SIDEBAR STYLES ===== */
        .sidebar {
            position: fixed;
            padding: 0px 0px 0px 0px;
            margin: 0px 0px 0px 0px;
            top: 0;
            left: 0;
            width: 260px;
            height: 100%;
            background: var(--sidebar-bg);
            overflow-y: auto;
            z-index: 1001;
            transition: transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94), width 0.3s ease;
            -webkit-overflow-scrolling: touch;
        }


        .sidebar.collapsed {
            width: 0px;
            overflow: hidden;
        }

        /* Mobile Backdrop */
        .sidebar-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-backdrop.active {
            display: block;
            opacity: 1;
        }


        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }

        /* ===== SIDEBAR SEARCH ===== */
        .sidebar-search {
            padding: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .search-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            color: #718096;
            font-size: 14px;
            z-index: 1;
        }

        .search-input {
            width: 100%;
            padding: 8px 12px 8px 35px;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 6px;
            background: rgba(255,255,255,0.1);
            color: white;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
        }

        .search-input::placeholder {
            color: rgba(255,255,255,0.6);
        }

        .search-input:focus {
            border-color: rgba(255,255,255,0.4);
            background: rgba(255,255,255,0.15);
        }

        /* ===== SECTION HEADERS ===== */
        .menu-section-header {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            background: rgba(255,255,255,0.05);
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 5px;
        }

        .section-icon {
            font-size: 16px;
            margin-right: 10px;
        }

        .section-title {
            flex: 1;
            font-weight: 600;
            font-size: 14px;
            color: white;
        }

        .section-toggle {
            font-size: 16px;
            color: rgba(255,255,255,0.7);
        }

        .menu-section-content {
            padding-bottom: 10px;
        }

        /* ===== COLLAPSIBLE SECTIONS ===== */
        .collapsible-section {
            margin-bottom: 5px;
        }

        .collapsible-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 20px;
            background: rgba(255,255,255,0.03);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            color: white;
            font-weight: 500;
        }

        .collapsible-header:hover {
            background: rgba(255,255,255,0.08);
        }

        .toggle-icon {
            font-size: 16px;
            transition: transform 0.3s ease;
            color: rgba(255,255,255,0.7);
        }

        .collapsible-header.active .toggle-icon {
            transform: rotate(45deg);
        }

        .collapsible-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.1);
        }

        .collapsible-content.active {
            max-height: 500px;
        }

        /* ===== COLLAPSED SIDEBAR STATES ===== */
        .sidebar.collapsed .sidebar-header p,
        .sidebar.collapsed .menu-section-title,
        .sidebar.collapsed .menu-item span {
            opacity: 0;
            visibility: hidden;
            transform: translateX(-20px);
        }

        .sidebar.collapsed .sidebar-header h2 {
            font-size: 16px;
            transform: scale(0.7);
            letter-spacing: -1px;
        }

        .sidebar.collapsed .menu-item {
            justify-content: center;
            padding: 18px 15px;
            margin: 8px 12px;
            border-radius: 15px;
            position: relative;
        }

        .sidebar.collapsed .menu-item:hover {
            transform: scale(1.15);
            background: rgba(255,255,255,0.2);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }

        .sidebar.collapsed .menu-item i {
            font-size: 20px;
        }

        /* ===== SIDEBAR HEADER ===== */
        .sidebar-header {
            padding: 20px 25px;
            border-bottom: 2px solid rgba(255,255,255,0.15);
            text-align: center;
            position: relative;
            background: linear-gradient(135deg, rgba(0,0,0,0.2), rgba(255,255,255,0.05));
            backdrop-filter: blur(10px);
        }

        .sidebar-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, #667eea, #764ba2, #667eea);
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            10%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        .sidebar-header h2 {
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 10px;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            letter-spacing: 1px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
            background: linear-gradient(135deg, #ffffff, #e2e8f0);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            font-weight: 400;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        /* ===== EXTERNAL TOGGLE BUTTON ===== */
        .sidebar-toggle-external {
            position: fixed;
            top: 20px;
            left: 250px;
            z-index: 2001;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            font-size: 18px;
            font-weight: bold;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .sidebar-toggle-external:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .sidebar.collapsed ~ .sidebar-toggle-external {
            left: 0px;
        }

        /* ===== SIDEBAR MENU ===== */
        .sidebar-menu {
            padding: 15px 0 0px 0px;
            flex: 1;
            position: relative;
        }

        .menu-section {
            margin-bottom: 40px;
            position: relative;
        }

        .menu-section::before {
            content: '';
            position: absolute;
            left: 25px;
            right: 25px;
            bottom: -20px;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        }

        .menu-section:last-child::before {
            display: none;
        }

        .menu-section-title {
            padding: 0 30px 20px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            opacity: 0.7;
            font-weight: 800;
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            position: relative;
            color: #a0aec0;
        }

        .menu-section-title::after {
            content: '';
            position: absolute;
            bottom: 10px;
            left: 30px;
            width: 30px;
            height: 2px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 1px;
        }

        /* ===== MENU ITEMS ===== */
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 25px;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            border-left: 3px solid transparent;
            position: relative;
            font-weight: 500;
            overflow: hidden;
            font-size: 14px;
        }

        .menu-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 80%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.1), transparent);
            transition: left 0.6s ease;
        }

        .menu-item:hover::before {
            left: 90%;
        }

        .menu-item span {
            transition: all 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
            font-size: 14px;
            font-weight: 500;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #4299e1;
            transform: translateX(5px);
        }

        .menu-item.active {
            background: linear-gradient(90deg, rgba(66, 153, 225, 0.2), rgba(66, 153, 225, 0.1));
            border-left-color: #4299e1;
            color: #ffffff;
            font-weight: 600;
        }

        .menu-item.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 4px;
            height: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 2px 0 0 2px;
        }

        .menu-item i,
        .menu-icon {
            width: 20px;
            margin-right: 12px;
            text-align: center;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .menu-item:hover i {
            transform: scale(1.2) rotate(5deg);
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.4));
        }

        .menu-item.active i {
            transform: scale(1.1);
            color: #667eea;
        }

        .menu-item.restricted {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .menu-item.restricted:hover {
            background: none;
            transform: none;
            box-shadow: none;
            border-left: none;
        }

        .menu-item.restricted:hover i {
            transform: none;
        }

        /* ===== MAIN CONTENT AREA ===== */
        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            background: var(--bg-primary);
            transition: margin-left 0.4s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .main-content.expanded {
            margin-left: 0px;
        }

        /* ===== TOP BAR ===== */
        .top-bar {
            background: linear-gradient(135deg, #ffffff, #f8fafc);
            padding: 25px 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            backdrop-filter: blur(10px);
        }

        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: #2d3748;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .breadcrumb {
            font-size: 14px;
            color: #718096;
            font-weight: 500;
        }

        .content-area {
            padding: 40px;
            background: transparent;
        }

        /* ===== HEADER USER DROPDOWN ===== */
        .header-user-section {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        /* Language Switcher */
        .language-switcher select {
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 8px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 500;
            color: #2c3e50;
            cursor: pointer;
            transition: all 0.3s ease;
            outline: none;
        }

        .language-switcher select:hover {
            border-color: rgba(102, 126, 234, 0.4);
            background: rgba(255, 255, 255, 1);
        }

        .language-switcher select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* RTL Support for Arabic */
        [dir="rtl"] .sidebar {
            right: 0;
            left: auto;
        }

        [dir="rtl"] .main-content {
            margin-right: 280px;
            margin-left: 0;
        }

        [dir="rtl"] .main-content.expanded {
            margin-right: 80px;
            margin-left: 0;
        }

        [dir="rtl"] .sidebar-toggle {
            right: auto;
            left: 20px;
        }

        [dir="rtl"] .menu-item {
            text-align: right;
        }

        [dir="rtl"] .menu-item i {
            margin-left: 12px;
            margin-right: 0;
        }

        [dir="rtl"] .header-user-section {
            flex-direction: row-reverse;
        }

        [dir="rtl"] .user-dropdown-content {
            right: auto;
            left: 0;
        }

        .notification-icon {
            position: relative;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .notification-icon:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e53e3e;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 11px;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
        }

        .user-dropdown {
            position: relative;
        }

        .user-dropdown-toggle {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 8px 16px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .user-dropdown-toggle:hover {
            border-color: #667eea;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.15);
            transform: translateY(-2px);
        }

        .user-avatar-small {
            width: 35px;
            height: 35px;
            border-radius: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            color: white;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
        }

        .user-info-text {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .user-name-small {
            font-weight: 600;
            font-size: 14px;
            color: #2d3748;
            line-height: 1.2;
        }

        .user-role-small {
            font-size: 11px;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 500;
        }

        .dropdown-arrow {
            font-size: 12px;
            color: #718096;
            transition: transform 0.3s ease;
        }

        .user-dropdown.active .dropdown-arrow {
            transform: rotate(180deg);
        }

        .user-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            min-width: 220px;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            margin-top: 8px;
        }

        .user-dropdown.active .user-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header {
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
            text-align: center;
        }

        .dropdown-avatar {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            color: white;
            margin: 0 auto 12px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .dropdown-name {
            font-weight: 700;
            font-size: 16px;
            color: #2d3748;
            margin-bottom: 5px;
        }

        .dropdown-role {
            font-size: 12px;
            color: #718096;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 500;
        }

        .dropdown-menu-items {
            padding: 15px 0;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: #4a5568;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background: #f7fafc;
            color: #2d3748;
            transform: translateX(5px);
        }

        .dropdown-item i {
            width: 20px;
            margin-right: 12px;
            text-align: center;
            font-size: 16px;
        }

        .dropdown-logout {
            border-top: 1px solid #e2e8f0;
            margin-top: 10px;
            padding-top: 15px;
        }

        .logout-btn-dropdown {
            width: 100%;
            background: linear-gradient(135deg, #e53e3e, #c53030);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 15px;
            width: calc(100% - 30px);
        }

        .logout-btn-dropdown:hover {
            background: linear-gradient(135deg, #c53030, #9c2626);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(229, 62, 62, 0.3);
        }

        /* ===== MOBILE RESPONSIVE ===== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
                box-shadow: 0 0 50px rgba(0,0,0,0.5);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.expanded {
                margin-left: 0;
            }

            .sidebar-toggle-external {
                left: 20px !important;
            }

            .mobile-toggle {
                display: block;
                background: linear-gradient(135deg, #667eea, #764ba2);
                border: none;
                color: white;
                padding: 12px;
                border-radius: 10px;
                font-size: 18px;
                cursor: pointer;
                box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
                transition: all 0.3s ease;
            }

            .mobile-toggle:hover {
                transform: scale(1.05);
                box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
            }

            .top-bar {
                padding: 15px 20px;
                flex-wrap: wrap;
                gap: 10px;
            }

            .content-area {
                padding: 15px 10px;
            }

            /* Mobile Table Styles */
            .table-container {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            table {
                min-width: 800px;
                font-size: 12px;
            }

            th, td {
                padding: 8px 6px;
                white-space: nowrap;
            }

            .actions {
                flex-direction: column;
                gap: 4px;
                min-width: 80px;
            }

            .actions .btn {
                padding: 4px 8px !important;
                font-size: 10px !important;
                min-width: 50px;
            }

            /* Stats Cards Mobile */
            .stats-cards {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
                gap: 10px;
                margin-bottom: 20px;
            }

            .stat-card {
                padding: 15px 10px;
            }

            /* Search Box Mobile */
            .search-box input {
                width: 100%;
                max-width: none;
            }

            /* Header Actions Mobile */
            .header-actions {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }

            .header-actions .btn {
                width: 100%;
                text-align: center;
            }
        }

        .mobile-toggle {
            display: none;
        }

        /* Tablet Responsive */
        @media (max-width: 1024px) and (min-width: 769px) {
            .content-area {
                padding: 20px 15px;
            }

            .stats-cards {
                grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            }

            table {
                font-size: 13px;
            }

            th, td {
                padding: 10px 8px;
            }
        }

        /* Extra Small Mobile */
        @media (max-width: 480px) {
            .content-area {
                padding: 10px 5px;
            }

            .stat-card {
                padding: 10px;
            }

            .stat-number {
                font-size: 20px;
            }

            .stat-label {
                font-size: 11px;
            }

            .top-bar {
                padding: 10px 15px;
            }

            .page-title {
                font-size: 16px;
            }

            .actions .btn {
                padding: 3px 6px !important;
                font-size: 9px !important;
            }

            /* Mobile Card Layout */
            .mobile-card {
                background: white;
                border-radius: 8px;
                padding: 15px;
                margin-bottom: 10px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
                border-left: 4px solid #667eea;
            }

            .mobile-card-header {
                font-weight: 600;
                font-size: 14px;
                margin-bottom: 8px;
                color: #2c3e50;
            }

            .mobile-card-content {
                font-size: 12px;
                color: #666;
                line-height: 1.4;
            }

            .mobile-card-actions {
                margin-top: 10px;
                display: flex;
                gap: 5px;
                flex-wrap: wrap;
            }

            .mobile-card-actions .btn {
                flex: 1;
                min-width: 60px;
                padding: 6px 8px !important;
                font-size: 10px !important;
                text-align: center;
            }
        }

        /* Additional Styles */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
            transition: all 0.3s ease;
        }

        .btn-primary { background: #007bff; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }

        /* Global Mobile Table Utilities */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .mobile-scroll-hint {
            display: none;
            text-align: center;
            padding: 10px;
            background: #f8f9fa;
            color: #666;
            font-size: 12px;
            border-radius: 6px;
            margin-bottom: 10px;
        }

        @media (max-width: 768px) {
            .mobile-scroll-hint {
                display: block;
            }

            .btn {
                padding: 8px 16px;
                margin-right: 5px;
                font-size: 12px;
            }

            .btn-sm {
                padding: 6px 12px;
                font-size: 11px;
            }

            .btn-xs {
                padding: 4px 8px;
                font-size: 10px;
            }
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        /* Minimal helpers for Screen Designer (no Bootstrap CSS) */
        .collapse { display: none; }
        .collapse.show { display: block; }
        .modal { display:none; position:fixed; top:0; left:0; right:0; bottom:0; background: rgba(0,0,0,0.4); z-index: 1050; }
        .modal.show { display:block; }
        .modal .modal-dialog { margin: 10% auto; max-width: 700px; }

        @yield('styles')
    </style>
    @stack('styles')

</head>
<body class="theme-{{ Session::get('theme', 'light') }}">
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar" role="navigation" aria-label="Main navigation">
        <!-- Search Bar -->
        <div class="sidebar-search">
            <div class="search-container">
                <i class="search-icon">🔍</i>
                <input type="text" placeholder="search" class="search-input" id="sidebarSearch">
            </div>
        </div>

        <div class="sidebar-menu">
<!-- Mobile Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    @php
        $u = Auth::user();
        $visibleSections = ($u && $u->companyRole && is_array($u->companyRole->visible_sections)) ? $u->companyRole->visible_sections : null;
        $hasScopedSections = is_array($visibleSections) && count($visibleSections) > 0;
        $showSection = function (string $section, bool $default = false) use ($visibleSections, $hasScopedSections) {
            if (!$hasScopedSections) {
                return $default;
            }

            return in_array($section, $visibleSections, true);
        };
        $canViewProducts = $u?->hasPrivilege('can_view_products')
            || $u?->hasPrivilege('can_add_products')
            || $u?->hasPrivilege('can_edit_products');
        $canViewReports = $u?->hasPrivilege('can_view_reports') || $u?->hasPrivilege('can_view_daily_reports');
        $canManageInventory = $u?->hasPrivilege('can_manage_inventory');
        $canAccessSettings = $u?->hasPrivilege('can_access_settings');
        $canViewSupportCalls = $u?->hasPrivilege('can_manage_customer_calls') || $u?->hasSupportPermission('customer_calls');
        $canViewSupportDashboard = $u?->hasPrivilege('can_view_customer_call_dashboard') || $u?->hasSupportPermission('support_dashboard');
        $canViewSupportSection = $canViewSupportCalls || $canViewSupportDashboard;
        $canViewSupportPages = $u?->hasSupportPermission('companies')
            || $u?->hasSupportPermission('brands')
            || $u?->hasSupportPermission('branches')
            || $u?->hasSupportPermission('mac_management')
            || $u?->hasSupportPermission('change_requests')
            || $u?->hasSupportPermission('settings');
    @endphp

    {{-- 1. MASTER ADMIN --}}
    @if(Auth::user()->isMasterAdmin())
        <div class="menu-section">
            <div class="menu-section-title">Dashboard</div>
            <a href="{{ route('admin.master-dashboard') }}" class="menu-item {{ request()->routeIs('admin.master-dashboard') ? 'active' : '' }}">
                <i>👑</i> <span>Master Dashboard</span>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-section-title">Master Management</div>
            <a href="{{ route('admin.companies.index') }}" class="menu-item"><i>🏢</i> <span>Companies</span></a>
            <a href="{{ route('admin.brands.index') }}" class="menu-item"><i>🏷️</i> <span>Brands</span></a>
            <a href="{{ route('admin.branches.index') }}" class="menu-item"><i>🏪</i> <span>Branches</span></a>
            <a href="{{ route('admin.customer-calls.index') }}" class="menu-item"><i>📞</i> <span>Customer Calls</span></a>
            <a href="{{ route('admin.customer-calls.dashboard') }}" class="menu-item"><i>📋</i> <span>Support Dashboard</span></a>
            <a href="{{ route('admin.customer-support-privileges.index') }}" class="menu-item"><i>🛡️</i> <span>Support Privileges</span></a>
            <a href="{{ route('admin.mac-management.index') }}" class="menu-item"><i>💻</i> <span>MAC Management</span></a>
            <a href="{{ route('admin.company-change-requests.index') }}" class="menu-item"><i>🔄</i> <span>Change Requests</span></a>
            <a href="{{ route('admin.settings.index') }}" class="menu-item"><i>⚙️</i> <span>Settings</span></a>
            <a href="{{ route('admin.users.index') }}" class="menu-item"><i>👥</i> <span>All Users</span></a>
        </div>

    {{-- 2. COMPANY ADMIN --}}
    @elseif(Auth::user()->isAdmin())
        {{-- Dashboard & Reports First --}}
         <div class="menu-section-header">
                <div class="section-icon">🏢</div>
                <div class="section-title">Back Office</div>
               
            </div>

        <div class="menu-section-content">
            <a href="{{ route('layouts.admin') }}" class="menu-item"><i>📊</i> <span>Dashboard</span></a>
            <a href="{{ route('admin.reports.index') }}" class="menu-item"><i>📈</i> <span>Reports</span></a>
        </div>

        {{-- Setup Section --}}
        <div class="collapsible-section">
            <div class="collapsible-header" onclick="toggleSection(this)">
                <span>Setup</span><i class="toggle-icon">+</i>
            </div>
            <div class="collapsible-content">
                <a href="{{ route('admin.categories.index') }}" class="menu-item">📂 <span>Categories</span></a>
                <a href="{{ route('admin.divisions.index') }}" class="menu-item">📋 <span>Divisions</span></a>
                <a href="{{ route('admin.groups.index') }}" class="menu-item">👥 <span>Groups</span></a>
                <a href="{{ route('admin.products.index') }}" class="menu-item">📦 <span>Sales Items</span></a>
                <a href="{{ route('admin.departments.index') }}" class="menu-item">🏪 <span>Departments</span></a>
                <a href="{{ route('admin.restaurant-tables.index') }}" class="menu-item">🍽️ <span>Tables</span></a>
                <a href="{{ route('admin.screens.index') }}" class="menu-item">🖥️ <span>Screen Setup</span></a>
                <a href="{{ route('admin.discounts.index') }}" class="menu-item">💸 <span>Discounts</span></a>
                <a href="{{ route('admin.payment-types.index') }}" class="menu-item">💳 <span>Payment Types</span></a>
                <a href="{{ route('admin.currencies.index') }}" class="menu-item">💰 <span>Currencies</span></a>
            </div>
        </div>

        {{-- Employee Management --}}
        <div class="collapsible-section">
            <div class="collapsible-header" onclick="toggleSection(this)">
                <span>Employee Management</span><i class="toggle-icon">+</i>
            </div>
            <div class="collapsible-content">
                <a href="{{ route('admin.roles.index') }}" class="menu-item">🎭 <span>Role Setup</span></a>
                <a href="{{ route('admin.cashier-privileges.index') }}" class="menu-item">🛡️ <span>Privileges</span></a>
                <a href="{{ route('admin.users.index') }}" class="menu-item">☁️ <span>Users</span></a>

            </div>
        </div>

        {{-- Customers --}}
        <div class="collapsible-section">
            <div class="collapsible-header" onclick="toggleSection(this)">
                <span>Customer Management</span><i class="toggle-icon">+</i>
            </div>
            <div class="collapsible-content">
                <a href="{{ route('admin.customers.index') }}" class="menu-item">👤 <span>Customers</span></a>
                <a href="{{ route('admin.customer-groups.index') }}" class="menu-item">👥 <span>Customer Groups</span></a>
            </div>
        </div>

        {{-- Inventory Section --}}
        <div class="menu-section-header"class="collapsible-header" onclick="toggleSection(this)">
            <div class="section-icon">📦</div>
            <div class="section-title">Inventory</div>
        </div>
        <div class="menu-section-content">
            <a href="{{ route('admin.inventory.dashboard') }}" class="menu-item">📊 <span>Inv Dashboard</span></a>
            <a href="{{ route('admin.reports.inventory-status') }}" class="menu-item">📋 <span>Inventory Report</span></a>
            
            <div class="collapsible-section">
                <div class="collapsible-header" onclick="toggleSection(this)">
                    <span>Actions</span><i class="toggle-icon">+</i>
                </div>
                <div class="collapsible-content">
                    <a href="{{ route('admin.inventory.index') }}" class="menu-item">📋 <span>Inventory</span></a>
                    <a href="{{ route('admin.recipes.index') }}" class="menu-item">📖 <span>Recipes</span></a>
                    <a href="{{ route('admin.inventory-purchases.index') }}" class="menu-item">🧾 <span>Purchases</span></a>
                    <a href="{{ route('admin.inventory-adjustments.count') }}" class="menu-item">🛠️ <span>Stock Count</span></a>
                    <a href="{{ route('admin.wastage.index') }}" class="menu-item">🗑️ <span>Wastage</span></a>
                    <a href="{{ route('admin.sales.index') }}" class="menu-item">💰 <span>Sales</span></a>
                    <a href="{{ route('admin.cloud-sales.index') }}" class="menu-item">☁️ <span>Cloud Sales</span></a>
                </div>
            </div>

            <div class="collapsible-section">
                <div class="collapsible-header" onclick="toggleSection(this)">
                    <span>Setup</span><i class="toggle-icon">+</i>
                </div>
                <div class="collapsible-content">
                    <a href="{{ route('admin.inventory-units.index') }}" class="menu-item">📏 <span>Units</span></a>
                    <a href="{{ route('admin.inventory-locations.index') }}" class="menu-item">📍 <span>Locations</span></a>
                    <a href="{{ route('admin.inventory-suppliers.index') }}" class="menu-item">🏷️ <span>Suppliers</span></a>
                    <a href="{{ route('admin.inv-categories.index') }}" class="menu-item">🗂️ <span>Categories</span></a>
                    <a href="{{ route('admin.inv-divisions.index') }}" class="menu-item">🧩 <span>Divisions</span></a>
                    <a href="{{ route('admin.inv-groups.index') }}" class="menu-item">📚 <span>Groups</span></a>
                    <a href="{{ route('admin.inventory-items.index') }}" class="menu-item">🧰 <span>Products</span></a>
                </div>
            </div>
        </div>

        {{-- Setting --}}
        <a href="{{ route('admin.settings.index') }}" class="menu-item"><i>⚙️</i> <span>Settings</span></a>

    {{-- 3. MANAGER --}}
    @elseif(Auth::user()->isManager())
        <div class="menu-section">
            <div class="menu-section-title">Back Office Setup</div>
            <a href="{{ route('admin.reports.index') }}" class="menu-item"><i>📈</i> <span>Reports</span></a>
            
           <a href="{{ route('admin.categories.index') }}" class="menu-item">📂 <span>Categories</span></a>
                <a href="{{ route('admin.divisions.index') }}" class="menu-item">📋 <span>Divisions</span></a>
                <a href="{{ route('admin.groups.index') }}" class="menu-item">👥 <span>Groups</span></a>
            <a href="{{ route('admin.products.index') }}" class="menu-item">📦 <span>Sales Items</span></a>
        </div>
        <div class="menu-section">
            <div class="menu-section-title">Inventory</div>
            <a href="{{ route('admin.inventory.dashboard') }}" class="menu-item">📊 <span>Inv Dashboard</span></a>
            <a href="{{ route('admin.reports.inventory-status') }}" class="menu-item">📋 <span>Inv Report</span></a>
            <div class="collapsible-section">
                <div class="collapsible-header" onclick="toggleSection(this)">
                    <span>Inv Setup</span><i class="toggle-icon">+</i>
                </div>
                <div class="collapsible-content">
             
                    <a href="{{ route('admin.inventory-items.index') }}" class="menu-item">🧰 <span>Inv Items</span></a>
                </div>
            </div>
        </div>

    {{-- 4. CUSTOMER SUPPORT --}}
    @elseif($u->isCustomerSupport())
        @if($canViewSupportSection)
        <div class="collapsible-section">
            <div class="collapsible-header" onclick="toggleSection(this)">
                <span>Customer Support</span>
                <i class="toggle-icon">+</i>
            </div>
            <div class="collapsible-content">
                @if($canViewSupportCalls)
                <a href="{{ route('admin.customer-calls.index') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.index') ? 'active' : '' }}">
                     <span>Customer Calls</span>
                </a>
                @endif
                @if($canViewSupportDashboard)
                <a href="{{ route('admin.customer-calls.dashboard') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.dashboard') ? 'active' : '' }}">
                     <span>Support Dashboard</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($canViewSupportPages)
        <div class="collapsible-section">
            <div class="collapsible-header" onclick="toggleSection(this)">
                <span>Support Access</span>
                <i class="toggle-icon">+</i>
            </div>
            <div class="collapsible-content">
                @if($u->hasSupportPermission('companies'))
                <a href="{{ route('admin.customer-support-pages.companies') }}" class="menu-item {{ request()->routeIs('admin.customer-support-pages.companies') ? 'active' : '' }}">
                     <span>Companies</span>
                </a>
                @endif
                @if($u->hasSupportPermission('brands'))
                <a href="{{ route('admin.customer-support-pages.brands') }}" class="menu-item {{ request()->routeIs('admin.customer-support-pages.brands') ? 'active' : '' }}">
                     <span>Brands</span>
                </a>
                @endif
                @if($u->hasSupportPermission('branches'))
                <a href="{{ route('admin.customer-support-pages.branches') }}" class="menu-item {{ request()->routeIs('admin.customer-support-pages.branches') ? 'active' : '' }}">
                     <span>Branches</span>
                </a>
                @endif
                @if($u->hasSupportPermission('mac_management'))
                <a href="{{ route('admin.customer-support-pages.mac-management') }}" class="menu-item {{ request()->routeIs('admin.customer-support-pages.mac-management') ? 'active' : '' }}">
                     <span>MAC Management</span>
                </a>
                @endif
                @if($u->hasSupportPermission('change_requests'))
                <a href="{{ route('admin.customer-support-pages.change-requests') }}" class="menu-item {{ request()->routeIs('admin.customer-support-pages.change-requests') ? 'active' : '' }}">
                     <span>Change Requests</span>
                </a>
                @endif
                @if($u->hasSupportPermission('settings'))
                <a href="{{ route('admin.customer-support-pages.settings') }}" class="menu-item {{ request()->routeIs('admin.customer-support-pages.settings') ? 'active' : '' }}">
                     <span>Settings</span>
                </a>
                @endif
            </div>
        </div>
        @endif

    {{-- 5. CASHIER / CUSTOM ROLE --}}
    @else
        <div class="menu-section">
            <div class="menu-section-title">Back Office Setup</div>

            @if($canViewReports)
            <a href="{{ route('admin.reports.index') }}" class="menu-item"><i>📈</i> <span>Reports</span></a>
            @endif
            @if($canViewProducts && $showSection('setup', true))
            <a href="{{ route('admin.products.index') }}" class="menu-item">📦 <span>Sales Items</span></a>
            @endif
        </div>
        @if($canManageInventory)
        <div class="menu-section">
            <div class="menu-section-title">Inventory</div>
            <a href="{{ route('admin.inventory.dashboard') }}" class="menu-item">📊 <span>Inv Dashboard</span></a>
            <a href="{{ route('admin.inventory-items.index') }}" class="menu-item">🧰 <span>Inv Items</span></a>
        </div>
        @endif
        @if($canAccessSettings)
        <div class="menu-section">
            <div class="menu-section-title">Settings</div>
            <a href="{{ route('admin.settings.index') }}" class="menu-item"><i>⚙️</i> <span>Settings</span></a>
        </div>
        @endif
    @endif

    {{-- 6. CUSTOMER SUPPORT (Independent Privileges) --}}
@if($canViewSupportSection && !$u->isAdmin() && !$u->isCustomerSupport() && $showSection('customer_support', true))
    <div class="collapsible-section">
        <div class="collapsible-header" onclick="toggleSection(this)">
            <span>Customer Support</span>
            <i class="toggle-icon">+</i>
        </div>
        <div class="collapsible-content">
            @if($canViewSupportCalls)
            <a href="{{ route('admin.customer-calls.index') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.index') ? 'active' : '' }}">
                <i>📞</i> <span>Customer Calls</span>
            </a>
            @endif
            @if($canViewSupportDashboard)
            <a href="{{ route('admin.customer-calls.dashboard') }}" class="menu-item {{ request()->routeIs('admin.customer-calls.dashboard') ? 'active' : '' }}">
                <i>📋</i> <span>Support Dashboard</span>
            </a>
            @endif
        </div>
    </div>
@endif
</div>
    </div>

    <!-- External Toggle Button -->
    <button class="sidebar-toggle-external" id="sidebarToggle" onclick="toggleSidebarCollapse()">
        <span id="toggle-icon">‹</span>
    </button>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <div>
                <button class="mobile-toggle" onclick="toggleSidebar()">&#9776;</button>
                <span class="page-title">@yield('page-title', __('app.dashboard'))</span>
            </div>
            <div class="header-user-section">
                <!-- Language Switcher -->
                <div class="language-switcher">
                    <select id="quick-language-switcher" onchange="changeLanguage(this.value)">
                        <option value="en" {{ app()->getLocale() === 'en' ? 'selected' : '' }}>🇺🇸 EN</option>
                        <option value="es" {{ app()->getLocale() === 'es' ? 'selected' : '' }}>🇪🇸 ES</option>
                        <option value="fr" {{ app()->getLocale() === 'fr' ? 'selected' : '' }}>🇫🇷 FR</option>
                        <option value="de" {{ app()->getLocale() === 'de' ? 'selected' : '' }}>🇩🇪 DE</option>
                        <option value="ar" {{ app()->getLocale() === 'ar' ? 'selected' : '' }}>🇸🇦 AR</option>
                    </select>
                </div>

                <!-- Notification Icon -->
                <button class="notification-icon" onclick="toggleNotifications()">
                    🔔
                    <span class="notification-badge">3</span>
                </button>

                <!-- User Dropdown -->
                <div class="user-dropdown" id="userDropdown">
                    <div class="user-dropdown-toggle" onclick="toggleUserDropdown()">
                        <div class="user-avatar-small">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="user-info-text">
                            <div class="user-name-small">{{ Auth::user()->name }}</div>
                            <div class="user-role-small">
                                @if(Auth::user()->isMasterAdmin())
                                    Master Admin
                                @else
                                    {{ ucfirst(Auth::user()->role) }}
                                @endif
                            </div>
                        </div>
                        <div class="dropdown-arrow">▼</div>
                    </div>

                    <div class="user-dropdown-menu">
                        <div class="dropdown-header">
                            <div class="dropdown-avatar">
                                {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                            </div>
                            <div class="dropdown-name">{{ Auth::user()->name }}</div>
                            <div class="dropdown-role">
                                @if(Auth::user()->isMasterAdmin())
                                    Master Administrator
                                @else
                                    {{ ucfirst(Auth::user()->role) }} - {{ Auth::user()->company->name ?? 'No Company' }}
                                @endif
                            </div>
                        </div>

                        <div class="dropdown-menu-items">
                            @if(Auth::user()->isAdmin())
                            <a href="{{ route('admin.company-info.index') }}" class="dropdown-item">
                                <i>🏢</i> Company Info
                            </a>
                            @endif
<a href="{{ route('admin.admin.profile-settings.index') }}" class="dropdown-item">
                                <i>👤</i> Profile Settings
                            </a>  
                            <a href="#" class="dropdown-item">
                                <i>🔔</i> Notifications
                            </a>
                            <a href="#" class="dropdown-item">
                                <i>❓</i> Help & Support
                            </a>
                        </div>

                        <div class="dropdown-logout">
                            <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                                @csrf
                                <button type="submit" class="logout-btn-dropdown">
                                    🚪 {{ __('app.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            @if(session('success'))
                <div class="alert alert-success">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <strong>Please fix the following errors:</strong>
                    <ul style="margin: 10px 0 0 20px;">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('active');
        }

        function toggleSidebarCollapse() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const toggleIcon = document.getElementById('toggle-icon');

            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');

            // Update toggle icon and save state
            if (sidebar.classList.contains('collapsed')) {
                toggleIcon.textContent = '›';
                localStorage.setItem('sidebarCollapsed', 'true');
            } else {
                toggleIcon.textContent = '‹';
                localStorage.setItem('sidebarCollapsed', 'false');
            }
        }

        function toggleUserDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('active');
        }

        // Language switching function
        function changeLanguage(language) {
            // Send AJAX request to update language
            fetch('/admin/settings/display', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    language: language,
                    timezone: '{{ Auth::user()->timezone ?? "UTC" }}',
                    date_format: '{{ Auth::user()->date_format ?? "Y-m-d" }}',
                    time_format: '{{ Auth::user()->time_format ?? "H:i:s" }}'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Reload the page to apply the new language
                    window.location.reload();
                } else {
                    console.error('Failed to change language:', data.message);
                }
            })
            .catch(error => {
                console.error('Error changing language:', error);
            });
        }

        function toggleNotifications() {
            // Add notification functionality here
            alert('Notifications feature coming soon!');
        }

        // Restore sidebar state on page load
        function restoreSidebarState() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('main-content');
            const toggleIcon = document.getElementById('toggle-icon');
            const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';

            if (isCollapsed) {
                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
                toggleIcon.textContent = '›';
            } else {
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
                toggleIcon.textContent = '‹';
            }
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const toggle = document.querySelector('.mobile-toggle');
            const userDropdown = document.getElementById('userDropdown');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(event.target) &&
                !toggle.contains(event.target)) {
                sidebar.classList.remove('active');
            }

            // Close user dropdown when clicking outside
            if (!userDropdown.contains(event.target)) {
                userDropdown.classList.remove('active');
            }
        });

        // Initialize sidebar state when page loads
        document.addEventListener('DOMContentLoaded', function() {
            restoreSidebarState();

            // Add tooltips for collapsed sidebar
            const menuItems = document.querySelectorAll('.menu-item');
            menuItems.forEach(item => {
                const span = item.querySelector('span');
                if (span) {
                    item.setAttribute('title', span.textContent);
                }
            });
        });

        // Also restore state when page becomes visible (for browser back/forward)
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                restoreSidebarState();
            }
        });

        // Collapsible section functionality
        function toggleSection(header) {
            const content = header.nextElementSibling;
            const icon = header.querySelector('.toggle-icon');

            header.classList.toggle('active');
            content.classList.toggle('active');

            if (content.classList.contains('active')) {
                icon.textContent = '−';
            } else {
                icon.textContent = '+';
            }
        }

        // Search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('sidebarSearch');
            const menuItems = document.querySelectorAll('.menu-item');

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();

                    menuItems.forEach(item => {
                        const text = item.textContent.toLowerCase();
                        const parent = item.closest('.collapsible-content, .menu-section-content');

                        if (text.includes(searchTerm)) {
                            item.style.display = 'flex';
                            // Show parent section if item matches
                            if (parent && parent.classList.contains('collapsible-content')) {
                                parent.classList.add('active');
                                const header = parent.previousElementSibling;
                                if (header) {
                                    header.classList.add('active');
                                    const icon = header.querySelector('.toggle-icon');
                                    if (icon) icon.textContent = '−';
                                }
                            }
                        } else {
                            item.style.display = 'none';
                        }
                    });

                    // If search is empty, reset all sections
                    if (searchTerm === '') {
                        menuItems.forEach(item => {
                            item.style.display = 'flex';
                        });
                        // Close all collapsible sections
                        document.querySelectorAll('.collapsible-content.active').forEach(content => {
                            content.classList.remove('active');
                            const header = content.previousElementSibling;
                            if (header) {
                                header.classList.remove('active');
                                const icon = header.querySelector('.toggle-icon');
                                if (icon) icon.textContent = '+';
                            }
                        });
                    }
                });
            }
        });
    </script>

    <!-- Global jQuery + small helpers for legacy views (Select2, simple modals/collapse) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        (function($){
            // Simple modal polyfill for $(el).modal('show'|'hide')
            if (!$.fn.modal) {
                $.fn.modal = function(action){
                    return this.each(function(){
                        if (action === 'show') { this.classList.add('show'); this.style.display = 'block'; document.body.classList.add('modal-open'); }
                        if (action === 'hide') { this.classList.remove('show'); this.style.display = 'none'; document.body.classList.remove('modal-open'); }
                    });
                };
            }
            // Dismiss modal buttons
            $(document).on('click','[data-dismiss="modal"]', function(){
                $(this).closest('.modal').modal('hide');
            });
            // Simple collapse toggle handler (data-toggle="collapse" data-target="#id")
            $(document).on('click','[data-toggle="collapse"]', function(){
                var target = $(this).data('target');
                var $t = $(target);
                var expanded = $(this).attr('aria-expanded') === 'true';
                $(this).attr('aria-expanded', expanded ? 'false' : 'true');
                $t.toggleClass('show', !expanded);
            });
        })(jQuery);
    </script>

    @yield('scripts')
    @stack('scripts')


</body>
</html>
