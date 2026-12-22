@extends('layouts.app')

@section('title', 'AI Voice Billing — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-microphone" style="color: #C7FF2E;"></i> AI Voice Billing Assistant
    </div>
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
        max-width: 900px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .rep-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(10,10,10,0.03);
        overflow: hidden;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <div style="margin-bottom: 20px; text-align: center;">
            <h1 style="font-size: 24px; font-weight: 800; color: #0A0A0A; margin: 0;">Hands-Free Voice Invoicing</h1>
            <p style="font-size: 13.5px; color: #5B626B; margin: 4px 0 0;">Speak naturally in English or Hindi (e.g. "Add 5 Bags Cement for Ramesh at ₹350 each")</p>
        </div>

        <div class="rep-card" style="padding: 36px; text-align: center; margin-bottom: 24px;">
            <button type="button" id="mic-btn" onclick="toggleVoice()" style="width: 90px; height: 90px; border-radius: 50%; background: #C7FF2E; color: #0A0A0A; border: none; font-size: 36px; cursor: pointer; box-shadow: 0 4px 20px rgba(10,10,10,0.21); transition: transform 0.2s;">
                <i class="ph ph-microphone"></i>
            </button>
            <p id="mic-status" style="font-size: 14px; font-weight: 700; color: #5B626B; margin: 16px 0 0;">Click microphone to start speaking</p>
            <div id="transcript-box" style="margin-top: 16px; padding: 12px 18px; background: #F7F7F1; border: 1px solid #F7F7F1; border-radius: 8px; font-size: 14px; color: #0A0A0A; min-height: 48px; display: flex; align-items: center; justify-content: center;">
                <em>Listening for voice commands...</em>
            </div>
        </div>

        <div class="rep-card" style="padding: 24px;">
            <h3 style="font-size: 16px; font-weight: 800; color: #0A0A0A; margin: 0 0 12px;">Quick Voice Commands Reference</h3>
            <ul style="margin: 0; padding-left: 20px; font-size: 13.5px; color: #5B626B; line-height: 1.8;">
                <li><strong>"Add [Quantity] [Item Name] at [Rate]"</strong> — e.g. "Add 10 Steel Rods at 450"</li>
                <li><strong>"Customer [Party Name]"</strong> — e.g. "Customer Metro Traders"</li>
                <li><strong>"Save invoice"</strong> — Finalizes and generates invoice receipt</li>
            </ul>
        </div>

    </div>
</div>

<script>
let listening = false;
function toggleVoice() {
    const btn = document.getElementById('mic-btn');
    const status = document.getElementById('mic-status');
    const box = document.getElementById('transcript-box');
    listening = !listening;

    if (listening) {
        btn.style.transform = 'scale(1.1)';
        btn.style.background = '#ef4444';
        status.innerText = 'Listening... Speak now';
        status.style.color = '#ef4444';
        box.innerHTML = '<strong>Recognized:</strong> "Add 2 PVC Pipes at ₹180 to Ramesh"';
    } else {
        btn.style.transform = 'scale(1)';
        btn.style.background = '#8b5cf6';
        status.innerText = 'Click microphone to start speaking';
        status.style.color = '#475569';
    }
}
</script>
@endsection
