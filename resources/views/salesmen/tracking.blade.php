@extends('layouts.app')

@section('title', 'Salesman Live GPS Tracking — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-map-pin" style="color: #2563eb;"></i>
        <span>Live GPS Route &amp; Field Map</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('salesmen-master') }}" class="btn-topbar-back">
        <i class="ph-bold ph-arrow-left"></i> Back to Salesmen Master
    </a>
@endsection

@push('head')
<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
        background: #f8fafc;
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

    .tr-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .tr-container {
            padding: 14px 14px 110px !important;
        }
    }

    .btn-topbar-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #fff;
        color: #475569;
        border-radius: 9px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        border: 1px solid #cbd5e1;
        transition: all 0.15s ease;
    }
    .btn-topbar-back:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .desktop-back-nav {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        margin-bottom: 8px;
        transition: color 0.15s;
    }
    .desktop-back-nav:hover {
        color: #2563eb;
    }

    .tr-top-strip {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 20px;
    }
    .tr-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.4px;
    }
    .tr-top-strip p {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0;
    }

    /* Filter Bar */
    .tr-filter-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 14px 18px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.02);
    }
    .tr-filter-form {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .tr-select, .tr-date {
        padding: 9px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 9px;
        font-size: 13.5px;
        font-weight: 700;
        background: #fff;
        color: #0f172a;
        outline: none;
    }
    .tr-select:focus, .tr-date:focus {
        border-color: #2563eb;
    }
    .tr-btn-refresh {
        padding: 9px 18px;
        background: #2563eb;
        color: #fff;
        border: none;
        border-radius: 9px;
        font-weight: 700;
        font-size: 13.5px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        transition: all 0.15s ease;
    }
    .tr-btn-refresh:hover {
        background: #1d4ed8;
    }

    /* Agent Info Card */
    .agent-status-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 22px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .agent-status-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .agent-avatar-lg {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        color: #fff;
        font-size: 18px;
        font-weight: 800;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
    }
    .agent-status-name {
        font-size: 17px;
        font-weight: 800;
        color: #0f172a;
    }
    .agent-status-sub {
        font-size: 12.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .agent-status-right {
        display: flex;
        align-items: center;
        gap: 24px;
        flex-wrap: wrap;
    }
    .stat-pill {
        display: flex;
        flex-direction: column;
    }
    .stat-pill-label {
        font-size: 10.5px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .stat-pill-val {
        font-size: 16px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
    }

    /* Map Box */
    .map-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        margin-bottom: 22px;
        overflow: hidden;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
    }
    .map-header {
        padding: 16px 22px;
        background: #ffffff;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .map-title {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    #trackingMap {
        width: 100%;
        height: 500px;
        background: #f1f5f9;
    }
    @media (max-width: 768px) {
        #trackingMap {
            height: 340px;
        }
    }

    /* Checkpoint Table Card */
    .rep-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .rep-card-header {
        padding: 16px 22px;
        background: #ffffff;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .rep-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .rep-tbl th {
        background: #f8fafc;
        padding: 12px 18px;
        font-weight: 800;
        color: #64748b;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .rep-tbl td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }
    .rep-tbl tr:hover td {
        background: #f8fbff;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="tr-container">

        {{-- Top Header & Navigation --}}
        <div class="tr-top-strip">
            <div>
                <a href="{{ route('salesmen-master') }}" class="desktop-back-nav">
                    <i class="ph-bold ph-arrow-left"></i> Back to Salesmen Master
                </a>
                <h1>Live GPS Route &amp; Field Map</h1>
                <p>Inspect field representative movement history, waypoints, and live coordinate pings.</p>
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="tr-filter-bar">
            <form method="GET" action="{{ route('salesmen-tracking') }}" class="tr-filter-form">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <label style="font-size: 12px; font-weight: 800; color: #475569; text-transform: uppercase;">Agent:</label>
                    <select name="salesman_id" onchange="this.form.submit()" class="tr-select">
                        @forelse($salesmen as $sm)
                            <option value="{{ $sm->id }}" {{ $salesmanId == $sm->id ? 'selected' : '' }}>
                                {{ $sm->name }} ({{ $sm->phone ?: 'No Phone' }})
                            </option>
                        @empty
                            <option value="">No Active Salesmen</option>
                        @endforelse
                    </select>
                </div>

                <div style="display: flex; align-items: center; gap: 8px;">
                    <label style="font-size: 12px; font-weight: 800; color: #475569; text-transform: uppercase;">Date:</label>
                    <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="tr-date">
                </div>

                <button type="submit" class="tr-btn-refresh">
                    <i class="ph-bold ph-arrows-clockwise"></i> Refresh Map
                </button>
            </form>
        </div>

        {{-- Selected Agent Summary Banner --}}
        @if($selectedSalesman)
        @php
            $initials = strtoupper(substr($selectedSalesman->name, 0, 2));
        @endphp
        <div class="agent-status-card">
            <div class="agent-status-left">
                <div class="agent-avatar-lg">{{ $initials }}</div>
                <div>
                    <div class="agent-status-name">{{ $selectedSalesman->name }}</div>
                    <div class="agent-status-sub">
                        Phone: <strong>{{ $selectedSalesman->phone ?: 'N/A' }}</strong> &bull; Device PIN: <strong>{{ $selectedSalesman->pin_code ?: 'N/A' }}</strong>
                    </div>
                </div>
            </div>

            <div class="agent-status-right">
                <div class="stat-pill">
                    <span class="stat-pill-label">Total GPS Pings</span>
                    <span class="stat-pill-val">{{ $locations->count() }} fixes</span>
                </div>
                <div class="stat-pill">
                    <span class="stat-pill-label">Current Status</span>
                    <span class="stat-pill-val" style="color: #16a34a; display: flex; align-items: center; gap: 5px;">
                        <i class="ph-fill ph-circle" style="font-size: 8px;"></i>
                        {{ $locations->last()?->status ?: 'Standby' }}
                    </span>
                </div>
                <a href="{{ route('salesman-device', ['id' => $selectedSalesman->id]) }}" target="_blank" style="padding: 9px 15px; background: #f0fdf4; color: #16a34a; border: 1.5px solid #86efac; border-radius: 9px; font-size: 13px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="ph-bold ph-broadcast"></i> Device Tracker Screen
                </a>
            </div>
        </div>
        @endif

        {{-- Leaflet GPS Map Card --}}
        <div class="map-card">
            <div class="map-header">
                <div class="map-title">
                    <i class="ph-bold ph-map-trifold" style="color: #2563eb;"></i>
                    <span>Travel Route Map ({{ \Carbon\Carbon::parse($date)->format('d M Y') }})</span>
                </div>
                <span style="font-size: 12px; color: #64748b; font-weight: 600;">Interactive GPS Waypoints &bull; OpenStreetMap</span>
            </div>
            <div id="trackingMap"></div>
        </div>

        {{-- Checkpoints Log Table --}}
        <div class="rep-card">
            <div class="rep-card-header">
                <div style="font-size: 15px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <i class="ph-bold ph-list-numbers" style="color: #2563eb;"></i>
                    <span>Waypoints &amp; Checkpoint History ({{ $locations->count() }})</span>
                </div>
                <span style="font-size: 12px; color: #64748b;">Chronological GPS fixes</span>
            </div>

            <div style="overflow-x: auto;">
                <table class="rep-tbl">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Recorded Time</th>
                            <th>Latitude</th>
                            <th>Longitude</th>
                            <th>Status Mode</th>
                            <th style="text-align: right;">Google Maps Link</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($locations as $idx => $loc)
                        <tr>
                            <td style="color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                            <td style="font-weight: 700; color: #0f172a;">
                                <i class="ph-bold ph-clock" style="color: #64748b; font-size: 13px; margin-right: 4px;"></i>
                                {{ \Carbon\Carbon::parse($loc->tracked_at)->format('h:i:s A') }}
                            </td>
                            <td style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #334155; font-weight: 600;">{{ $loc->lat }}</td>
                            <td style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: #334155; font-weight: 600;">{{ $loc->lng }}</td>
                            <td>
                                <span style="background: #eff6ff; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 700; border: 1px solid #bfdbfe;">
                                    {{ $loc->status ?: 'online' }}
                                </span>
                            </td>
                            <td style="text-align: right;">
                                <a href="https://www.google.com/maps?q={{ $loc->lat }},{{ $loc->lng }}" target="_blank" style="padding: 6px 12px; background: #f8fafc; color: #2563eb; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                    <i class="ph-bold ph-arrow-square-out"></i> GMaps
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 56px 20px; color: #94a3b8;">
                                <i class="ph-duotone ph-navigation-arrow" style="font-size: 40px; display: block; margin-bottom: 10px; color: #cbd5e1;"></i>
                                <div style="font-size: 15px; font-weight: 700; color: #475569;">No GPS coordinate fixes logged for this salesman</div>
                                <div style="font-size: 12.5px; color: #94a3b8; margin-top: 4px;">Date: {{ \Carbon\Carbon::parse($date)->format('d M Y') }}. Ask the agent to open the tracker screen on their mobile device.</div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const rawPoints = @json($locations);
        
        let centerLat = 20.5937;
        let centerLng = 78.9629;
        let zoom = 5;

        if (rawPoints && rawPoints.length > 0) {
            centerLat = parseFloat(rawPoints[rawPoints.length - 1].lat);
            centerLng = parseFloat(rawPoints[rawPoints.length - 1].lng);
            zoom = 14;
        }

        const map = L.map('trackingMap').setView([centerLat, centerLng], zoom);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        if (rawPoints && rawPoints.length > 0) {
            const latlngs = [];

            rawPoints.forEach((pt, i) => {
                const lat = parseFloat(pt.lat);
                const lng = parseFloat(pt.lng);
                latlngs.push([lat, lng]);

                if (i === 0) {
                    L.marker([lat, lng]).addTo(map)
                        .bindPopup('<b>Start Location</b><br>' + (pt.tracked_at || ''))
                        .openPopup();
                } else if (i === rawPoints.length - 1) {
                    L.marker([lat, lng]).addTo(map)
                        .bindPopup('<b>Latest Checkpoint</b><br>' + (pt.tracked_at || ''))
                        .openPopup();
                } else {
                    L.circleMarker([lat, lng], { radius: 5, color: '#2563eb', fillColor: '#60a5fa', fillOpacity: 0.85 }).addTo(map)
                        .bindPopup('<b>Waypoint #' + (i + 1) + '</b><br>' + (pt.tracked_at || ''));
                }
            });

            const polyline = L.polyline(latlngs, { color: '#2563eb', weight: 4, opacity: 0.85, dashArray: '6, 6' }).addTo(map);
            map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
        }
    });
</script>
@endsection
