<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    header("Location: login.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'sale'; 

$stmt = $pdo->prepare("SELECT id, name, phone FROM salesmen WHERE company_id = ? ORDER BY name ASC");
$stmt->execute([$company_id]);
$salesmen_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if we came here from the 3-dot menu
$autoFocusId = isset($_GET['salesman_id']) ? (int)$_GET['salesman_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Salesmen Live Route Map</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<style>
    .tracking-container { display: flex; height: calc(100vh - 70px); background: #fff; border-top: 1px solid var(--border); overflow: hidden; }
    .tracking-sidebar { width: 320px; background: #f8fafc; border-right: 1px solid var(--border); display: flex; flex-direction: column; flex-shrink: 0; }
    .sidebar-header { padding: 16px; background: #fff; border-bottom: 1px solid var(--border); }
    .salesman-list { flex: 1; overflow-y: auto; padding: 10px; }
    
    .salesman-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; margin-bottom: 10px; cursor: pointer; transition: all 0.2s; position: relative; }
    .salesman-card:hover { border-color: #3b82f6; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15); }
    .salesman-card.active { border-color: #3b82f6; background: #eff6ff; border-left: 4px solid #3b82f6; }
    
    .sm-name { font-weight: 800; font-size: 14px; color: #1e293b; margin-bottom: 4px; }
    .sm-phone { font-size: 11px; color: #64748b; margin-bottom: 8px; }
    .sm-status { font-size: 11px; font-weight: 700; display: inline-block; padding: 4px 8px; border-radius: 4px; background: #f1f5f9; color: #64748b; margin-top: 4px; }
    .sm-status.active { background: #dcfce7; color: #16a34a; }
    .sm-status.offline { background: #fee2e2; color: #dc2626; }

    /* Trip Breakdowns inside Sidebar */
    .trips-container { margin-top: 10px; border-top: 1px dashed #cbd5e1; padding-top: 10px; display: none; }
    .trip-item { font-size: 11px; color: #475569; margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center; background: #f8fafc; padding: 6px 8px; border-radius: 4px; border: 1px solid #e2e8f0; }
    .trip-item.active-trip { background: #dcfce7; color: #16a34a; border-color: #bbf7d0; font-weight: 800; }

    .tracking-map { flex: 1; position: relative; z-index: 1; }
    #map { width: 100%; height: 100%; }

    .btn-back { border: 1px solid #cbd5e1; color: #0f172a; font-weight: 700; background: #fff; padding: 8px 16px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 13px; transition: all 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
    .btn-back:hover { background: #f8fafc; border-color: #94a3b8; }

    @media (max-width: 768px) {
        .tracking-container { flex-direction: column-reverse; }
        .tracking-sidebar { width: 100%; height: 40vh; }
        .tracking-map { height: 60vh; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Live Route Tracking</div>
            <div class="topbar-actions">
                <a href="salesmen_master.php" class="btn-back">← Back to List</a>
            </div>
        </div>
        
        <div class="tracking-container">
            <div class="tracking-sidebar">
                <div class="sidebar-header" style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-weight: 800; color: #0f172a; font-size: 16px;">Your Team</span>
                        <span id="livePingStatus" style="font-size: 10px; color: #16a34a; font-weight: 800; background: #dcfce7; padding: 4px 8px; border-radius: 4px;">🟢 LIVE MAP</span>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 4px;">
                        <label style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Select Date</label>
                        <input type="date" id="globalDate" value="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d'); ?>" style="padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13px; font-weight: 600; outline: none; color: #0f172a; background: #f8fafc; cursor: pointer;" onchange="changeDateMode()">
                    </div>
                </div>
                
                <div class="salesman-list" id="salesmanList">
                    <?php foreach($salesmen_list as $sm): ?>
                        <div class="salesman-card" id="card_<?php echo $sm['id']; ?>" onclick="focusSalesman(<?php echo $sm['id']; ?>)">
                            <div class="sm-name"><?php echo htmlspecialchars($sm['name']); ?></div>
                            <div class="sm-phone">📞 <?php echo htmlspecialchars($sm['phone']); ?></div>
                            <div class="sm-status offline" id="status_<?php echo $sm['id']; ?>">Waiting for GPS...</div>
                            <div style="font-size: 10px; color: #94a3b8; margin-top: 4px;" id="time_<?php echo $sm['id']; ?>"></div>
                            
                            <div id="trips_<?php echo $sm['id']; ?>" class="trips-container"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="tracking-map">
                <div id="map"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let map;
    let liveMarkers = {}; 
    let historyMarkers = []; 
    let liveInterval = null;
    let focusedSalesmanId = null;
    let routePolylines = []; 

    let globalDate = '<?php echo date('Y-m-d'); ?>';
    const todayStr = '<?php echo date('Y-m-d'); ?>';
    let currentMode = 'live'; 

    const onlineIcon = L.icon({ iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-green.png', shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png', iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34] });
    const offlineIcon = L.icon({ iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-grey.png', shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png', iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34] });
    const startIcon = L.icon({ iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png', shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png', iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34] });
    const stopIcon = L.icon({ iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-orange.png', shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png', iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34] });
    
    // 🚀 NEW: The Top-Down Car Icon
    const liveCarIcon = L.icon({ 
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/2952/2952230.png',
        iconSize: [36, 36], 
        iconAnchor: [18, 18], 
        popupAnchor: [0, -15] 
    });

    // 🚀 NEW: Math engine to calculate which way the car is driving
    function getBearing(lat1, lng1, lat2, lng2) {
        let dLon = (lng2 - lng1) * Math.PI / 180;
        lat1 = lat1 * Math.PI / 180;
        lat2 = lat2 * Math.PI / 180;
        let y = Math.sin(dLon) * Math.cos(lat2);
        let x = Math.cos(lat1) * Math.sin(lat2) - Math.sin(lat1) * Math.cos(lat2) * Math.cos(dLon);
        let bearing = Math.atan2(y, x) * 180 / Math.PI;
        return (bearing + 360) % 360;
    }

    const placeNameCache = {};

    document.addEventListener("DOMContentLoaded", function() {
        map = L.map('map').setView([21.1702, 72.8311], 13); 
        L.tileLayer('http://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
            attribution: '© Google Maps'
        }).addTo(map);
        
        startLiveTracking();

        const autoFocusId = <?php echo $autoFocusId; ?>;
        if (autoFocusId > 0) {
            setTimeout(() => { focusSalesman(autoFocusId); }, 300);
        }
    });

    function changeDateMode() {
        globalDate = document.getElementById('globalDate').value;
        if(!globalDate) {
            globalDate = todayStr;
            document.getElementById('globalDate').value = todayStr;
        }

        if(globalDate === todayStr) {
            currentMode = 'live';
            document.getElementById('livePingStatus').innerHTML = '🟢 LIVE MAP';
            document.getElementById('livePingStatus').style.color = '#16a34a';
            document.getElementById('livePingStatus').style.background = '#dcfce7';
        } else {
            currentMode = 'history';
            document.getElementById('livePingStatus').innerHTML = '📅 PAST ROUTE';
            document.getElementById('livePingStatus').style.color = '#dc2626';
            document.getElementById('livePingStatus').style.background = '#fef2f2';
        }
        
        clearMap();
        if (focusedSalesmanId) focusSalesman(focusedSalesmanId);
    }

    function startLiveTracking() {
        fetchLiveLocations();
        // 🚀 FASTER REFRESH: Now pings every 3 seconds
        liveInterval = setInterval(fetchLiveLocations, 3000); 

        setInterval(() => {
            if (focusedSalesmanId && currentMode === 'live') {
                checkForNewStops(focusedSalesmanId);
            }
        }, 60000);
    }

    const stopScanProgress = {};

    function checkForNewStops(id) {
        const fd = new FormData();
        fd.append('action', 'get_history');
        fd.append('salesman_id', id);
        fd.append('date', globalDate);

        fetch('api_tracking.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (!res.success || !res.data.length) return;
                const trips = processTrips(res.data);
                if (!trips.length) return;

                const latestTrip = trips[trips.length - 1];
                const alreadyScanned = stopScanProgress[id] || 0;
                if (latestTrip.length <= alreadyScanned) return;

                const stops = detectStops(latestTrip);
                stopScanProgress[id] = latestTrip.length;

                stops.forEach((stop, stopIdx) => {
                    const stopKey = stop.arrivedAt + '|' + stop.leftAt;
                    if (renderedStopKeys.has(stopKey)) return;
                    renderedStopKeys.add(stopKey);
                    addStopMarker(stop, stopIdx);
                });
            });
    }

    const renderedStopKeys = new Set();

    function addStopMarker(stop, stopIdx) {
        const arriveTime = stop.arrivedAt.split(' ')[1];
        const leaveTime = stop.leftAt.split(' ')[1];
        const popupBase = `<div style="text-align:center;min-width:150px;"><b>Stop ${stopIdx + 1}</b><br>${arriveTime} – ${leaveTime}<br>(${stop.minutes} min)`;
        const stopMarker = L.marker([stop.lat, stop.lng], { icon: stopIcon })
            .addTo(map)
            .bindPopup(popupBase + '<br><i>Looking up place…</i></div>');
        stopMarker._stopPopupBase = popupBase;
        historyMarkers.push(stopMarker);
        fetchPlaceName(stop.lat, stop.lng, stopMarker);
    }

    function fetchLiveLocations() {
        fetch('api_tracking.php?action=get_live')
            .then(r => r.json())
            .then(res => {
                if (res.success) updateMapAndSidebar(res.data);
            });
    }

    function updateMapAndSidebar(locations) {
        const now = new Date();
        
        locations.forEach(loc => {
            const sid = parseInt(loc.salesman_id);
            const latLng = [parseFloat(loc.lat), parseFloat(loc.lng)];
            const trackTime = new Date(loc.tracked_at.replace(/-/g, '/')); 
            const diffMinutes = Math.round((now - trackTime) / 60000); 

            let isForceOffline = loc.status.includes('Offline');
            let isOnline = diffMinutes < 10 && !isForceOffline; 
            
            let statusText = isOnline ? `🟢 Moving` : `🔴 Offline (Seen ${diffMinutes}m ago)`;
            
            const statusBadge = document.getElementById(`status_${sid}`);
            const timeTxt = document.getElementById(`time_${sid}`);
            if (statusBadge) {
                statusBadge.className = `sm-status ${isOnline ? 'active' : 'offline'}`;
                statusBadge.innerHTML = statusText;
                timeTxt.textContent = `Last Update: ${loc.tracked_at.split(' ')[1]}`;
            }

            // 🚀 UPGRADED CAR NAVIGATION LOGIC
            if (currentMode === 'live') {
                const popupText = `<div style="text-align:center;"><b>${loc.salesman_name}</b><br>${statusText}<br>${loc.tracked_at.split(' ')[1]}</div>`;
                
                if (liveMarkers[sid]) {
                    // Calculate which way the car should point
                    let oldLatLng = liveMarkers[sid].getLatLng();
                    let angle = getBearing(oldLatLng.lat, oldLatLng.lng, latLng[0], latLng[1]);
                    
                    // Move the car to the new location
                    liveMarkers[sid].setLatLng(latLng);
                    liveMarkers[sid].setIcon(isOnline ? liveCarIcon : offlineIcon);
                    liveMarkers[sid].getPopup().setContent(popupText);

                    // Smoothly Rotate the Car via CSS
                    if (isOnline && liveMarkers[sid]._icon && (oldLatLng.lat !== latLng[0] || oldLatLng.lng !== latLng[1])) {
                        liveMarkers[sid]._icon.style.transition = 'transform 1s linear';
                        let currentTransform = liveMarkers[sid]._icon.style.transform;
                        currentTransform = currentTransform.replace(/ rotateZ\(.*?\)/g, ''); 
                        liveMarkers[sid]._icon.style.transform = currentTransform + ` rotateZ(${angle}deg)`;
                    }

                    // UBER EFFECT: Auto-Follow Camera!
                    if (focusedSalesmanId === sid && isOnline) {
                        map.panTo(latLng, {animate: true, duration: 1.5}); 
                    }

                } else {
                    // First time seeing the car today
                    liveMarkers[sid] = L.marker(latLng, {icon: isOnline ? liveCarIcon : offlineIcon}).addTo(map).bindPopup(popupText);
                }

                // Draw the blue trail behind the car
                if (focusedSalesmanId === sid && routePolylines.length > 0 && isOnline) {
                    let activePolyline = routePolylines[routePolylines.length - 1];
                    const currentLatLngs = activePolyline.getLatLngs();
                    if (currentLatLngs.length > 0) {
                        const lastLatLng = currentLatLngs[currentLatLngs.length - 1];
                        if (lastLatLng.lat !== latLng[0] || lastLatLng.lng !== latLng[1]) {
                            activePolyline.addLatLng(latLng);
                        }
                    }
                }
            }
        });
    }

    function clearMap() {
        if (currentMode === 'history') {
            for (let key in liveMarkers) { map.removeLayer(liveMarkers[key]); }
            liveMarkers = {};
        }
        routePolylines.forEach(pl => map.removeLayer(pl));
        routePolylines = [];
        historyMarkers.forEach(m => map.removeLayer(m));
        historyMarkers = [];
        renderedStopKeys.clear();
    }

    function focusSalesman(id) {
        document.querySelectorAll('.salesman-card').forEach(c => c.classList.remove('active'));
        document.querySelectorAll('.trips-container').forEach(t => { t.style.display = 'none'; t.innerHTML = ''; });
        
        const card = document.getElementById(`card_${id}`);
        if(card) card.classList.add('active');
        
        focusedSalesmanId = parseInt(id);

        const fd = new FormData();
        fd.append('action', 'get_history');
        fd.append('salesman_id', id);
        fd.append('date', globalDate); 

        fetch('api_tracking.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.success) {
                    drawSegmentedRoute(res.data, currentMode === 'history');
                }
            });
    }

    function processTrips(data) {
        let trips = [];
        let currentTrip = [];

        for (let i = 0; i < data.length; i++) {
            let loc = data[i];
            currentTrip.push(loc);

            let isEndOfTrip = false;
            
            if (loc.status && loc.status.includes('Offline')) {
                isEndOfTrip = true;
            } 
            else if (i < data.length - 1) {
                let t1 = new Date(loc.tracked_at.replace(/-/g, '/')).getTime();
                let t2 = new Date(data[i+1].tracked_at.replace(/-/g, '/')).getTime();
                if ((t2 - t1) > 15 * 60000) { 
                    isEndOfTrip = true;
                }
            }

            if (isEndOfTrip) {
                trips.push(currentTrip);
                currentTrip = [];
            }
        }
        if (currentTrip.length > 0) {
            trips.push(currentTrip);
        }
        return trips;
    }

    const STOP_RADIUS_METERS = 80;
    const STOP_MIN_MINUTES = 5;

    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const toRad = deg => deg * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 +
            Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function detectStops(tripPoints) {
        const stops = [];
        let clusterStart = 0;

        for (let i = 1; i <= tripPoints.length; i++) {
            const stillInCluster = i < tripPoints.length &&
                haversineMeters(
                    parseFloat(tripPoints[clusterStart].lat), parseFloat(tripPoints[clusterStart].lng),
                    parseFloat(tripPoints[i].lat), parseFloat(tripPoints[i].lng)
                ) <= STOP_RADIUS_METERS;

            if (!stillInCluster) {
                const clusterEnd = i - 1;
                if (clusterEnd > clusterStart) {
                    const t1 = new Date(tripPoints[clusterStart].tracked_at.replace(/-/g, '/')).getTime();
                    const t2 = new Date(tripPoints[clusterEnd].tracked_at.replace(/-/g, '/')).getTime();
                    const minutes = (t2 - t1) / 60000;
                    if (minutes >= STOP_MIN_MINUTES) {
                        const midIdx = clusterStart + Math.floor((clusterEnd - clusterStart) / 2);
                        stops.push({
                            lat: parseFloat(tripPoints[midIdx].lat),
                            lng: parseFloat(tripPoints[midIdx].lng),
                            arrivedAt: tripPoints[clusterStart].tracked_at,
                            leftAt: tripPoints[clusterEnd].tracked_at,
                            minutes: Math.round(minutes)
                        });
                    }
                }
                clusterStart = i;
            }
        }
        return stops;
    }

    function fetchPlaceName(lat, lng, marker) {
        const cacheKey = lat.toFixed(4) + ',' + lng.toFixed(4);
        if (placeNameCache[cacheKey]) {
            marker.setPopupContent(marker._stopPopupBase + '<br><b>' + placeNameCache[cacheKey] + '</b></div>');
            return;
        }
        fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`, {
            headers: { 'Accept-Language': 'en' }
        })
            .then(r => r.json())
            .then(res => {
                const addr = res.address || {};
                const placeName = res.name || addr.shop || addr.amenity || addr.building ||
                    addr.road || res.display_name || 'Unknown location';
                placeNameCache[cacheKey] = placeName;
                marker.setPopupContent(marker._stopPopupBase + '<br><b>' + placeName + '</b></div>');
            })
            .catch(() => {
                marker.setPopupContent(marker._stopPopupBase + '<br><i>Place name unavailable</i></div>');
            });
    }

    function drawSegmentedRoute(data, isHistoryMode) {
        clearMap();

        if (data.length === 0) {
            if(isHistoryMode) alert('No route tracked for ' + globalDate);
            return;
        }

        let trips = processTrips(data);
        let bounds = L.latLngBounds();
        let tripsHtml = ''; 

        let now = new Date();

        trips.forEach((trip, index) => {
            let latLngs = trip.map(loc => [parseFloat(loc.lat), parseFloat(loc.lng)]);
            
            let pl = L.polyline(latLngs, { color: '#ef4444', weight: 5, opacity: 0.9, lineJoin: 'round' }).addTo(map);
            routePolylines.push(pl);
            bounds.extend(pl.getBounds());

            const stops = detectStops(trip);
            stops.forEach((stop, stopIdx) => {
                const stopKey = stop.arrivedAt + '|' + stop.leftAt;
                if (renderedStopKeys.has(stopKey)) return;
                renderedStopKeys.add(stopKey);
                addStopMarker(stop, stopIdx);
                bounds.extend([stop.lat, stop.lng]);
            });

            if (index === trips.length - 1) {
                stopScanProgress[focusedSalesmanId] = trip.length;
            }

            let startTime = trip[0].tracked_at.split(' ')[1];
            historyMarkers.push( L.marker(latLngs[0], {icon: startIcon}).addTo(map).bindPopup(`<b>Trip ${index+1} Started</b><br>${startTime}`) );

            let lastLoc = trip[trip.length - 1];
            let isTripEnded = lastLoc.status.includes('Offline');
            
            let trackTime = new Date(lastLoc.tracked_at.replace(/-/g, '/')); 
            let diffMinutes = Math.round((now - trackTime) / 60000); 
            let isTimedOut = (!isHistoryMode && diffMinutes > 10);
            
            if (isTripEnded || isHistoryMode || index < trips.length - 1 || isTimedOut) {
                let endTime = lastLoc.tracked_at.split(' ')[1];
                historyMarkers.push( L.marker(latLngs[latLngs.length - 1], {icon: offlineIcon}).addTo(map).bindPopup(`<b>Trip ${index+1} Ended</b><br>${endTime}`) );
            }

            let endTimeStr = 'Active Live';
            if (isTripEnded || isHistoryMode || index < trips.length - 1) {
                endTimeStr = lastLoc.tracked_at.split(' ')[1];
            } else if (isTimedOut) {
                endTimeStr = lastLoc.tracked_at.split(' ')[1] + ' <span style="color:#ef4444;font-size:9px;">(Auto-Closed)</span>';
            }

            let isActiveUI = (!isTripEnded && !isTimedOut && index === trips.length - 1 && !isHistoryMode);
            let activeClass = isActiveUI ? 'active-trip' : '';
            
            tripsHtml += `<div class="trip-item ${activeClass}"><span>🚗 Trip ${index+1}</span> <span>${startTime} to ${endTimeStr}</span></div>`;
        });

        let tripsContainer = document.getElementById('trips_' + focusedSalesmanId);
        if (tripsContainer) {
            tripsContainer.innerHTML = tripsHtml;
            tripsContainer.style.display = 'block';
        }

        if (Object.keys(bounds).length > 0) {
            map.fitBounds(bounds, { padding: [50, 50], maxZoom: 16 });
        }

        if (!isHistoryMode) {
            fetchLiveLocations(); 
        }
    }
</script>
</body>
</html>