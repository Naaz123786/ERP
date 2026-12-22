@if($isLoggedIn)
    @extends('layouts.app')

    @section('title', 'Technical Support — Successworks')

    @section('topbar-title')
        <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 10px;">
            <i class="ph ph-headset" style="color: #0A0A0A;"></i> Technical Support
        </div>
    @endsection

    @section('content')
    <style>
        .tech-scroll-wrapper {
            flex: 1 1 auto;
            overflow-y: auto !important;
            overflow-x: hidden;
            width: 100%;
            height: calc(100vh - 60px);
            -webkit-overflow-scrolling: touch;
            box-sizing: border-box;
        }

        .tech-card-container {
            padding: 24px;
            max-width: 720px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        .tech-main-card {
            background: #ffffff;
            border: 1px solid #F7F7F1;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 4px 16px rgba(10,10,10,0.02);
        }

        .tech-profile-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 24px;
        }

        .tech-avatar {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            background: #EEFBC9;
            color: #0A0A0A;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            flex-shrink: 0;
        }

        .tech-name {
            font-size: 20px;
            font-weight: 800;
            color: #0A0A0A;
            margin: 0;
            line-height: 1.2;
        }

        .tech-role {
            font-size: 13.5px;
            color: #5B626B;
            font-weight: 600;
            margin-top: 3px;
        }

        .tech-divider {
            border: none;
            border-top: 1px dashed #F7F7F1;
            margin: 24px 0;
        }

        .tech-contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }

        .tech-channel-card {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 20px;
            border-radius: 12px;
            text-decoration: none;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .tech-channel-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(10,10,10,0.03);
        }

        .tech-channel-card.whatsapp {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
        }
        .tech-channel-card.whatsapp .icon {
            color: #16a34a;
            font-size: 28px;
        }
        .tech-channel-card.whatsapp .lbl {
            color: #16a34a;
        }

        .tech-channel-card.email {
            background: #F7F7F1;
            border: 1px solid #fecaca;
        }
        .tech-channel-card.email .icon {
            color: #dc2626;
            font-size: 28px;
        }
        .tech-channel-card.email .lbl {
            color: #dc2626;
        }

        .tech-channel-label {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .tech-channel-val {
            font-size: 15px;
            font-weight: 800;
            color: #0A0A0A;
            margin-top: 2px;
            word-break: break-all;
        }

        .tech-remote-box {
            background: #F7F7F1;
            border: 1px solid #F7F7F1;
            border-radius: 14px;
            padding: 22px;
        }

        .tech-remote-hd {
            font-size: 12.5px;
            font-weight: 800;
            color: #5B626B;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
        }

        .tech-remote-desc {
            font-size: 13.5px;
            color: #5B626B;
            line-height: 1.5;
            margin-bottom: 18px;
        }

        .tech-remote-btns {
            display: flex;
            gap: 16px;
        }

        .btn-remote {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-remote-anydesk {
            background: #ffffff;
            border: 1.5px solid #ef4444;
            color: #dc2626;
        }
        .btn-remote-anydesk:hover {
            background: #F7F7F1;
        }

        .btn-remote-teamviewer {
            background: #ffffff;
            border: 1.5px solid #8DBA12;
            color: #0A0A0A;
        }
        .btn-remote-teamviewer:hover {
            background: #EEFBC9;
        }

        @media (max-width: 640px) {
            .tech-card-container { padding: 16px; }
            .tech-main-card { padding: 20px; }
            .tech-contact-grid { grid-template-columns: 1fr; }
            .tech-remote-btns { flex-direction: column; }
        }
    </style>

    <div class="tech-scroll-wrapper">
        <div class="tech-card-container">
            <div class="tech-main-card">
                
                <!-- Profile Header -->
                <div class="tech-profile-header">
                    <div class="tech-avatar">
                        <i class="ph ph-user"></i>
                    </div>
                    <div>
                        <h1 class="tech-name">{{ $technicalInfo['name'] }}</h1>
                        <div class="tech-role">{{ $technicalInfo['role'] }}</div>
                    </div>
                </div>

                <div class="tech-divider"></div>

                <!-- Contact Channels Grid -->
                <div class="tech-contact-grid">
                    <a href="https://wa.me/91{{ $technicalInfo['phone'] }}" target="_blank" class="tech-channel-card whatsapp">
                        <i class="ph-fill ph-whatsapp-logo icon"></i>
                        <div>
                            <div class="tech-channel-label lbl">WHATSAPP / PHONE</div>
                            <div class="tech-channel-val">+91 {{ $technicalInfo['phone'] }}</div>
                        </div>
                    </a>

                    <a href="mailto:{{ $technicalInfo['email'] }}" class="tech-channel-card email">
                        <i class="ph ph-envelope icon"></i>
                        <div>
                            <div class="tech-channel-label lbl">EMAIL SUPPORT</div>
                            <div class="tech-channel-val">{{ $technicalInfo['email'] }}</div>
                        </div>
                    </a>
                </div>

                <!-- Remote Assistance Box -->
                <div class="tech-remote-box">
                    <div class="tech-remote-hd">
                        <i class="ph ph-desktop" style="font-size: 18px;"></i> REMOTE ASSISTANCE
                    </div>
                    <div class="tech-remote-desc">
                        For direct system troubleshooting, please download a remote desktop tool on your computer:
                    </div>
                    <div class="tech-remote-btns">
                        <a href="{{ $technicalInfo['anydesk'] }}" target="_blank" class="btn-remote btn-remote-anydesk">
                            AnyDesk
                        </a>
                        <a href="{{ $technicalInfo['teamviewer'] }}" target="_blank" class="btn-remote btn-remote-teamviewer">
                            TeamViewer
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
    @endsection
@else
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Technical Support — Successworks</title>
        <script src="https://unpkg.com/@phosphor-icons/web"></script>
        <link href="{{ asset('theme.css') }}" rel="stylesheet">
        <link href="{{ asset('app-layout.css') }}" rel="stylesheet">
        <style>
            body { background: #F7F7F1; margin: 0; padding: 40px 16px; font-family: 'Plus Jakarta Sans', sans-serif; }
            .tech-public-wrap { max-width: 680px; margin: 0 auto; background: #fff; border: 1px solid #F7F7F1; border-radius: 16px; padding: 28px; box-shadow: 0 4px 16px rgba(10,10,10,0.02); }
        </style>
    </head>
    <body>
        <div class="tech-public-wrap">
            <div style="margin-bottom: 16px;">
                <a href="{{ auth()->check() ? url('dashboard') : url('login') }}" onclick="if(document.referrer && document.referrer.indexOf(window.location.host) !== -1 && document.referrer !== window.location.href){ history.back(); return false; }" style="display:inline-flex; align-items:center; gap:6px; padding:6px 14px; border-radius:10px; background:#F7F7F1; color:#5B626B; text-decoration:none; font-weight:700; font-size:13px;" title="Back">
                    <i class="ph-bold ph-arrow-left"></i> Back
                </a>
            </div>
            <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: #EEFBC9; color: #0A0A0A; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                    <i class="ph ph-user"></i>
                </div>
                <div>
                    <h1 style="font-size: 18px; font-weight: 800; color: #0A0A0A; margin: 0;">Technical Support Engineer</h1>
                    <div style="font-size: 13px; color: #5B626B; font-weight: 600;">System Specialist (Dummy)</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 20px;">
                <a href="https://wa.me/919876543211" target="_blank" style="display: flex; align-items: center; gap: 12px; padding: 14px; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; text-decoration: none;">
                    <i class="ph-fill ph-whatsapp-logo" style="color: #16a34a; font-size: 24px;"></i>
                    <div>
                        <div style="font-size: 11px; font-weight: 800; color: #16a34a; text-transform: uppercase;">WHATSAPP / PHONE</div>
                        <div style="font-size: 14.5px; font-weight: 800; color: #0A0A0A;">+91 9876543211</div>
                    </div>
                </a>

                <a href="mailto:tech-support@example.com" style="display: flex; align-items: center; gap: 12px; padding: 14px; background: #F7F7F1; border: 1px solid #fecaca; border-radius: 10px; text-decoration: none;">
                    <i class="ph ph-envelope" style="color: #dc2626; font-size: 24px;"></i>
                    <div>
                        <div style="font-size: 11px; font-weight: 800; color: #dc2626; text-transform: uppercase;">EMAIL SUPPORT</div>
                        <div style="font-size: 14.5px; font-weight: 800; color: #0A0A0A;">tech-support@example.com</div>
                    </div>
                </a>
            </div>

            <div style="background: #F7F7F1; border: 1px solid #F7F7F1; border-radius: 12px; padding: 18px;">
                <div style="font-size: 12px; font-weight: 800; color: #5B626B; text-transform: uppercase; margin-bottom: 6px;">REMOTE ASSISTANCE</div>
                <div style="font-size: 13px; color: #5B626B; margin-bottom: 14px;">For direct system troubleshooting, please download a remote desktop tool on your computer:</div>
                <div style="display: flex; gap: 12px;">
                    <a href="https://anydesk.com/en/downloads" target="_blank" style="flex: 1; text-align: center; padding: 10px; border: 1.5px solid #ef4444; color: #dc2626; border-radius: 8px; font-weight: 700; text-decoration: none;">AnyDesk</a>
                    <a href="https://www.teamviewer.com/en/download/" target="_blank" style="flex: 1; text-align: center; padding: 10px; border: 1.5px solid #8DBA12; color: #0A0A0A; border-radius: 8px; font-weight: 700; text-decoration: none;">TeamViewer</a>
                </div>
            </div>
        </div>
    </body>
    </html>
@endif
