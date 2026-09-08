<?php
session_start();
require_once 'db.php'; 

if (isset($_GET['logout'])) {
    unset($_SESSION['tracker_salesman_id']);
    unset($_SESSION['tracker_salesman_name']);
    unset($_SESSION['tracker_company_id']);
    header("Location: salesman_device.php");
    exit();
}

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_phone'])) {
    $phone = trim($_POST['login_phone']);
    $pin = trim($_POST['login_pin']);
    
    $stmt = $pdo->prepare("SELECT * FROM salesmen WHERE phone = ? AND pin_code = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$phone, $pin]);
    $salesman = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($salesman) {
        $_SESSION['tracker_salesman_id'] = $salesman['id'];
        $_SESSION['tracker_salesman_name'] = $salesman['name'];
        $_SESSION['tracker_company_id'] = $salesman['company_id'];
        header("Location: salesman_device.php");
        exit();
    } else {
        $loginError = "Invalid Phone Number or PIN.";
    }
}

$isLoggedIn = isset($_SESSION['tracker_salesman_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Salesman Web Tracker</title>
<style>
    body { font-family: -apple-system, sans-serif; background: #f8fafc; margin: 0; display: flex; flex-direction: column; min-height: 100vh; justify-content: center; align-items: center; padding: 20px; box-sizing: border-box;}
    .card { background: #fff; padding: 30px 24px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); width: 100%; max-width: 350px; text-align: center; }
    
    .title { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
    .subtitle { font-size: 13px; color: #64748b; margin-bottom: 24px; }
    .input-group { text-align: left; margin-bottom: 16px; }
    .input-group label { display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px; }
    .input-group input { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 15px; box-sizing: border-box; outline: none; }
    .error-txt { color: #ef4444; font-size: 13px; font-weight: 600; margin-bottom: 16px; background: #fef2f2; padding: 10px; border-radius: 8px; }
    
    .status-badge { display: inline-block; padding: 10px 20px; border-radius: 50px; font-size: 14px; font-weight: 800; background: #f1f5f9; color: #475569; margin-bottom: 20px; transition: all 0.3s; }
    .status-badge.active { background: #dcfce7; color: #16a34a; box-shadow: 0 0 15px rgba(22, 163, 74, 0.2); }
    
    .btn { display: block; width: 100%; padding: 16px; border: none; border-radius: 12px; font-size: 16px; font-weight: 800; cursor: pointer; color: white; transition: transform 0.1s; margin-bottom: 15px; }
    .btn:active { transform: scale(0.97); }
    .btn-start { background: #10b981; }
    .btn-stop { background: #ef4444; display: none; }
    .log-txt { font-size: 13px; color: #64748b; margin-top: 10px; min-height: 15px; font-weight: 700; background: #f8fafc; padding: 10px; border-radius: 8px; border: 1px solid #e2e8f0; }
    .logout-link { display: inline-block; margin-top: 25px; color: #2563eb; font-size: 13px; font-weight: 700; text-decoration: none; }
</style>
</head>
<body>

<div class="card">
    <?php if (!$isLoggedIn): ?>
        <div class="title">Web Login</div>
        <div class="subtitle">Enter details to connect directly in browser</div>
        
        <?php if ($loginError): ?><div class="error-txt"><?php echo $loginError; ?></div><?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <label>Phone Number</label>
                <input type="tel" name="login_phone" required placeholder="Enter mobile number">
            </div>
            <div class="input-group">
                <label>4-Digit PIN</label>
                <input type="password" name="login_pin" required placeholder="****" maxlength="10">
            </div>
            <button type="submit" class="btn" style="background: #2563eb; margin-top: 10px;">Login</button>
        </form>

    <?php else: ?>
        <div class="title">Hello, <?php echo htmlspecialchars($_SESSION['tracker_salesman_name']); ?></div>
        
        <div style="font-size: 12px; color: #b45309; background: #fffbeb; padding: 10px; border-radius: 8px; border: 1px solid #fde68a; margin-bottom: 15px; font-weight: 600;">
            ⚠️ Leave this open in the background so tracking continues.
        </div>
        
        <div class="status-badge" id="statusBadge">🔴 Not Tracking</div>
        
        <button class="btn btn-start" id="btnStart" onclick="startWork()">🚗 Start Work</button>
        <button class="btn btn-stop" id="btnStop" onclick="stopWork()">🛑 End Work</button>
        
        <div class="log-txt" id="logText">Ready to start tracking.</div>

        <a href="?logout=1" class="logout-link">Switch Account (Logout)</a>
    <?php endif; ?>
</div>

<?php if ($isLoggedIn): ?>
<script>
    let watchId = null;
    let wakeLock = null;
    let isTracking = false;
    
    const company_id = <?php echo (int)$_SESSION['tracker_company_id']; ?>;
    const salesman_id = <?php echo (int)$_SESSION['tracker_salesman_id']; ?>;
    const salesman_name = "<?php echo addslashes($_SESSION['tracker_salesman_name']); ?>";

    async function requestWakeLock() {
        if ('wakeLock' in navigator) {
            try { wakeLock = await navigator.wakeLock.request('screen'); } 
            catch (err) {}
        }
    }

    function startWork() {
        if (!navigator.geolocation) {
            alert("Your browser does not support GPS tracking.");
            return;
        }

        isTracking = true;
        document.getElementById('btnStart').style.display = 'none';
        document.getElementById('btnStop').style.display = 'block';
        
        const badge = document.getElementById('statusBadge');
        badge.textContent = '🟢 Tracking Active';
        badge.classList.add('active');
        document.getElementById('logText').textContent = "Acquiring GPS Signal...";

        requestWakeLock();

        // High accuracy GPS Tracking via Chrome
        watchId = navigator.geolocation.watchPosition(
            sendLocationToServer, 
            handleError, 
            { enableHighAccuracy: true, maximumAge: 0, timeout: 10000 }
        );
    }

    function sendLocationToServer(position) {
        if(!isTracking) return;
        
        const fd = new FormData();
        fd.append('action', 'save_location');
        fd.append('company_id', company_id);
        fd.append('salesman_id', salesman_id);
        fd.append('salesman_name', salesman_name);
        fd.append('lat', position.coords.latitude);
        fd.append('lng', position.coords.longitude);
        fd.append('status', 'Moving');

        fetch('api_tracking.php', { method: 'POST', body: fd })
            .then(() => {
                const now = new Date();
                const log = document.getElementById('logText');
                log.textContent = "✅ Location sent at " + now.toLocaleTimeString();
                log.style.color = "#16a34a";
            });
    }

    function stopWork() {
        isTracking = false;
        if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
        if (wakeLock !== null) { wakeLock.release().then(() => { wakeLock = null; }); }
        
        document.getElementById('btnStart').style.display = 'block';
        document.getElementById('btnStop').style.display = 'none';
        
        const badge = document.getElementById('statusBadge');
        badge.textContent = '🔴 Not Tracking';
        badge.classList.remove('active');
        
        const log = document.getElementById('logText');
        log.textContent = "Tracking stopped.";
        log.style.color = "#64748b";
        
        sendCustomPing('Offline / Ended Work');
    }

    function sendCustomPing(statusMessage) {
        navigator.geolocation.getCurrentPosition(position => {
            const fd = new FormData();
            fd.append('action', 'save_location');
            fd.append('company_id', company_id);
            fd.append('salesman_id', salesman_id);
            fd.append('salesman_name', salesman_name);
            fd.append('lat', position.coords.latitude);
            fd.append('lng', position.coords.longitude);
            fd.append('status', statusMessage);
            fetch('api_tracking.php', { method: 'POST', body: fd });
        }, () => {}, { enableHighAccuracy: false });
    }

    function handleError(error) {
        if(!isTracking) return;
        const log = document.getElementById('logText');
        log.style.color = "#dc2626";
        switch(error.code) {
            case error.PERMISSION_DENIED: log.textContent = "❌ Permission Denied."; break;
            case error.POSITION_UNAVAILABLE: log.textContent = "❌ Position Unavailable. Turn on GPS."; break;
            case error.TIMEOUT: log.textContent = "⏱️ Timeout. Please go outside."; break;
            default: log.textContent = "❌ Unknown GPS Error."; break;
        }
    }

    // Auto re-acquire wake lock if they open the tab again
    document.addEventListener('visibilitychange', () => {
        if (isTracking && document.visibilityState === 'visible') {
            requestWakeLock();
        }
    });
</script>
<?php endif; ?>
</body>
</html>