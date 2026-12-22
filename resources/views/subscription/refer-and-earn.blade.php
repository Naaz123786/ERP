@extends('layouts.app', ['activePage' => 'home'])

@section('title', 'Refer & Earn — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-gift" style="color: #ec4899;"></i> Refer & Earn Rewards Program
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('dashboard') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:#F7F7F1;color:#5B626B;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">
        <i class="ph ph-arrow-left"></i> Back to Dashboard
    </a>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
    }

    .reports-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .report-container {
        padding: 24px 28px 100px;
        max-width: 1000px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .rep-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(10,10,10,0.03);
        overflow: hidden;
        margin-bottom: 24px;
        padding: 24px;
    }

    .metric-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .metric-box {
        background: #F7F7F1;
        border: 1px solid #F7F7F1;
        border-radius: 12px;
        padding: 20px;
    }
    .metric-title {
        font-size: 11px;
        font-weight: 700;
        color: #5B626B;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .metric-value {
        font-size: 24px;
        font-weight: 800;
        color: #0A0A0A;
    }

    .grid-3 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 24px;
    }
    .step-card {
        background: #fff;
        border: 1px solid #F7F7F1;
        border-radius: 12px;
        padding: 20px;
        text-align: center;
    }
    .step-num {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #ec4899;
        color: #fff;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 12px;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- Hero Referral Card -->
        <div class="rep-card" style="background: linear-gradient(135deg, #C7FF2E 0%, #ec4899 100%); color:#0A0A0A; border:none; padding:36px 28px;">
            <div style="max-width:650px;">
                <h1 style="font-size:28px; font-weight:900; margin:0 0 12px 0; color:#fff;">
                    Invite Friends & Earn Free Premium Validity!
                </h1>
                <p style="font-size:15px; opacity:0.9; margin:0 0 24px 0; line-height:1.5;">
                    Share Successworks ERP with other business owners. For every friend who signs up with your link, you both get <strong>30 Days Free Extension</strong> added to your plan!
                </p>

                <!-- Copy Referral Link Box -->
                <div style="display:flex; gap:12px; max-width:550px; background:rgba(255,255,255,0.15); padding:8px; border-radius:10px; backdrop-filter:blur(8px);">
                    <input type="text" id="refLinkInput" value="{{ $shareUrl }}" readonly style="flex:1; background:transparent; border:none; color:#fff; font-weight:700; font-size:14px; outline:none; padding-left:12px;">
                    <button type="button" onclick="copyRefLink()" id="copyBtn" style="padding:10px 20px; background:#fff; color:#0A0A0A; border:none; border-radius:8px; font-weight:800; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:all 0.2s;">
                        <i class="ph ph-copy" style="font-size:16px;"></i> Copy Link
                    </button>
                </div>
            </div>
        </div>

        <!-- Referral Stats -->
        <div class="metric-grid">
            <div class="metric-box">
                <div class="metric-title">Your Referral Code</div>
                <div class="metric-value" style="color:#0A0A0A; font-family:monospace;">{{ $refCode }}</div>
            </div>

            <div class="metric-box">
                <div class="metric-title">Friends Invited</div>
                <div class="metric-value">{{ $referredCount }}</div>
            </div>

            <div class="metric-box" style="background:#f0fdf4; border-color:#bbf7d0;">
                <div class="metric-title" style="color:#166534;">Bonus Validity Earned</div>
                <div class="metric-value" style="color:#15803d;">+{{ $totalEarnedDays }} Days</div>
            </div>
        </div>

        <!-- How It Works Section -->
        <h3 style="margin:0 0 16px 0; font-size:16px; font-weight:700; color:#0A0A0A;">
            How the Program Works
        </h3>

        <div class="grid-3">
            <div class="step-card">
                <div class="step-num">1</div>
                <h4 style="margin:0 0 8px 0; font-size:15px; font-weight:700; color:#0A0A0A;">Share Your Link</h4>
                <p style="margin:0; font-size:13px; color:#5B626B; line-height:1.5;">
                    Send your referral link or code via WhatsApp, Email, or Social Media.
                </p>
            </div>

            <div class="step-card">
                <div class="step-num">2</div>
                <h4 style="margin:0 0 8px 0; font-size:15px; font-weight:700; color:#0A0A0A;">Friend Registers</h4>
                <p style="margin:0; font-size:13px; color:#5B626B; line-height:1.5;">
                    Your referral signs up and creates their company profile on Successworks ERP.
                </p>
            </div>

            <div class="step-card">
                <div class="step-num">3</div>
                <h4 style="margin:0 0 8px 0; font-size:15px; font-weight:700; color:#0A0A0A;">Get Rewarded</h4>
                <p style="margin:0; font-size:13px; color:#5B626B; line-height:1.5;">
                    Both you and your friend automatically get 30 days added to your subscription!
                </p>
            </div>
        </div>

    </div>
</div>

<script>
function copyRefLink() {
    const input = document.getElementById('refLinkInput');
    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value);
    
    const btn = document.getElementById('copyBtn');
    btn.innerHTML = '<i class="ph ph-check" style="font-size:16px;"></i> Copied!';
    btn.style.background = '#10b981';
    btn.style.color = '#fff';
    setTimeout(() => {
        btn.innerHTML = '<i class="ph ph-copy" style="font-size:16px;"></i> Copy Link';
        btn.style.background = '#fff';
        btn.style.color = '#4f46e5';
    }, 2500);
}
</script>
@endsection
