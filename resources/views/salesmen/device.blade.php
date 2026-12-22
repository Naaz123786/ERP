<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Salesman Field Tracker — Successworks</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.1/src/regular/style.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; }
        body { background: #0A0A0A; color: #F7F7F1; min-height: 100vh; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 20px; }
        .device-card { background: #0A0A0A; border: 1px solid #5B626B; border-radius: 20px; width: 100%; max-width: 420px; padding: 28px 24px; box-shadow: 0 25px 50px -12px rgba(10,10,10,0.30); text-align: center; }
        .pulse-circle { width: 80px; height: 80px; border-radius: 50%; background: rgba(199,255,46,0.2); border: 2px solid #8DBA12; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 36px; color: #C7FF2E; transition: all 0.3s; }
        .pulse-circle.active { background: rgba(22, 163, 74, 0.2); border-color: #22c55e; color: #4ade80; animation: pulse 2s infinite; }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
            70% { box-shadow: 0 0 0 16px rgba(34, 197, 94, 0); }
            100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        .btn-track { width: 100%; padding: 14px; border: none; border-radius: 12px; font-size: 15px; font-weight: 800; cursor: pointer; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 20px; }
        .btn-start { background: #22c55e; color: #022c22; }
        .btn-start:hover { background: #16a34a; }
        .btn-stop { background: #ef4444; color: #fff; }
        .btn-stop:hover { background: #dc2626; }
        .stat-box { background: #0A0A0A; border-radius: 10px; padding: 12px; margin-top: 14px; text-align: left; }
        .stat-label { font-size: 11px; color: #5B626B; text-transform: uppercase; font-weight: 700; }
        .stat-val { font-size: 14px; color: #F7F7F1; font-family: monospace; font-weight: 600; margin-top: 2px; }
    </style>
</head>
<body>

<div class="device-card">
    <div style="font-size: 12px; font-weight: 800; color: #38bdf8; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">
        Successworks GPS Broadcast
    </div>

    @if(!$salesman)
        <h2 style="font-size: 18px; margin-bottom: 16px;">Select Field Agent</h2>
        <form method="GET" action="{{ route('salesman-device') }}">
            <select name="id" onchange="this.form.submit()" style="width: 100%; padding: 12px; border-radius: 8px; background: #0A0A0A; color: #fff; border: 1px solid #5B626B; font-size: 14px; font-weight: 600; margin-bottom: 16px;">
                <option value="">-- Choose Salesman --</option>
                @foreach($allSalesmen as $sm)
                    <option value="{{ $sm->id }}">{{ $sm->name }} ({{ $sm->phone ?: 'No Phone' }})</option>
                @endforeach
            </select>
        </form>
    @else
        <div id="statusIcon" class="pulse-circle">
            <i class="ph ph-navigation-arrow"></i>
        </div>

        <h1 style="font-size: 22px; font-weight: 800; margin-bottom: 4px;">{{ $salesman->name }}</h1>
        <p style="font-size: 13px; color: #5B626B; margin-bottom: 18px;">
            Phone: {{ $salesman->phone ?: 'N/A' }} &bull; PIN: {{ $salesman->pin_code ?: 'N/A' }}
        </p>

        <div id="statusBadge" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 800; background: #5B626B; color: #C9D0D6;">
            GPS OFF
        </div>

        <div class="stat-box">
            <div class="stat-label">Current Coordinates</div>
            <div id="coordDisplay" class="stat-val">Waiting for GPS signal...</div>
        </div>

        <div class="stat-box">
            <div class="stat-label">Last Transmission &amp; Accuracy</div>
            <div id="lastPingDisplay" class="stat-val">—</div>
        </div>

        <button id="toggleBtn" class="btn-track btn-start" onclick="toggleTracking()">
            <i class="ph ph-play"></i> Start Broadcasting GPS
        </button>

        <div style="margin-top: 18px; font-size: 11.5px; color: #5B626B;">
            Keep this screen open in your mobile browser while in the field. Location is transmitted every 30 seconds.
        </div>

        <div style="margin-top: 16px;">
            <a href="{{ route('salesmen-master') }}" style="color: #C7FF2E; text-decoration: none; font-size: 12px; font-weight: 600;">
                &larr; Back to Admin Portal
            </a>
        </div>
    @endif
</div>

@if($salesman)
<script>
    const salesmanId = {{ $salesman->id }};
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    let isTracking = false;
    let watchId = null;
    let intervalId = null;
    let currentLat = null;
    let currentLng = null;
    let currentAcc = null;

    function toggleTracking() {
        if (isTracking) {
            stopTracking();
        } else {
            startTracking();
        }
    }

    function startTracking() {
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser.');
            return;
        }

        isTracking = true;
        document.getElementById('statusIcon').classList.add('active');
        document.getElementById('statusBadge').style.background = '#15803d';
        document.getElementById('statusBadge').style.color = '#fff';
        document.getElementById('statusBadge').innerText = 'LIVE BROADCASTING';

        const btn = document.getElementById('toggleBtn');
        btn.classList.remove('btn-start');
        btn.classList.add('btn-stop');
        btn.innerHTML = '<i class="ph ph-stop"></i> Stop Broadcasting';

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                currentLat = pos.coords.latitude;
                currentLng = pos.coords.longitude;
                currentAcc = pos.coords.accuracy;
                document.getElementById('coordDisplay').innerText = currentLat.toFixed(6) + ', ' + currentLng.toFixed(6);
                document.getElementById('lastPingDisplay').innerText = 'Accuracy: ±' + Math.round(currentAcc) + 'm (Locating...)';
            },
            (err) => {
                console.error('Geo error:', err);
                document.getElementById('coordDisplay').innerText = 'Error: ' + err.message;
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );

        // Ping backend immediately and every 25 seconds
        sendPing();
        intervalId = setInterval(sendPing, 25000);
    }

    function stopTracking() {
        isTracking = false;
        if (watchId) navigator.geolocation.clearWatch(watchId);
        if (intervalId) clearInterval(intervalId);

        document.getElementById('statusIcon').classList.remove('active');
        document.getElementById('statusBadge').style.background = '#334155';
        document.getElementById('statusBadge').style.color = '#cbd5e1';
        document.getElementById('statusBadge').innerText = 'GPS OFF';

        const btn = document.getElementById('toggleBtn');
        btn.classList.remove('btn-stop');
        btn.classList.add('btn-start');
        btn.innerHTML = '<i class="ph ph-play"></i> Start Broadcasting GPS';
    }

    function sendPing() {
        if (!currentLat || !currentLng) return;

        fetch('{{ route("api-tracking") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                salesman_id: salesmanId,
                lat: currentLat,
                lng: currentLng,
                status: 'online'
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const now = new Date();
                document.getElementById('lastPingDisplay').innerText = 'Sent at ' + now.toLocaleTimeString() + ' (±' + Math.round(currentAcc) + 'm)';
            }
        })
        .catch(err => console.error('Ping error:', err));
    }
</script>
@endif

</body>
</html>
