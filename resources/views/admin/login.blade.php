<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — Aasthavani Control Center</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">

    <!-- Font Awesome 6 Local & CDN Fallback -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Centralized Design System -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <!-- Google Fonts: Inter (UI) & Manrope (Headings) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-canvas: #F4F6F9;
            --bg-card: #FFFFFF;
            --text-heading: #0F172A;
            --text-body: #334155;
            --text-muted: #64748B;
            --border-subtle: #E2E8F0;
            --gold-primary: #D97706;
            --gold-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }

        body, input, button, label, span, p, a {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        h1, h2, h3, h4, .visual-title {
            font-family: 'Manrope', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            letter-spacing: -0.02em;
        }

        .fa, .fa-solid, .fa-regular, .fa-brands, .fas, .far, .fab, i[class*="fa-"] {
            font-family: "Font Awesome 6 Free", "Font Awesome 6 Brands" !important;
            font-style: normal !important;
            font-variant: normal !important;
            text-rendering: auto !important;
            line-height: 1 !important;
            display: inline-block;
        }

        body {
            background-color: var(--bg-canvas);
            color: var(--text-body);
            min-height: 100vh;
        }

        .admin-login-layout {
            display: grid;
            grid-template-columns: 1.08fr 0.92fr;
            min-height: 100vh;
            width: 100%;
        }

        .login-visual-pane {
            position: relative;
            overflow: hidden;
            background: linear-gradient(155deg, #FFFBEB 0%, #FEF3C7 48%, #F8FAFC 100%);
            border-right: 1px solid var(--border-subtle);
            padding: 2.75rem 3.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1.5rem;
        }

        .visual-header-block {
            position: relative;
            z-index: 2;
            animation: fadeSlideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            background: #FFFFFF;
            border: 1px solid #FDE68A;
            padding: 0.42rem 0.95rem;
            border-radius: 9999px;
            font-size: 0.78rem;
            font-weight: 700;
            color: #B45309;
            margin-bottom: 1.25rem;
            width: fit-content;
            box-shadow: 0 2px 6px rgba(217, 119, 6, 0.08);
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10B981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5);
            animation: pulseLive 2s infinite;
        }

        .visual-title {
            font-size: 2.35rem;
            font-weight: 800;
            color: var(--text-heading);
            line-height: 1.12;
            margin-bottom: 0.75rem;
        }

        .visual-subtitle {
            font-size: 0.96rem;
            color: #475569;
            line-height: 1.6;
            max-width: 500px;
        }

        /* Animated Sacred Orbit + Live Platform Cards */
        .visual-stage {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 290px;
            animation: fadeSlideUp 0.75s cubic-bezier(0.16, 1, 0.3, 1) 0.1s both;
        }

        .mandala-orbit-wrap {
            position: relative;
            width: 260px;
            height: 260px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .orbit-ring {
            position: absolute;
            border-radius: 50%;
            border: 1.5px dashed rgba(217, 119, 6, 0.28);
            pointer-events: none;
        }

        .orbit-ring-outer {
            width: 256px;
            height: 256px;
            animation: spinSlow 36s linear infinite;
        }

        .orbit-ring-inner {
            width: 184px;
            height: 184px;
            border-style: solid;
            border-color: rgba(245, 158, 11, 0.22);
            animation: spinReverse 24s linear infinite;
        }

        .orbit-dot {
            position: absolute;
            top: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #F59E0B;
            box-shadow: 0 0 10px rgba(245, 158, 11, 0.55);
        }

        .orbit-center-emblem {
            position: relative;
            width: 104px;
            height: 104px;
            border-radius: 26px;
            background: #FFFFFF;
            padding: 6px;
            border: 1.5px solid #FDE68A;
            box-shadow: 0 18px 38px rgba(217, 119, 6, 0.18);
            animation: floatSlow 5s ease-in-out infinite;
            z-index: 3;
        }

        .orbit-center-emblem img {
            width: 100%;
            height: 100%;
            border-radius: 20px;
            object-fit: cover;
        }

        /* Floating Mini Telemetry Cards */
        .float-stat-card {
            position: absolute;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(8px);
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 0.65rem 0.9rem;
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
            display: flex;
            align-items: center;
            gap: 0.65rem;
            z-index: 4;
            min-width: 185px;
        }

        .float-card-top-left {
            top: 14px;
            left: -65px;
            animation: floatCardA 6s ease-in-out infinite;
        }

        .float-card-bottom-right {
            bottom: 14px;
            right: -65px;
            animation: floatCardB 6.5s ease-in-out infinite;
        }

        .float-card-top-right {
            top: 34px;
            right: -72px;
            animation: floatCardB 5.5s ease-in-out infinite;
        }

        /* Animated 4-bar Equalizer */
        .eq-bars {
            display: inline-flex;
            align-items: flex-end;
            gap: 2.5px;
            height: 18px;
            padding: 2px 4px;
            background: #FEF3C7;
            border-radius: 6px;
        }

        .eq-bars span {
            width: 3px;
            background: #D97706;
            border-radius: 999px;
            animation: eqBounce 1.1s ease-in-out infinite;
        }

        .eq-bars span:nth-child(1) { height: 6px; animation-delay: 0s; }
        .eq-bars span:nth-child(2) { height: 14px; animation-delay: 0.2s; }
        .eq-bars span:nth-child(3) { height: 9px; animation-delay: 0.4s; }
        .eq-bars span:nth-child(4) { height: 12px; animation-delay: 0.15s; }

        .security-badge-grid {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.9rem;
            animation: fadeSlideUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) 0.18s both;
        }

        .sec-badge-item {
            background: #FFFFFF;
            border: 1px solid var(--border-subtle);
            border-radius: 10px;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--text-heading);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .sec-badge-item:hover {
            transform: translateY(-2px);
            border-color: #FCD34D;
        }

        .sec-badge-item i {
            color: var(--gold-primary);
            font-size: 0.95rem;
        }

        .login-form-pane {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
            background: var(--bg-canvas);
        }

        .login-card-pro {
            width: 100%;
            max-width: 430px;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 2.4rem 2.25rem;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
            animation: fadeSlideUp 0.65s cubic-bezier(0.16, 1, 0.3, 1) 0.08s both;
        }

        .input-pro-group {
            margin-bottom: 1.2rem;
        }

        .input-pro-group label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--text-body);
            margin-bottom: 0.4rem;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.88rem;
        }

        .input-wrapper input {
            width: 100%;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 9px;
            padding: 0.7rem 0.9rem 0.7rem 2.5rem;
            font-size: 0.88rem;
            color: var(--text-heading);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .input-wrapper input:focus {
            border-color: var(--gold-primary);
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.14);
        }

        .btn-gold-pro {
            width: 100%;
            background: var(--gold-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            padding: 0.82rem 1.2rem;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 12px rgba(217, 119, 6, 0.25);
            transition: transform 0.15s, box-shadow 0.15s;
        }

        .btn-gold-pro:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(217, 119, 6, 0.35);
        }

        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            padding: 0.75rem 0.95rem;
            border-radius: 10px;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.82rem;
            font-weight: 600;
        }

        @keyframes spinSlow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @keyframes spinReverse {
            from { transform: rotate(360deg); }
            to { transform: rotate(0deg); }
        }

        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        @keyframes floatCardA {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-7px); }
        }

        @keyframes floatCardB {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(7px); }
        }

        @keyframes eqBounce {
            0%, 100% { transform: scaleY(0.45); }
            50% { transform: scaleY(1); }
        }

        @keyframes pulseLive {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.55); }
            70% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
        }

        @media (max-width: 1120px) {
            .float-card-top-left { left: -20px; }
            .float-card-bottom-right { right: -20px; }
            .float-card-top-right { right: -20px; }
        }

        @media (max-width: 960px) {
            .admin-login-layout { grid-template-columns: 1fr; }
            .login-visual-pane { display: none; }
            .login-form-pane { padding: 1.5rem; }
        }
    </style>
</head>
<body>
    <div class="admin-login-layout">
        <!-- Left Overview & Animated Showcase Pane -->
        <div class="login-visual-pane">
            <div class="visual-header-block">
                <div class="brand-pill">
                    <span class="pulse-dot"></span>
                    <span>Aasthavani Administration Portal</span>
                </div>

                <h1 class="visual-title">AASTHAVANI<br>CONTROL CENTER</h1>
                <p class="visual-subtitle">
                    Centralized platform management for devotional audio, video series, live temple darshan streams, user subscriptions, and Razorpay billing operations.
                </p>
            </div>

            <!-- Animated Sacred Orbit & Live Platform Cards -->
            <div class="visual-stage" aria-hidden="true">
                <div class="mandala-orbit-wrap">
                    <div class="orbit-ring orbit-ring-outer">
                        <span class="orbit-dot"></span>
                    </div>
                    <div class="orbit-ring orbit-ring-inner"></div>

                    <div class="orbit-center-emblem">
                        <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani Emblem">
                    </div>

                    <div class="float-stat-card float-card-top-left">
                        <div class="eq-bars">
                            <span></span><span></span><span></span><span></span>
                        </div>
                        <div>
                            <div style="font-size: 0.76rem; font-weight: 700; color: #0F172A;">Devotional Audio</div>
                            <div style="font-size: 0.68rem; color: #64748B;">Bhajans · Aarti · Mantras</div>
                        </div>
                    </div>

                    <div class="float-stat-card float-card-top-right">
                        <span class="pulse-dot"></span>
                        <div>
                            <div style="font-size: 0.76rem; font-weight: 700; color: #0F172A;">Live Temple Darshan</div>
                            <div style="font-size: 0.68rem; color: #059669; font-weight: 600;">HLS Stream Ready</div>
                        </div>
                    </div>

                    <div class="float-stat-card float-card-bottom-right">
                        <div style="width: 28px; height: 28px; border-radius: 8px; background: #EFF6FF; color: #2563EB; display: flex; align-items: center; justify-content: center; font-size: 0.82rem;">
                            <i class="fa-solid fa-crown" style="color: #D97706;"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.76rem; font-weight: 700; color: #0F172A;">VIP Subscriptions</div>
                            <div style="font-size: 0.68rem; color: #64748B;">Razorpay AutoPay Sync</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="security-badge-grid">
                <div class="sec-badge-item">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>RBAC Access Control</span>
                </div>
                <div class="sec-badge-item">
                    <i class="fa-solid fa-lock"></i>
                    <span>Rate-Limited Auth</span>
                </div>
                <div class="sec-badge-item">
                    <i class="fa-solid fa-database"></i>
                    <span>Full Audit Trail</span>
                </div>
            </div>
        </div>

        <!-- Right Login Form -->
        <div class="login-form-pane">
            <div class="login-card-pro">
                <div style="text-align: center; margin-bottom: 1.8rem;">
                    <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani Logo" style="height: 64px; width: auto; border-radius: 14px; object-fit: cover; margin: 0 auto 1rem auto; display: block; box-shadow: 0 6px 18px rgba(217, 119, 6, 0.22); border: 1px solid #FDE68A;">
                    <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--text-heading);">Admin Sign In</h2>
                    <p style="font-size: 0.78rem; color: var(--text-muted); margin-top: 0.25rem;">
                        Sign in with your authorized administrator credentials
                    </p>
                </div>

                @if(session('error'))
                    <div class="alert-error">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form action="{{ route('admin.login.post') }}" method="POST" id="adminLoginForm">
                    @csrf
                    <div class="input-pro-group">
                        <label for="adminEmail">Admin Email or Phone Number</label>
                        <div class="input-wrapper">
                            <input type="text" id="adminEmail" name="email_or_phone" value="{{ old('email_or_phone') }}" required placeholder="admin@aasthavani.com" autocomplete="username">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                    </div>

                    <div class="input-pro-group">
                        <label for="adminPassword">Password</label>
                        <div class="input-wrapper">
                            <input type="password" id="adminPassword" name="password" value="" required placeholder="••••••••" autocomplete="current-password">
                            <i class="fa-solid fa-key"></i>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; font-size: 0.82rem; color: var(--text-muted);">
                        <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; color: var(--text-body);">
                            <input type="checkbox" name="remember" style="accent-color: var(--gold-primary);">
                            <span>Remember session</span>
                        </label>
                        <span style="font-size: 0.76rem;">SSL Secured</span>
                    </div>

                    <button type="submit" class="btn-gold-pro">
                        <i class="fa-solid fa-shield-halved"></i>
                        Sign In to Control Center
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1.6rem; font-size: 0.76rem; color: var(--text-muted); border-top: 1px solid var(--border-subtle); padding-top: 1rem; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                    <i class="fa-solid fa-shield-halved" style="color: var(--gold-primary);"></i>
                    <span>Authorized staff access only</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
