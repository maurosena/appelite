<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar Sesión — ELITE URBAN STORE</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-elite.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-elite.jpg') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#0b0d13">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="ELITE POS">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">

    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    </noscript>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        html {
            color-scheme: dark;
            -webkit-text-size-adjust: 100%;
        }

        body {
            font-family: 'Outfit', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #0b0d13;
            background-image:
                radial-gradient(circle at 18% 15%, rgba(225, 29, 72, 0.16), transparent 34%),
                radial-gradient(circle at 82% 85%, rgba(16, 185, 129, 0.14), transparent 34%);
            color: #f1f5f9;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: calc(20px + env(safe-area-inset-top, 0px)) 16px calc(20px + env(safe-area-inset-bottom, 0px)) 16px;
        }

        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }

        .login-card {
            width: 100%;
            max-width: 440px;
            background: rgba(24, 29, 44, 0.96);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-top: 4px solid #e11d48;
            border-radius: 24px;
            padding: 32px 24px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65);
        }

        .form-control-touch {
            min-height: 54px;
            border-radius: 14px;
            font-size: 16px;
            background-color: #111520;
            border-color: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        .form-control-touch:focus {
            background-color: #151a28;
            border-color: #e11d48;
            box-shadow: 0 0 0 0.25rem rgba(225, 29, 72, 0.22);
        }

        .btn-login-touch {
            min-height: 56px;
            border-radius: 16px;
            font-weight: 800;
            font-size: 1.08rem;
            background: linear-gradient(135deg, #e11d48 0%, #be123c 100%);
            border: none;
            color: #fff;
            box-shadow: 0 12px 28px rgba(225, 29, 72, 0.4);
            transition: transform 0.12s ease;
        }

        .btn-login-touch:active {
            transform: scale(0.97);
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <img src="{{ asset('images/logo-elite.jpg') }}"
                 alt="ELITE STORE"
                 class="rounded-4 shadow border border-secondary border-opacity-50 mb-3"
                 style="width: 78px; height: 78px; object-fit: cover;">
            <h1 class="h3 fw-bolder text-white mb-1">ELITE URBAN STORE</h1>
            <div class="small text-secondary font-mono" style="letter-spacing: 1px;">
                DIESEL • HUGO BOSS • OAKLEY • POS
            </div>
        </div>

        @if (session('error'))
            <div class="alert alert-danger border-0 rounded-4 d-flex align-items-center gap-2 p-3 mb-3"
                 style="background: rgba(225, 29, 72, 0.2); color: #fda4af; border-left: 4px solid #e11d48 !important;">
                <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                <div class="small fw-semibold">{{ session('error') }}</div>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success border-0 rounded-4 d-flex align-items-center gap-2 p-3 mb-3"
                 style="background: rgba(16, 185, 129, 0.18); color: #6ee7b7; border-left: 4px solid #10b981 !important;">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div class="small fw-semibold">{{ session('success') }}</div>
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="loginInput" class="form-label small text-secondary fw-bold text-uppercase">
                    <i class="bi bi-person-fill text-danger me-1"></i> Usuario / Login
                </label>
                <input type="text"
                       name="login"
                       id="loginInput"
                       value="{{ old('login') }}"
                       class="form-control form-control-touch font-mono"
                       placeholder="Ej: admin o vendedor1"
                       autocomplete="username"
                       autofocus
                       required>
            </div>

            <div class="mb-4">
                <label for="passwordInput" class="form-label small text-secondary fw-bold text-uppercase">
                    <i class="bi bi-shield-lock-fill text-danger me-1"></i> Contraseña
                </label>
                <input type="password"
                       name="password"
                       id="passwordInput"
                       class="form-control form-control-touch font-mono"
                       placeholder="••••••••••"
                       autocomplete="current-password"
                       required>
            </div>

            <button type="submit" class="btn btn-login-touch w-100">
                <i class="bi bi-box-arrow-in-right me-1"></i> INGRESAR AL SISTEMA
            </button>
        </form>
    </div>
</body>
</html>
