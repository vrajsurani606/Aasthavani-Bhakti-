<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Factor Verification — Aasthavani Control Center</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #F4F6F9;
            color: #334155;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            padding: 2.25rem 2rem;
            box-shadow: 0 20px 40px -15px rgba(15, 23, 42, 0.1);
        }
        .logo-wrap {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 1.5rem;
        }
        .logo-wrap img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid #FDE68A;
        }
        h1 {
            font-family: 'Manrope', system-ui, sans-serif;
            font-size: 1.4rem;
            font-weight: 800;
            color: #0F172A;
            margin-bottom: 0.35rem;
        }
        .sub {
            font-size: 0.86rem;
            color: #64748B;
            line-height: 1.5;
            margin-bottom: 1.5rem;
        }
        .alert-err {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            padding: 0.75rem 0.9rem;
            border-radius: 10px;
            font-size: 0.83rem;
            margin-bottom: 1.1rem;
        }
        label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.4rem;
        }
        input[type="text"] {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1.5px solid #CBD5E1;
            border-radius: 10px;
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.18em;
            text-align: center;
            color: #0F172A;
            outline: none;
            transition: border-color 0.15s;
        }
        input[type="text"]:focus {
            border-color: #D97706;
        }
        .btn-submit {
            width: 100%;
            margin-top: 1.25rem;
            padding: 0.85rem 1.2rem;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #F59E0B 0%, #D97706 100%);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.92rem;
            cursor: pointer;
            box-shadow: 0 8px 20px -6px rgba(217, 119, 6, 0.45);
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.15rem;
            font-size: 0.82rem;
            color: #64748B;
            text-decoration: none;
        }
        .back-link:hover { color: #0F172A; }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo-wrap">
            <img src="{{ asset('images/brand/aasthavani-icon-3d.jpg') }}" alt="Aasthavani">
            <div>
                <div style="font-weight: 800; font-size: 0.95rem; color: #0F172A;">AASTHAVANI</div>
                <div style="font-size: 0.72rem; font-weight: 700; color: #D97706; letter-spacing: 0.05em;">2FA VERIFICATION</div>
            </div>
        </div>

        <h1>Two-Factor Authentication</h1>
        <p class="sub">
            Enter the 6-digit code from your Authenticator app for <strong>{{ $maskedEmail }}</strong> (or use a recovery code).
        </p>

        @if(session('error'))
            <div class="alert-err"><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.two_factor.verify') }}">
            @csrf
            <label for="twoFactorCode">Authenticator or Recovery Code</label>
            <input type="text" id="twoFactorCode" name="code" required autofocus autocomplete="one-time-code" placeholder="000000">
            <button type="submit" class="btn-submit">
                <i class="fa-solid fa-shield-halved"></i> Verify &amp; Sign In
            </button>
        </form>

        <a href="{{ route('admin.login') }}" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Admin Login
        </a>
    </div>
</body>
</html>
