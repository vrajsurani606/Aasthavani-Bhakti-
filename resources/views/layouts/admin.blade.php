<!DOCTYPE html>
<html lang="{{ $currentLocale ?? 'gu' }}" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', __('Dashboard')) — Aasthavani ({{ __('Control Center') }})</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">

    <!-- Font Awesome 6 Local & CDN Fallback -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Centralized Design System -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <!-- Google Fonts for UI (Inter) and Headings (Manrope) with Indic Fallbacks (Noto Sans Gujarati, Mukta Vaani, Tiro Devanagari Hindi, Poppins) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Manrope:wght@500;600;700;800&family=Mukta+Vaani:wght@400;500;600;700;800&family=Noto+Sans+Gujarati:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&family=Tiro+Devanagari+Hindi:ital@0;1&display=swap" rel="stylesheet">
    
    <!-- Lucide Icons (Compatibility) -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Theme Initialization Script to prevent flicker -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('bhakti_admin_theme') || 'dark';
            document.documentElement.className = savedTheme;
        })();
    </script>

    <style>
        /* === Dual Theme CSS Variables === */
        html.dark {
            --bg-canvas: #07080D;
            --bg-sidebar: #0B0D14;
            --bg-topbar: rgba(11, 13, 20, 0.85);
            --bg-card: rgba(16, 19, 30, 0.75);
            --bg-card-hover: rgba(23, 28, 44, 0.9);
            --bg-input: rgba(255, 255, 255, 0.04);
            --border-subtle: rgba(255, 255, 255, 0.07);
            --border-card: rgba(255, 255, 255, 0.08);
            --border-gold: rgba(245, 158, 11, 0.28);
            --text-heading: #FFFFFF;
            --text-body: #E2E8F0;
            --text-sub: #94A3B8;
            --text-muted: #64748B;
            --table-th-bg: rgba(255, 255, 255, 0.02);
            --table-hover: rgba(255, 255, 255, 0.025);
            --card-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
            --gold-primary: #F59E0B;
            --gold-light: #FDE68A;
            --gold-dark: #B45309;
            --gold-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            --header-gradient: radial-gradient(circle at 10% 5%, rgba(245, 158, 11, 0.05), transparent 35%), radial-gradient(circle at 90% 90%, rgba(139, 92, 246, 0.04), transparent 45%);
            --banner-bg: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(20, 24, 38, 0.8) 100%);
        }

        html.light {
            --bg-canvas: #F8FAFC;
            --bg-sidebar: #FFFFFF;
            --bg-topbar: rgba(255, 255, 255, 0.88);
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
            --table-hover: #F1F5F9;
            --card-shadow: 0 1px 3px rgba(0, 0, 0, 0.06), 0 1px 2px rgba(0, 0, 0, 0.04);
            --gold-primary: #D97706;
            --gold-light: #B45309;
            --gold-dark: #92400E;
            --gold-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            --header-gradient: radial-gradient(circle at 10% 5%, rgba(245, 158, 11, 0.04), transparent 35%);
            --banner-bg: linear-gradient(135deg, rgba(254, 243, 199, 0.7) 0%, #FFFFFF 100%);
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

        /* Sleek Compact Sidebar */
        aside {
            width: 240px;
            background: var(--bg-sidebar);
            border-right: 1px solid var(--border-subtle);
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 100;
            flex-shrink: 0;
            transition: background 0.25s, border-color 0.25s;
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
            gap: 0.65rem;
            padding: 0.46rem 0.75rem;
            color: var(--text-sub);
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 600;
            transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
        }

        .admin-nav-link:hover {
            background: rgba(245, 158, 11, 0.08);
            color: var(--text-heading);
        }

        .admin-nav-item.active .admin-nav-link {
            background: rgba(245, 158, 11, 0.14);
            color: var(--gold-primary);
            font-weight: 700;
            border-left: 3px solid var(--gold-primary);
            border-top-left-radius: 2px;
            border-bottom-left-radius: 2px;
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
            height: 56px;
            background: var(--bg-topbar);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-subtle);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.6rem;
            position: sticky;
            top: 0;
            z-index: 50;
            transition: background 0.25s, border-color 0.25s;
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

        /* Content Canvas - Proportional Enterprise Padding */
        .admin-body-content {
            padding: 1.4rem 1.8rem;
            flex: 1;
            max-width: 1540px;
            width: 100%;
            margin: 0 auto;
        }

        /* Compact Standardized Enterprise Cards */
        .glass-card {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 14px;
            padding: 1.25rem 1.4rem;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            box-shadow: var(--card-shadow);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .glass-card:hover {
            border-color: var(--border-gold);
        }

        /* Compact Metric KPI Card */
        .metric-card-pro {
            background: var(--bg-card);
            border: 1px solid var(--border-card);
            border-radius: 13px;
            padding: 1rem 1.15rem;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(16px);
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: var(--card-shadow);
        }

        .metric-card-pro:hover {
            transform: translateY(-2px);
            border-color: var(--border-gold);
        }

        .metric-card-pro::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2.5px;
            background: var(--accent-gradient, var(--gold-gradient));
        }

        /* Compact Professional SaaS Tables */
        .data-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
            font-size: 0.82rem;
        }

        .data-table th {
            padding: 0.65rem 0.85rem;
            background: var(--table-th-bg);
            color: var(--text-sub);
            font-weight: 700;
            border-bottom: 1px solid var(--border-subtle);
            text-transform: uppercase;
            font-size: 0.68rem;
            letter-spacing: 0.8px;
        }

        .data-table td {
            padding: 0.72rem 0.85rem;
            border-bottom: 1px solid var(--border-subtle);
            color: var(--text-body);
            vertical-align: middle;
            transition: background 0.15s;
        }

        .data-table tbody tr:hover td {
            background: var(--table-hover);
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
            padding: 0.7rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.4rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.84rem;
            font-weight: 600;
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
            border: 1px solid var(--border-gold);
            border-radius: 18px;
            width: 100%;
            max-width: 640px;
            max-height: 88vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.8), 0 0 30px rgba(245, 158, 11, 0.18);
            transform: scale(0.96);
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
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

        .table-search-box svg {
            position: absolute;
            left: 0.8rem;
            color: var(--text-muted);
            width: 15px;
            height: 15px;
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
            <li class="admin-nav-item {{ request()->routeIs('admin.categories*') ? 'active' : '' }}">
                <a href="{{ route('admin.categories') }}" class="admin-nav-link">
                    <i class="fa-solid fa-folder-tree"></i> {{ __('Categories') }}
                </a>
            </li>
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
            <li class="admin-nav-item {{ request()->routeIs('admin.live_streams*') ? 'active' : '' }}">
                <a href="{{ route('admin.live_streams') }}" class="admin-nav-link">
                    <i class="fa-solid fa-tower-broadcast"></i> {{ __('Live Aarti') }}
                </a>
            </li>
            <li class="admin-nav-item {{ request()->routeIs('admin.home_sections*') ? 'active' : '' }}">
                <a href="{{ route('admin.home_sections') }}" class="admin-nav-link">
                    <i class="fa-solid fa-layer-group"></i> Homepage Sections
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

            <!-- System Group -->
            <div class="menu-category-title" style="margin-top: 0.4rem;">
                <span>{{ __('System & Security') }}</span>
            </div>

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
            <a href="{{ route('client.home') }}" target="_blank" class="btn-outline-sm" style="justify-content: center; width: 100%; padding: 0.48rem;">
                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.8rem;"></i> {{ __('Client Portal') }}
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
                <!-- Language Selector Dropdown -->
                <div class="lang-dropdown-wrapper">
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

                <a href="{{ route('client.home') }}" target="_blank" class="btn-outline-sm" style="font-size: 0.76rem; padding: 0.38rem 0.75rem;">
                    <i class="fa-solid fa-globe" style="font-size: 0.8rem;"></i> {{ __('Live Web') }}
                </a>

                <div class="admin-avatar-pill">
                    <img src="{{ \App\Http\Controllers\Client\ClientPortalController::mediaUrl(Auth::user()->avatar, 'images/art/artist-male.jpg') }}" alt="Admin Avatar" class="admin-avatar-img">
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
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 1rem; flex-shrink: 0; color: #EF4444;"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </div>
    </div>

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
                localStorage.setItem('bhakti_admin_theme', 'light');
            } else {
                document.documentElement.classList.remove('light');
                document.documentElement.classList.add('dark');
                localStorage.setItem('bhakti_admin_theme', 'dark');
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
    </script>
    @yield('scripts')
</body>
</html>
