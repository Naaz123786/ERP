<?php
echo "session.cookie_domain = [" . ini_get('session.cookie_domain') . "]<br>";
echo "session.save_handler = [" . ini_get('session.save_handler') . "]<br>";
echo "HTTP_HOST = [" . ($_SERVER['HTTP_HOST'] ?? '') . "]<br>";
echo "Cookies received: <br>";
foreach ($_COOKIE as $k => $v) {
    echo "&nbsp;&nbsp;$k = " . substr($v, 0, 40) . "<br>";
}
