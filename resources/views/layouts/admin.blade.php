<!DOCTYPE html>
<html lang="{{ $currentLocale ?? 'en' }}" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Dashboard')) — Aasthavani ({{ __('Control Center') }})</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">

    <!-- Font Awesome 6 Local & CDN Fallback -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Centralized Design System -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <!-- Fonts: Inter (UI) & Manrope (Headings) with Indic Fallbacks -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Manrope:wght@500;600;700;800&family=Mukta+Vaani:wght@400;500;600;700;800&family=Noto+Sans+Gujarati:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Tiro+Devanagari+Hindi:ital@0;1&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 Icons -->

    <!-- Theme Initialization Script to prevent flicker (Light Mode Default) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('aasthavani_admin_theme') || 'light';
            document.documentElement.className = savedTheme;
        })();
    </script>

    <style>
        /* === Clean SaaS Dual Theme CSS Variables === */
        html.dark {
            --bg-canvas: #0B0D12;
            --bg-sidebar: #0F1218;
            --bg-topbar: rgba(11, 13, 18, 0.92);
            --bg-card: #141821;
            --bg-card-hover: #191E29;
            --bg-input: #0F1218;
            --border-subtle: #222734;
            --border-card: #222734;
            --border-gold: rgba(245, 158, 11, 0.35);
            --text-heading: #F8FAFC;
            --text-body: #CBD5E1;
            --text-sub: #94A3B8;
            --text-muted: #64748B;
            --table-th-bg: #10141C;
            --table-hover: #181D27;
            --card-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
            --gold-primary: #F59E0B;
            --gold-light: #FDE68A;
            --gold-dark: #D97706;
            --gold-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            --header-gradient: none;
            --banner-bg: #141821;
        }

        html.light {
            --bg-canvas: #F4F6F9;
            --bg-sidebar: #FFFFFF;
            --bg-topbar: rgba(255, 255, 255, 0.94);
            --bg-card: #FFFFFF;
            --bg-card-hover: #F8FAFC;
            --bg-input: #FFFFFF;
            --border-subtle: #E2E8F0;
            --border-card: #E2E8F0;
            --border-gold: rgba(217, 119, 6, 0.35);
            --text-heading: #0F172A;
            --text-body: #334155;
            --text-sub: #64748B;
            --text-muted: #94A3B8;
            --table-th-bg: #F8FAFC;
            --table-hover: #F8FAFC;
            --card-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
            --gold-primary: #D97706;
            --gold-light: #B45309;
            --gold-dark: #92400E;
            --gold-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            --header-gradient: none;
            --banner-bg: #FFFFFF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }

        /* Language-specific typography fonts: UI (Inter) vs Headings (Manrope) with Indic script fallbacks */
        html[lang="gu"] body, html[lang="gu"] input, html[lang="gu"] button, html[lang="gu"] select, html[lang="gu"] textarea, html[lang="gu"] table, html[lang="gu"] p, html[lang="gu"] span:not([class*="fa-"]), html[lang="gu"] a, html[lang="gu"] label {
            font-family: 'Inter', 'Noto Sans Gujarati', 'Mukta Vaani', sans-serif;
        }
        html[lang="gu"] h1, html[lang="gu"] h2, html[lang="gu"] h3, html[lang="gu"] h4, html[lang="gu"] h5, html[lang="gu"] h6, html[lang="gu"] .admin-brand-text h3, html[lang="gu"] .topbar-page-title, html[lang="gu"] .admin-modal-title {
            font-family: 'Manrope', 'Noto Sans Gujarati', 'Mukta Vaani', sans-serif;
            letter-spacing: -0.02em;
        }

        html[lang="hi"] body, html[lang="hi"] input, html[lang="hi"] button, html[lang="hi"] select, html[lang="hi"] textarea, html[lang="hi"] table, html[lang="hi"] p, html[lang="hi"] span:not([class*="fa-"]), html[lang="hi"] a, html[lang="hi"] label {
            font-family: 'Inter', 'Tiro Devanagari Hindi', 'Poppins', sans-serif;
        }
        html[lang="hi"] h1, html[lang="hi"] h2, html[lang="hi"] h3, html[lang="hi"] h4, html[lang="hi"] h5, html[lang="hi"] h6, html[lang="hi"] .admin-brand-text h3, html[lang="hi"] .topbar-page-title, html[lang="hi"] .admin-modal-title {
            font-family: 'Manrope', 'Tiro Devanagari Hindi', 'Poppins', sans-serif;
            letter-spacing: -0.02em;
        }

        html[lang="en"] body, html[lang="en"] input, html[lang="en"] button, html[lang="en"] select, html[lang="en"] textarea, html[lang="en"] table, html[lang="en"] p, html[lang="en"] span:not([class*="fa-"]), html[lang="en"] a, html[lang="en"] label {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        html[lang="en"] h1, html[lang="en"] h2, html[lang="en"] h3, html[lang="en"] h4, html[lang="en"] h5, html[lang="en"] h6, html[lang="en"] .admin-brand-text h3, html[lang="en"] .topbar-page-title, html[lang="en"] .admin-modal-title {
            font-family: 'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            letter-spacing: -0.02em;
        }

        /* Essential Font Awesome Icon Family Protection - Ensures 100% visible glyphs */
        .fa, .fa-solid, .fa-regular, .fa-brands, .fas, .far, .fab, i[class*="fa-"], span[class*="fa-"] {
            font-family: "Font Awesome 6 Free", "Font Awesome 6 Brands" !important;
            font-style: normal !important;
            font-variant: normal !important;
            text-rendering: auto !important;
            line-height: 1 !important;
            -webkit-font-smoothing: antialiased;
            display: inline-block;
        }

        .fa-brands, i[class*="fa-brands"] {
            font-family: "Font Awesome 6 Brands" !important;
        }

        /* Font Awesome icon styling in admin */
        .admin-nav-link i.fa-solid,
        .admin-nav-link i.fa-brands,
        .admin-nav-link i.fa-regular {
            width: 18px;
            text-align: center;
            font-size: 0.95rem;
            color: var(--text-muted);
            transition: color 0.2s, transform 0.2s;
        }

        .admin-nav-item.active .admin-nav-link i,
        .admin-nav-link:hover i {
            color: var(--gold-primary);
        }

        /* Language Dropdown Component */
        .lang-dropdown-wrapper {
            position: relative;
            display: inline-block;
        }

        .lang-selector-btn {
            background: var(--bg-card);
            border: 1px solid var(--border-gold);
            color: var(--text-heading);
            padding: 0.38rem 0.75rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.2s ease;
        }

        .lang-selector-btn:hover {
            border-color: var(--gold-primary);
            box-shadow: 0 0 10px rgba(245, 158, 11, 0.25);
        }

        .lang-dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            background: var(--bg-card);
            border: 1px solid var(--border-gold);
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5);
            padding: 0.4rem;
            min-width: 170px;
            z-index: 6000;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .lang-dropdown-menu.show {
            display: block;
            animation: fadeInMenu 0.18s ease;
        }

        @keyframes fadeInMenu {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .lang-dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.48rem 0.75rem;
            font-size: 0.8rem;
            color: var(--text-body);
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.15s;
            font-weight: 500;
        }

        .lang-dropdown-item:hover, .lang-dropdown-item.active {
            background: rgba(245, 158, 11, 0.15);
            color: var(--gold-primary);
            font-weight: 700;
        }

        body {
            background-color: var(--bg-canvas);
            color: var(--text-body);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
            background-image: var(--header-gradient);
            font-size: 13.5px;
            transition: background-color 0.25s, color 0.25s;
        }

        /* Compact Custom Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: var(--bg-canvas); }
        ::-webkit-scrollbar-thumb { background: rgba(245, 158, 11, 0.25); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(245, 158, 11, 0.5); }

        /* Sleek Clean Sidebar */
        aside {
            width: 252px;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-subtle);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 100;
            flex-shrink: 0;
            transition: background 0.2s, border-color 0.2s;
        }

        .admin-brand-header {
            padding: 0.9rem 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            border-bottom: 1px solid var(--border-subtle);
            text-decoration: none;
            color: var(--text-heading);
        }

        .admin-brand-icon {
            width: 36px;
            height: 36px;
            background: var(--gold-gradient);
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            font-weight: 900;
            color: #0E0800;
            box-shadow: 0 3px 12px rgba(245, 158, 11, 0.35);
            flex-shrink: 0;
        }

        .admin-brand-text h3 {
            font-family: var(--font-heading);
            font-size: 0.95rem;
            font-weight: 800;
            letter-spacing: -0.01em;
            color: var(--text-heading);
            line-height: 1.2;
        }

        .admin-brand-text span {
            font-family: var(--font-ui);
            font-size: 0.62rem;
            color: var(--gold-primary);
            letter-spacing: 1.5px;
            text-transform: uppercase;
            font-weight: 700;
            display: block;
        }

        /* Sidebar Menu Groups - Compact Height */
        .admin-sidebar-menu {
            padding: 0.8rem 0.65rem;
            list-style: none;
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }

        .menu-category-title {
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 0.6rem 0.6rem 0.25rem 0.6rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .admin-nav-item {
            list-style: none;
        }

        .admin-nav-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.52rem 0.85rem;
            color: var(--text-sub);
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 500;
            transition: background 0.15s, color 0.15s;
            position: relative;
        }

        .admin-nav-link:hover {
            background: var(--bg-card-hover);
            color: var(--text-heading);
        }

        .admin-nav-item.active .admin-nav-link {
            background: rgba(245, 158, 11, 0.12);
            color: var(--gold-primary);
            font-weight: 600;
            box-shadow: inset 3px 0 0 var(--gold-primary);
        }

        .admin-nav-link svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
            color: var(--text-muted);
            transition: color 0.18s;
        }

        .admin-nav-link:hover svg,
        .admin-nav-item.active .admin-nav-link svg {
            color: var(--gold-primary);
        }

        .admin-sidebar-footer {
            padding: 0.8rem 0.9rem;
            border-top: 1px solid var(--border-subtle);
            background: var(--bg-sidebar);
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        /* Workspace & Topbar */
        .admin-workspace {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .admin-topbar-bar {
            height: 60px;
            background: var(--bg-topbar);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 50;
            transition: background 0.2s, border-color 0.2s;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }

        .topbar-page-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: 0.1px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .live-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.25);
            color: #10B981;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
        }

        .live-dot {
            width: 6px;
            height: 6px;
            background: #10B981;
            border-radius: 50%;
            box-shadow: 0 0 6px #10B981;
            animation: pulse-dot 2s infinite;
        }

        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.4; transform: scale(0.8); }
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .admin-avatar-pill {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.25rem 0.5rem 0.25rem 0.75rem;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 9999px;
            transition: border-color 0.2s;
        }

        .admin-avatar-pill:hover {
            border-color: var(--border-gold);
        }

        .admin-avatar-img {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1.5px solid var(--gold-primary);
            object-fit: cover;
        }

        /* Content Canvas - Full Fluid Width with Crisp 24px Gutters */
        .admin-body-content {
            padding: 1.25rem 1.5rem 2rem;
            flex: 1;
            width: 100%;
            max-width: none;
            margin: 0;
        }

        /* Clean SaaS Surface Cards */
        .glass-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 12px;
            padding: 1.4rem 1.6rem;
            box-shadow: var(--card-shadow);
            transition: border-color 0.2s ease;
        }

        .glass-card:hover {
            border-color: var(--border-subtle);
        }

        /* Clean Metric KPI Card */
        .metric-card-pro {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            position: relative;
            overflow: hidden;
            transition: border-color 0.2s ease, transform 0.2s ease;
            box-shadow: var(--card-shadow);
            font-variant-numeric: tabular-nums;
        }

        .metric-card-pro:hover {
            transform: translateY(-1px);
            border-color: var(--border-gold);
        }

        .metric-card-pro::before {
            display: none;
        }

        /* Clean SaaS Tables */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
            font-size: 0.84rem;
            font-variant-numeric: tabular-nums;
        }

        .data-table th {
            padding: 0.78rem 1rem;
            background: var(--table-th-bg);
            color: var(--text-muted);
            font-weight: 600;
            border-bottom: 1px solid var(--border-subtle);
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.05em;
            white-space: nowrap;
        }

        .data-table td {
            padding: 0.88rem 1rem;
            border-bottom: 1px solid var(--border-subtle);
            color: var(--text-body);
            vertical-align: middle;
            transition: background 0.12s;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        .data-table tbody tr:hover td {
            background: var(--table-hover);
        }

        /* Clean Laravel Pagination inside Admin */
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        nav[role="navigation"] p {
            font-size: 0.78rem;
            color: var(--text-muted);
        }
        nav[role="navigation"] svg {
            width: 15px;
            height: 15px;
        }
        nav[role="navigation"] a,
        nav[role="navigation"] span[aria-current="page"] span,
        nav[role="navigation"] span[aria-disabled="true"] span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 0.65rem;
            border-radius: 7px;
            font-size: 0.78rem;
            font-weight: 600;
            border: 1px solid var(--border-subtle);
            background: var(--bg-card);
            color: var(--text-body);
            text-decoration: none;
            margin: 0 2px;
        }
        nav[role="navigation"] a:hover {
            border-color: var(--gold-primary);
            color: var(--gold-primary);
        }
        nav[role="navigation"] span[aria-current="page"] span {
            background: var(--gold-primary);
            border-color: var(--gold-primary);
            color: #0B0D12;
            font-weight: 700;
        }

        /* Reusable Buttons - Compact */
        .btn-gold {
            background: var(--gold-gradient);
            color: #0E0800;
            padding: 0.48rem 1.1rem;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.82rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            box-shadow: 0 3px 12px rgba(245, 158, 11, 0.28);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-gold:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 16px rgba(245, 158, 11, 0.45);
            color: #000000;
        }

        .btn-outline-sm {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            color: var(--text-body);
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: all 0.18s;
        }

        .btn-outline-sm:hover {
            border-color: var(--gold-primary);
            color: var(--text-heading);
            background: rgba(245, 158, 11, 0.08);
        }

        .btn-icon-sm {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            color: var(--text-sub);
            cursor: pointer;
            transition: all 0.18s;
            text-decoration: none;
        }

        .btn-icon-sm:hover {
            background: rgba(245, 158, 11, 0.12);
            border-color: var(--gold-primary);
            color: var(--text-heading);
        }

        /* Status Pills */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .status-active {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10B981;
        }

        .status-warning {
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: #D97706;
        }

        html.dark .status-warning {
            color: #FBBF24;
        }

        .status-danger {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #EF4444;
        }

        .status-info {
            background: rgba(59, 130, 246, 0.12);
            border: 1px solid rgba(59, 130, 246, 0.3);
            color: #3B82F6;
        }

        /* Form Inputs & Controls - Compact Enterprise Standard */
        .admin-form-group {
            margin-bottom: 0.95rem;
        }

        .admin-label {
            display: block;
            font-size: 0.8rem;
            color: var(--text-sub);
            margin-bottom: 0.35rem;
            font-weight: 600;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="number"],
        input[type="url"],
        input[type="search"],
        select,
        textarea {
            width: 100%;
            background: var(--bg-input);
            border: 1px solid var(--border-card);
            border-radius: 8px;
            color: var(--text-heading);
            padding: 0.52rem 0.85rem;
            font-size: 0.83rem;
            outline: none;
            transition: all 0.18s ease;
            font-family: inherit;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--gold-primary);
            box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.15);
        }

        input::placeholder, textarea::placeholder {
            color: var(--text-muted);
        }

        select option {
            background: var(--bg-sidebar);
            color: var(--text-heading);
        }

        .gold-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.18rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: rgba(245, 158, 11, 0.14);
            border: 1px solid var(--border-gold);
            color: var(--gold-primary);
            font-variant-numeric: tabular-nums;
        }

        .page-title-lg {
            font-family: var(--font-heading, 'Manrope', sans-serif);
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: -0.02em;
            line-height: 1.25;
        }

        .page-subtitle {
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
            line-height: 1.45;
        }

        .section-title-md {
            font-family: var(--font-heading, 'Manrope', sans-serif);
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--text-heading);
            letter-spacing: -0.015em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .empty-state-box {
            text-align: center;
            padding: 2.75rem 1.25rem;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Light Mode Specific Overrides for high-contrast clarity */
        html.light strong[style*="color: white"],
        html.light strong[style*="color:white"],
        html.light h2[style*="color: white"],
        html.light h2[style*="color:white"],
        html.light h3[style*="color: white"],
        html.light h3[style*="color:white"],
        html.light div[style*="color: white"],
        html.light div[style*="color:white"],
        html.light span[style*="color: white"],
        html.light span[style*="color:white"],
        html.light td[style*="color: white"],
        html.light td[style*="color:white"],
        html.light p[style*="color: white"],
        html.light p[style*="color:white"] {
            color: var(--text-heading) !important;
        }

        html.light label[style*="color: #CBD5E1"],
        html.light label[style*="color:#CBD5E1"],
        html.light label[style*="color: #cbd5e1"] {
            color: var(--text-sub) !important;
        }

        html.light input:not([type="submit"]):not([type="button"]):not([type="checkbox"]):not([type="radio"]),
        html.light select,
        html.light textarea {
            background: #FFFFFF !important;
            color: #0F172A !important;
            border-color: #CBD5E1 !important;
        }

        html.light input::placeholder,
        html.light textarea::placeholder {
            color: #94A3B8 !important;
        }

        html.light select option {
            background: #FFFFFF !important;
            color: #0F172A !important;
        }

        /* Compact Alerts */
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10B981;
            padding: 0.78rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.84rem;
            font-weight: 600;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.32);
            color: #F87171;
            padding: 0.78rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: flex-start;
            gap: 0.6rem;
            font-size: 0.84rem;
            font-weight: 600;
        }

        .btn-danger-sm {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #F87171;
            padding: 0.42rem 0.9rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.18s;
        }

        .btn-danger-sm:hover {
            background: rgba(239, 68, 68, 0.22);
            border-color: #EF4444;
            color: #FCA5A5;
        }

        .btn-success-sm {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #34D399;
            padding: 0.42rem 0.9rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: all 0.18s;
        }

        .btn-success-sm:hover {
            background: rgba(16, 185, 129, 0.22);
            border-color: #10B981;
            color: #6EE7B7;
        }

        .admin-form-group {
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            margin-bottom: 1rem;
        }

        .admin-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-sub);
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .admin-control {
            width: 100%;
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            border-radius: 9px;
            padding: 0.6rem 0.85rem;
            color: var(--text-heading);
            font-size: 0.85rem;
            outline: none;
            transition: border-color 0.18s, box-shadow 0.18s;
        }

        .admin-control:focus {
            border-color: var(--gold-primary);
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.14);
        }

        /* Thin custom scrollbars for sidebar & tables */
        .admin-sidebar-menu::-webkit-scrollbar {
            width: 4px;
        }
        .admin-sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(245, 158, 11, 0.2);
            border-radius: 999px;
        }

        /* Responsive Table Container */
        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Enterprise SaaS Modals */
        .admin-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.76);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            z-index: 5000;
            align-items: center;
            justify-content: center;
            padding: 1.2rem;
            opacity: 0;
            transition: opacity 0.22s ease;
        }

        .admin-modal-backdrop.active {
            display: flex;
            opacity: 1;
        }

        .admin-modal-dialog {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 14px;
            width: 100%;
            max-width: 640px;
            max-height: 88vh;
            overflow-y: auto;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.55);
            transform: scale(0.97);
            transition: transform 0.18s ease;
            display: flex;
            flex-direction: column;
        }

        .admin-modal-backdrop.active .admin-modal-dialog {
            transform: scale(1);
        }

        .admin-modal-header {
            padding: 1.15rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border-subtle);
        }

        .admin-modal-title {
            font-family: var(--font-heading);
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--text-heading);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .admin-modal-body {
            padding: 1.4rem;
            overflow-y: auto;
        }

        .admin-modal-footer {
            padding: 1rem 1.4rem;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            border-top: 1px solid var(--border-subtle);
            background: rgba(0, 0, 0, 0.08);
        }

        /* Action Buttons on Data Tables */
        .table-action-group {
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid var(--border-subtle);
            background: rgba(255, 255, 255, 0.04);
            color: var(--text-sub);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            text-decoration: none;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .action-btn-view:hover {
            background: rgba(59, 130, 246, 0.15);
            border-color: rgba(59, 130, 246, 0.4);
            color: #60A5FA;
        }

        .action-btn-edit:hover {
            background: rgba(245, 158, 11, 0.15);
            border-color: rgba(245, 158, 11, 0.4);
            color: var(--gold-primary);
        }

        .action-btn-delete:hover {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.4);
            color: #EF4444;
        }

        .action-btn-play:hover {
            background: rgba(16, 185, 129, 0.15);
            border-color: rgba(16, 185, 129, 0.4);
            color: #34D399;
        }

        .action-btn svg {
            width: 15px;
            height: 15px;
        }

        /* Top Toolbar on Index Pages */
        .table-top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.2rem;
        }

        .table-search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .table-search-box input {
            padding-left: 2.3rem;
            width: 260px;
        }

        .table-search-box svg,
        .table-search-box i {
            position: absolute;
            left: 0.85rem;
            color: var(--text-muted);
            width: 15px;
            height: 15px;
            font-size: 0.82rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }

        .admin-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.2rem;
            margin-bottom: 1.2rem;
        }

        /* Responsive Grids */
        .admin-split-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.4rem;
            align-items: start;
        }

        .dashboard-dual-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.9rem;
            margin-bottom: 1.4rem;
        }

        .kpi-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.4rem;
        }

        .kpi-grid-5 {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        @media (max-width: 1180px) {
            .kpi-grid-4, .kpi-grid-5 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 540px) {
            .kpi-grid-4, .kpi-grid-5 {
                grid-template-columns: 1fr;
            }
        }

        /* Mobile Hamburger & Backdrop */
        .admin-hamburger-btn {
            display: none;
        }

        .admin-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            z-index: 1050;
            opacity: 0;
            transition: opacity 0.25s ease;
        }

        .admin-sidebar-backdrop.active {
            display: block;
            opacity: 1;
        }

        /* Multi-Device Responsive Breakpoints */
        @media (max-width: 1200px) {
            .kpi-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 1024px) {
            aside {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                transform: translateX(-100%);
                transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1);
                z-index: 1100;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.5);
            }

            aside.sidebar-open {
                transform: translateX(0);
            }

            .admin-hamburger-btn {
                display: inline-flex;
            }

            .admin-topbar-bar {
                padding: 0 1.1rem;
            }

            .admin-body-content {
                padding: 1.1rem;
            }

            .admin-split-grid {
                grid-template-columns: 1fr;
                gap: 1.25rem;
            }

            .dashboard-dual-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            body {
                font-size: 13px;
            }

            .admin-form-row {
                grid-template-columns: 1fr;
                gap: 0.85rem;
            }

            .kpi-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }

            .admin-topbar-bar {
                height: 52px;
                padding: 0 0.8rem;
            }

            .topbar-page-title {
                font-size: 0.92rem;
            }

            .live-status-pill {
                display: none;
            }

            .topbar-right {
                gap: 0.4rem;
            }

            .admin-avatar-pill {
                padding: 0.15rem 0.35rem 0.15rem 0.5rem;
            }

            .admin-avatar-pill div div:last-child {
                display: none;
            }

            .admin-body-content {
                padding: 0.8rem 0.65rem;
            }

            .glass-card {
                padding: 1rem;
                border-radius: 12px;
            }
        }

        @media (max-width: 480px) {
            .kpi-grid {
                grid-template-columns: 1fr;
            }

            .admin-brand-text h3 {
                font-size: 0.85rem;
            }
        }
    </style>
    @yield('styles')
</head>
<body>

    <!-- Backdrop for Mobile Sidebar -->
    <div id="adminSidebarBackdrop" onclick="toggleMobileSidebar()" class="admin-sidebar-backdrop"></div>

    <!-- Enterprise Compact Sidebar (240px) -->
    <aside id="adminSidebar">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand-header">
            <img src="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}" alt="Aasthavani Logo" class="admin-brand-icon" style="object-fit: cover; padding: 0; border: 1px solid rgba(245, 158, 11, 0.35);">
            <div class="admin-brand-text">
                <h3>AASTHAVANI</h3>
                <span>CONTROL CENTER</span>
            </div>
        </a>

        <ul class="admin-sidebar-menu">
            <!-- Core Group -->
            <div class="menu-category-title">
                <span>{{ __('Core Control') }}</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <a href="{{ route('admin.dashboard') }}" class="admin-nav-link">
                    <i class="fa-solid fa-chart-pie"></i> {{ __('Dashboard') }}
                </a>
            </li>

            <!-- Content Group -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>{{ __('Content Management') }}</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.media*') ? 'active' : '' }}">
                <a href="{{ route('admin.media') }}" class="admin-nav-link">
                    <i class="fa-solid fa-photo-film"></i> Media Library
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
                <a href="{{ route('admin.categories') }}" class="admin-nav-link">
                    <i class="fa-solid fa-folder-tree"></i> {{ __('Categories') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.series*') ? 'active' : '' }}">
                <a href="{{ route('admin.series') }}" class="admin-nav-link">
                    <i class="fa-solid fa-film"></i> {{ __('Series') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.episodes*') ? 'active' : '' }}">
                <a href="{{ route('admin.episodes') }}" class="admin-nav-link">
                    <i class="fa-solid fa-video"></i> {{ __('Episodes') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.audio*') ? 'active' : '' }}">
                <a href="{{ route('admin.audio') }}" class="admin-nav-link">
                    <i class="fa-solid fa-music"></i> {{ __('Audio') }}
                </a>
            </li>

            <!-- Collections & Artists -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>Collections &amp; Artists</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.artists*') ? 'active' : '' }}">
                <a href="{{ route('admin.artists') }}" class="admin-nav-link">
                    <i class="fa-solid fa-microphone-lines"></i> {{ __('Artists') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.albums*') ? 'active' : '' }}">
                <a href="{{ route('admin.albums') }}" class="admin-nav-link">
                    <i class="fa-solid fa-compact-disc"></i> {{ __('Albums') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.playlists*') ? 'active' : '' }}">
                <a href="{{ route('admin.playlists') }}" class="admin-nav-link">
                    <i class="fa-solid fa-list-ul"></i> {{ __('Playlists') }}
                </a>
            </li>

            <!-- Devotional Features -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>Devotional Features</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.live_streams*') ? 'active' : '' }}">
                <a href="{{ route('admin.live_streams') }}" class="admin-nav-link">
                    <i class="fa-solid fa-tower-broadcast"></i> {{ __('Live Aarti') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.wallpapers*') ? 'active' : '' }}">
                <a href="{{ route('admin.wallpapers') }}" class="admin-nav-link">
                    <i class="fa-solid fa-images"></i> Wallpapers
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.ringtones*') ? 'active' : '' }}">
                <a href="{{ route('admin.ringtones') }}" class="admin-nav-link">
                    <i class="fa-solid fa-bell"></i> Ringtones
                </a>
            </li>

            <!-- Finance & Users -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>{{ __('Users & Subscriptions') }}</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
                <a href="{{ route('admin.users') }}" class="admin-nav-link">
                    <i class="fa-solid fa-users"></i> {{ __('Users') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.subscriptions*') ? 'active' : '' }}">
                <a href="{{ route('admin.subscriptions') }}" class="admin-nav-link">
                    <i class="fa-solid fa-crown"></i> {{ __('Subscriptions') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.plans*') ? 'active' : '' }}">
                <a href="{{ route('admin.plans') }}" class="admin-nav-link">
                    <i class="fa-solid fa-gem"></i> {{ __('Plans') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.payments*') ? 'active' : '' }}">
                <a href="{{ route('admin.payments') }}" class="admin-nav-link">
                    <i class="fa-solid fa-credit-card"></i> {{ __('Payments') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.webhooks*') ? 'active' : '' }}">
                <a href="{{ route('admin.webhooks') }}" class="admin-nav-link">
                    <i class="fa-solid fa-bolt"></i> Webhooks &amp; Simulator
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.support_tickets*') ? 'active' : '' }}">
                <a href="{{ route('admin.support_tickets') }}" class="admin-nav-link">
                    <i class="fa-solid fa-life-ring"></i> Support Tickets
                </a>
            </li>

            <!-- Legal & Compliance Group -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>Legal &amp; Compliance</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.legal_pages') ? 'active' : '' }}">
                <a href="{{ route('admin.legal_pages') }}" class="admin-nav-link">
                    <i class="fa-solid fa-building-shield"></i> Legal Identity
                </a>
            </li>
            @foreach([
                'about-us' => ['About Us', 'fa-circle-info'],
                'privacy-policy' => ['Privacy Policy', 'fa-user-shield'],
                'terms-conditions' => ['Terms & Conditions', 'fa-scale-balanced'],
                'refund-policy' => ['Refund Policy', 'fa-hand-holding-dollar'],
                'cancellation-policy' => ['Cancellation Policy', 'fa-ban'],
                'delivery-policy' => ['Delivery Policy', 'fa-bolt'],
                'subscription-terms' => ['Subscription Terms', 'fa-repeat'],
                'grievance-redressal' => ['Grievance Redressal', 'fa-gavel'],
                'contact-us' => ['Contact Us', 'fa-envelope'],
                'cookie-policy' => ['Cookie Policy', 'fa-cookie-bite'],
            ] as $legalSlug => [$legalLabel, $legalIcon])
                <li class="admin-nav-item {{ request()->is('admin/legal-pages/' . $legalSlug) ? 'active' : '' }}">
                    <a href="{{ route('admin.legal_pages.show', $legalSlug) }}" class="admin-nav-link">
                        <i class="fa-solid {{ $legalIcon }}"></i> {{ $legalLabel }}
                    </a>
                </li>
            @endforeach
            <li class="admin-nav-item {{ request()->routeIs('admin.grievances*') ? 'active' : '' }}">
                <a href="{{ route('admin.grievances') }}" class="admin-nav-link">
                    <i class="fa-solid fa-inbox"></i> Grievances Queue
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.compliance_report*') ? 'active' : '' }}">
                <a href="{{ route('admin.compliance_report') }}" class="admin-nav-link">
                    <i class="fa-solid fa-file-shield"></i> Compliance Report
                </a>
            </li>

            <!-- System Group -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>{{ __('System & Security') }}</span>
            </div>

            <li class="admin-nav-item {{ request()->routeIs('admin.security*') ? 'active' : '' }}">
                <a href="{{ route('admin.security') }}" class="admin-nav-link">
                    <i class="fa-solid fa-key"></i> 2FA Security
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
                <a href="{{ route('admin.settings') }}" class="admin-nav-link">
                    <i class="fa-solid fa-sliders"></i> {{ __('Settings') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.audit_logs*') ? 'active' : '' }}">
                <a href="{{ route('admin.audit_logs') }}" class="admin-nav-link">
                    <i class="fa-solid fa-shield-halved"></i> {{ __('Audit Logs') }}
                </a>
            </li>
        </ul>

        <div class="admin-sidebar-footer">
            <a href="{{ route('admin.security') }}" class="btn-outline-sm" style="justify-content: center; width: 100%; padding: 0.48rem;">
                <i class="fa-solid fa-shield-halved" style="font-size: 0.8rem;"></i> 2FA Security
            </a>
            <div style="font-size: 0.65rem; color: var(--text-muted); text-align: center; display: flex; align-items: center; justify-content: center; gap: 0.3rem;">
                <span class="live-dot" style="width: 5px; height: 5px;"></span>
                <span>v1.0.5 Pro · SSL Secure</span>
            </div>
        </div>
    </aside>

    <!-- Workspace -->
    <div class="admin-workspace">
        <header class="admin-topbar-bar">
            <div class="topbar-left">
                <!-- Hamburger Button for Mobile/Tablet Screens -->
                <button type="button" onclick="toggleMobileSidebar()" class="btn-icon-sm admin-hamburger-btn" title="Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <h4 class="topbar-page-title">
                    @yield('header_title', __('Dashboard'))
                </h4>
                <div class="live-status-pill">
                    <span class="live-dot"></span>
                    <span>{{ __('Server Active') }}</span>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Language Selector Dropdown (hidden — English default mode) -->
                <div class="lang-dropdown-wrapper" style="display: none;">
                    <button type="button" class="lang-selector-btn" onclick="toggleLangMenu(event)" title="{{ __('Language') }}">
                        <i class="fa-solid fa-language" style="color: var(--gold-primary); font-size: 0.95rem;"></i>
                        <span>{{ ($currentLocale ?? 'gu') === 'hi' ? 'हिन्दी' : (($currentLocale ?? 'gu') === 'en' ? 'English' : 'ગુજરાતી') }}</span>
                        <i class="fa-solid fa-chevron-down" style="font-size: 0.6rem; opacity: 0.7;"></i>
                    </button>
                    <div id="adminLangMenu" class="lang-dropdown-menu">
                        <a href="{{ route('locale.switch', 'gu') }}" class="lang-dropdown-item {{ ($currentLocale ?? 'gu') === 'gu' ? 'active' : '' }}">
                            <span class="lang-flag">🇮🇳</span> ગુજરાતી
                        </a>
                        <a href="{{ route('locale.switch', 'hi') }}" class="lang-dropdown-item {{ ($currentLocale ?? 'gu') === 'hi' ? 'active' : '' }}">
                            <span class="lang-flag">🇮🇳</span> हिन्दी
                        </a>
                        <a href="{{ route('locale.switch', 'en') }}" class="lang-dropdown-item {{ ($currentLocale ?? 'gu') === 'en' ? 'active' : '' }}">
                            <span class="lang-flag">🌐</span> English
                        </a>
                    </div>
                </div>

                <!-- Theme Toggle Button (Dark 🌙 / Light ☀️) -->
                <button type="button" id="themeToggleBtn" onclick="toggleAdminTheme()" class="btn-icon-sm" title="Theme">
                    <i class="fa-solid fa-sun" id="themeIcon"></i>
                </button>

                <a href="{{ route('admin.security') }}" class="btn-outline-sm" style="font-size: 0.76rem; padding: 0.38rem 0.75rem;">
                    <i class="fa-solid fa-shield-halved" style="font-size: 0.8rem;"></i> 2FA Security
                </a>

                <div class="admin-avatar-pill">
                    <img src="{{ \App\Support\MediaUrl::resolve(Auth::user()->avatar, 'images/art/artist-male.jpg') }}" alt="Admin Avatar" class="admin-avatar-img">
                    <div style="text-align: left;">
                        <div style="font-size: 0.8rem; font-weight: 800; color: var(--text-heading); line-height: 1.1;">{{ Auth::user()->name ?? 'Swami Mahant' }}</div>
                        <div style="font-size: 0.62rem; color: var(--gold-primary); text-transform: uppercase; font-weight: 700; letter-spacing: 0.4px;">
                            {{ Auth::user()->role ?? 'Super Admin' }}
                        </div>
                    </div>

                    <form action="{{ route('admin.logout') }}" method="POST" style="margin-left: 0.2rem;">
                        @csrf
                        <button type="submit" class="btn-icon-sm" title="{{ __('Logout') }}" style="border-radius: 50%; width: 26px; height: 26px;">
                            <i class="fa-solid fa-arrow-right-from-bracket" style="font-size: 0.78rem;"></i>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <div class="admin-body-content">
            @if(session('success'))
                <div class="alert-success">
                    <i class="fa-solid fa-circle-check" style="font-size: 1rem; flex-shrink: 0; color: #10B981;"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="alert-error">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 1rem; flex-shrink: 0; color: #EF4444; margin-top: 2px;"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert-error">
                    <i class="fa-solid fa-circle-exclamation" style="font-size: 1rem; flex-shrink: 0; color: #EF4444; margin-top: 2px;"></i>
                    <div>
                        <div style="margin-bottom: 0.2rem;">Please fix the following error(s):</div>
                        <ul style="margin-left: 1rem; font-weight: 500; font-size: 0.8rem;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </div>

    <!-- Global Media Picker Modal (Available across all Admin Catalog Pages) -->
    @if(!request()->routeIs('admin.media'))
    <div class="admin-modal-backdrop" id="globalMediaPickerModal" style="z-index: 6500;">
        <div class="admin-modal-dialog" style="max-width: 860px;">
            <div class="admin-modal-header">
                <h4 class="admin-modal-title">
                    <i class="fa-solid fa-photo-film" style="color: var(--gold-primary);"></i>
                    Select Media from Library
                </h4>
                <button type="button" onclick="closeModal('globalMediaPickerModal')" style="background: none; border: none; color: var(--text-muted); cursor: pointer;">
                    <i class="fa-solid fa-xmark" style="font-size: 1.2rem;"></i>
                </button>
            </div>
            <div class="admin-modal-body">
                <div style="display: flex; flex-wrap: wrap; gap: 0.6rem; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;" id="mediaPickerTabs">
                        <button type="button" class="btn-outline-sm" data-kind="all" onclick="setMediaPickerKind('all')">All</button>
                        <button type="button" class="btn-outline-sm" data-kind="image" onclick="setMediaPickerKind('image')">Images</button>
                        <button type="button" class="btn-outline-sm" data-kind="video" onclick="setMediaPickerKind('video')">Videos</button>
                        <button type="button" class="btn-outline-sm" data-kind="audio" onclick="setMediaPickerKind('audio')">Audio</button>
                    </div>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="text" id="mediaPickerSearch" class="admin-control" style="width: 210px;" placeholder="Search media..." oninput="loadMediaPickerItems()">
                        <label class="btn-gold" style="cursor: pointer; padding: 0.48rem 0.9rem; font-size: 0.78rem;">
                            <i class="fa-solid fa-upload"></i> Quick Upload
                            <input type="file" id="mediaPickerQuickUpload" accept="image/*,video/*,audio/*" style="display: none;" onchange="quickUploadMediaAsset(this)">
                        </label>
                    </div>
                </div>
                <div id="mediaPickerStatus" style="font-size: 0.78rem; color: var(--text-muted); margin-bottom: 0.7rem;"></div>
                <div id="mediaPickerGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); gap: 0.85rem; max-height: 430px; overflow-y: auto; padding-right: 4px;"></div>
            </div>
            <div class="admin-modal-footer">
                <a href="{{ route('admin.media') }}" target="_blank" class="btn-outline-sm">Open Full Media Library</a>
                <button type="button" onclick="closeModal('globalMediaPickerModal')" class="btn-outline-sm">Close</button>
            </div>
        </div>
    </div>
    @endif

    <script>
        // Theme Toggle Functionality
        function syncThemeIcon() {
            const isDark = document.documentElement.classList.contains('dark');
            const icon = document.getElementById('themeIcon');
            if (icon) {
                icon.className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            }
        }

        function toggleAdminTheme() {
            const isDark = document.documentElement.classList.contains('dark');
            if (isDark) {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
                localStorage.setItem('aasthavani_admin_theme', 'light');
            } else {
                document.documentElement.classList.remove('light');
                document.documentElement.classList.add('dark');
                localStorage.setItem('aasthavani_admin_theme', 'dark');
            }
            syncThemeIcon();
        }

        // Mobile Sidebar Drawer Toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            if (sidebar) {
                sidebar.classList.toggle('sidebar-open');
            }
            if (backdrop) {
                backdrop.classList.toggle('active');
            }
        }

        // Enterprise Modal Helpers
        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('active');
                document.body.style.overflow = 'hidden';
                if (window.lucide) lucide.createIcons();
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        // Language Dropdown Toggle
        function toggleLangMenu(e) {
            e.stopPropagation();
            const menu = document.getElementById('adminLangMenu');
            if (menu) menu.classList.toggle('show');
        }

        document.addEventListener('click', function(e) {
            const menu = document.getElementById('adminLangMenu');
            if (menu && !e.target.closest('.lang-dropdown-wrapper')) {
                menu.classList.remove('show');
            }
        });

        document.addEventListener('DOMContentLoaded', syncThemeIcon);

        // Global Media Picker & Auto-Enhance Catalog Media Inputs
        let _mediaPickerTargetInput = null;
        let _mediaPickerKind = 'all';

        function openMediaPicker(inputEl, kind = 'all') {
            _mediaPickerTargetInput = inputEl;
            setMediaPickerKind(kind);
            openModal('globalMediaPickerModal');
        }

        function setMediaPickerKind(kind) {
            _mediaPickerKind = kind || 'all';
            document.querySelectorAll('#mediaPickerTabs button').forEach((btn) => {
                const active = btn.dataset.kind === _mediaPickerKind;
                btn.style.borderColor = active ? 'var(--gold-primary)' : '';
                btn.style.color = active ? 'var(--gold-primary)' : '';
                btn.style.background = active ? 'rgba(245, 158, 11, 0.12)' : '';
            });
            loadMediaPickerItems();
        }

        async function loadMediaPickerItems() {
            const grid = document.getElementById('mediaPickerGrid');
            const status = document.getElementById('mediaPickerStatus');
            if (!grid) return;

            const q = document.getElementById('mediaPickerSearch')?.value || '';
            status.textContent = 'Loading media library...';
            try {
                const url = @json(route('admin.media.json')) + '?type=' + encodeURIComponent(_mediaPickerKind) + '&q=' + encodeURIComponent(q);
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                const payload = await res.json();
                const items = payload.data || [];
                status.textContent = items.length + ' item(s) found';

                if (!items.length) {
                    grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: var(--text-muted);">No matching media found. Use Quick Upload above to add one!</div>';
                    return;
                }

                grid.innerHTML = items.map((item) => {
                    const preview = item.media_kind === 'image'
                        ? `<img src="${item.url}" alt="" style="width:100%;height:105px;object-fit:cover;">`
                        : `<div style="height:105px;display:flex;flex-direction:column;align-items:center;justify-content:center;background:#0F172A;color:#F59E0B;"><i class="fa-solid ${item.media_kind === 'video' ? 'fa-video' : 'fa-music'}" style="font-size:1.7rem;"></i><span style="font-size:0.65rem;color:#CBD5E1;margin-top:0.35rem;">${item.media_kind.toUpperCase()}</span></div>`;
                    const safeUrl = String(item.url).replace(/"/g, '&quot;');
                    const safeTitle = String(item.title || item.file_name).replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    return `<div style="border:1px solid var(--border-subtle);border-radius:10px;overflow:hidden;background:var(--bg-input);display:flex;flex-direction:column;">
                        ${preview}
                        <div style="padding:0.55rem;display:flex;flex-direction:column;gap:0.4rem;">
                            <div style="font-size:0.75rem;font-weight:700;color:var(--text-heading);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="${safeTitle}">${safeTitle}</div>
                            <button type="button" class="btn-gold" style="padding:0.32rem 0.55rem;font-size:0.72rem;justify-content:center;" onclick="selectMediaPickerUrl('${safeUrl}')">Select</button>
                        </div>
                    </div>`;
                }).join('');
            } catch (err) {
                status.textContent = 'Could not load media library.';
            }
        }

        function selectMediaPickerUrl(url) {
            if (_mediaPickerTargetInput) {
                _mediaPickerTargetInput.value = url;
                _mediaPickerTargetInput.dispatchEvent(new Event('input', { bubbles: true }));
                _mediaPickerTargetInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            closeModal('globalMediaPickerModal');
        }

        async function quickUploadMediaAsset(fileInput) {
            const file = fileInput?.files?.[0];
            if (!file) return;
            const status = document.getElementById('mediaPickerStatus');
            status.textContent = 'Uploading "' + file.name + '"...';

            const fd = new FormData();
            fd.append('file', file);
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            try {
                const res = await fetch(@json(route('admin.media.store')), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                    body: fd
                });
                const payload = await res.json();
                if (res.ok && payload.data && payload.data[0]) {
                    selectMediaPickerUrl(payload.data[0].url);
                } else {
                    status.textContent = payload.message || 'Upload failed.';
                }
            } catch (e) {
                status.textContent = 'Upload failed.';
            } finally {
                fileInput.value = '';
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (!document.getElementById('globalMediaPickerModal')) return;
            const kindByName = {
                thumbnail: 'image',
                thumbnail_url: 'image',
                full_image_url: 'image',
                icon_url: 'image',
                cover_image: 'image',
                profile_image: 'image',
                avatar: 'image',
                image: 'image',
                banner: 'image',
                audio_url: 'audio',
                video_url: 'video',
                stream_url: 'video'
            };
            document.querySelectorAll('input[type="text"], input[type="url"]').forEach((inp) => {
                const name = (inp.getAttribute('name') || '').toLowerCase();
                if (!Object.prototype.hasOwnProperty.call(kindByName, name)) return;
                if (inp.dataset.mediaPickerAttached) return;
                inp.dataset.mediaPickerAttached = '1';

                const wrap = document.createElement('div');
                wrap.style.display = 'flex';
                wrap.style.gap = '0.45rem';
                wrap.style.alignItems = 'center';
                inp.parentNode.insertBefore(wrap, inp);
                wrap.appendChild(inp);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn-outline-sm';
                btn.style.whiteSpace = 'nowrap';
                btn.style.padding = '0.52rem 0.75rem';
                btn.innerHTML = '<i class="fa-solid fa-photo-film"></i> Browse';
                btn.addEventListener('click', () => openMediaPicker(inp, kindByName[name]));
                wrap.appendChild(btn);
            });
        });

        // Background Multi-File Upload Queue Manager (Top-Right Animated Dock)
        (function () {
            const queue = [];
            let running = false;
            let completedCount = 0;
            let failedCount = 0;
            let collapsed = false;
            let batchCallback = null;

            function ensureDock() {
                let dock = document.getElementById('bgUploadDock');
                if (dock) return dock;

                dock = document.createElement('div');
                dock.id = 'bgUploadDock';
                dock.style.cssText = 'position:fixed;top:72px;right:20px;width:360px;max-width:calc(100vw - 24px);background:var(--bg-card);border:1px solid var(--border-gold);border-radius:14px;box-shadow:0 16px 40px rgba(15,23,42,0.16);z-index:7500;overflow:hidden;display:none;';
                dock.innerHTML = `
                    <div style="padding:0.75rem 1rem;background:rgba(245,158,11,0.1);border-bottom:1px solid var(--border-subtle);display:flex;align-items:center;justify-content:space-between;gap:0.5rem;">
                        <div style="display:flex;align-items:center;gap:0.55rem;min-width:0;">
                            <i id="bgUploadHeaderIcon" class="fa-solid fa-spinner fa-spin" style="color:var(--gold-primary);font-size:0.95rem;"></i>
                            <div style="min-width:0;">
                                <div id="bgUploadHeaderTitle" style="font-size:0.82rem;font-weight:800;color:var(--text-heading);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Uploading media...</div>
                                <div id="bgUploadHeaderSub" style="font-size:0.7rem;color:var(--text-sub);">0% complete</div>
                            </div>
                        </div>
                        <div style="display:flex;align-items:center;gap:0.35rem;">
                            <button type="button" id="bgUploadToggleBtn" class="btn-icon-sm" style="width:26px;height:26px;" title="Minimize/Expand"><i class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i></button>
                            <button type="button" id="bgUploadCloseBtn" class="btn-icon-sm" style="width:26px;height:26px;" title="Close"><i class="fa-solid fa-xmark" style="font-size:0.75rem;"></i></button>
                        </div>
                    </div>
                    <div style="height:4px;background:var(--border-subtle);width:100%;overflow:hidden;">
                        <div id="bgUploadOverallBar" style="height:100%;width:0%;background:var(--gold-gradient);transition:width 0.2s ease;"></div>
                    </div>
                    <div id="bgUploadList" style="max-height:240px;overflow-y:auto;padding:0.55rem 0.85rem;display:flex;flex-direction:column;gap:0.45rem;"></div>
                `;
                document.body.appendChild(dock);

                document.getElementById('bgUploadToggleBtn').addEventListener('click', function () {
                    collapsed = !collapsed;
                    document.getElementById('bgUploadList').style.display = collapsed ? 'none' : 'flex';
                    this.innerHTML = collapsed ? '<i class="fa-solid fa-chevron-up" style="font-size:0.7rem;"></i>' : '<i class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i>';
                });

                document.getElementById('bgUploadCloseBtn').addEventListener('click', function () {
                    if (!running) {
                        dock.style.display = 'none';
                        queue.length = 0;
                        completedCount = 0;
                        failedCount = 0;
                    }
                });

                return dock;
            }

            function renderDock() {
                const dock = ensureDock();
                dock.style.display = 'block';

                const total = queue.length;
                const finished = completedCount + failedCount;
                const overallPct = total > 0
                    ? Math.round(queue.reduce((acc, it) => acc + (it.status === 'done' ? 100 : (it.status === 'error' ? 100 : it.progress)), 0) / total)
                    : 0;

                const icon = document.getElementById('bgUploadHeaderIcon');
                const titleEl = document.getElementById('bgUploadHeaderTitle');
                const subEl = document.getElementById('bgUploadHeaderSub');
                const barEl = document.getElementById('bgUploadOverallBar');
                const listEl = document.getElementById('bgUploadList');

                barEl.style.width = overallPct + '%';

                if (running) {
                    icon.className = 'fa-solid fa-spinner fa-spin';
                    icon.style.color = 'var(--gold-primary)';
                    titleEl.textContent = `Uploading ${Math.min(finished + 1, total)} of ${total} file(s)...`;
                    subEl.textContent = `${overallPct}% overall · Running in background`;
                } else {
                    icon.className = failedCount > 0 ? 'fa-solid fa-circle-exclamation' : 'fa-solid fa-circle-check';
                    icon.style.color = failedCount > 0 ? '#D97706' : '#10B981';
                    titleEl.textContent = failedCount > 0
                        ? `Uploaded ${completedCount}/${total} (${failedCount} failed)`
                        : `All ${completedCount} file(s) uploaded!`;
                    subEl.textContent = '100% complete';
                }

                listEl.innerHTML = queue.map((item) => {
                    const safeName = String(item.file.name).replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    let badge = '<span style="color:var(--text-muted);font-size:0.7rem;">Queued</span>';
                    if (item.status === 'uploading') {
                        badge = `<span style="color:var(--gold-primary);font-weight:700;font-size:0.72rem;">${item.progress}%</span>`;
                    } else if (item.status === 'done') {
                        badge = '<span style="color:#059669;font-weight:700;font-size:0.72rem;"><i class="fa-solid fa-check"></i> Done</span>';
                    } else if (item.status === 'error') {
                        badge = `<span style="color:#DC2626;font-weight:700;font-size:0.7rem;">Failed</span>`;
                    }
                    const errLine = (item.status === 'error' && item.error)
                        ? `<div style="font-size:0.68rem;color:#DC2626;margin-top:0.2rem;line-height:1.25;">${String(item.error).replace(/</g, '&lt;')}</div>`
                        : '';
                    return `
                        <div style="font-size:0.76rem;">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;margin-bottom:0.2rem;">
                                <span style="color:var(--text-heading);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${safeName}</span>
                                ${badge}
                            </div>
                            <div style="height:3px;background:var(--border-subtle);border-radius:999px;overflow:hidden;">
                                <div style="height:100%;width:${item.status === 'done' ? 100 : item.progress}%;background:${item.status === 'error' ? '#EF4444' : (item.status === 'done' ? '#10B981' : 'var(--gold-primary)')};transition:width 0.15s ease;"></div>
                            </div>
                            ${errLine}
                        </div>
                    `;
                }).join('');
            }

            function processNext() {
                const next = queue.find((it) => it.status === 'queued');
                if (!next) {
                    running = false;
                    renderDock();
                    if (typeof batchCallback === 'function') {
                        const cb = batchCallback;
                        batchCallback = null;
                        cb({ completed: completedCount, failed: failedCount });
                    }
                    return;
                }

                running = true;
                next.status = 'uploading';
                next.progress = 1;
                renderDock();

                const fd = new FormData();
                fd.append('file', next.file);
                if (next.title) fd.append('title', next.title);
                if (next.tags) fd.append('tags', next.tags);

                const xhr = new XMLHttpRequest();
                xhr.open('POST', @json(route('admin.media.store')), true);
                xhr.setRequestHeader('Accept', 'application/json');
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                if (token) xhr.setRequestHeader('X-CSRF-TOKEN', token);

                xhr.upload.onprogress = function (e) {
                    if (e.lengthComputable && e.total > 0) {
                        next.progress = Math.min(99, Math.round((e.loaded / e.total) * 100));
                        renderDock();
                    }
                };

                xhr.onload = function () {
                    if (xhr.status >= 200 && xhr.status < 300) {
                        next.status = 'done';
                        next.progress = 100;
                        completedCount++;
                    } else {
                        next.status = 'error';
                        try {
                            const errJson = JSON.parse(xhr.responseText);
                            next.error = errJson.message || ('HTTP ' + xhr.status);
                        } catch (e) {
                            next.error = 'HTTP ' + xhr.status;
                        }
                        failedCount++;
                    }
                    renderDock();
                    processNext();
                };

                xhr.onerror = function () {
                    next.status = 'error';
                    next.error = 'Network error';
                    failedCount++;
                    renderDock();
                    processNext();
                };

                xhr.send(fd);
            }

            window.queueBackgroundMediaUploads = function (fileList, title = '', tags = '', onDone = null) {
                const files = Array.from(fileList || []);
                if (!files.length) return;
                if (typeof onDone === 'function') {
                    batchCallback = onDone;
                }
                files.forEach((f) => {
                    queue.push({
                        file: f,
                        title: files.length === 1 ? title : '',
                        tags: tags || '',
                        status: 'queued',
                        progress: 0,
                        error: null
                    });
                });
                renderDock();
                if (!running) {
                    processNext();
                }
            };
        })();
    </script>
    @yield('scripts')
</body>
</html>
