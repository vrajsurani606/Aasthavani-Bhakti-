<!DOCTYPE html>
<html lang="gu" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>એડમિનિસ્ટ્રેટર લૉગિન — આસ્થાવાણી (Aasthavani) પ્રો કંટ્રોલ સેન્ટર</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">

    <!-- Font Awesome 6 Local & CDN Fallback -->
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Centralized Design System -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <!-- Google Fonts: Inter (UI) & Manrope (Headings) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Manrope:wght@500;600;700;800&family=Noto+Sans+Gujarati:wght@400;500;600;700;800&family=Tiro+Devanagari+Hindi:ital@0;1&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-base: #06070B;
            --bg-card: rgba(14, 17, 26, 0.88);
            --gold-primary: #F59E0B;
            --gold-gradient: linear-gradient(135deg, #F59E0B 0%, #D97706 50%, #B45309 100%);
            --border-subtle: rgba(255, 255, 255, 0.08);
            --border-gold: rgba(245, 158, 11, 0.35);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            -webkit-font-smoothing: antialiased;
        }

        body, input, button, select, textarea, p, span:not([class*="fa-"]), a, label {
            font-family: 'Inter', 'Noto Sans Gujarati', sans-serif;
        }

        h1, h2, h3, h4, .visual-title {
            font-family: 'Manrope', 'Noto Sans Gujarati', sans-serif;
            letter-spacing: -0.02em;
        }

        /* Essential Font Awesome Icon Family Protection */
        .fa, .fa-solid, .fa-regular, .fa-brands, .fas, .far, .fab, i[class*="fa-"] {
            font-family: "Font Awesome 6 Free", "Font Awesome 6 Brands" !important;
            font-style: normal !important;
            font-variant: normal !important;
            text-rendering: auto !important;
            line-height: 1 !important;
            display: inline-block;
        }

        body {
            background-color: var(--bg-base);
            color: #F1F5F9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
        }

        /* Split Screen Container */
        .admin-login-layout {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            width: 100%;
            min-height: 100vh;
        }

        /* Left Hero Visual Showcase */
        .login-visual-pane {
            position: relative;
            background: #090B12;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 4.5rem;
        }

        .login-visual-bg {
            position: absolute;
            inset: 0;
            background-image: url('{{ asset('images/art/ram-ayodhya.jpg') }}');
            background-size: cover;
            background-position: center;
            opacity: 0.35;
            filter: contrast(1.15) saturate(1.2);
            transform: scale(1.05);
            transition: transform 8s ease;
        }

        .login-visual-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(6, 7, 11, 0.7) 0%, rgba(6, 7, 11, 0.85) 60%, #06070B 100%),
                        linear-gradient(90deg, transparent 0%, rgba(6, 7, 11, 0.9) 100%);
        }

        .visual-pane-content {
            position: relative;
            z-index: 10;
        }

        .brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.45rem 1.1rem;
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.3);
            border-radius: 9999px;
            color: #FDE68A;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 2rem;
        }

        .visual-title {
            font-family: var(--font-heading, 'Manrope', sans-serif);
            font-size: 2.8rem;
            font-weight: 800;
            line-height: 1.2;
            color: #FFFFFF;
            margin-bottom: 1.2rem;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.8);
        }

        .visual-shloka {
            font-family: 'Tiro Devanagari Hindi', serif;
            font-size: 1.35rem;
            color: #FBBF24;
            margin-bottom: 1.4rem;
            line-height: 1.6;
            text-shadow: 0 0 15px rgba(245, 158, 11, 0.3);
        }

        .visual-narrative {
            color: #94A3B8;
            font-size: 0.98rem;
            line-height: 1.7;
            max-width: 520px;
        }

        .security-badge-grid {
            position: relative;
            z-index: 10;
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sec-badge-item {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            color: #CBD5E1;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .sec-badge-item i,
        .sec-badge-item svg {
            color: var(--gold-primary);
            font-size: 1.15rem;
            width: 18px;
            text-align: center;
            flex-shrink: 0;
        }

        /* Right Form Pane */
        .login-form-pane {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem;
            background: radial-gradient(circle at 50% 50%, rgba(245, 158, 11, 0.03), transparent 60%), #06070B;
        }

        .login-card-pro {
            background: var(--bg-card);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid var(--border-gold);
            border-radius: 24px;
            width: 100%;
            max-width: 440px;
            padding: 3rem 2.6rem;
            box-shadow: 0 30px 70px rgba(0, 0, 0, 0.85), 0 0 35px rgba(245, 158, 11, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }

        .logo-emblem-box {
            width: 54px;
            height: 54px;
            background: var(--gold-gradient);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: 900;
            color: #0E0800;
            margin: 0 auto 1.2rem auto;
            box-shadow: 0 6px 20px rgba(245, 158, 11, 0.35);
        }

        .input-pro-group {
            margin-bottom: 1.35rem;
        }

        .input-pro-group label {
            display: block;
            font-size: 0.84rem;
            color: #CBD5E1;
            margin-bottom: 0.45rem;
            font-weight: 600;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper i,
        .input-wrapper svg {
            position: absolute;
            left: 1rem;
            width: 18px;
            text-align: center;
            font-size: 0.95rem;
            color: #64748B;
            pointer-events: none;
            transition: color 0.2s;
        }

        .input-pro-group input {
            width: 100%;
            background: rgba(255, 255, 255, 0.035);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 12px;
            color: white;
            padding: 0.8rem 1rem 0.8rem 2.8rem;
            font-size: 0.92rem;
            outline: none;
            transition: all 0.22s;
        }

        .input-pro-group input:focus {
            border-color: var(--gold-primary);
            background: rgba(255, 255, 255, 0.06);
            box-shadow: 0 0 18px rgba(245, 158, 11, 0.22);
        }

        .input-pro-group input:focus + i,
        .input-pro-group input:focus ~ i,
        .input-pro-group input:focus + svg,
        .input-pro-group input:focus ~ svg {
            color: var(--gold-primary);
        }

        .btn-gold-pro {
            background: var(--gold-gradient);
            color: #0E0800;
            width: 100%;
            padding: 0.88rem;
            border-radius: 12px;
            font-weight: 800;
            font-size: 1rem;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            box-shadow: 0 6px 22px rgba(245, 158, 11, 0.35);
            transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-gold-pro:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(245, 158, 11, 0.55);
            color: #000;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #F87171;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            font-size: 0.84rem;
            margin-bottom: 1.3rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
        <!-- Left Hero Showcase -->
        <div class="login-visual-pane">
            <div class="login-visual-bg"></div>
            <div class="login-visual-overlay"></div>

            <div class="visual-pane-content">
                <div class="brand-pill">
                    <span class="live-dot" style="width: 7px; height: 7px; background: #10B981; border-radius: 50%;"></span>
                    <span>આસ્થાવાણી (Aasthavani) પ્રશાસનિક કંટ્રોલ સેન્ટર</span>
                </div>

                <h1 class="visual-title">AASTHAVANI<br>ENTERPRISE SUITE</h1>
                
                <div class="visual-shloka">
                    "असतो मा सद्गमय । तमसो मा ज्योतिर्गमय ।"
                </div>

                <p class="visual-narrative">
                    લાખો શ્રદ્ધાળુઓ અને ભક્તો માટે અખંડ આધ્યાત્મિક ધારા, અલ્ટ્રા-હાઇ ડેફિનેશન વિડિયો પ્રસારણ અને પવિત્ર ઓડિયો સ્ટ્રીમિંગનું સુરક્ષિત સેન્ટ્રલ કંટ્રોલ પ્લેટફોર્મ.
                </p>
            </div>

            <div class="security-badge-grid">
                <div class="sec-badge-item">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>AES-256 Bit એન્ક્રિપ્શન</span>
                </div>
                <div class="sec-badge-item">
                    <i class="fa-solid fa-lock"></i>
                    <span>Zero-Trust API ગેટવે</span>
                </div>
                <div class="sec-badge-item">
                    <i class="fa-solid fa-database"></i>
                    <span>અખંડ ઓડિટ ટ્રેઈલ</span>
                </div>
            </div>
        </div>

        <!-- Right Authentication Panel -->
        <div class="login-form-pane">
            <div class="login-card-pro">
                <div style="text-align: center; margin-bottom: 2rem;">
                    <img src="{{ asset('images/brand/aasthavani-logo-3d.jpg') }}" alt="Aasthavani 3D Logo" style="height: 68px; width: auto; border-radius: 14px; object-fit: cover; margin: 0 auto 1.1rem auto; display: block; box-shadow: 0 8px 26px rgba(245, 158, 11, 0.35); border: 1px solid rgba(245, 158, 11, 0.35);">
                    <h2 style="font-family: var(--font-heading, 'Manrope', sans-serif); font-size: 1.45rem; font-weight: 800; color: white;">એડમિન લૉગિન</h2>
                    <p style="font-size: 0.72rem; color: var(--gold-primary); letter-spacing: 2px; font-weight: 700; margin-top: 0.3rem;">
                        Admin Verification Portal
                    </p>
                </div>

                @if(session('error'))
                    <div class="alert-error">
                        <i class="fa-solid fa-triangle-exclamation" style="font-size: 1rem; flex-shrink: 0; color: #EF4444;"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <form action="{{ route('admin.login.post') }}" method="POST" id="adminLoginForm">
                    @csrf
                    <div class="input-pro-group">
                        <label for="adminEmail">એડમિન ઈમેલ અથવા ફોન નંબર</label>
                        <div class="input-wrapper">
                            <input type="text" id="adminEmail" name="email_or_phone" value="{{ old('email_or_phone') }}" required placeholder="તમારો અધિકૃત ઈમેલ અથવા ફોન દાખલ કરો" autocomplete="username">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                    </div>

                    <div class="input-pro-group">
                        <label for="adminPassword">સુરક્ષિત પાસવર્ડ (Password)</label>
                        <div class="input-wrapper">
                            <input type="password" id="adminPassword" name="password" value="" required placeholder="••••••••" autocomplete="current-password">
                            <i class="fa-solid fa-key"></i>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.6rem; font-size: 0.82rem; color: #94A3B8;">
                        <label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer;">
                            <input type="checkbox" name="remember" checked style="accent-color: var(--gold-primary);">
                            <span>સેશન યાદ રાખો (Remember)</span>
                        </label>
                        <span style="color: #64748B; font-size: 0.76rem;">SSL એન્ક્રિપ્ટેડ</span>
                    </div>

                    <button type="submit" class="btn-gold-pro">
                        <i class="fa-solid fa-shield-halved" style="font-size: 1.05rem;"></i>
                        સુરક્ષિત એડમિન પ્રવેશ (Login)
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1.8rem; font-size: 0.78rem; color: #64748B; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 1.1rem; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                    <i class="fa-solid fa-shield-halved" style="color: var(--gold-primary);"></i>
                    <span>ફક્ત અધિકૃત પ્રશાસક કર્મચારીઓ માટે સુરક્ષિત પ્રવેશ પોર્ટલ</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
