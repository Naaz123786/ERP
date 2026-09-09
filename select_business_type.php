<?php
session_start();
require_once 'db.php';

// ══════════════════════════════════════════════════════════
// PUBLIC ACCESS: this page used to require login first. Now a
// brand-new visitor (not logged in yet) can reach this picker
// directly from the index page's Register button — picking a
// business type here sends them to register.php?business=X to
// create their account; the account, business activation, and
// 10-day trial all get created together on that registration
// step (see process_register.php). Every existing behavior for
// ALREADY-logged-in users below (returning users, free-access
// admin, the paid/free activation flow) is completely unchanged
// — it's now wrapped in an `if ($isLoggedIn)` block instead of
// running unconditionally, but nothing inside it was altered.
// ══════════════════════════════════════════════════════════
$isLoggedIn = isset($_SESSION['logged_in']) && isset($_SESSION['user_id']);

if (!$isLoggedIn) {
    // 🚀 Preserve a referral code (?ref=someone@email.com, from
    // refer_and_earn.php's WhatsApp share link) all the way through this
    // picker to register.php. Without this, clicking a business-type card
    // would silently drop ?ref= from the URL, since this redirect below
    // didn't forward it — so a referred signup would never get credited,
    // even though register.php itself already knows how to read ?ref=
    // and pre-fill the field correctly once it arrives.
    $refCode = isset($_GET['ref']) ? trim($_GET['ref']) : '';

    // 🚀 Same problem, same fix, for ad-source tracking: an Instagram/
    // Facebook/Google ad link like site.com/select_business_type.php?source=instagram
    // needs ?source= to survive this picker step too, or admin_dashboard.php
    // would have no way to know which channel actually brought each signup.
    $sourceParam = isset($_GET['source']) ? trim($_GET['source']) : '';

    if (isset($_GET['business']) && in_array($_GET['business'], ['manufacturing', 'garage', 'hotel'], true)) {
        $redirectTarget = "register.php?business=" . urlencode($_GET['business']);
        if ($refCode !== '') {
            $redirectTarget .= "&ref=" . urlencode($refCode);
        }
        if ($sourceParam !== '') {
            $redirectTarget .= "&source=" . urlencode($sourceParam);
        }
        header("Location: " . $redirectTarget);
        exit();
    }
    // No business picked yet — fall through with nothing else to run;
    // execution continues straight to the picker HTML below, same as
    // every logged-in user sees. $refCode/$sourceParam (if present) need
    // to survive this fall-through too, so the picker's own card links
    // (further down in the HTML) can carry them forward when the visitor
    // clicks one.
} else {
    // NOTE: company_id is intentionally NOT required here anymore. A
    // brand-new user reaches this screen straight after login/registration
    // with no company yet — one is created automatically once they pick a
    // business type and pay (see verify_business_activation_payment.php).

    $user_id = $_SESSION['user_id'];

    // ══════════════════════════════════════════════════════════
    // Free-access admin accounts always see this picker (never
    // redirected away for having activated before) and get every
    // business type activated instantly, free — no Razorpay charge.
    // Mirrors the same list in select_company.php.
    // ══════════════════════════════════════════════════════════
    $freeAccessAdmins = ['tailormanya2@gmail.com'];
    $isFreeAccessAdmin = isset($_SESSION['email']) && in_array($_SESSION['email'], $freeAccessAdmins, true);

    // ══════════════════════════════════════════════════════════
    // ONE-TIME GATE — existing users are never sent here.
    // If this user has ever activated ANY business type before,
    // skip straight to the normal select_portal.php flow, exactly
    // as it worked before this feature existed.
    // ══════════════════════════════════════════════════════════
    if (!$isFreeAccessAdmin) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM business_activations WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $hasActivatedBefore = (int)$stmt->fetchColumn() > 0;

        if ($hasActivatedBefore) {
            header("Location: select_portal.php");
            exit();
        }
    }

    // Free-access admin: activate the chosen business type instantly,
    // for free, then go straight to that subdomain's portal — no
    // Razorpay charge, no activate_business_payment.php hop.
    if ($isFreeAccessAdmin && isset($_GET['business']) && in_array($_GET['business'], ['manufacturing', 'garage', 'hotel'], true)) {
        $businessType = $_GET['business'];

        $stmt = $pdo->prepare("
            INSERT INTO business_activations
                (user_id, business_type, razorpay_order_id, razorpay_payment_id, activated_at)
            VALUES (?, ?, NULL, NULL, NOW())
            ON DUPLICATE KEY UPDATE activated_at = NOW()
        ");
        $stmt->execute([$user_id, $businessType]);

        $redirectDomains = [
            'manufacturing' => 'app.successworks.in',
            'garage'        => 'garage.successworks.in',
            'hotel'         => 'hotel.successworks.in',
        ];

        // 🚀 CHANGED: Manufacturing used to be pulled out into its own branch
        // here, sending this free-access admin to select_portal.php for an
        // explicit Shop-vs-Company choice. It now falls through to the same
        // logic Garage/Hotel already use below — no picker, straight to that
        // subdomain's dashboard — matching the same change already made to
        // the regular new-user (paid) flow above. This applies ONLY to the
        // free-access admin account(s) listed in $freeAccessAdmins
        // (tailormanya2@gmail.com) — no other existing user reaches this
        // branch at all (see the $hasActivatedBefore gate above), and the
        // paid new-user flow was already changed separately.

        // Garage/Hotel/Manufacturing: no portal picker — go straight to that
        // subdomain's dashboard, same as the paid-user flow. Set the correct
        // portal_type (Hotel's working dashboard needs 'shop', the others
        // need 'company') and find/attach the admin's existing company
        // for this business type on that subdomain, if one exists.
        $_SESSION['portal_type'] = ($businessType === 'hotel') ? 'shop' : 'company';

        $companyStmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? AND business_type = ? ORDER BY created_at DESC LIMIT 1");
        $companyStmt->execute([$user_id, $businessType]);
        $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
        if ($company) {
            $_SESSION['company_id']   = $company['id'];
            $_SESSION['company_name'] = $company['company_name'];
        }

        // Force the session to actually be written to the database RIGHT NOW,
        // before sending the redirect — otherwise the next request (on a
        // completely different subdomain/account) can arrive and try to read
        // this session before PHP's normal end-of-script save has happened,
        // finding nothing and looking logged-out.
        session_write_close();
        header("Location: http://" . $redirectDomains[$businessType] . "/dashboard.php");
        exit();
    }

    // Business type chosen — store it, no charge (free 10-day trial for all
    // business types). Previously this redirected to activate_business_payment.php
    // for a ₹1 Razorpay charge; now it goes straight to activate_business_free.php,
    // which performs the exact same trial/company setup without any payment step.
    //
    // portal_type is set directly here so activate_business_free.php (which
    // expects a portal_type) works the same way for all three business types.
    if (isset($_GET['business']) && in_array($_GET['business'], ['manufacturing', 'garage', 'hotel'], true)) {
        $_SESSION['pending_business_type'] = $_GET['business'];

        if ($_GET['business'] === 'hotel') {
            // Hotel's working dashboard (Tables, Live View, Online Orders,
            // real sales data) is gated on portal_type === 'shop' in
            // includes/sidebar.php, not 'company'.
            $_SESSION['portal_type'] = 'shop';
        } else {
            // Manufacturing and Garage: no portal split — 'company' is
            // used as the single portal type (the full-feature portal:
            // Parties, Purchase, Reports, etc.).
            $_SESSION['portal_type'] = 'company';
        }
        header("Location: activate_business_payment.php");
        exit();
    }
}

// Safe fallback for the HTML below: $refCode/$sourceParam only get set
// inside the !$isLoggedIn branch above. A logged-in user never needs
// them (their referral/source, if any, was already recorded at their
// own signup), but the variables must still exist here so the card
// links further down don't throw an undefined-variable notice.
if (!isset($refCode)) {
    $refCode = '';
}
if (!isset($sourceParam)) {
    $sourceParam = '';
}
$refQueryString = $refCode !== '' ? '&ref=' . urlencode($refCode) : '';
$refQueryString .= $sourceParam !== '' ? '&source=' . urlencode($sourceParam) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Successworks - Choose Your Business</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="theme.css?v=2" rel="stylesheet">
    <style>
        body { overflow-x: hidden; margin: 0; }

        /* ══════════════════ CINEMATIC VIDEO BACKGROUND ══════════════════ */
        #cine-root { position: relative; min-height: 100vh; overflow: hidden; display: flex; align-items: flex-start; justify-content: center; padding-top: 40px; }
        .cine-bg { position: absolute; inset: 0; z-index: 0; }
        .cine-bg video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center center; opacity: 0; transition: opacity 1.5s ease; }
        .cine-bg video.on { opacity: 1; }
        .cine-dim { position: absolute; inset: 0; background: rgba(3,8,20,.42); z-index: 1; }
        .cine-panel { position: relative; z-index: 2; padding: 8px 36px 44px; max-width: 1300px; width: 96%; margin: 0 auto; }

        /* ══════════════════ BRAND HEADER ══════════════════ */
        .brand-wrap { text-align: center; margin-bottom: 24px; padding: 8px 0 0; }
        .brand-name {
            font-weight: 900;
            font-size: 4rem;
            letter-spacing: -1px;
            display: block;
            -webkit-text-fill-color: #dbeafe; color: #dbeafe;
            text-shadow: 0 0 8px #2563eb, 0 0 22px #1d4ed8, 0 0 48px rgba(37,99,235,.9), 0 2px 4px rgba(0,0,0,.5);
            animation: brandPulseDark 2.5s ease-in-out infinite;
        }
        @keyframes brandPulseDark {
            0%,100% { text-shadow: 0 0 8px #2563eb, 0 0 18px #1d4ed8, 0 0 36px rgba(37,99,235,.8), 0 2px 4px rgba(0,0,0,.5); }
            50% { text-shadow: 0 0 12px #3b82f6, 0 0 30px #1d4ed8, 0 0 64px rgba(37,99,235,1), 0 2px 4px rgba(0,0,0,.5); }
        }
        .brand-tagline {
            color: #cbd5e1;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-size: 11.5px;
            margin-top: 6px;
            display: block;
            text-align: center;
        }
        .brand-trial-note {
            color: #86efac;
            font-weight: 700;
            font-size: 13px;
            margin-top: 10px;
            display: block;
            text-align: center;
        }

        /* ══════════════════ BUSINESS CARDS ══════════════════ */
        .biz-card {
            position: relative;
            border-radius: 20px;
            padding: 2.2rem 1.6rem 1.8rem;
            height: 100%;
            cursor: pointer;
            overflow: hidden;
            color: #fff;
            text-decoration: none;
            display: block;
            box-shadow: 0 10px 30px rgba(0,26,64,.15);
            transition: transform .35s cubic-bezier(.175,.885,.32,1.275), box-shadow .35s ease;
            opacity: 0;
            transform: translateY(24px);
            animation: cardIn .55s cubic-bezier(.175,.885,.32,1.275) forwards;
        }
        .biz-card:nth-child(1) { animation-delay: .08s; }
        .biz-card:nth-child(2) { animation-delay: .18s; }
        .biz-card:nth-child(3) { animation-delay: .28s; }
        @keyframes cardIn { to { opacity: 1; transform: translateY(0); } }
        .biz-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,26,64,.28); }

        .biz-manufacturing { background: linear-gradient(145deg, #0f2a5c, #163d82); }
        .biz-garage         { background: linear-gradient(145deg, #7a1f1f, #a12a2a); }
        .biz-hotel           { background: linear-gradient(145deg, #7a4a0f, #a86a1d); }

        .biz-title, .biz-desc, .biz-price { position: relative; z-index: 2; }
        .biz-title { font-weight: 800; font-size: 1.25rem; margin: 0 0 6px; }
        .biz-desc { font-size: 12.5px; color: rgba(255,255,255,.82); margin: 0 0 16px; line-height: 1.5; }
        .biz-price {
            display: inline-block; background: rgba(255,255,255,.16); backdrop-filter: blur(2px);
            padding: 6px 16px; border-radius: 100px; font-size: 11.5px; font-weight: 700;
            letter-spacing: .3px; border: 1px solid rgba(255,255,255,.25);
        }

        /* ══════════════════ ICON ANIMATIONS ══════════════════ */
        .biz-icon-stage { position: relative; height: 72px; margin-bottom: 14px; display: flex; align-items: center; justify-content: center; z-index: 2; }

        .factory-svg { width: 72px; height: 60px; overflow: visible; }
        .smoke { animation: smokeBillow 3.2s ease-out infinite; transform-origin: center bottom; }
        .smoke.s2 { animation-delay: 1.05s; }
        .smoke.s3 { animation-delay: 2.1s; }
        @keyframes smokeBillow {
            0%   { opacity: 0;   transform: translate(0,0) scale(.4); }
            15%  { opacity: .75; transform: translate(1px,-4px) scale(.7); }
            40%  { opacity: .65; transform: translate(-2px,-12px) scale(1.15); }
            70%  { opacity: .35; transform: translate(3px,-22px) scale(1.6); }
            100% { opacity: 0;   transform: translate(-1px,-32px) scale(2.1); }
        }

        .garage-stage { width: 100%; height: 72px; position: relative; overflow: hidden; z-index: 2; }
        .garage-door-svg { position: absolute; left: 50%; top: 2px; transform: translateX(-50%); width: 56px; height: 44px; opacity: .9; z-index: 1; }
        .car-svg {
            position: absolute; bottom: 8px; left: 50%; width: 46px; height: 22px; z-index: 2;
            animation: carDrive 3.6s ease-in-out infinite;
            animation-fill-mode: both;
        }
        .car-body { animation: carBounce 0.18s ease-in-out infinite alternate; transform-origin: center bottom; }
        .wheel { animation: wheelSpin 0.4s linear infinite; transform-box: fill-box; transform-origin: 50% 50%; }
        @keyframes carDrive {
            0%   { transform: translateX(-160px); }
            40%  { transform: translateX(-50%); }
            60%  { transform: translateX(-50%); }
            100% { transform: translateX(160px); }
        }
        @keyframes carBounce { from { transform: translateY(0); } to { transform: translateY(-0.6px); } }
        @keyframes wheelSpin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        .road-line { position: absolute; bottom: 4px; left: 10%; right: 10%; height: 2px; background: repeating-linear-gradient(90deg, rgba(255,255,255,.5) 0 8px, transparent 8px 16px); }

        .hotel-svg { width: 60px; height: 66px; }
        .hotel-window { animation: windowGlow 2.2s ease-in-out infinite; }
        .hotel-window.w2 { animation-delay: .5s; }
        .hotel-window.w3 { animation-delay: 1s; }
        .hotel-window.w4 { animation-delay: 1.5s; }
        @keyframes windowGlow { 0%,100% { opacity: .4; } 50% { opacity: 1; } }

        .hotel-stage { position: relative; width: 100%; height: 72px; display: flex; align-items: center; justify-content: center; gap: 4px; z-index: 2; }
        .plate-svg { width: 30px; height: 30px; overflow: visible; }
        .steam { transform-origin: center bottom; animation: steamCurl 2.4s ease-in-out infinite; }
        .steam.st2 { animation-delay: .7s; }
        .steam.st3 { animation-delay: 1.4s; }
        @keyframes steamCurl {
            0%   { opacity: 0;  transform: translateY(0) translateX(0) rotate(0deg) scale(1); }
            20%  { opacity: .8; }
            50%  { opacity: .6; transform: translateY(-6px) translateX(1.5px) rotate(6deg) scale(1.1); }
            80%  { opacity: .25; transform: translateY(-11px) translateX(-1.5px) rotate(-4deg) scale(1.2); }
            100% { opacity: 0;  transform: translateY(-14px) translateX(0) rotate(0deg) scale(1.3); }
        }

        /* ══════════════════ AMBIENT CARD BACKGROUNDS ══════════════════ */
        .biz-bg { position: absolute; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }

        .biz-manufacturing .biz-bg { opacity: .16; }
        .biz-manufacturing .biz-bg-grid {
            position: absolute; inset: 0;
            background-image: linear-gradient(rgba(255,255,255,.5) 1px, transparent 1px),
                               linear-gradient(90deg, rgba(255,255,255,.5) 1px, transparent 1px);
            background-size: 22px 22px;
        }
        .biz-manufacturing .biz-bg-skyline { position: absolute; bottom: 0; left: 0; right: 0; height: 40px; opacity: .5; }

        .biz-garage .biz-bg { opacity: .14; }
        .biz-garage .biz-bg-pavement {
            position: absolute; bottom: 0; left: 0; right: 0; height: 30%;
            background: repeating-linear-gradient(90deg, rgba(255,255,255,.4) 0 1px, transparent 1px 26px);
        }
        .biz-garage .biz-bg-tools { position: absolute; opacity: .55; }
        .biz-garage .biz-bg-tools.t1 { top: 14px; left: 14px; width: 26px; }
        .biz-garage .biz-bg-tools.t2 { bottom: 40px; right: 16px; width: 22px; }

        .biz-hotel .biz-bg { opacity: .18; }
        .biz-hotel .biz-bg-skyline { position: absolute; bottom: 0; left: 0; right: 0; height: 46px; opacity: .55; }
        .star { position: absolute; background: #fff; border-radius: 50%; animation: twinkle 2.4s ease-in-out infinite; }
        .star.s1 { top: 16px; left: 28px; width: 2px; height: 2px; animation-delay: 0s; }
        .star.s2 { top: 34px; left: 52px; width: 1.5px; height: 1.5px; animation-delay: .6s; }
        .star.s3 { top: 22px; right: 34px; width: 2px; height: 2px; animation-delay: 1.2s; }
        .star.s4 { top: 46px; right: 60px; width: 1.5px; height: 1.5px; animation-delay: 1.8s; }
        @keyframes twinkle { 0%,100% { opacity: .25; } 50% { opacity: .95; } }

        /* ══════════════════ CINEMATIC CARD SIZING ══════════════════ */
        .biz-icon-stage, .garage-stage, .hotel-stage { height: 100px; }
        .factory-svg { width: 100px; height: 84px; }
        .hotel-svg { width: 84px; height: 92px; }
        .plate-svg { width: 42px; height: 42px; }
        .garage-door-svg { width: 78px; height: 62px; }
        .car-svg { width: 64px; height: 30px; }
        .biz-title { font-size: 1.4rem; margin-bottom: 8px; }
        .biz-desc { font-size: 14px; margin-bottom: 18px; }
        .biz-price { font-size: 13px; padding: 7px 18px; }
        @media (max-width: 700px) {
            .brand-name { font-size: 2.6rem; }
        }
    </style>
</head>
<body>
<div id="cine-root">
    <div class="cine-bg">
        <video class="on" muted loop playsinline id="cine-vid-0">
            <source src="assets/business_type/manufacturing_bg.mp4" type="video/mp4">
        </video>
        <video muted loop playsinline id="cine-vid-1">
            <source src="assets/business_type/garage_bg.mp4" type="video/mp4">
        </video>
        <!-- 🚀 REMOVED: hotel_bg.mp4 and restaurant_bg.mp4 — Hotel &
             Restaurant business type card is commented out below, so
             these no longer belong in the rotation. -->
    </div>
    <div class="cine-dim"></div>
    <div class="cine-panel">

    <div class="brand-wrap">
        <div class="brand-name">Success Works</div>
        <div class="brand-tagline">Choose your business type</div>
        <div class="brand-trial-note">✨ 10-day free trial — no card required</div>
    </div>

    <div class="container">
        <div class="row justify-content-center g-4">

            <div class="col-md-5 col-lg-3">
                <a href="select_business_type.php?business=manufacturing<?php echo $refQueryString; ?>" class="biz-card biz-manufacturing">
                    <div class="biz-bg">
                        <div class="biz-bg-grid"></div>
                        <svg class="biz-bg-skyline" viewBox="0 0 280 40" preserveAspectRatio="none" fill="#fff">
                            <rect x="0" y="18" width="20" height="22"/>
                            <rect x="24" y="10" width="16" height="30"/>
                            <rect x="44" y="22" width="24" height="18"/>
                            <polygon points="52,22 56,14 60,22"/>
                            <rect x="220" y="14" width="18" height="26"/>
                            <rect x="242" y="24" width="22" height="16"/>
                            <rect x="266" y="8" width="14" height="32"/>
                        </svg>
                    </div>
                    <div class="biz-icon-stage">
                        <svg class="factory-svg" viewBox="0 0 72 60" fill="none">
                            <defs>
                                <linearGradient id="factoryBody" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#ffffff"/>
                                    <stop offset="100%" stop-color="#d7dde6"/>
                                </linearGradient>
                                <linearGradient id="factoryRoof" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0%" stop-color="#f4f6f9"/>
                                    <stop offset="100%" stop-color="#b9c2cf"/>
                                </linearGradient>
                                <linearGradient id="chimneyGrad" x1="0" y1="0" x2="1" y2="0">
                                    <stop offset="0%" stop-color="#e8ebef"/>
                                    <stop offset="100%" stop-color="#b9c2cf"/>
                                </linearGradient>
                            </defs>
                            <rect x="8" y="30" width="56" height="26" rx="2" fill="url(#factoryBody)" stroke="#c3cad6" stroke-width="0.4"/>
                            <path d="M8 30 L8 16 L22 24 L22 12 L36 20 L36 30 Z" fill="url(#factoryRoof)" stroke="#c3cad6" stroke-width="0.4"/>
                            <rect x="14" y="10" width="6" height="10" fill="url(#chimneyGrad)" stroke="#c3cad6" stroke-width="0.3"/>
                            <rect x="14" y="10" width="2" height="10" fill="#fff" opacity="0.5"/>
                            <circle class="smoke s1" cx="17" cy="8" r="4" fill="#fff"/>
                            <circle class="smoke s2" cx="17" cy="8" r="3.5" fill="#fff"/>
                            <circle class="smoke s3" cx="17" cy="8" r="3" fill="#fff"/>
                            <rect x="16" y="38" width="8" height="8" fill="#0f2a5c"/>
                            <rect x="17" y="39" width="2.5" height="6" fill="#2f5aa8" opacity="0.7"/>
                            <rect x="30" y="38" width="8" height="8" fill="#0f2a5c"/>
                            <rect x="31" y="39" width="2.5" height="6" fill="#2f5aa8" opacity="0.7"/>
                            <rect x="44" y="38" width="8" height="8" fill="#0f2a5c"/>
                            <rect x="45" y="39" width="2.5" height="6" fill="#2f5aa8" opacity="0.7"/>
                            <rect x="8" y="53" width="56" height="3" fill="#aeb6c2"/>
                        </svg>
                    </div>
                    <h5 class="biz-title">Shop &amp; Manufacturing</h5>
                    <p class="biz-desc">Billing, inventory &amp; production for shops and manufacturers</p>
                    <div class="biz-price">Activate — Free</div>
                </a>
            </div>

            <div class="col-md-5 col-lg-3">
                <a href="select_business_type.php?business=garage<?php echo $refQueryString; ?>" class="biz-card biz-garage">
                    <div class="biz-bg">
                        <div class="biz-bg-pavement"></div>
                        <svg class="biz-bg-tools t1" viewBox="0 0 26 26" fill="#fff">
                            <path d="M18 2 L22 6 L14 14 Q16 16 14 18 L6 26 L2 22 L10 14 Q8 12 10 10 Z"/>
                        </svg>
                        <svg class="biz-bg-tools t2" viewBox="0 0 22 22" fill="none" stroke="#fff" stroke-width="2">
                            <circle cx="11" cy="11" r="9"/>
                            <circle cx="11" cy="11" r="3.5"/>
                        </svg>
                    </div>
                    <div class="garage-stage">
                        <svg class="garage-door-svg" viewBox="0 0 56 44" fill="none">
                            <path d="M2 44 L2 14 L28 2 L54 14 L54 44 Z" fill="#fff" opacity="0.95"/>
                            <rect x="10" y="20" width="36" height="24" fill="#7a1f1f"/>
                            <line x1="10" y1="26" x2="46" y2="26" stroke="#fff" stroke-width="1.5"/>
                            <line x1="10" y1="32" x2="46" y2="32" stroke="#fff" stroke-width="1.5"/>
                            <line x1="10" y1="38" x2="46" y2="38" stroke="#fff" stroke-width="1.5"/>
                        </svg>
                        <svg class="car-svg" viewBox="0 0 46 22" fill="none">
                            <defs>
                                <linearGradient id="carPaint" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#ffffff"/>
                                    <stop offset="55%" stop-color="#e7ecf3"/>
                                    <stop offset="100%" stop-color="#c7cfdb"/>
                                </linearGradient>
                                <linearGradient id="carGlass" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#4a5568"/>
                                    <stop offset="100%" stop-color="#2d3748"/>
                                </linearGradient>
                                <radialGradient id="wheelRim" cx="40%" cy="35%" r="65%">
                                    <stop offset="0%" stop-color="#f4f4f4"/>
                                    <stop offset="70%" stop-color="#cfd3d8"/>
                                    <stop offset="100%" stop-color="#9aa0a8"/>
                                </radialGradient>
                            </defs>
                            <ellipse cx="22" cy="20.2" rx="19" ry="1.3" fill="#000" opacity="0.18"/>
                            <g class="car-body">
                                <path d="M3.5 16.5 L5 10.5 Q6 7 9.5 6.2 L13 5.4 Q15 5 17 5 L28 5 Q30.5 5 32.5 6 L37 8.3 Q39.5 9.3 40.5 12 L41 16.5 Z" fill="url(#carPaint)" stroke="#a8b0bd" stroke-width="0.3"/>
                                <path d="M9.5 6.2 L13 5.4 Q15 5 17 5 L17 10 L8.5 10 Z" fill="url(#carGlass)" opacity="0.92"/>
                                <path d="M18 5 L28 5 Q30.5 5 32.5 6 L34.5 10 L18 10 Z" fill="url(#carGlass)" opacity="0.92"/>
                                <rect x="8.2" y="9.7" width="26.5" height="0.6" fill="#fff" opacity="0.55"/>
                                <path d="M4 15.5 L41 15.5" stroke="#a8b0bd" stroke-width="0.35"/>
                                <rect x="3.3" y="13.2" width="2.2" height="1.6" rx="0.4" fill="#ffd54f"/>
                                <rect x="40.5" y="13.4" width="1.8" height="1.4" rx="0.4" fill="#e53935"/>
                                <rect x="5.5" y="16.2" width="4" height="1" rx="0.3" fill="#8a94a3" opacity="0.6"/>
                                <rect x="34.5" y="16.2" width="4" height="1" rx="0.3" fill="#8a94a3" opacity="0.6"/>
                            </g>
                            <g class="wheel">
                                <circle cx="12" cy="17" r="4.3" fill="#1a1a1a"/>
                                <circle cx="12" cy="17" r="2.9" fill="url(#wheelRim)"/>
                                <circle cx="12" cy="17" r="0.9" fill="#6b7280"/>
                                <line x1="12" y1="14.6" x2="12" y2="19.4" stroke="#8a8f98" stroke-width="0.6"/>
                                <line x1="9.6" y1="17" x2="14.4" y2="17" stroke="#8a8f98" stroke-width="0.6"/>
                                <line x1="10.3" y1="15.3" x2="13.7" y2="18.7" stroke="#8a8f98" stroke-width="0.6"/>
                                <line x1="13.7" y1="15.3" x2="10.3" y2="18.7" stroke="#8a8f98" stroke-width="0.6"/>
                            </g>
                            <g class="wheel" style="animation-delay: -0.1s;">
                                <circle cx="33" cy="17" r="4.3" fill="#1a1a1a"/>
                                <circle cx="33" cy="17" r="2.9" fill="url(#wheelRim)"/>
                                <circle cx="33" cy="17" r="0.9" fill="#6b7280"/>
                                <line x1="33" y1="14.6" x2="33" y2="19.4" stroke="#8a8f98" stroke-width="0.6"/>
                                <line x1="30.6" y1="17" x2="35.4" y2="17" stroke="#8a8f98" stroke-width="0.6"/>
                                <line x1="31.3" y1="15.3" x2="34.7" y2="18.7" stroke="#8a8f98" stroke-width="0.6"/>
                                <line x1="34.7" y1="15.3" x2="31.3" y2="18.7" stroke="#8a8f98" stroke-width="0.6"/>
                            </g>
                        </svg>
                        <div class="road-line"></div>
                    </div>
                    <h5 class="biz-title">My Garage</h5>
                    <p class="biz-desc">Vehicle service jobs, parts billing &amp; customer records</p>
                    <div class="biz-price">Activate — Free</div>
                </a>
            </div>

            <!-- 🚀 HOTEL & RESTAURANT — commented out on request, kept
                 intact below for easy re-enabling later. Only Shop &
                 Manufacturing and My Garage are offered for now. -->
            <?php /*
            <div class="col-md-5 col-lg-3">
                <a href="select_business_type.php?business=hotel<?php echo $refQueryString; ?>" class="biz-card biz-hotel">
                    <div class="biz-bg">
                        <div class="star s1"></div>
                        <div class="star s2"></div>
                        <div class="star s3"></div>
                        <div class="star s4"></div>
                        <svg class="biz-bg-skyline" viewBox="0 0 280 46" preserveAspectRatio="none" fill="#fff">
                            <rect x="0" y="20" width="18" height="26"/>
                            <rect x="22" y="10" width="14" height="36"/>
                            <rect x="40" y="26" width="20" height="20"/>
                            <rect x="226" y="16" width="16" height="30"/>
                            <rect x="246" y="28" width="18" height="18"/>
                            <rect x="268" y="6" width="12" height="40"/>
                        </svg>
                    </div>
                    <div class="hotel-stage">
                        <svg class="hotel-svg" viewBox="0 0 60 66" fill="none">
                            <defs>
                                <linearGradient id="hotelBody" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#ffffff"/>
                                    <stop offset="100%" stop-color="#d7dde6"/>
                                </linearGradient>
                                <linearGradient id="hotelRoof" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0%" stop-color="#f4f6f9"/>
                                    <stop offset="100%" stop-color="#b9c2cf"/>
                                </linearGradient>
                                <linearGradient id="doorGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#c98a2e"/>
                                    <stop offset="100%" stop-color="#5c3a0d"/>
                                </linearGradient>
                            </defs>
                            <rect x="8" y="18" width="44" height="44" rx="2" fill="url(#hotelBody)" stroke="#c3cad6" stroke-width="0.4"/>
                            <path d="M4 22 L30 4 L56 22 Z" fill="url(#hotelRoof)" stroke="#c3cad6" stroke-width="0.4"/>
                            <rect class="hotel-window w1" x="15" y="26" width="7" height="7" fill="#7a4a0f"/>
                            <rect x="15.5" y="26.5" width="2.4" height="6" fill="#d99a3d" opacity="0.6"/>
                            <rect class="hotel-window w2" x="27" y="26" width="7" height="7" fill="#7a4a0f"/>
                            <rect x="27.5" y="26.5" width="2.4" height="6" fill="#d99a3d" opacity="0.6"/>
                            <rect class="hotel-window w3" x="39" y="26" width="7" height="7" fill="#7a4a0f"/>
                            <rect x="39.5" y="26.5" width="2.4" height="6" fill="#d99a3d" opacity="0.6"/>
                            <rect class="hotel-window w4" x="15" y="38" width="7" height="7" fill="#7a4a0f"/>
                            <rect x="15.5" y="38.5" width="2.4" height="6" fill="#d99a3d" opacity="0.6"/>
                            <rect x="27" y="38" width="7" height="7" fill="#7a4a0f" opacity="0.6"/>
                            <rect x="39" y="38" width="7" height="7" fill="#7a4a0f" opacity="0.6"/>
                            <path d="M20 50 Q30 46 40 50 L40 52 Q30 48.5 20 52 Z" fill="#5c3a0d"/>
                            <rect x="24" y="52" width="12" height="10" fill="url(#doorGrad)"/>
                            <line x1="30" y1="52" x2="30" y2="62" stroke="#3d260a" stroke-width="0.5"/>
                            <circle cx="28.5" cy="57" r="0.5" fill="#f4c542"/>
                            <circle cx="31.5" cy="57" r="0.5" fill="#f4c542"/>
                        </svg>
                        <svg class="plate-svg" viewBox="0 0 30 30" fill="none">
                            <defs>
                                <radialGradient id="plateGrad" cx="35%" cy="30%" r="70%">
                                    <stop offset="0%" stop-color="#ffffff"/>
                                    <stop offset="100%" stop-color="#d7dde6"/>
                                </radialGradient>
                            </defs>
                            <path class="steam st1" d="M11 8 Q13 5 11 2 Q9.5 -0.5 11.5 -2" stroke="#fff" stroke-width="1.4" stroke-linecap="round" fill="none"/>
                            <path class="steam st2" d="M15 8 Q17 5 15 2 Q13.5 -0.5 15.5 -2" stroke="#fff" stroke-width="1.4" stroke-linecap="round" fill="none"/>
                            <path class="steam st3" d="M19 8 Q21 5 19 2 Q17.5 -0.5 19.5 -2" stroke="#fff" stroke-width="1.4" stroke-linecap="round" fill="none"/>
                            <circle cx="15" cy="19" r="10" fill="url(#plateGrad)"/>
                            <circle cx="15" cy="19" r="6.5" fill="#7a4a0f" opacity="0.35"/>
                            <line x1="2" y1="10" x2="2" y2="22" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                            <line x1="0.5" y1="10" x2="0.5" y2="15" stroke="#fff" stroke-width="1.1" stroke-linecap="round"/>
                            <line x1="3.5" y1="10" x2="3.5" y2="15" stroke="#fff" stroke-width="1.1" stroke-linecap="round"/>
                            <path d="M27 10 L27 15 Q27 17 25.5 17 L25.5 22" stroke="#fff" stroke-width="1.6" stroke-linecap="round" fill="none"/>
                        </svg>
                    </div>
                    <h5 class="biz-title">My Hotel &amp; Restaurant</h5>
                    <p class="biz-desc">Room bookings, restaurant billing, guest &amp; front-desk management</p>
                    <div class="biz-price">Activate — Free</div>
                </a>
            </div>
            */ ?>

        </div>
    </div>

    <div class="text-center mt-5">
        <a href="logout.php" style="color:rgba(255,255,255,.7);font-size:12.5px;text-decoration:none;">← Logout</a>
    </div>

    </div>
</div>

<script>
(function () {
    var cineVids = [
        document.getElementById('cine-vid-0'),
        document.getElementById('cine-vid-1')
    ];
    var current = 0;
    cineVids[0].play().catch(function () {});

    function nextCine() {
        var next = (current + 1) % cineVids.length;
        cineVids[next].currentTime = 0;
        cineVids[next].play().catch(function () {});
        cineVids[next].classList.add('on');
        cineVids[current].classList.remove('on');
        current = next;
    }
    setInterval(nextCine, 5000);
})();
</script>

</body>
</html>