@extends('layouts.app', ['activePage' => 'whatsapp'])

@section('title', 'WhatsApp Connect — Successworks')
@section('topbar-title', 'WhatsApp Connect')

@push('head')
<style>
    :root {
        --wa-teal: #008069;
        --wa-teal-light: #00a884;
        --wa-bg: #F7F7F1;
        --wa-bubble: #d9fdd3;
        --text-main: #0A0A0A;
        --text-muted: #5B626B;
        --border-color: #C9D0D6;
        --primary-bg: #F7F7F1;
        --danger: #ef4444;
        --sent: #0E9F6E;
    }

    .whatsapp-content-wrap { 
        padding: 16px 20px; 
        font-family: 'Plus Jakarta Sans', sans-serif;
        background: #F7F7F1; 
        height: calc(100vh - 74px);
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
        overflow: hidden; 
    }

    .wa-top-banner {
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #fff;
        padding: 16px 24px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(10,10,10,0.02);
        margin-bottom: 16px;
        flex-wrap: wrap;
        gap: 16px;
        flex-shrink: 0;
    }

    .wa-banner-left { 
        display: flex; 
        align-items: center; 
        gap: 20px; 
        flex-wrap: wrap; 
    }
    .wa-status-box { 
        display: flex; 
        align-items: center; 
        font-size: 13.5px; 
        font-weight: 700; 
    }
    .wa-banner-actions { 
        display: flex; 
        align-items: center; 
        gap: 10px; 
        flex-wrap: wrap; 
        border-left: 2px solid #F7F7F1; 
        padding-left: 20px; 
    }
    
    .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 100px; font-size: 12px; }
    .status-connected { background: #e7fcec; color: #008069; }
    .status-qr { background: #fef08a; color: #854d0e; cursor: pointer; transition: transform 0.2s; }
    .status-qr:hover { transform: scale(1.02); box-shadow: 0 4px 12px rgba(133, 77, 14, 0.15); }
    
    .wa-btn-danger {
        background: #F7F7F1; color: #ef4444; border: none; padding: 8px 14px;
        font-size: 13px; font-weight: 600; border-radius: 8px; cursor: pointer;
        display: inline-flex; align-items: center; gap: 6px; transition: background 0.15s;
        letter-spacing: 0.2px; -webkit-font-smoothing: antialiased;
    }
    .wa-btn-danger:hover { background: #fca5a5; }

    .wa-btn-template {
        background: #EEFBC9; color: #0A0A0A; border: none; padding: 8px 14px;
        font-size: 13px; font-weight: 600; border-radius: 8px; cursor: pointer;
        display: inline-flex; align-items: center; gap: 6px; transition: background 0.15s;
        letter-spacing: 0.2px; -webkit-font-smoothing: antialiased;
    }
    .wa-btn-template:hover { background: #EEFBC9; }

    .wa-stats { display: flex; gap: 24px; align-items: center; }
    .wa-stat-item { text-align: right; }
    .wa-stat-val { font-size: 18px; font-weight: 800; color: var(--text-main); }
    .wa-stat-lbl { font-size: 11px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }

    .wa-chat-container {
        display: flex;
        height: calc(100vh - 220px); 
        min-height: 400px; 
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 20px rgba(10,10,10,0.04);
        border: 1px solid var(--border-color);
    }

    .wa-chat-sidebar {
        width: 360px;
        height: 100%;
        border-right: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        background: #fff;
        flex-shrink: 0;
    }
    .wa-sidebar-header {
        padding: 12px 16px; background: #fff; border-bottom: 1px solid var(--border-color);
        display: flex; flex-direction: column; gap: 12px; flex-shrink: 0;
    }
    .wa-search-box {
        background: #F7F7F1; border-radius: 8px; display: flex; align-items: center; padding: 0 14px; height: 38px;
    }
    .wa-search-box input {
        border: none; background: transparent; width: 100%; height: 100%; padding-left: 10px;
        font-family: inherit; font-size: 13.5px; outline: none; color: var(--text-main);
    }
    .wa-search-box input::placeholder { color: var(--text-muted); }

    .bulk-toggle-btn { 
        background: #fff; color: var(--wa-teal); border: 1px solid var(--border-color); 
        padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; 
        transition: all 0.2s; align-self: flex-start; 
    }
    .bulk-toggle-btn.active { background: var(--wa-teal); color: #fff; border-color: var(--wa-teal); }

    .wa-chat-list { flex: 1; overflow-y: auto; background: #fff; }
    .wa-chat-list::-webkit-scrollbar { width: 6px; }
    .wa-chat-list::-webkit-scrollbar-thumb { background: #C9D0D6; border-radius: 10px; }

    .party-card {
        display: flex; align-items: center; padding: 12px 16px; cursor: pointer; transition: background 0.15s;
        position: relative; border-bottom: 1px solid #F7F7F1;
    }
    .party-card:hover { background: #F7F7F1; }
    .party-card.selected { background: #F7F7F1; }
    .party-card.no-phone { opacity: 0.6; }

    .bulk-checkbox { display: none; width: 18px; height: 18px; margin-right: 12px; accent-color: var(--wa-teal); cursor: pointer; flex-shrink: 0; }
    .bulk-mode .bulk-checkbox { display: block; }

    .party-avatar {
        width: 48px; height: 48px; border-radius: 50%; background: var(--wa-avatar-color, #F7F7F1); color: #fff;
        display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px; flex-shrink: 0; margin-right: 14px;
    }
    .party-card.sent .party-avatar { background: var(--wa-teal); }

    .party-info { flex: 1; min-width: 0; display: flex; flex-direction: column; justify-content: center; }
    .party-info .p-top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 3px; }
    .party-info .p-name { font-weight: 600; font-size: 15px; color: var(--text-main); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .party-info .p-bal { font-size: 12px; font-weight: 700; color: #0A0A0A; }
    .party-info .p-phone { font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 4px; }
    
    .p-tick { color: var(--wa-teal-light); display: none; }
    .party-card.sent .p-tick { display: inline-block; }

    .wa-chat-main {
        flex: 1; min-width: 0; height: 100%; display: flex; flex-direction: column; background: var(--wa-bg); position: relative;
    }
    .wa-chat-main::before {
        content: ""; position: absolute; inset: 0; opacity: 0.4; pointer-events: none; z-index: 0;
        background-image: url('data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cpath d="M54.627 0l.83.83-54.627 54.627-.83-.83L54.627 0zM0 54.627l.83.83L60 0l-.83-.83L0 54.627z" fill="%23000000" fill-opacity="0.05" fill-rule="evenodd"/%3E%3C/svg%3E');
    }

    .wa-chat-empty {
        flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
        text-align: center; color: var(--text-muted); z-index: 1;
    }
    .wa-chat-empty svg { color: #C9D0D6; margin-bottom: 24px; }
    .wa-chat-empty h3 { font-size: 32px; font-weight: 300; color: #5B626B; margin-bottom: 12px; }

    .wa-chat-active { flex: 1; display: flex; flex-direction: column; z-index: 1; min-height: 0; }
    
    .wa-chat-header {
        background: #F7F7F1; padding: 10px 16px; display: flex; align-items: center; gap: 14px;
        border-bottom: 1px solid var(--border-color); flex-shrink: 0;
    }
    .wa-chat-header .ch-avatar { width: 40px; height: 40px; border-radius: 50%; background: #C9D0D6; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700;}
    .wa-chat-header .ch-info { flex: 1; }
    .wa-chat-header .ch-name { font-weight: 600; font-size: 15px; color: var(--text-main); }
    .wa-chat-header .ch-sub { font-size: 12.5px; color: var(--text-muted); }

    .wa-chat-body {
        flex: 1; padding: 40px 5%; overflow-y: auto; display: flex; flex-direction: column;
    }
    .wa-chat-body::-webkit-scrollbar { width: 6px; }
    .wa-chat-body::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.15); border-radius: 10px; }
    
    .chat-bubble-wrap { display: flex; justify-content: flex-end; width: 100%; margin-bottom: 8px; }
    .chat-bubble {
        background: var(--wa-bubble); padding: 8px 10px 8px 12px; border-radius: 8px; border-top-right-radius: 0;
        max-width: 80%; position: relative; box-shadow: 0 1px 0.5px rgba(10,10,10,0.08); color: var(--text-main);
        font-size: 14.5px; line-height: 1.4; white-space: pre-wrap; display: flex; flex-direction: column;
    }
    .chat-bubble.history-bubble::after {
        content: ""; position: absolute; right: -8px; top: 0; width: 0; height: 0;
        border-top: 12px solid var(--wa-bubble); border-right: 12px solid transparent;
    }
    .bubble-meta { align-self: flex-end; font-size: 11px; color: var(--text-muted); margin-top: 4px; display: flex; align-items: center; gap: 4px; margin-right: -2px; }

    .wa-chat-footer {
        background: #F7F7F1; padding: 12px 24px; display: flex; flex-direction: column; gap: 8px;
        border-top: 1px solid var(--border-color); flex-shrink: 0;
    }
    .wa-template-selector {
        padding: 6px 10px; border-radius: 6px; border: 1px solid var(--border-color);
        font-size: 12.5px; outline: none; background: #fff; width: fit-content; max-width: 100%;
        color: var(--text-main); font-weight: 600; cursor: pointer;
    }
    .wa-chat-input-row { display: flex; align-items: flex-end; gap: 14px; width: 100%; }
    .wa-chat-input-row textarea {
        flex: 1; background: #fff; border: none; border-radius: 8px; padding: 12px 16px;
        font-family: inherit; font-size: 15px; resize: none; height: 50px; max-height: 150px; outline: none;
        color: var(--text-main); line-height: 1.4;
    }

    .wa-send-btn {
        width: 48px; height: 48px; border-radius: 50%; background: var(--wa-teal-light); color: #fff;
        border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; flex-shrink: 0; 
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); position: relative; overflow: hidden; margin-bottom: 2px;
    }
    .wa-send-btn:hover { background: var(--wa-teal); transform: scale(1.05); }
    .wa-send-btn:active { transform: scale(0.95); }
    .wa-send-btn:disabled { background: #C9D0D6; cursor: not-allowed; transform: none; }
    
    .wa-send-btn .icon { position: absolute; transition: all 0.3s ease; }
    @keyframes flyOut { 0% { transform: translate(0, 0) scale(1); opacity: 1; } 40% { transform: translate(25px, -25px) scale(0.6); opacity: 0; } 100% { transform: translate(25px, -25px) scale(0); opacity: 0; } }
    @keyframes popIn { 0% { transform: scale(0); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }

    .wa-send-btn.anim-fly .plane-icon { animation: flyOut 0.4s forwards; }
    .wa-send-btn.anim-spin { background: #C7FF2E; }
    .wa-send-btn.anim-sent { background: var(--sent); pointer-events: none; }
    .wa-send-btn .spin-icon, .wa-send-btn .check-icon { opacity: 0; transform: scale(0); }
    .wa-send-btn.anim-spin .spin-icon { opacity: 1; transform: scale(1); animation: popIn 0.3s forwards; }
    .wa-send-btn.anim-sent .check-icon { opacity: 1; transform: scale(1); animation: popIn 0.3s forwards; }

    .wa-modal-overlay {
        position: fixed; inset: 0; background: rgba(10,10,10,0.85); z-index: 9999;
        display: flex; align-items: center; justify-content: center; backdrop-filter: blur(4px);
    }
    .wa-modal-box {
        background: #fff; width: 480px; max-width: 90vw; border-radius: 20px; padding: 28px;
        position: relative; box-shadow: 0 24px 48px rgba(10,10,10,0.12);
        animation: popIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        max-height: 90vh; overflow-y: auto; text-align: left;
    }
    .wa-modal-box.text-center { text-align: center; }
    .wa-modal-close-btn {
        position: absolute; top: 16px; right: 16px; background: #F7F7F1; border: none;
        width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        cursor: pointer; color: var(--text-muted); transition: background 0.2s; font-size: 20px;
    }
    .wa-modal-close-btn:hover { background: #F7F7F1; color: var(--text-main); }
    .wa-modal-box h3 { font-size: 20px; font-weight: 800; color: var(--text-main); margin: 0 0 16px; }
    
    .tpl-form-group { margin-bottom: 12px; }
    .tpl-form-group label { display: block; font-size: 11.5px; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
    .tpl-form-group input, .tpl-form-group textarea {
        width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: 8px;
        font-family: inherit; font-size: 14px; outline: none; box-sizing: border-box;
    }
    .tpl-form-group input:focus, .tpl-form-group textarea:focus { border-color: #8DBA12; }
    .tpl-hint { font-size: 12px; color: var(--text-muted); margin-top: 6px; }
    .tpl-hint strong { color: var(--text-main); background: #F7F7F1; padding: 2px 6px; border-radius: 4px; }
    
    .tpl-list { margin-top: 24px; border-top: 1px solid #F7F7F1; padding-top: 16px; display: flex; flex-direction: column; gap: 10px; }
    .tpl-list-item { background: #F7F7F1; border: 1px solid #F7F7F1; padding: 12px; border-radius: 8px; display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .tpl-list-item-info { flex: 1; min-width: 0; }
    .tpl-list-item-name { font-weight: 700; font-size: 13.5px; color: var(--text-main); margin-bottom: 4px; }
    .tpl-list-item-text { font-size: 12px; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .tpl-list-item-del { background: #F7F7F1; color: #ef4444; border: none; padding: 6px; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; }
    .tpl-list-item-del:hover { background: #fca5a5; }

    .qr-img-wrap {
        background: #fff; border: 1px solid var(--border-color); padding: 12px;
        border-radius: 16px; display: inline-block; margin-bottom: 24px; box-shadow: 0 4px 12px rgba(10,10,10,0.03);
    }
    .qr-img-wrap img { width: 240px; height: 240px; display: block; }

    @media (max-width: 800px) {
        .wa-banner-left { gap: 12px; }
        .wa-banner-actions { border-left: none; padding-left: 0; width: 100%; }
        .whatsapp-content-wrap { height: auto; overflow: visible; }
        .wa-chat-container { flex-direction: column; height: auto; min-height: 0; border: none; box-shadow: none; background: transparent; gap: 16px; }
        .wa-chat-sidebar { width: 100%; border: 1px solid var(--border-color); border-radius: 12px; max-height: 400px; }
        .wa-chat-main { border: 1px solid var(--border-color); border-radius: 12px; min-height: 500px; display: none; }
        .wa-chat-main.mobile-active { display: flex; }
        .wa-chat-empty { display: none !important; }
        .wa-stats { width: 100%; justify-content: space-between; }
        .wa-stat-item { text-align: left; }
    }

    .wa-bulk-overlay {
        position: absolute; inset: 0; background: rgba(255,255,255,0.95); z-index: 10;
        display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 30px; text-align: center;
    }
    .wa-bulk-btn {
        background: var(--wa-teal); color: white; border: none; padding: 14px 28px; border-radius: 100px;
        font-size: 16px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 10px;
        transition: all 0.2s; box-shadow: 0 4px 14px rgba(0,128,105,0.2);
    }
    .wa-bulk-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,128,105,0.3); }
    .bulk-progress-box { width: 100%; max-width: 400px; text-align: left; margin-top: 20px; display: none; }
    .bulk-progress-box .p-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #F7F7F1; font-size: 13px; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="content whatsapp-content-wrap">
    
    <div class="wa-top-banner">
        <div class="wa-banner-left">
            <div class="wa-status-box">
                <div id="wa-status-text">Connecting to WhatsApp...</div>
            </div>
            <div class="wa-banner-actions">
                <button class="wa-btn-danger" onclick="disconnectWhatsApp()">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18.36 6.64a9 9 0 11-12.73 0M12 2v10" /></svg>
                    Logout WhatsApp
                </button>
                <button class="wa-btn-template" onclick="openTemplateModal()">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    Manage Templates
                </button>
            </div>
        </div>
        
        <div class="wa-stats">
            <div class="wa-stat-item">
                <div class="wa-stat-val">{{ $totalPartiesCount }}</div>
                <div class="wa-stat-lbl">Parties</div>
            </div>
            <div class="wa-stat-item">
                <div class="wa-stat-val" style="color:var(--wa-teal);">{{ $withPhoneCount }}</div>
                <div class="wa-stat-lbl">Valid Phones</div>
            </div>
            <div class="wa-stat-item">
                <div class="wa-stat-val" style="color:#0A0A0A;">₹{{ number_format($totalOwedSum, 0) }}</div>
                <div class="wa-stat-lbl">Total Owed</div>
            </div>
        </div>
    </div>

    <!-- WhatsApp Split UI -->
    <div class="wa-chat-container">
        
        <!-- Left Sidebar List -->
        <div class="wa-chat-sidebar">
            <div class="wa-sidebar-header">
                <div class="wa-search-box">
                    <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="color:var(--text-muted);"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="partySearchInput" oninput="filterParties(this.value)" placeholder="Search or start new chat">
                </div>
                <button type="button" id="bulkModeToggle" class="bulk-toggle-btn" onclick="toggleBulkMode()">Select Multiple</button>
            </div>

            <div class="wa-chat-list" id="party-card-grid">
                @php
                    $avatarColors = ['#00a884','#e11d48','#0ea5e9','#8b5cf6','#d97706','#14b8a6'];
                @endphp
                @foreach ($partiesList as $p)
                    @php
                        $initial = strtoupper(substr($p['name'], 0, 1));
                        $hasPhone = !empty($p['phone']);
                        $avatarColor = $avatarColors[abs(crc32($p['name'])) % count($avatarColors)];
                    @endphp
                    <div class="party-card {{ $hasPhone ? '' : 'no-phone' }}" 
                         data-party-id="{{ $p['id'] }}" 
                         data-name="{{ $p['name'] }}"
                         data-phone="{{ $p['phone'] }}"
                         data-balance="{{ $p['balance'] }}"
                         data-avatar-color="{{ $avatarColor }}"
                         onclick="handlePartyCardClick(this)">
                        
                        <input type="checkbox" class="bulk-checkbox" onclick="event.stopPropagation(); toggleBulkCheck(this)">
                        <div class="party-avatar" style="--wa-avatar-color: {{ $avatarColor }};">{{ $initial }}</div>
                        
                        <div class="party-info">
                            <div class="p-top">
                                <span class="p-name">{{ $p['name'] }}</span>
                                <span class="p-bal">₹{{ number_format($p['balance'], 0) }}</span>
                            </div>
                            <div class="p-phone">
                                <svg class="p-tick" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                                {{ $hasPhone ? $p['phone'] : 'No phone saved' }}
                            </div>
                        </div>
                    </div>
                @endforeach
                
                <div id="no-parties-msg" style="display:none; text-align:center; padding:30px 20px; color:var(--text-muted); font-size:14px;">
                    No chats found matching your search.
                </div>
            </div>
        </div>

        <!-- Right Chat View -->
        <div class="wa-chat-main" id="chat-main-area">
            
            <div class="wa-chat-empty" id="chat-empty-state">
                <svg viewBox="0 0 256 256" width="100" height="100" fill="currentColor"><path d="M187.58,144.84l-32-16a8,8,0,0,0-8,.5l-14.69,9.8a40.55,40.55,0,0,1-16-16l9.8-14.69a8,8,0,0,0,.5-8l-16-32A8,8,0,0,0,104,64a40,40,0,0,0-40,40,88.1,88.1,0,0,0,88,88,40,40,0,0,0,40-40A8,8,0,0,0,187.58,144.84ZM152,176a72.08,72.08,0,0,1-72-72A24,24,0,0,1,99.29,80.46l11.48,23-9.7,14.57a8,8,0,0,0-.72,7.25,56.6,56.6,0,0,0,26.4,26.4,8,8,0,0,0,7.25-.72l14.57-9.7,23,11.48A24,24,0,0,1,152,176ZM128,24A104,104,0,0,0,36.18,176.88L24.83,210.93a16,16,0,0,0,20.24,20.24l34.05-11.35A104,104,0,1,0,128,24Zm0,192a87.87,87.87,0,0,1-44.06-11.81,8,8,0,0,0-6.54-.67L40,216,52.47,178.6a8,8,0,0,0-.66-6.54A88,88,0,1,1,128,216Z"></path></svg>
                <h3>WhatsApp Connect</h3>
                <p>Select a party from the list to preview and send messages.</p>
            </div>

            <div class="wa-chat-active" id="chat-active-state" style="display:none;">
                <div class="wa-chat-header">
                    <div class="ch-avatar" id="ch-av">G</div>
                    <div class="ch-info">
                        <div class="ch-name" id="ch-name">Ganesh</div>
                        <div class="ch-sub" id="ch-phone">9876543210</div>
                    </div>
                </div>

                <div class="wa-chat-body" id="chat-body-container">
                    <div id="chat-history-container" style="display:flex; flex-direction:column; gap:8px;"></div>
                    
                    <div class="chat-bubble-wrap" style="margin-top: 16px;">
                        <div class="chat-bubble" style="background: transparent; border: 1.5px dashed var(--wa-teal); box-shadow: none;">
                            <div style="font-size:11px; color:var(--wa-teal); font-weight:800; margin-bottom:4px; text-transform:uppercase; letter-spacing:0.5px;">Message Preview</div>
                            <span id="chat-preview-text"></span>
                            <div class="bubble-meta" style="color: var(--wa-teal);">Ready to send</div>
                        </div>
                    </div>
                </div>

                <div class="wa-chat-footer">
                    <select class="wa-template-selector" onchange="onSelectTemplate(this)">
                        <option value="">-- Default Template --</option>
                    </select>
                    
                    <div class="wa-chat-input-row">
                        <textarea id="wa-template" oninput="updateMessagePreview()">Hello {party_name}, regarding your pending balance of ₹{balance}. Please clear it at your earliest convenience. Thank you!</textarea>
                        
                        <button id="wa-send-btn" class="wa-send-btn" onclick="sendActiveMessage()">
                            <svg class="icon plane-icon" width="22" height="22" fill="currentColor" viewBox="0 0 256 256"><path d="M227.32,28.68a16,16,0,0,0-15.66-4.08l-192,64a16,16,0,0,0-2.42,29.84l73.63,26.77,26.77,73.63A16,16,0,0,0,132.88,224a15.86,15.86,0,0,0,5.05-.82l64-192A16,16,0,0,0,227.32,28.68ZM141,192.51l-22.37-61.53L168,81a8,8,0,0,0-11.31-11.31L107,119.06,45.49,96.69Z"></path></svg>
                            <svg class="icon spin-icon fa-spin" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" stroke-dasharray="32" stroke-linecap="round"><circle cx="12" cy="12" r="10"></circle></svg>
                            <svg class="icon check-icon" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bulk Overlay -->
            <div class="wa-bulk-overlay" id="bulk-overlay-state" style="display:none;">
                <svg viewBox="0 0 256 256" width="64" height="64" fill="var(--wa-teal)" style="margin-bottom:16px;"><path d="M187.58,144.84l-32-16a8,8,0,0,0-8,.5l-14.69,9.8a40.55,40.55,0,0,1-16-16l9.8-14.69a8,8,0,0,0,.5-8l-16-32A8,8,0,0,0,104,64a40,40,0,0,0-40,40,88.1,88.1,0,0,0,88,88,40,40,0,0,0,40-40A8,8,0,0,0,187.58,144.84ZM152,176a72.08,72.08,0,0,1-72-72A24,24,0,0,1,99.29,80.46l11.48,23-9.7,14.57a8,8,0,0,0-.72,7.25,56.6,56.6,0,0,0,26.4,26.4,8,8,0,0,0,7.25-.72l14.57-9.7,23,11.48A24,24,0,0,1,152,176ZM128,24A104,104,0,0,0,36.18,176.88L24.83,210.93a16,16,0,0,0,20.24,20.24l34.05-11.35A104,104,0,1,0,128,24Zm0,192a87.87,87.87,0,0,1-44.06-11.81,8,8,0,0,0-6.54-.67L40,216,52.47,178.6a8,8,0,0,0-.66-6.54A88,88,0,1,1,128,216Z"></path></svg>
                <h2 style="margin:0 0 10px; color:var(--text-main); font-weight:800;">Bulk Message Mode</h2>
                <p style="color:var(--text-muted); margin-bottom:24px;">You have selected <strong id="bulkSelectedCount" style="color:var(--wa-teal);font-size:18px;">0</strong> parties.</p>
                
                <div style="margin-bottom: 20px; text-align: center;">
                    <label style="display:block; font-size:12px; color:var(--text-muted); margin-bottom:6px; font-weight:700;">MESSAGE TEMPLATE</label>
                    <select class="wa-template-selector" onchange="onSelectTemplate(this)" style="margin:0 auto;">
                        <option value="">-- Default Template --</option>
                    </select>
                </div>

                <button class="wa-bulk-btn" id="bulkSendBtn" onclick="sendBulkMessages()">
                    Send to All Selected
                    <svg width="20" height="20" fill="currentColor" viewBox="0 0 256 256"><path d="M227.32,28.68a16,16,0,0,0-15.66-4.08l-192,64a16,16,0,0,0-2.42,29.84l73.63,26.77,26.77,73.63A16,16,0,0,0,132.88,224a15.86,15.86,0,0,0,5.05-.82l64-192A16,16,0,0,0,227.32,28.68Z"></path></svg>
                </button>

                <div class="bulk-progress-box" id="bulkProgressBox">
                    <div class="p-row"><span>Total:</span> <span id="bp-total">0</span></div>
                    <div class="p-row"><span>Sent:</span> <span id="bp-sent" style="color:var(--wa-teal);">0</span></div>
                    <div class="p-row"><span>Failed:</span> <span id="bp-fail" style="color:var(--danger);">0</span></div>
                </div>
            </div>

        </div>

    </div>
</div>

<!-- IN-PAGE QR CODE MODAL -->
<div id="wa-qr-modal" class="wa-modal-overlay" style="display:none;">
    <div class="wa-modal-box text-center">
        <button class="wa-modal-close-btn" onclick="closeQrModal()"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg></button>
        <h3>Link WhatsApp</h3>
        <p style="font-size:14px; color:var(--text-muted); margin-bottom:20px;">Scan this QR code with your phone to connect.</p>
        <div class="qr-img-wrap">
            <img id="wa-qr-image" src="" alt="WhatsApp QR Code">
        </div>
        <ol class="qr-steps" style="max-width:300px; margin:0 auto; text-align:left;">
            <li>Open WhatsApp on your phone</li>
            <li>Tap Menu (⋮) or Settings (⚙️)</li>
            <li>Select <strong>Linked Devices</strong></li>
            <li>Tap <strong>Link a Device</strong></li>
        </ol>
    </div>
</div>

<!-- TEMPLATE MANAGER MODAL -->
<div id="wa-template-modal" class="wa-modal-overlay" style="display:none;">
    <div class="wa-modal-box">
        <button class="wa-modal-close-btn" onclick="closeTemplateModal()"><svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg></button>
        <h3>Manage Templates</h3>
        
        <div class="tpl-form-group">
            <label>Template Name</label>
            <input type="text" id="new-tpl-name" placeholder="e.g. Festival Greeting">
        </div>
        <div class="tpl-form-group">
            <label>Message Content</label>
            <textarea id="new-tpl-text" rows="4" placeholder="Write your message here..."></textarea>
            <div class="tpl-hint">Available placeholders: <strong>{party_name}</strong> <strong>{balance}</strong></div>
        </div>
        
        <button id="save-tpl-btn" class="wa-btn-template" style="background:#C7FF2E; color:#0A0A0A; width:100%; justify-content:center; padding:12px; margin-top:8px;" onclick="saveTemplate()">Save Template</button>

        <div class="tpl-list" id="tpl-list-container"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const COMPANY_ID = {{ json_encode($companyId) }};
const RENDER_API = 'https://success-whatsapp-api-b55x.onrender.com';
const PARTY_LOGS = @json($partyLogs);
const DEFAULT_TEMPLATE = "Hello {party_name}, regarding your pending balance of ₹{balance}. Please clear it at your earliest convenience. Thank you!";

let activeParty = null;
let isWaConnected = false;
let currentQrData = null;
let qrModalShownOnce = false;
let customTemplates = [];

function isMobileDevice() {
    return window.innerWidth <= 800;
}

document.addEventListener("DOMContentLoaded", () => {
    checkWhatsAppStatus();
    setInterval(checkWhatsAppStatus, 5000);
    refreshSentCardStyling();
    loadTemplates();
    
    const ta = document.getElementById('wa-template');
    if(ta) {
        ta.addEventListener('input', function() {
            this.style.height = '50px';
            this.style.height = Math.min(this.scrollHeight, 150) + 'px';
        });
    }
});

async function loadTemplates() {
    try {
        const res = await fetch('/wa_templates_api.php?action=get');
        customTemplates = await res.json();
    } catch(e) {
        customTemplates = [];
    }
    renderTemplateDropdowns();
    renderTemplateList();
}

async function saveTemplate() {
    const name = document.getElementById('new-tpl-name').value.trim();
    const text = document.getElementById('new-tpl-text').value.trim();
    if (!name || !text) return alert("Please provide both a template name and message content.");
    
    const btn = document.getElementById('save-tpl-btn');
    btn.disabled = true;
    btn.innerText = "Saving...";
    
    const fd = new FormData();
    fd.append('action', 'save');
    fd.append('name', name);
    fd.append('text', text);
    
    try {
        await fetch('/wa_templates_api.php', { method: 'POST', body: fd });
        document.getElementById('new-tpl-name').value = '';
        document.getElementById('new-tpl-text').value = '';
        await loadTemplates();
    } catch(e) { 
        alert("Error saving template to database."); 
    }
    
    btn.disabled = false;
    btn.innerText = "Save Template";
}

async function deleteTemplate(id) {
    if (!confirm("Are you sure you want to delete this template?")) return;
    
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    
    try {
        await fetch('/wa_templates_api.php', { method: 'POST', body: fd });
        await loadTemplates();
        
        const selectors = document.querySelectorAll('.wa-template-selector');
        if (selectors[0] && selectors[0].value == id) {
            onSelectTemplate({target: {value: ""}});
        }
    } catch(e) { 
        alert("Error deleting template."); 
    }
}

function renderTemplateDropdowns() {
    let html = `<option value="">-- Default Template --</option>`;
    customTemplates.forEach(t => {
        html += `<option value="${t.id}">${t.name}</option>`;
    });
    
    document.querySelectorAll('.wa-template-selector').forEach(sel => {
        const currentVal = sel.value;
        sel.innerHTML = html;
        if (customTemplates.find(t => t.id == currentVal)) {
            sel.value = currentVal;
        } else {
            sel.value = "";
        }
    });
}

function renderTemplateList() {
    const container = document.getElementById('tpl-list-container');
    if (customTemplates.length === 0) {
        container.innerHTML = '<div style="text-align:center; font-size:12px; color:var(--text-muted); padding:10px;">No custom templates saved yet.</div>';
        return;
    }
    
    let html = '';
    customTemplates.forEach(t => {
        html += `
        <div class="tpl-list-item">
            <div class="tpl-list-item-info">
                <div class="tpl-list-item-name">${t.name}</div>
                <div class="tpl-list-item-text">${t.text}</div>
            </div>
            <button class="tpl-list-item-del" onclick="deleteTemplate('${t.id}')" title="Delete">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
            </button>
        </div>`;
    });
    container.innerHTML = html;
}

function onSelectTemplate(sel) {
    const id = sel.value;
    document.querySelectorAll('.wa-template-selector').forEach(s => s.value = id);
    
    const ta = document.getElementById('wa-template');
    if (!id) {
        ta.value = DEFAULT_TEMPLATE;
    } else {
        const tpl = customTemplates.find(t => t.id == id);
        if (tpl) ta.value = tpl.text;
    }
    
    ta.style.height = '50px';
    ta.style.height = Math.min(ta.scrollHeight, 150) + 'px';
    
    updateMessagePreview();
}

function openTemplateModal() { document.getElementById('wa-template-modal').style.display = 'flex'; }
function closeTemplateModal() { document.getElementById('wa-template-modal').style.display = 'none'; }

function filterParties(query) {
    query = query.toLowerCase().trim();
    const cards = document.querySelectorAll('.party-card');
    let visibleCount = 0;
    
    cards.forEach(card => {
        const name = card.dataset.name.toLowerCase();
        const phone = card.dataset.phone.toLowerCase();
        if (name.includes(query) || phone.includes(query)) {
            card.style.display = 'flex';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    document.getElementById('no-parties-msg').style.display = visibleCount === 0 ? 'block' : 'none';
}

function handlePartyCardClick(cardEl) {
    if (bulkModeActive) {
        const cb = cardEl.querySelector('.bulk-checkbox');
        cb.checked = !cb.checked;
        cardEl.classList.toggle('bulk-checked', cb.checked);
        updateBulkCount();
        return;
    }

    document.querySelectorAll('.party-card').forEach(c => c.classList.remove('selected'));
    cardEl.classList.add('selected');

    activeParty = {
        id: cardEl.dataset.partyId,
        name: cardEl.dataset.name,
        phone: cardEl.dataset.phone,
        balance: cardEl.dataset.balance,
        color: cardEl.dataset.avatarColor
    };

    document.getElementById('chat-empty-state').style.display = 'none';
    document.getElementById('chat-active-state').style.display = 'flex';
    document.getElementById('bulk-overlay-state').style.display = 'none';

    document.getElementById('ch-av').textContent = activeParty.name.charAt(0).toUpperCase();
    document.getElementById('ch-av').style.background = activeParty.color;
    document.getElementById('ch-name').textContent = activeParty.name;
    document.getElementById('ch-phone').textContent = activeParty.phone || 'No phone saved';

    renderChatHistory(activeParty.id);
    updateMessagePreview();
    resetSendButton();

    if (isMobileDevice()) {
        const chatMain = document.getElementById('chat-main-area');
        chatMain.classList.add('mobile-active');
        setTimeout(() => { chatMain.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 50);
    }
}

function renderChatHistory(partyId) {
    const container = document.getElementById('chat-history-container');
    container.innerHTML = '';
    
    if (PARTY_LOGS[partyId] && PARTY_LOGS[partyId].length > 0) {
        PARTY_LOGS[partyId].forEach(log => {
            let msgText = '';
            if (log.message_type === 'invoice') {
                msgText = `Invoice #${log.invoice_number} for ₹${Number(log.amount).toLocaleString('en-IN')} has been sent.`;
            } else {
                msgText = `Payment reminder sent for pending balance of ₹${Number(log.amount).toLocaleString('en-IN')}.`;
            }
            
            let dateObj = new Date(log.sent_at);
            let timeStr = dateObj.toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit'});
            let dateStr = dateObj.toLocaleDateString('en-GB', {day: 'numeric', month: 'short', year: 'numeric'});
            
            const wrap = document.createElement('div');
            wrap.className = 'chat-bubble-wrap';
            wrap.innerHTML = `
                <div class="chat-bubble history-bubble">
                    <span>${msgText}</span>
                    <div class="bubble-meta">
                        ${dateStr}, ${timeStr}
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#53bdeb" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                    </div>
                </div>
            `;
            container.appendChild(wrap);
        });
        
        const chatBody = document.getElementById('chat-body-container');
        chatBody.scrollTop = chatBody.scrollHeight;
    }
}

function updateMessagePreview() {
    if (!activeParty) return;
    const template = document.getElementById('wa-template').value;
    const balanceStr = Number(activeParty.balance).toLocaleString('en-IN', {minimumFractionDigits: 2});
    const msg = template.replace(/{party_name}/g, activeParty.name).replace(/{balance}/g, balanceStr);
    document.getElementById('chat-preview-text').innerText = msg;
}

function resetSendButton() {
    const btn = document.getElementById('wa-send-btn');
    const sentParties = JSON.parse(sessionStorage.getItem('sent_parties') || '{}');
    
    btn.className = 'wa-send-btn';
    
    if (sentParties[activeParty.id]) {
        btn.classList.add('anim-sent');
        btn.disabled = true;
    } else if (!activeParty.phone) {
        btn.disabled = true;
    } else {
        btn.disabled = false;
    }
}

async function sendActiveMessage() {
    if (!activeParty || !activeParty.phone) return;

    const btn = document.getElementById('wa-send-btn');
    const msg = document.getElementById('chat-preview-text').innerText;

    if (isMobileDevice() && !isWaConnected) {
        let waLink = 'https://api.whatsapp.com/send?phone=' + activeParty.phone + '&text=' + encodeURIComponent(msg);
        window.open(waLink, '_blank');
        
        let sentObj = JSON.parse(sessionStorage.getItem('sent_parties') || '{}');
        sentObj[activeParty.id] = true;
        sessionStorage.setItem('sent_parties', JSON.stringify(sentObj));
        refreshSentCardStyling();
        
        btn.classList.add('anim-sent');
        return;
    }

    if (!isWaConnected) {
        alert("WhatsApp is not connected. Please scan the QR code to link your account before sending messages.");
        if (currentQrData) {
            showQrModal(currentQrData);
        } else {
            checkWhatsAppStatus();
        }
        return;
    }

    btn.classList.add('anim-fly'); 
    btn.disabled = true;

    setTimeout(() => {
        btn.classList.remove('anim-fly');
        btn.classList.add('anim-spin');
    }, 400);

    const logSuccess = () => {
        const fd = new FormData();
        fd.append('party_id', activeParty.id);
        fd.append('party_name', activeParty.name);
        fd.append('phone_number', activeParty.phone);
        fd.append('message_type', 'reminder');
        fd.append('amount', activeParty.balance);
        fetch('/log_whatsapp_send.php', { method: 'POST', body: fd }).catch(()=>{});
    };

    const markSuccess = () => {
        let sentObj = JSON.parse(sessionStorage.getItem('sent_parties') || '{}');
        sentObj[activeParty.id] = true;
        sessionStorage.setItem('sent_parties', JSON.stringify(sentObj));
        refreshSentCardStyling();
        logSuccess();
        
        if (!PARTY_LOGS[activeParty.id]) PARTY_LOGS[activeParty.id] = [];
        PARTY_LOGS[activeParty.id].push({
            message_type: 'reminder',
            amount: activeParty.balance,
            invoice_number: null,
            sent_at: new Date().toISOString()
        });
        renderChatHistory(activeParty.id);
        
        btn.classList.remove('anim-spin');
        btn.classList.add('anim-sent');
    };

    const handleFail = (errorText) => {
        alert(errorText || 'Failed to send message.');
        btn.className = 'wa-send-btn';
        btn.disabled = false;
    };

    try {
        let response = await fetch('/queue_whatsapp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `phone=${encodeURIComponent(activeParty.phone)}&message=${encodeURIComponent(msg)}`
        });
        let result = await response.text();
        if (result.trim() === 'Success') {
            setTimeout(markSuccess, 600);
        } else {
            handleFail("Error: " + result);
        }
    } catch (err) {
        handleFail("Network error while sending message. Please check your internet connection.");
    }
}

function refreshSentCardStyling() {
    const sentParties = JSON.parse(sessionStorage.getItem('sent_parties') || '{}');
    document.querySelectorAll('.party-card').forEach(card => {
        card.classList.toggle('sent', !!sentParties[card.dataset.partyId]);
    });
}

let bulkModeActive = false;
function toggleBulkMode() {
    bulkModeActive = !bulkModeActive;
    const btn = document.getElementById('bulkModeToggle');
    const overlay = document.getElementById('bulk-overlay-state');
    
    document.body.classList.toggle('bulk-mode', bulkModeActive);
    btn.classList.toggle('active', bulkModeActive);
    btn.textContent = bulkModeActive ? 'Cancel Bulk' : 'Select Multiple';

    if (bulkModeActive) {
        document.getElementById('chat-empty-state').style.display = 'none';
        document.getElementById('chat-active-state').style.display = 'none';
        overlay.style.display = 'flex';
        updateBulkCount();
        
        if (isMobileDevice()) {
            document.getElementById('chat-main-area').classList.add('mobile-active');
            overlay.scrollIntoView({ behavior: 'smooth' });
        }
    } else {
        overlay.style.display = 'none';
        document.getElementById('chat-empty-state').style.display = 'flex';
        document.querySelectorAll('.bulk-checkbox').forEach(cb => cb.checked = false);
        document.querySelectorAll('.party-card').forEach(c => c.classList.remove('bulk-checked', 'selected'));
        if (isMobileDevice()) document.getElementById('chat-main-area').classList.remove('mobile-active');
    }
}

function updateBulkCount() {
    const count = document.querySelectorAll('.bulk-checkbox:checked').length;
    document.getElementById('bulkSelectedCount').textContent = count;
}

async function sendBulkMessages() {
    if (!isWaConnected && !isMobileDevice()) {
        alert("WhatsApp is not connected. Please scan the QR code to link your account before sending bulk messages.");
        if (currentQrData) showQrModal(currentQrData);
        return;
    }

    const checked = Array.from(document.querySelectorAll('.bulk-checkbox:checked'));
    const cards = checked.map(cb => cb.closest('.party-card')).filter(c => c.dataset.phone);
    
    if (cards.length === 0) { alert('No valid parties selected.'); return; }
    if (!confirm(`Send to ${cards.length} parties?`)) return;

    const templateText = document.getElementById('wa-template') ? document.getElementById('wa-template').value : DEFAULT_TEMPLATE;
    
    document.getElementById('bulkProgressBox').style.display = 'block';
    document.getElementById('bp-total').textContent = cards.length;
    
    let sent = 0, failed = 0;
    
    for(const card of cards) {
        const phone = card.dataset.phone;
        const msg = templateText.replace(/{party_name}/g, card.dataset.name)
                                .replace(/{balance}/g, Number(card.dataset.balance).toLocaleString('en-IN'));
        try {
            let res = await fetch('/queue_whatsapp.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `phone=${encodeURIComponent(phone)}&message=${encodeURIComponent(msg)}`
            });
            let txt = await res.text();
            if(txt.trim() === 'Success') sent++; else failed++;
        } catch(e) { failed++; }
        
        document.getElementById('bp-sent').textContent = sent;
        document.getElementById('bp-fail').textContent = failed;
        await new Promise(r => setTimeout(r, 1000));
    }
}

function showQrModal(qrData) {
    document.getElementById('wa-qr-image').src = qrData;
    document.getElementById('wa-qr-modal').style.display = 'flex';
    qrModalShownOnce = true;
}

function closeQrModal() {
    document.getElementById('wa-qr-modal').style.display = 'none';
}

async function checkWhatsAppStatus() {
    const statusText = document.getElementById('wa-status-text');
    if (!statusText) return;
    try {
        const res = await fetch(`${RENDER_API}/session/status/${COMPANY_ID}`);
        const data = await res.json();

        if (data.status === 'CONNECTED') {
            isWaConnected = true;
            currentQrData = null;
            statusText.innerHTML = '<span class="status-badge status-connected"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg> WhatsApp Connected</span>';
            closeQrModal();
        } else if (data.status === 'SCAN_QR' && data.qr) {
            isWaConnected = false;
            currentQrData = data.qr;
            statusText.innerHTML = `<span class="status-badge status-qr" onclick="showQrModal('${data.qr}')">⚠️ Scan QR Code Required (Click to view)</span>`;
            
            if (!qrModalShownOnce) {
                showQrModal(data.qr);
            } else {
                const img = document.getElementById('wa-qr-image');
                if (img) img.src = data.qr;
            }
        } else {
            isWaConnected = false;
            currentQrData = null;
            statusText.innerHTML = '<span class="status-badge">Connecting...</span>';
        }
    } catch (e) {
        isWaConnected = false;
        currentQrData = null;
        statusText.innerHTML = '<span style="color:var(--danger);font-size:12px;">Waiting for API Server...</span>';
    }
}

function disconnectWhatsApp() {
    if(!confirm('Unlink WhatsApp?')) return;
    fetch('/whatsapp/logout', { method: 'POST' }).then(() => location.reload());
}
</script>
@endpush
