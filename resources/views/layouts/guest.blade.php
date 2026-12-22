<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.tracking')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ea580c">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'Successworks')</title>

    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('theme.css') }}?v=3" rel="stylesheet">
    <style>
        /* Claymorphism Auth Card */
        .auth-card {
            background: #fff;
            border: 1.5px solid rgba(141,186,18,0.18);
            border-top: 6px solid #8DBA12;
            border-radius: 28px;
            box-shadow:
                8px 10px 32px rgba(10,10,10,0.06),
                0 4px 12px rgba(10,10,10,0.01),
                inset 0 2px 0 rgba(255,255,255,1);
        }
        .form-control:focus, .form-select:focus {
            border-color: #8DBA12;
            box-shadow: 0 0 0 3px rgba(10,10,10,0.05);
        }
        .form-control, .form-select {
            border: 1.5px solid rgba(141,186,18,0.22) !important;
            border-radius: 14px !important;
            background: #fff !important;
            box-shadow: inset 0 2px 4px rgba(10,10,10,0.02) !important;
        }
        .text-dark-blue { color: #0A0A0A !important; }
        .btn-dark-blue {
            background: linear-gradient(135deg, #C7FF2E, #C7FF2E);
            color: #0A0A0A; font-weight: 700; transition: all 0.25s ease;
            border-radius: 14px !important;
            box-shadow: 0 4px 16px rgba(10,10,10,0.11), inset 0 1px 0 rgba(255,255,255,0.2) !important;
        }
        .btn-dark-blue:hover {
            background: linear-gradient(135deg, #C7FF2E, #C7FF2E);
            color: #0A0A0A;
            box-shadow: 0 6px 22px rgba(10,10,10,0.14) !important;
            transform: translateY(-2px);
        }
        .form-control, .input-group-text, .btn, .form-select { min-height: 48px; }
        .touch-link { padding: 10px 0; display: inline-block; }
    </style>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    @stack('head')
    <link href="{{ asset('glass.css') }}" rel="stylesheet">
</head>
<body class="d-flex flex-column justify-content-center align-items-center min-vh-100">
    <button type="button" class="sw-lang-btn light" onclick="SWLang.open()" aria-label="Change language"
            style="position:fixed;top:14px;right:14px;z-index:1000;box-shadow:0 1px 2px rgba(10,10,10,0.02)">
        <i class="ph ph-globe-hemisphere-east"></i> <span data-sw-lang-label>English</span>
    </button>
    @yield('content')
    @include('partials.language-switcher')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
