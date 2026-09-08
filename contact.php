<?php
session_start();

// Publicly viewable page: logged-in users get the normal app shell (sidebar,
// trial check) exactly as before. Logged-out visitors see the same contact
// content with no sidebar, so there is no way to navigate into other pages
// from here.
$isLoggedIn = isset($_SESSION['logged_in']) && isset($_SESSION['user_id']);

if ($isLoggedIn) {
    require_once 'db.php';
    require_once 'includes/trial_check.php';
}

$activePage = 'contact';

$contact = [
    'name'    => 'Karri Ganesh',
    'phone'   => '8530062761',
    'email'   => 'successworks1997@gmail.com',
    'address' => '227 ITC International Trade Centre Building, Majura Gate Road, Opp. Civil Hospital, Kailash Nagar, Nanpura, Surat, Gujarat 395002'
];

$mapQuery = urlencode($contact['address']);

function svgIcon($name, $size = 22) {
    $icons = [
        'headset' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>',
        'buildings' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M12 6h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M16 6h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/><path d="M8 6h.01"/><path d="M9 22v-2a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M6 22V11a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v11"/></svg>',
        'user' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'phone' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
        'envelope' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>',
        'whatsapp' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 448 512" fill="currentColor"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L.6 480l118.7-31.1c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-6.7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 185.1-186.4 185.1zm101.4-138.4c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.2 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>',
        'chat' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 448 512" fill="currentColor"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L.6 480l118.7-31.1c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-6.7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 185.1-186.4 185.1zm101.4-138.4c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.2 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>',
        'wrench' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
        'user-gear' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M21.2 14.6a1.93 1.93 0 0 0-1.3.2l-1.2-.7a1.93 1.93 0 0 0 0-2.2l1.2-.7a1.93 1.93 0 0 0-.9-1.6 1.93 1.93 0 0 0-1.9-.1l-1.2-.7a1.93 1.93 0 0 0-1.7-1h-.2a1.93 1.93 0 0 0-1.7 1l-1.2.7a1.93 1.93 0 0 0-1.9.1 1.93 1.93 0 0 0-.9 1.6l-1.2.7a1.93 1.93 0 0 0 0 2.2l1.2.7a1.93 1.93 0 0 0 .9 1.6 1.93 1.93 0 0 0 1.9.1l1.2.7a1.93 1.93 0 0 0 1.7 1h.2a1.93 1.93 0 0 0 1.7-1l1.2-.7a1.93 1.93 0 0 0 1.3-.2"/></svg>',
        'map-pin' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
        'map' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3V6z"/><path d="M9 3v15"/><path d="M15 6v15"/></svg>',
        'send' => '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.536 21.686a.5.5 0 0 0 .937-.024l6.5-19a.496.496 0 0 0-.635-.635l-19 6.5a.5.5 0 0 0-.024.937l7.93 3.18a2 2 0 0 1 1.112 1.11z"/><path d="m14.536 21.686 3.18-7.93a2 2 0 0 1 1.113-1.112l7.929-3.18a.5.5 0 0 0 .024-.937l-19-6.5a.5.5 0 0 0-.635.635z"/></svg>'
    ];
    return isset($icons[$name]) ? $icons[$name] : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=AW-18424216908"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'AW-18424216908');
</script>
<!-- Meta Pixel Code -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '1281555550643668');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=1281555550643668&ev=PageView&noscript=1"
/></noscript>
<!-- End Meta Pixel Code -->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Contact Us — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<link href="app-layout-fixed.css?v=20260715" rel="stylesheet">
<style>
    :root {
        --c-primary: #3f7fe0;
        --c-primary-soft: #eef4ff;
        --c-success: #16a34a;
        --c-success-soft: #eafbf1;
        --c-text: #0f172a;
        --c-muted: #64748b;
        --c-border: #e2e8f0;
        --c-surface: #ffffff;
        --c-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
    }

    .contact-wrap { max-width: 980px; margin: 0 auto; padding: 0 4px; }

    .contact-hero {
        background: linear-gradient(135deg, #141b2d 0%, #1f2942 100%);
        border-radius: 20px;
        padding: 42px 34px;
        color: #fff;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
        box-shadow: var(--c-shadow);
    }
    .contact-hero::before,
    .contact-hero::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        background: rgba(63, 127, 224, 0.12);
    }
    .contact-hero::before { top: -50px; right: -40px; width: 200px; height: 200px; }
    .contact-hero::after { bottom: -60px; left: -40px; width: 160px; height: 160px; }
    .contact-hero h1 { font-size: 1.8rem; font-weight: 800; margin-bottom: 8px; position: relative; display: flex; align-items: center; gap: 14px; }
    .contact-hero p { font-size: 14px; color: #a8b0c0; position: relative; margin: 0; }

    .c-section-hd { display: flex; align-items: center; gap: 12px; margin: 32px 0 18px; }
    .c-section-hd .line { flex: 1; height: 1px; background: var(--c-border); }
    .c-section-hd h2 { font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.7px; color: var(--c-muted); white-space: nowrap; margin: 0; }
    .c-section-hd .c-section-icon { color: var(--c-primary); display: flex; align-items: center; }

    .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
    .c-card {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        padding: 24px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        box-shadow: 0 2px 10px rgba(20, 40, 80, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .c-card:hover { transform: translateY(-2px); box-shadow: var(--c-shadow); }
    .c-icon {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }
    .c-card:hover .c-icon { transform: scale(1.08); }
    .c-icon svg { display: block; }

    /* Per-icon professional colors */
    .c-icon.user       { background: #eef4ff; color: #3f7fe0; }
    .c-icon.phone      { background: #e0f2fe; color: #0284c7; }
    .c-icon.email      { background: #fef2f2; color: #dc2626; }
    .c-icon.whatsapp   { background: #e9f9ec; color: #25D366; }
    .c-icon.map        { background: #fef3e2; color: #d97706; }
    .c-icon.wrench     { background: #eef4ff; color: #3f7fe0; }
    .c-icon.user-gear  { background: #eef4ff; color: #3f7fe0; }
    .c-icon.headset    { background: rgba(255,255,255,0.12); color: #fff; }
    .c-icon.buildings  { color: #3f7fe0; }
    .c-icon.map-pin    { color: #d97706; }

    .c-label { font-size: 11px; color: var(--c-muted); text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 5px; font-weight: 700; }
    .c-value { font-size: 15px; font-weight: 700; color: var(--c-text); line-height: 1.35; }
    .c-value a { color: var(--c-text); text-decoration: none; transition: color 0.15s; }
    .c-value a:hover { color: var(--c-primary); }

    .c-role-badge { display: inline-block; font-size: 10.5px; font-weight: 700; color: #3f7fe0; background: #eef4ff; padding: 3px 10px; border-radius: 100px; margin-top: 6px; }

    .c-full {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 18px;
        display: flex;
        align-items: flex-start;
        gap: 16px;
        box-shadow: 0 2px 10px rgba(20, 40, 80, 0.04);
    }
    .c-full .c-icon { background: #fef3e2; color: #d97706; }

    .map-card {
        background: var(--c-surface);
        border: 1px solid var(--c-border);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 2px 10px rgba(20, 40, 80, 0.04);
    }
    .map-card iframe { width: 100%; height: 360px; border: 0; display: block; }

    .c-quick-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 8px; }
    .c-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: background 0.15s, color 0.15s;
    }
    .c-btn svg { width: 14px; height: 14px; }
    .c-btn-primary { background: var(--c-primary); color: #fff; }
    .c-btn-primary:hover { background: #2c66c0; }
    .c-btn-success { background: #25D366; color: #fff; }
    .c-btn-success:hover { background: #128C7E; }
    .c-btn-email { background: #dc2626; color: #fff; }
    .c-btn-email:hover { background: #b91c1c; }

    @media screen and (max-width: 720px) {
        .contact-grid { grid-template-columns: 1fr; }
        .contact-hero { padding: 30px 22px; border-radius: 16px; }
        .contact-hero h1 { font-size: 1.35rem; }
        .c-card, .c-full { padding: 18px; }
        .c-icon { width: 42px; height: 42px; }
        .c-icon svg { width: 20px; height: 20px; }
        .map-card iframe { height: 280px; }
    }
</style>
</head>
<body>
<div class="app">
    <?php if ($isLoggedIn): ?>
    <?php include 'includes/sidebar.php'; ?>
    <?php else: ?>
    <style>
        .public-topbar { display: flex; align-items: center; justify-content: space-between; padding: 16px 28px; background: #0f172a; }
        .public-topbar .brand { color: #fff; font-weight: 800; font-size: 16px; text-decoration: none; }
        .public-topbar .login-link { color: #cbd5e1; font-weight: 600; font-size: 13.5px; text-decoration: none; background: rgba(255,255,255,0.08); padding: 8px 16px; border-radius: 8px; }
        .public-topbar .login-link:hover { background: rgba(255,255,255,0.15); }
    </style>
    <div class="public-topbar">
        <a class="brand" href="login.php">Successworks</a>
        <a class="login-link" href="login.php">Log in</a>
    </div>
    <?php endif; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Contact Us</div>
        </div>

        <div class="content">
            <div class="contact-wrap">

                <div class="contact-hero">
                    <h1><span class="c-icon headset" style="width:44px;height:44px;"><?php echo svgIcon('headset', 22); ?></span> Get in Touch</h1>
                    <p>We are here to help with anything you need for Successworks.</p>
                </div>

                <div class="c-section-hd">
                    <span class="c-section-icon buildings"><?php echo svgIcon('buildings', 18); ?></span>
                    <h2>Business Contact</h2>
                    <div class="line"></div>
                </div>

                <div class="contact-grid">
                    <div class="c-card">
                        <div class="c-icon user"><?php echo svgIcon('user', 22); ?></div>
                        <div>
                            <div class="c-label">Contact Person</div>
                            <div class="c-value"><?php echo htmlspecialchars($contact['name']); ?></div>
                        </div>
                    </div>
                    <div class="c-card">
                        <div class="c-icon phone"><?php echo svgIcon('phone', 22); ?></div>
                        <div>
                            <div class="c-label">Phone Number</div>
                            <div class="c-value"><a href="tel:+91<?php echo $contact['phone']; ?>">+91 <?php echo htmlspecialchars($contact['phone']); ?></a></div>
                        </div>
                    </div>
                    <div class="c-card">
                        <div class="c-icon email"><?php echo svgIcon('envelope', 22); ?></div>
                        <div>
                            <div class="c-label">Email Address</div>
                            <div class="c-value"><a href="mailto:<?php echo $contact['email']; ?>"><?php echo htmlspecialchars($contact['email']); ?></a></div>
                        </div>
                    </div>
                    <div class="c-card">
                        <div class="c-icon whatsapp"><?php echo svgIcon('whatsapp', 22); ?></div>
                        <div>
                            <div class="c-label">WhatsApp</div>
                            <div class="c-value"><a href="https://wa.me/91<?php echo $contact['phone']; ?>" target="_blank">Chat with us</a></div>
                            <div class="c-quick-actions">
                                <a class="c-btn c-btn-success" href="https://wa.me/91<?php echo $contact['phone']; ?>" target="_blank"><?php echo svgIcon('chat', 14); ?> WhatsApp</a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="c-section-hd">
                    <span class="c-section-icon map-pin"><?php echo svgIcon('map-pin', 18); ?></span>
                    <h2>Office Location</h2>
                    <div class="line"></div>
                </div>

                <div class="c-full">
                    <div class="c-icon map"><?php echo svgIcon('map', 22); ?></div>
                    <div>
                        <div class="c-label">Office Address</div>
                        <div class="c-value" style="line-height: 1.6;">
                            <?php echo htmlspecialchars($contact['address']); ?>
                        </div>
                    </div>
                </div>

                <div class="map-card">
                    <iframe
                        src="https://www.google.com/maps?q=<?php echo $mapQuery; ?>&output=embed"
                        allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>