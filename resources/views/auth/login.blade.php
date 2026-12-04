@php
    $generalError = null;
    $emailFieldError = null;
    $passwordFieldError = null;

    $sessionError = session('error') ?? session('failed');
    $turnstileErr = $errors->first('cf-turnstile-response');
    $rawEmailErr = $errors->first('email');
    $rawPasswordErr = $errors->first('password');

    $allServerMessages = implode(' ', array_filter([$sessionError, $turnstileErr, $rawEmailErr, $rawPasswordErr]));

    if (preg_match('/too many|terlalu banyak|throttle|429/i', $allServerMessages)) {
        $generalError = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
    } elseif ($turnstileErr) {
        $generalError = $turnstileErr;
    } elseif ($sessionError) {
        $generalError = $sessionError;
    } elseif ($rawEmailErr && preg_match('/salah|credentials|match|tidak cocok|failed/i', $rawEmailErr)) {
        $generalError = 'Email atau kata sandi salah';
    } else {
        if ($rawEmailErr) {
            $emailFieldError = preg_match('/wajib|required/i', $rawEmailErr)
                ? 'Wajib diisi'
                : 'Format email tidak valid';
        }
        if ($rawPasswordErr) {
            $passwordFieldError = preg_match('/wajib|required/i', $rawPasswordErr)
                ? 'Wajib diisi'
                : $rawPasswordErr;
        }
    }

    $statusMessage = session('success') ?? session('status');
    $hasForgotRoute = \Illuminate\Support\Facades\Route::has('password.request');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Login Pengelola — Jumala Living</title>
    <link rel="icon" href="{{ asset('logo.jpeg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif

    <style>
        :root {
            --espresso-950: #210F08;
            --espresso-900: #2B140C;
            --espresso-800: #3B1D12;
            --espresso-700: #4E291B;
            --espresso-600: #5C3526;
            --gold-600: #7E5B21;
            --gold-500: #B68A3C;
            --gold-400: #E8D09E;
            --canvas: #FAF6F0;
            --surface: #FFFFFF;
            --border-subtle: #DFD2C0;
            --border-divider: #E5D9C8;
            --input-border: #8F796B;
            --input-border-hover: #6A5244;
            --input-border-focus: #6B4A1E;
            --text-main: #29130C;
            --text-secondary: #5A453A;
            --text-muted: #665043;
            --placeholder: #745D50;
            --error-text: #B42318;
            --error-border: #C4322B;
            --error-bg: #FEF2F2;
            --warn-text: #8C5319;
            --warn-bg: #FFF9EE;
            --success-text: #065F46;
            --success-bg: #ECFDF5;
            --font-serif: 'Playfair Display', Georgia, serif;
            --font-sans: 'DM Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--canvas);
            background-image:
                radial-gradient(circle at 14% 16%, rgba(182, 138, 60, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 86% 84%, rgba(59, 29, 18, 0.08) 0%, transparent 45%),
                url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40' viewBox='0 0 40 40'%3E%3Cg fill='%233B1D12' fill-opacity='0.04'%3E%3Ccircle cx='20' cy='20' r='1'/%3E%3C/g%3E%3C/svg%3E"),
                linear-gradient(145deg, #FBF7F0 0%, #F4ECDF 52%, #EFE3D2 100%);
            color: var(--text-main);
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 24px;
            -webkit-font-smoothing: antialiased;
        }

        .login-shell {
            width: 100%;
            max-width: 1280px;
            background: var(--surface);
            border: 1px solid var(--border-subtle);
            border-radius: 20px;
            box-shadow: 0 24px 48px -18px rgba(41, 19, 12, 0.16), 0 6px 16px rgba(41, 19, 12, 0.06);
            overflow: hidden;
            display: grid;
            grid-template-columns: minmax(420px, 46%) 1fr;
            align-items: stretch;
        }

        /* Left Dark Espresso Panel */
        .login-brand-panel {
            background: linear-gradient(165deg, #432215 0%, #3B1D12 54%, #241009 100%);
            color: #FFFDF9;
            padding: 48px 44px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .brand-decor-circle {
            position: absolute;
            right: -88px;
            bottom: -88px;
            width: 260px;
            height: 260px;
            border-radius: 50%;
            border: 2px solid #E8D09E;
            opacity: 0.07;
            pointer-events: none;
            z-index: 0;
        }

        .brand-decor-circle::after {
            content: '';
            position: absolute;
            inset: 34px;
            border-radius: 50%;
            border: 1px solid #E8D09E;
        }

        .brand-panel-content {
            position: relative;
            z-index: 1;
        }

        .brand-mark {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .brand-mark-logo {
            width: 60px;
            height: 60px;
            border-radius: 14px;
            border: 1.5px solid rgba(232, 208, 158, 0.55);
            overflow: hidden;
            background: #361B10;
            flex-shrink: 0;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.24);
        }

        .brand-mark-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transform: scale(2.15) translateY(9.2%);
            display: block;
        }

        .brand-mark-name {
            font-family: var(--font-serif);
            font-size: 1.375rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.2;
            color: #FFFDF9;
        }

        .brand-mark-name span {
            color: var(--gold-400);
        }

        .brand-mark-sub {
            font-size: 0.75rem;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--gold-400);
            font-weight: 600;
            margin-top: 4px;
        }

        .brand-copy {
            margin: 40px 0 32px;
        }

        .brand-copy h2 {
            font-family: var(--font-serif);
            font-size: 1.875rem;
            font-weight: 700;
            line-height: 1.28;
            margin-bottom: 12px;
            color: #FFFDF9;
        }

        .brand-copy p {
            font-size: 0.9375rem;
            line-height: 1.65;
            color: #F3E7DA;
        }

        .brand-features {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .brand-features li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.875rem;
            line-height: 1.45;
            color: #F7EFE6;
            font-weight: 500;
        }

        .brand-features i {
            color: var(--gold-400);
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .brand-location {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid rgba(232, 208, 158, 0.24);
            font-size: 0.875rem;
            line-height: 1.45;
            color: #EDD9BE;
            display: flex;
            align-items: center;
            gap: 8px;
            position: relative;
            z-index: 1;
        }

        .brand-location i {
            color: var(--gold-400);
            flex-shrink: 0;
        }

        /* Right Form Panel */
        .login-form-panel {
            padding: 48px 56px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: var(--surface);
        }

        .login-form-inner {
            width: 100%;
            max-width: 460px;
            margin: 0 auto;
        }

        .form-eyebrow {
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--gold-600);
            margin-bottom: 8px;
        }

        .form-heading {
            font-family: var(--font-serif);
            font-size: 1.875rem;
            font-weight: 700;
            line-height: 1.24;
            color: var(--text-main);
            margin-bottom: 8px;
        }

        .form-subheading {
            font-size: 0.9375rem;
            line-height: 1.5;
            color: var(--text-secondary);
            margin-bottom: 32px;
        }

        .alert-box {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 24px;
        }

        .alert-box[hidden] {
            display: none;
        }

        .alert-box i {
            flex-shrink: 0;
            margin-top: 2px;
        }

        .alert-error {
            background: var(--error-bg);
            border: 1px solid #F5B5B2;
            color: var(--error-text);
        }

        .alert-success {
            background: var(--success-bg);
            border: 1px solid #A7F3D0;
            color: var(--success-text);
        }

        .field-group {
            margin-bottom: 24px;
        }

        .field-group--password {
            margin-bottom: 0;
        }

        .field-label {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 8px;
        }

        .required-mark {
            color: var(--error-text);
            font-weight: 700;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 1rem;
            pointer-events: none;
        }

        .field-input {
            width: 100%;
            min-height: 48px;
            height: 48px;
            padding: 10px 16px 10px 42px;
            border: 1.5px solid var(--input-border);
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.9375rem;
            color: var(--text-main);
            background: var(--surface);
            transition: border-color 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
        }

        .field-input--password {
            padding-right: 52px;
        }

        .field-input::placeholder {
            color: var(--placeholder);
            opacity: 1;
        }

        .field-input:hover {
            border-color: var(--input-border-hover);
        }

        .field-input:focus {
            outline: none;
            border-color: var(--input-border-focus);
            box-shadow: 0 0 0 3px rgba(182, 138, 60, 0.38);
        }

        .field-input:focus-visible {
            outline: 2px solid transparent;
            border-color: var(--input-border-focus);
            box-shadow: 0 0 0 3px rgba(182, 138, 60, 0.42);
        }

        .field-input.is-invalid {
            border-color: var(--error-border);
            background-color: #FFF7F6;
        }

        .field-input.is-invalid:focus,
        .field-input.is-invalid:focus-visible {
            border-color: var(--error-border);
            box-shadow: 0 0 0 3px rgba(196, 50, 43, 0.28);
        }

        .toggle-pw-btn {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .toggle-pw-btn:hover {
            color: var(--espresso-800);
            background-color: rgba(59, 29, 18, 0.06);
        }

        .field-error {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.4;
            color: var(--error-text);
        }

        .field-error[hidden] {
            display: none;
        }

        .field-error i {
            font-size: 0.875rem;
            flex-shrink: 0;
        }

        .caps-hint {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-top: 6px;
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.4;
            color: var(--warn-text);
        }

        .caps-hint[hidden] {
            display: none;
        }

        .form-options-row {
            margin-top: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px 16px;
        }

        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-secondary);
            cursor: pointer;
            user-select: none;
        }

        .remember-checkbox {
            width: 18px;
            height: 18px;
            accent-color: var(--espresso-800);
            cursor: pointer;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .forgot-link {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            padding: 4px 2px;
            border: none;
            background: transparent;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--espresso-700);
            text-decoration: none;
            cursor: pointer;
            transition: color 0.15s ease;
        }

        .forgot-link:hover {
            color: var(--gold-600);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .forgot-notice {
            margin-top: 8px;
            padding: 10px 14px;
            border-radius: 8px;
            background: #FAF5EB;
            border: 1px solid var(--border-subtle);
            color: var(--text-main);
            font-size: 0.8125rem;
            line-height: 1.45;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .forgot-notice[hidden] {
            display: none;
        }

        .forgot-notice i {
            color: var(--gold-600);
            margin-top: 2px;
            flex-shrink: 0;
        }

        .turnstile-wrap {
            margin-top: 20px;
        }

        .form-submit-area {
            margin-top: 24px;
        }

        .form-submit-area .alert-box {
            margin-bottom: 16px;
        }

        .btn-submit {
            width: 100%;
            min-height: 48px;
            padding: 12px 20px;
            border: none;
            border-radius: 10px;
            background: var(--espresso-800);
            color: #FFFDF9;
            font-family: inherit;
            font-size: 0.9375rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 16px rgba(59, 29, 18, 0.22);
            transition: transform 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        }

        .btn-submit:hover:not(:disabled) {
            background: var(--espresso-700);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(59, 29, 18, 0.28);
        }

        .btn-submit:active:not(:disabled) {
            background: var(--espresso-900);
            transform: translateY(0);
            box-shadow: 0 3px 10px rgba(59, 29, 18, 0.2);
        }

        .btn-submit:disabled {
            background: var(--espresso-600);
            opacity: 0.82;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-state-default,
        .btn-state-loading {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-state-default[hidden],
        .btn-state-loading[hidden] {
            display: none;
        }

        .btn-spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 253, 249, 0.35);
            border-top-color: #FFFDF9;
            border-radius: 50%;
            animation: jlSpin 0.7s linear infinite;
            flex-shrink: 0;
        }

        @keyframes jlSpin {
            to {
                transform: rotate(360deg);
            }
        }

        .form-footer-links {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--border-divider);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px 16px;
            font-size: 0.8125rem;
            color: var(--text-muted);
        }

        .back-home-link {
            min-height: 44px;
            color: var(--espresso-700);
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s ease;
        }

        .back-home-link:hover {
            color: var(--gold-600);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        a:focus-visible,
        button:focus-visible,
        input[type="checkbox"]:focus-visible {
            outline: 2px solid var(--input-border-focus);
            outline-offset: 3px;
        }

        @media (min-width: 1280px) {
            .login-brand-panel {
                padding: 56px 52px;
            }

            .login-form-panel {
                padding: 56px 64px;
            }
        }

        /* Tablet: 640px - 1023px */
        @media (max-width: 1023.98px) {
            .login-shell {
                max-width: 600px;
                grid-template-columns: 1fr;
            }

            .login-brand-panel {
                padding: 28px 32px;
            }

            .brand-copy {
                margin: 20px 0 0;
            }

            .brand-copy h2 {
                font-size: 1.5rem;
                margin-bottom: 6px;
            }

            .brand-features,
            .brand-location {
                display: none;
            }

            .login-form-panel {
                padding: 40px 32px;
            }

            .login-form-inner {
                max-width: none;
            }
        }

        /* Mobile: < 640px */
        @media (max-width: 639.98px) {
            body {
                padding: 0;
                align-items: stretch;
                background: var(--surface);
            }

            .login-shell {
                max-width: 100%;
                border: none;
                border-radius: 0;
                box-shadow: none;
                min-height: 100dvh;
                display: flex;
                flex-direction: column;
            }

            .login-brand-panel {
                padding: 16px 20px;
            }

            .brand-mark {
                gap: 12px;
            }

            .brand-mark-logo {
                width: 44px;
                height: 44px;
                border-radius: 10px;
            }

            .brand-mark-name {
                font-size: 1.125rem;
            }

            .brand-mark-sub {
                font-size: 0.6875rem;
                margin-top: 2px;
            }

            .brand-copy,
            .brand-features,
            .brand-location,
            .brand-decor-circle {
                display: none;
            }

            .login-form-panel {
                flex: 1 0 auto;
                justify-content: flex-start;
                padding: 24px 20px 32px;
            }

            .form-heading {
                font-size: 1.625rem;
            }

            .form-subheading {
                margin-bottom: 24px;
            }

            .field-input {
                font-size: 1rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }

            .btn-submit:hover:not(:disabled) {
                transform: none;
            }
        }
    </style>
</head>
<body>
    <main class="login-shell">
        <aside class="login-brand-panel" aria-label="Identitas Jumala Living">
            <div class="brand-decor-circle" aria-hidden="true"></div>

            <div class="brand-panel-content">
                <div class="brand-mark">
                    <div class="brand-mark-logo">
                        <img src="{{ asset('logo.jpeg') }}" alt="Lambang Jumala Living">
                    </div>
                    <div>
                        <div class="brand-mark-name">Jumala <span>Living</span></div>
                        <div class="brand-mark-sub">Premium Female Residence</div>
                    </div>
                </div>

                <div class="brand-copy">
                    <h2>Panel Pengelola Hunian Eksklusif</h2>
                    <p>Kelola ketersediaan kamar, tarif sewa, galeri foto, serta verifikasi pemesanan penghuni secara terpadu.</p>
                </div>

                <ul class="brand-features">
                    <li><i class="bi bi-door-open" aria-hidden="true"></i> <span>Manajemen Unit &amp; Status Kamar Real-Time</span></li>
                    <li><i class="bi bi-calendar2-check" aria-hidden="true"></i> <span>Verifikasi Booking &amp; Kwitansi Otomatis</span></li>
                    <li><i class="bi bi-images" aria-hidden="true"></i> <span>Sinkronisasi Langsung ke Website Publik</span></li>
                </ul>
            </div>

            <div class="brand-location">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
                <span>Jl. Kenanga No. 3, Lowokwaru, Malang</span>
            </div>
        </aside>

        <section class="login-form-panel" aria-labelledby="loginHeading">
            <div class="login-form-inner">
                <div class="form-eyebrow">Admin Portal</div>
                <h1 class="form-heading" id="loginHeading">Masuk ke Dashboard</h1>
                <p class="form-subheading">Gunakan akun pengelola Jumala Living Anda untuk melanjutkan.</p>

                @if(!empty($statusMessage))
                    <div class="alert-box alert-success" role="status">
                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        <span>{{ $statusMessage }}</span>
                    </div>
                @endif

                <form id="loginForm" method="POST" action="{{ route('login.post') }}" novalidate>
                    @csrf

                    <div class="field-group">
                        <label for="email" class="field-label">
                            <span>Alamat Email</span>
                            <span class="required-mark" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>
                        <div class="input-wrap">
                            <i class="bi bi-envelope input-icon" aria-hidden="true"></i>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                class="field-input {{ $emailFieldError ? 'is-invalid' : '' }}"
                                placeholder="admin@jumalaliving.com"
                                autocomplete="username"
                                inputmode="email"
                                required
                                autofocus
                                aria-invalid="{{ $emailFieldError ? 'true' : 'false' }}"
                                @if($emailFieldError) aria-describedby="emailError" @endif
                            >
                        </div>
                        <div class="field-error" id="emailError" @if(!$emailFieldError) hidden @endif>
                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                            <span id="emailErrorText">{{ $emailFieldError }}</span>
                        </div>
                    </div>

                    <div class="field-group field-group--password">
                        <label for="password" class="field-label">
                            <span>Kata Sandi</span>
                            <span class="required-mark" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>
                        <div class="input-wrap">
                            <i class="bi bi-lock input-icon" aria-hidden="true"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="field-input field-input--password {{ $passwordFieldError ? 'is-invalid' : '' }}"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                                aria-invalid="{{ $passwordFieldError ? 'true' : 'false' }}"
                                @if($passwordFieldError) aria-describedby="passwordError" @endif
                            >
                            <button
                                type="button"
                                class="toggle-pw-btn"
                                id="togglePasswordBtn"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                            >
                                <i class="bi bi-eye" id="togglePasswordIcon" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="field-error" id="passwordError" @if(!$passwordFieldError) hidden @endif>
                            <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i>
                            <span id="passwordErrorText">{{ $passwordFieldError }}</span>
                        </div>
                        <div class="caps-hint" id="capsLockHint" role="status" aria-live="polite" hidden>
                            <i class="bi bi-capslock-fill" aria-hidden="true"></i>
                            <span>Caps Lock sedang aktif</span>
                        </div>
                    </div>

                    <div class="form-options-row">
                        <label for="remember" class="remember-label">
                            <input
                                type="checkbox"
                                id="remember"
                                name="remember"
                                value="1"
                                class="remember-checkbox"
                                {{ old('remember') ? 'checked' : '' }}
                            >
                            <span>Ingat saya</span>
                        </label>

                        @if($hasForgotRoute)
                            <a href="{{ route('password.request') }}" class="forgot-link">Lupa kata sandi?</a>
                        @else
                            <button
                                type="button"
                                class="forgot-link"
                                id="forgotPasswordTrigger"
                                aria-expanded="false"
                                aria-controls="forgotPasswordNotice"
                            >
                                Lupa kata sandi?
                            </button>
                        @endif
                    </div>

                    @if(!$hasForgotRoute)
                        <div class="forgot-notice" id="forgotPasswordNotice" role="status" aria-live="polite" hidden>
                            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
                            <span>Hubungi super admin untuk reset kata sandi.</span>
                        </div>
                    @endif

                    @if (config('services.turnstile.enabled', true) && !empty(config('services.turnstile.site_key')))
                        <div class="turnstile-wrap">
                            <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
                        </div>
                    @endif

                    <div class="form-submit-area">
                        <div
                            class="alert-box alert-error"
                            id="loginAlert"
                            role="alert"
                            aria-live="assertive"
                            @if(empty($generalError)) hidden @endif
                        >
                            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                            <span id="loginAlertText">{{ $generalError }}</span>
                        </div>

                        <button type="submit" class="btn-submit" id="submitBtn" aria-busy="false">
                            <span class="btn-state-default" id="submitBtnDefault">
                                <span>Masuk Dashboard</span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </span>
                            <span class="btn-state-loading" id="submitBtnLoading" hidden>
                                <span class="btn-spinner" aria-hidden="true"></span>
                                <span>Memproses…</span>
                            </span>
                        </button>
                    </div>
                </form>

                <div class="form-footer-links">
                    <a href="{{ route('home') }}" class="back-home-link">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                        <span>Kembali ke Website</span>
                    </a>
                    <span>&copy; {{ date('Y') }} Jumala Living</span>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('loginForm');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const emailErrorEl = document.getElementById('emailError');
            const emailErrorText = document.getElementById('emailErrorText');
            const passwordErrorEl = document.getElementById('passwordError');
            const passwordErrorText = document.getElementById('passwordErrorText');
            const capsLockHint = document.getElementById('capsLockHint');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const toggleIcon = document.getElementById('togglePasswordIcon');
            const forgotTrigger = document.getElementById('forgotPasswordTrigger');
            const forgotNotice = document.getElementById('forgotPasswordNotice');
            const submitBtn = document.getElementById('submitBtn');
            const submitDefault = document.getElementById('submitBtnDefault');
            const submitLoading = document.getElementById('submitBtnLoading');
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

            let isSubmitting = false;

            function syncAriaDescribedBy(inputEl, ids) {
                const activeIds = ids.filter(Boolean);
                if (activeIds.length > 0) {
                    inputEl.setAttribute('aria-describedby', activeIds.join(' '));
                } else {
                    inputEl.removeAttribute('aria-describedby');
                }
            }

            function setFieldError(inputEl, errorEl, errorTextEl, message, extraIds) {
                if (message) {
                    errorTextEl.textContent = message;
                    errorEl.hidden = false;
                    inputEl.classList.add('is-invalid');
                    inputEl.setAttribute('aria-invalid', 'true');
                    syncAriaDescribedBy(inputEl, [errorEl.id].concat(extraIds || []));
                } else {
                    errorTextEl.textContent = '';
                    errorEl.hidden = true;
                    inputEl.classList.remove('is-invalid');
                    inputEl.setAttribute('aria-invalid', 'false');
                    syncAriaDescribedBy(inputEl, extraIds || []);
                }
            }

            function validateEmail() {
                const value = emailInput.value.trim();
                if (!value) {
                    setFieldError(emailInput, emailErrorEl, emailErrorText, 'Wajib diisi');
                    return false;
                }
                if (!emailRegex.test(value)) {
                    setFieldError(emailInput, emailErrorEl, emailErrorText, 'Format email tidak valid');
                    return false;
                }
                setFieldError(emailInput, emailErrorEl, emailErrorText, '');
                return true;
            }

            function getPasswordExtraDescribedBy() {
                return capsLockHint && !capsLockHint.hidden ? [capsLockHint.id] : [];
            }

            function validatePassword() {
                const value = passwordInput.value;
                if (!value) {
                    setFieldError(passwordInput, passwordErrorEl, passwordErrorText, 'Wajib diisi', getPasswordExtraDescribedBy());
                    return false;
                }
                setFieldError(passwordInput, passwordErrorEl, passwordErrorText, '', getPasswordExtraDescribedBy());
                return true;
            }

            function setLoadingState(loading) {
                isSubmitting = loading;
                if (!submitBtn) return;
                submitBtn.disabled = loading;
                submitBtn.setAttribute('aria-busy', loading ? 'true' : 'false');
                if (submitDefault) submitDefault.hidden = loading;
                if (submitLoading) submitLoading.hidden = !loading;
            }

            // Password visibility toggle
            if (toggleBtn && passwordInput && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isHidden ? 'text' : 'password');
                    toggleIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                    toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                });
            }

            // Forgot password inline guidance fallback
            if (forgotTrigger && forgotNotice) {
                forgotTrigger.addEventListener('click', function () {
                    const willShow = forgotNotice.hidden;
                    forgotNotice.hidden = !willShow;
                    forgotTrigger.setAttribute('aria-expanded', willShow ? 'true' : 'false');
                });
            }

            // Caps Lock detection on password field
            function updateCapsLockState(event) {
                if (!capsLockHint || typeof event.getModifierState !== 'function') return;
                const active = event.getModifierState('CapsLock');
                capsLockHint.hidden = !active;
                const currentError = passwordErrorEl && !passwordErrorEl.hidden ? passwordErrorEl.id : '';
                syncAriaDescribedBy(passwordInput, [currentError, active ? capsLockHint.id : '']);
            }

            if (passwordInput) {
                passwordInput.addEventListener('keydown', updateCapsLockState);
                passwordInput.addEventListener('keyup', updateCapsLockState);
                passwordInput.addEventListener('focus', updateCapsLockState);
                passwordInput.addEventListener('blur', function () {
                    if (capsLockHint) {
                        capsLockHint.hidden = true;
                    }
                    validatePassword();
                });
                passwordInput.addEventListener('input', function () {
                    if (passwordInput.classList.contains('is-invalid')) {
                        validatePassword();
                    }
                });
            }

            if (emailInput) {
                emailInput.addEventListener('blur', validateEmail);
                emailInput.addEventListener('input', function () {
                    if (emailInput.classList.contains('is-invalid')) {
                        validateEmail();
                    }
                });
            }

            // Mobile keyboard scroll helper so focused field / submit remains visible
            function scrollFocusedFieldIntoView(target) {
                if (!target || window.innerWidth >= 640) return;
                window.setTimeout(function () {
                    target.scrollIntoView({
                        behavior: prefersReducedMotion ? 'auto' : 'smooth',
                        block: 'center'
                    });
                }, 180);
            }

            [emailInput, passwordInput].forEach(function (el) {
                if (!el) return;
                el.addEventListener('focus', function () {
                    scrollFocusedFieldIntoView(el);
                });
            });

            if (window.visualViewport) {
                window.visualViewport.addEventListener('resize', function () {
                    const active = document.activeElement;
                    if (active === emailInput || active === passwordInput) {
                        scrollFocusedFieldIntoView(active);
                    }
                });
            }

            // Form submission & double-submit prevention
            if (form) {
                form.addEventListener('submit', function (event) {
                    if (isSubmitting) {
                        event.preventDefault();
                        return;
                    }

                    const emailValid = validateEmail();
                    const passwordValid = validatePassword();

                    if (!emailValid || !passwordValid) {
                        event.preventDefault();
                        if (!emailValid) {
                            emailInput.focus();
                        } else {
                            passwordInput.focus();
                        }
                        return;
                    }

                    setLoadingState(true);
                });
            }

            window.addEventListener('pageshow', function () {
                setLoadingState(false);
            });
        });
    </script>
</body>
</html>
