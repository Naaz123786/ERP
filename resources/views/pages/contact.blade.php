@if($isLoggedIn)
    @extends('layouts.app')

    @section('title', 'Contact Us — Successworks')

    @section('topbar-title')
        <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
            <i class="ph ph-phone-call" style="color: #0A0A0A;"></i> Contact Us
        </div>
    @endsection

    @push('head')
        @include('pages._contact_styles')
    @endpush

    @section('content')
    <div class="content contact-scroll-wrapper">
        <div class="contact-wrap">
            @include('pages._contact_body')
        </div>
    </div>
    @endsection

@else
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
        <title>Contact Us — Successworks</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
        <script src="https://unpkg.com/@phosphor-icons/web"></script>
        <link href="{{ asset('theme.css') }}" rel="stylesheet">
        <link href="{{ asset('app-layout.css') }}" rel="stylesheet">
        @include('pages._contact_styles')
        <style>
            .public-topbar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 16px 28px;
                background: #0A0A0A;
            }
            .public-topbar .brand {
                color: #fff;
                font-weight: 800;
                font-size: 16px;
                text-decoration: none;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .public-topbar .login-link {
                color: #C9D0D6;
                font-weight: 600;
                font-size: 13.5px;
                text-decoration: none;
                background: rgba(255,255,255,0.08);
                padding: 8px 16px;
                border-radius: 8px;
                transition: background 0.15s;
            }
            .public-topbar .login-link:hover {
                background: rgba(255,255,255,0.18);
                color: #fff;
            }
        </style>
    </head>
    <body style="background: #F7F7F1; margin: 0; padding: 0;">
        <div class="public-topbar">
            <div style="display:flex; align-items:center; gap:12px;">
                <a href="{{ route('login') }}" onclick="if(document.referrer && document.referrer.indexOf(window.location.host) !== -1 && document.referrer !== window.location.href){ history.back(); return false; }" style="display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:10px; background:rgba(255,255,255,0.12); color:#fff; text-decoration:none; font-size:18px;" title="Back">
                    <i class="ph-bold ph-arrow-left"></i>
                </a>
                <a class="brand" href="{{ route('login') }}">
                    <i class="ph-fill ph-buildings" style="color: #0A0A0A; font-size: 20px;"></i> Successworks
                </a>
            </div>
            <a class="login-link" href="{{ route('login') }}">Log in</a>
        </div>

        <div style="padding: 32px 16px 80px; overflow-y: auto;">
            <div class="contact-wrap">
                @include('pages._contact_body')
            </div>
        </div>
    </body>
    </html>
@endif
