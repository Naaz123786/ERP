<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$contact = [
    'name'    => 'Karri Ganesh',
    'phone'   => '8530062761',
    'email'   => 'successworks1997@gmail.com'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Trial Expired — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<style>
    body{display:flex;align-items:center;justify-content:center;min-height:100vh;font-family:-apple-system,'Segoe UI',Roboto,sans-serif;}
    .box{background:#fff;border-radius:16px;padding:40px;max-width:440px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.1);}
    .box h1{font-size:1.4rem;font-weight:800;color:#001a40;margin:16px 0 8px;}
    .box p{color:#5a6478;font-size:13.5px;line-height:1.6;margin-bottom:20px;}
    .cta{display:flex;flex-direction:column;gap:10px;}
    .cta a{padding:12px;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none;}
    .cta .call{background:#001a40;color:#fff;}
    .cta .wa{background:#25D366;color:#fff;}
    .logout-link{margin-top:20px;font-size:12px;}
    .logout-link a{color:#8792a2;text-decoration:none;}
</style>
</head>
<body>
    <div class="box">
        <div style="font-size:3rem;">⏳</div>
        <h1>Your 15-Day Free Trial Has Ended</h1>
        <p>Upgrade now to keep using Successworks without interruption. Contact us to activate your plan.</p>
        <div class="cta">
            <a href="tel:+91<?php echo $contact['phone']; ?>" class="call">📞 Call <?php echo $contact['phone']; ?></a>
            <a href="https://wa.me/91<?php echo $contact['phone']; ?>?text=Hi, my Successworks trial has expired. I'd like to upgrade." target="_blank" class="wa">💬 Chat on WhatsApp</a>
        </div>
        <div class="logout-link"><a href="logout.php">Logout</a></div>
    </div>
</body>
</html>