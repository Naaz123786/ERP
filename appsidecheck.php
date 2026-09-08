<?php
// Temporary diagnostic — shows the session ID PHP assigns right after
// a normal session_start(), on app.successworks.in, for direct
// comparison against whatever hotel.successworks.in receives next.
session_start();
echo "<h3>App-side session check</h3>";
echo "Session ID: " . htmlspecialchars(session_id()) . "<br>";
echo "session.cookie_domain = [" . ini_get('session.cookie_domain') . "]<br>";
echo "HTTP_HOST = [" . ($_SERVER['HTTP_HOST'] ?? '') . "]<br>";
echo "Cookies received:<br><pre>";
print_r($_COOKIE);
echo "</pre>";
echo "\$_SESSION contents:<br><pre>";
print_r($_SESSION);
echo "</pre>";
