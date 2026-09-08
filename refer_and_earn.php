<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 🚀 Self-healing: add referral_upi_id column if it doesn't exist yet,
// same pattern used elsewhere in this app (referral_code, telecaller_id,
// referred_by_user_id) rather than requiring a manual migration first.
try {
    $hasUpiCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'referral_upi_id'")->fetch();
    if (!$hasUpiCol) {
        $pdo->exec("ALTER TABLE users ADD COLUMN referral_upi_id VARCHAR(100) DEFAULT NULL AFTER referred_by_user_id");
    }
} catch (Exception $e) {
    // If this fails, the page still works — saving a UPI ID below will
    // just fail gracefully via its own try/catch instead.
}

// Save the UPI ID when the client submits the form (plain POST + reload,
// same pattern as the rest of this app's simple forms — no separate
// AJAX endpoint needed for a single text field).
$saveError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['referral_upi_id'])) {
    $newUpiId = trim($_POST['referral_upi_id']);
    // Same basic UPI ID shape check as bank_accounts_list.php's
    // client-side validation (something@something), kept loose since
    // UPI handles vary widely — this just catches obvious typos.
    if ($newUpiId !== '' && !preg_match('/^[\w.\-]{2,}@[\w.\-]{2,}$/', $newUpiId)) {
        $saveError = "That doesn't look like a valid UPI ID (e.g. yourname@okhdfcbank).";
    } else {
        $updateStmt = $pdo->prepare("UPDATE users SET referral_upi_id = ? WHERE id = ?");
        $updateStmt->execute([$newUpiId ?: null, $user_id]);
        header("Location: refer_and_earn.php?saved=1");
        exit();
    }
}

$stmt = $pdo->prepare("SELECT username, email, referral_upi_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$me = $stmt->fetch(PDO::FETCH_ASSOC);
$myUpiId = $me['referral_upi_id'] ?? '';

// Everyone who has registered using MY email as their referral code —
// shown here so the client can see who they've actually referred.
$referredStmt = $pdo->prepare("
    SELECT u.username, u.email, u.created_at,
           s.billing_period, s.expires_at
    FROM users u
    LEFT JOIN subscriptions s ON s.id = (
        SELECT s2.id FROM subscriptions s2
        WHERE s2.user_id = u.id
        ORDER BY s2.expires_at DESC
        LIMIT 1
    )
    WHERE u.referred_by_user_id = ?
    ORDER BY u.created_at DESC
");
$referredStmt->execute([$user_id]);
$referredFriends = $referredStmt->fetchAll(PDO::FETCH_ASSOC);

$myReferralCode = $me['email'];
// 🚀 FIX: this used to point straight at register.php?ref=..., but
// register.php now REQUIRES a ?business= param and redirects to
// select_business_type.php if it's missing — and that redirect drops
// ?ref= entirely, silently losing the referral code before the friend
// ever reaches the registration form. select_business_type.php is the
// correct entry point: it already knows how to carry ?ref= forward
// through whichever business type the friend ends up picking.
$shareUrl = 'https://app.successworks.in/select_business_type.php?ref=' . rawurlencode($myReferralCode);
$shareMessage = "Hi! I've been using Successworks for my business billing & invoicing — thought you might find it useful too. "
    . "You get a free 10-day trial to try it out — no card or payment needed.\n\n"
    . "Register here: {$shareUrl}\n"
    . "When you sign up, enter this as your Referral Code: {$myReferralCode}";
$whatsappShareUrl = 'https://wa.me/?text=' . rawurlencode($shareMessage);

function h($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

// Same UPI deep-link format bank_accounts_list.php's JS builds:
// upi://pay?pa=<UPI_ID>&pn=<name>&cu=INR — reconstructed here in PHP
// so a real QR image can be generated server-side (for this page's
// preview AND for the email attachment in verify_subscription_payment.php),
// since email clients can't run the JS QR library.
$myQrImageUrl = null;
if ($myUpiId !== '') {
    $upiDeepLink = 'upi://pay?pa=' . rawurlencode($myUpiId) . '&pn=' . rawurlencode($me['username']) . '&cu=INR';
    $myQrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . rawurlencode($upiDeepLink);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Refer & Earn — Successworks</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="theme.css?v=2" rel="stylesheet">
<style>
    * { box-sizing: border-box; }
    body {
        font-family: -apple-system, 'Segoe UI', Roboto, sans-serif;
        background: #f1f4fa;
        color: #1c2733;
        margin: 0;
    }

    .refer-wrap { max-width: 920px; margin: 0 auto; padding: 32px 20px 64px; }

    .back-link {
        display: inline-flex; align-items: center; gap: 6px;
        color: #5c6b7a; font-size: 13px; font-weight: 600;
        text-decoration: none; margin-bottom: 20px;
    }
    .back-link:hover { color: #001a40; }

    .refer-header { margin-bottom: 28px; }
    .refer-header h1 { font-size: 26px; font-weight: 800; color: #001a40; letter-spacing: -0.3px; margin: 0 0 6px; }
    .refer-header p { font-size: 14.5px; color: #5c6b7a; margin: 0; max-width: 60ch; line-height: 1.55; }

    /* Two-column on desktop: doing (left) vs tracking (right).
       These are different tasks, so they get different visual space
       instead of one long stack of identical cards. */
    .refer-grid {
        display: grid;
        grid-template-columns: 1.05fr 0.95fr;
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 800px) {
        .refer-grid { grid-template-columns: 1fr; }
    }

    .panel {
        background: #fff;
        border-radius: 18px;
        border: 1px solid #e6eaf1;
        overflow: hidden;
    }
    .panel-pad { padding: 26px 28px; }
    .panel + .panel { margin-top: 20px; }

    .panel-label {
        font-size: 12.5px; font-weight: 700; color: #5c6b7a;
        margin-bottom: 4px;
    }
    .panel h2 { font-size: 17px; font-weight: 800; color: #001a40; margin: 0 0 4px; }

    /* — Share code — */
    .code-row {
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        background: #f7f8fb; border: 1px solid #e6eaf1; border-radius: 12px;
        padding: 13px 16px; margin: 18px 0;
    }
    .code-row .code-text { font-weight: 700; font-size: 14.5px; color: #001a40; overflow-wrap: anywhere; }
    .copy-btn {
        flex-shrink: 0; background: #001a40; color: #fff; border: none;
        padding: 8px 15px; border-radius: 9px; font-size: 12.5px; font-weight: 700;
        cursor: pointer;
    }
    .copy-btn:hover { background: #002d6b; }

    .btn-whatsapp {
        background: #1fb855; color: #fff; border: none; width: 100%;
        padding: 13px; border-radius: 11px; font-weight: 700; font-size: 14.5px;
        text-decoration: none; display: inline-flex; align-items: center;
        justify-content: center; gap: 9px;
    }
    .btn-whatsapp:hover { background: #189947; color: #fff; }

    /* — UPI payout panel — QR is the anchor of this whole page, so it
       gets real visual weight instead of being one form field among
       others. */
    .upi-panel .panel-pad { padding-bottom: 22px; }
    .upi-form { display: flex; gap: 9px; margin: 16px 0; }
    .upi-form input {
        flex: 1; padding: 12px 14px; border-radius: 10px;
        border: 1px solid #d7dde6; font-size: 14px; font-family: inherit;
    }
    .upi-form input:focus { outline: 2px solid #d97706; outline-offset: -1px; border-color: transparent; }
    .upi-form button {
        background: #d97706; color: #fff; border: none; padding: 12px 20px;
        border-radius: 10px; font-weight: 700; font-size: 13.5px; cursor: pointer;
    }
    .upi-form button:hover { background: #b96105; }

    .qr-block {
        display: flex; align-items: center; gap: 18px;
        background: #fffaf0; border: 1px solid #f3dfb8; border-radius: 14px;
        padding: 16px 18px;
    }
    .qr-block img { border-radius: 10px; border: 1px solid #f0e2c4; flex-shrink: 0; }
    .qr-block .qr-caption-title { font-size: 13.5px; font-weight: 700; color: #7a4c05; margin-bottom: 3px; }
    .qr-block .qr-caption-body { font-size: 12px; color: #8a6a2e; line-height: 1.5; }

    .qr-empty {
        text-align: center; padding: 26px 16px; color: #8792a2;
        font-size: 13px; border: 1.5px dashed #d7dde6; border-radius: 14px;
    }

    .msg { padding: 10px 14px; border-radius: 10px; font-size: 12.5px; font-weight: 700; margin-bottom: 14px; }
    .msg.ok { background: #e6f7ee; color: #167a45; }
    .msg.err { background: #fdecec; color: #c0392b; }

    /* — Friends list — */
    .friends-panel .panel-pad { padding-bottom: 10px; }
    .friend-count { font-variant-numeric: tabular-nums; }
    .friend-row {
        display: flex; align-items: center; gap: 12px;
        padding: 13px 0; border-top: 1px solid #eef1f6;
    }
    .friend-avatar {
        width: 36px; height: 36px; border-radius: 50%; flex-shrink: 0;
        background: #eef1fb; color: #3a4fb0; font-weight: 700; font-size: 13px;
        display: flex; align-items: center; justify-content: center;
    }
    .friend-info { flex: 1; min-width: 0; }
    .friend-info .name { font-weight: 700; font-size: 13.5px; color: #1c2733; }
    .friend-info .joined { font-size: 11.5px; color: #8792a2; margin-top: 1px; }
    .friend-status { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 20px; white-space: nowrap; }
    .friend-status.trial { background: #eef2fa; color: #3f7fe0; }
    .friend-status.paid { background: #e6f7ee; color: #167a45; }
    .friend-status.none { background: #f3f4f6; color: #6b7280; }

    .friends-empty {
        text-align: center; color: #8792a2; font-size: 13px;
        padding: 28px 10px 30px; line-height: 1.6;
    }
</style>
</head>
<body>

<div class="refer-wrap">
    <a href="dashboard.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>

    <div class="refer-header">
        <h1>Refer &amp; earn</h1>
        <p>Share Successworks with a friend running their own shop. When they register and later take a paid plan, you earn a referral bonus — paid straight to the UPI ID below.</p>
    </div>

    <div class="refer-grid">
        <div class="refer-col">
            <div class="panel">
                <div class="panel-pad">
                    <div class="panel-label">Your referral code</div>
                    <h2>Send your friend this link</h2>

                    <div class="code-row">
                        <span class="code-text"><?php echo h($myReferralCode); ?></span>
                        <button class="copy-btn" onclick="copyCode()">Copy</button>
                    </div>

                    <a href="<?php echo h($whatsappShareUrl); ?>" target="_blank" rel="noopener" class="btn-whatsapp">
                        <i class="fa-brands fa-whatsapp fa-lg"></i> Share on WhatsApp
                    </a>
                </div>
            </div>

            <div class="panel upi-panel">
                <div class="panel-pad">
                    <div class="panel-label">Payout details</div>
                    <h2>Where should we pay you?</h2>

                    <?php if (isset($_GET['saved'])): ?>
                        <div class="msg ok" style="margin-top:16px;">UPI ID saved</div>
                    <?php endif; ?>
                    <?php if ($saveError): ?>
                        <div class="msg err" style="margin-top:16px;"><?php echo h($saveError); ?></div>
                    <?php endif; ?>

                    <form method="POST" class="upi-form">
                        <input type="text" name="referral_upi_id" value="<?php echo h($myUpiId); ?>" placeholder="yourname@okhdfcbank">
                        <button type="submit">Save</button>
                    </form>

                    <?php if ($myQrImageUrl): ?>
                        <div class="qr-block">
                            <img src="<?php echo h($myQrImageUrl); ?>" alt="Your payout UPI QR code" width="104" height="104">
                            <div>
                                <div class="qr-caption-title">Ready to receive payouts</div>
                                <div class="qr-caption-body">This QR pays <?php echo h($myUpiId); ?> and is sent inside every referral email — one scan pays you.</div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="qr-empty">Add a UPI ID above to generate your payout QR code.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="panel friends-panel">
            <div class="panel-pad">
                <div class="panel-label">Your referrals</div>
                <h2>Friends you've referred <span class="friend-count">(<?php echo count($referredFriends); ?>)</span></h2>

                <?php if (empty($referredFriends)): ?>
                    <div class="friends-empty">No one has registered with your code yet.<br>Share your link to get started.</div>
                <?php else: ?>
                    <div style="margin-top:14px;">
                    <?php foreach ($referredFriends as $f): ?>
                        <?php
                        $status = 'none';
                        $statusLabel = 'Registered, no plan yet';
                        if (!empty($f['billing_period'])) {
                            if (strtolower($f['billing_period']) === 'trial') {
                                $status = 'trial';
                                $statusLabel = 'On free trial';
                            } elseif (!empty($f['expires_at']) && strtotime($f['expires_at']) > time()) {
                                $status = 'paid';
                                $statusLabel = ucfirst($f['billing_period']) . ' plan';
                            }
                        }
                        $initials = strtoupper(substr($f['username'], 0, 1));
                        ?>
                        <div class="friend-row">
                            <div class="friend-avatar"><?php echo h($initials); ?></div>
                            <div class="friend-info">
                                <div class="name"><?php echo h($f['username']); ?></div>
                                <div class="joined">Joined <?php echo h(date('d M Y', strtotime($f['created_at']))); ?></div>
                            </div>
                            <span class="friend-status <?php echo $status; ?>"><?php echo h($statusLabel); ?></span>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function copyCode() {
    navigator.clipboard.writeText(<?php echo json_encode($myReferralCode); ?>).then(() => {
        const btn = document.querySelector('.copy-btn');
        const original = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(() => { btn.textContent = original; }, 1500);
    });
}
</script>

</body>
</html>