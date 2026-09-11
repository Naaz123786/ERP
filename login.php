<?php
// ══════════════════════════════════════════════════════════
// STALE SESSION COOKIE FIX — clears any old/mismatched session
// cookie so login never gets stuck in a redirect loop.
// ══════════════════════════════════════════════════════════
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/successworks\.in$/i', $currentHost)) {
    ini_set('session.cookie_domain', '');
}
session_start();

$hasValidSession = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

if ($hasValidSession && !empty($_SESSION['user_id']) && !empty($_SESSION['company_id'])) {
    header("Location: dashboard.php");
    exit();
}

if (!$hasValidSession) {
    $sessionName = session_name();
    $currentHost = $_SERVER['HTTP_HOST'] ?? '';

    $_SESSION = array();
    session_destroy();

    setcookie($sessionName, '', time() - 42000, '/', $currentHost);
    setcookie($sessionName, '', time() - 42000, '/', '.successworks.in');
    setcookie($sessionName, '', time() - 42000, '/');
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="SuccessWorks Business Manager: Secure login portal for enterprise billing, inventory, and production management.">
    <link rel="canonical" href="https://successworks.in/login.php">
    
    <!-- 🚀 PWA MANIFEST LINK -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0f172a">
    
    <title>Successworks - Login</title>
    
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    
    <link href="theme.css?v=3" rel="stylesheet">
    
    <style>
        .login-card { 
            background-color: #ffffff;
            border: 2px solid #d1d9e6;
            border-top: 6px solid #001a40;
            border-radius: 16px; 
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
        }
        .form-control:focus {
            border-color: #001a40;
            box-shadow: 0 0 0 0.25rem rgba(0, 26, 64, 0.15);
        }
        .text-dark-blue { color: #001a40 !important; }
        .btn-dark-blue { 
            background-color: #001a40; 
            color: #ffffff; 
            font-weight: 600; 
            transition: all 0.3s ease;
            border-radius: 8px;
        }
        .btn-dark-blue:hover { 
            background-color: #00509e; 
            color: #ffffff; 
            box-shadow: 0 5px 15px rgba(0, 26, 64, 0.2);
            transform: translateY(-2px);
        }
        .form-control, .input-group-text, .btn { 
            min-height: 48px; 
        }
        .touch-link {
            padding: 10px 0; 
            display: inline-block;
        }
        
        /* 🚀 DESKTOP HIDE RULE: Hides button on PC */
        @media (min-width: 769px) { 
            #installAppBtn { display: none !important; } 
        }
    </style>
    <?php @include 'includes/pwa_setup.php'; ?>
</head>
<body class="d-flex flex-column justify-content-center align-items-center vh-100">
    
    <main class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card login-card p-4">
                    <div class="text-center mb-4">
                        <i class="fa-solid fa-user-shield fa-3x text-dark-blue mb-3" aria-hidden="true"></i>
                        <h1 class="h4 text-dark fw-bold">Secure Login</h1>
                        <p class="text-muted small">Login with your email or mobile number</p>
                    </div>

                    <form action="authenticate.php" method="POST">
                        <div class="mb-3">
                            <label for="login_id" class="form-label text-secondary fw-semibold small text-uppercase">Email or Mobile Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-user text-muted" aria-hidden="true"></i></span>
                                <input type="text" id="login_id" class="form-control border-start-0" name="login_id" placeholder="Enter email or mobile number" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label text-secondary fw-semibold small text-uppercase">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-lock text-muted" aria-hidden="true"></i></span>
                                <input type="password" id="password" class="form-control border-start-0 border-end-0" name="password" placeholder="Enter password" required>
                                <span class="input-group-text bg-white border-start-0" style="cursor:pointer;" onclick="pwToggle('password', this)"><i class="fa-solid fa-eye text-muted" aria-hidden="true"></i></span>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                            <a href="#" class="text-dark-blue text-decoration-none small fw-bold touch-link" data-bs-toggle="modal" data-bs-target="#changePasswordModal">Change Password</a>
                            <a href="forgot_password.php" class="text-dark-blue text-decoration-none small fw-bold touch-link">Forgot Password?</a>
                        </div>
                        <div class="text-center mt-3 mb-3">
                            <p class="small text-muted mb-0">Don't have an account?</p>
                            <a href="register.php" class="text-dark-blue fw-bold text-decoration-none touch-link">Register Here</a>
                        </div>
                        <button type="submit" class="btn btn-dark-blue w-100">Sign In</button>
                    </form>

                    <!-- 🚀 SMARTER INSTALL BUTTON: Hidden by default -->
                    <button id="installAppBtn" aria-label="Install App" onclick="triggerAppInstall()" style="display:none;width:100%;align-items:center;justify-content:center;gap:8px;background:#2563eb;border:none;color:#ffffff;padding:12px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;margin-top:14px;min-height:48px;box-shadow: 0 4px 15px rgba(37, 99, 235, 0.3);">
                        Loading Installer...
                    </button>
                </div>
            </div>
        </div>
    </main>

    <!-- Change Password Modal -->
    <div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius:16px;border-top:6px solid #001a40;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark-blue" id="changePasswordModalLabel">Change Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="cpStep1">
                        <p class="text-muted small mb-3">Enter your email or mobile number and your current password.</p>
                        <div class="mb-3">
                            <label class="form-label text-secondary fw-semibold small text-uppercase">Email or Mobile Number</label>
                            <input type="text" id="cpLoginId" class="form-control" placeholder="Enter email or mobile number">
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-secondary fw-semibold small text-uppercase">Current Password</label>
                            <div class="input-group">
                                <input type="password" id="cpCurrentPassword" class="form-control border-end-0" placeholder="Enter current password" autocomplete="current-password">
                                <span class="input-group-text bg-white border-start-0" style="cursor:pointer;" onclick="pwToggle('cpCurrentPassword', this)"><i class="fa-solid fa-eye text-muted" aria-hidden="true"></i></span>
                            </div>
                        </div>
                        <div id="cpStep1Msg" class="small mb-2"></div>
                        <button type="button" class="btn btn-dark-blue w-100 mt-2" id="cpVerifyBtn" onclick="cpVerifyCurrentPassword()">Continue</button>
                    </div>

                    <div id="cpStep2" style="display:none;">
                        <p class="text-muted small mb-3">Set your new password.</p>
                        <div class="mb-3">
                            <label class="form-label text-secondary fw-semibold small text-uppercase">New Password</label>
                            <div class="input-group">
                                <input type="password" id="cpNewPassword" class="form-control border-end-0" placeholder="Enter new password" autocomplete="new-password">
                                <span class="input-group-text bg-white border-start-0" style="cursor:pointer;" onclick="pwToggle('cpNewPassword', this)"><i class="fa-solid fa-eye text-muted" aria-hidden="true"></i></span>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-secondary fw-semibold small text-uppercase">Confirm New Password</label>
                            <div class="input-group">
                                <input type="password" id="cpConfirmPassword" class="form-control border-end-0" placeholder="Confirm new password" autocomplete="new-password">
                                <span class="input-group-text bg-white border-start-0" style="cursor:pointer;" onclick="pwToggle('cpConfirmPassword', this)"><i class="fa-solid fa-eye text-muted" aria-hidden="true"></i></span>
                            </div>
                        </div>
                        <div id="cpStep2Msg" class="small mb-2"></div>
                        <button type="button" class="btn btn-dark-blue w-100 mt-2" id="cpSubmitBtn" onclick="cpSubmitNewPassword()">Change Password</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        function pwToggle(inputId, spanEl) {
            const input = document.getElementById(inputId);
            const icon = spanEl.querySelector('i');
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            icon.classList.toggle('fa-eye', showing);
            icon.classList.toggle('fa-eye-slash', !showing);
        }

        let cpUserId = null;

        document.getElementById('changePasswordModal').addEventListener('show.bs.modal', function () {
            cpUserId = null;
            document.getElementById('cpStep1').style.display = 'block';
            document.getElementById('cpStep2').style.display = 'none';
            document.getElementById('cpLoginId').value = '';
            document.getElementById('cpCurrentPassword').value = '';
            document.getElementById('cpNewPassword').value = '';
            document.getElementById('cpConfirmPassword').value = '';
            document.getElementById('cpStep1Msg').innerHTML = '';
            document.getElementById('cpStep2Msg').innerHTML = '';
        });

        function cpShowMsg(elId, text, isError) {
            const el = document.getElementById(elId);
            el.style.color = isError ? '#c0392b' : '#1e7e34';
            el.textContent = text;
        }

        function cpVerifyCurrentPassword() {
            const login_id = document.getElementById('cpLoginId').value.trim();
            const current_password = document.getElementById('cpCurrentPassword').value;

            if (!login_id || !current_password) {
                cpShowMsg('cpStep1Msg', 'Please fill in both fields.', true);
                return;
            }

            const btn = document.getElementById('cpVerifyBtn');
            btn.disabled = true;
            btn.textContent = 'Checking...';

            const formData = new FormData();
            formData.append('login_id', login_id);
            formData.append('current_password', current_password);

            fetch('verify_current_password.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(result => {
                    btn.disabled = false;
                    btn.textContent = 'Continue';
                    if (result.status === 'success') {
                        cpUserId = result.user_id;
                        document.getElementById('cpStep1').style.display = 'none';
                        document.getElementById('cpStep2').style.display = 'block';
                    } else {
                        cpShowMsg('cpStep1Msg', result.message || 'Could not verify your details.', true);
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.textContent = 'Continue';
                    cpShowMsg('cpStep1Msg', 'Network error. Please try again.', true);
                });
        }

        function cpSubmitNewPassword() {
            const newPassword = document.getElementById('cpNewPassword').value;
            const confirmPassword = document.getElementById('cpConfirmPassword').value;

            if (!newPassword || !confirmPassword) {
                cpShowMsg('cpStep2Msg', 'Please fill in both fields.', true);
                return;
            }
            if (newPassword !== confirmPassword) {
                cpShowMsg('cpStep2Msg', 'New password and confirmation do not match.', true);
                return;
            }
            if (!cpUserId) {
                cpShowMsg('cpStep2Msg', 'Session expired, please start again.', true);
                return;
            }

            const btn = document.getElementById('cpSubmitBtn');
            btn.disabled = true;
            btn.textContent = 'Updating...';

            const formData = new FormData();
            formData.append('user_id', cpUserId);
            formData.append('new_password', newPassword);
            formData.append('confirm_password', confirmPassword);

            fetch('update_password_by_login.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(result => {
                    btn.disabled = false;
                    btn.textContent = 'Change Password';
                    if (result.success) {
                        cpShowMsg('cpStep2Msg', result.message || 'Password changed successfully.', false);
                        setTimeout(() => {
                            const modalEl = document.getElementById('changePasswordModal');
                            bootstrap.Modal.getInstance(modalEl)?.hide();
                        }, 1200);
                    } else {
                        cpShowMsg('cpStep2Msg', result.error || 'Could not change password.', true);
                    }
                })
                .catch(() => {
                    btn.disabled = false;
                    btn.textContent = 'Change Password';
                    cpShowMsg('cpStep2Msg', 'Network error. Please try again.', true);
                });
        }
    </script>
    
    <!-- 🚀 OFFLINE LOGIN ENGINE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/localforage/1.10.0/localforage.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', async function() {
        if (!navigator.onLine) {
            const loginBtn = document.querySelector('button[type="submit"]');
            if (loginBtn) {
                loginBtn.innerHTML = 'Login (Offline Mode)';
                loginBtn.style.backgroundColor = '#ca8a04'; 
                loginBtn.style.borderColor = '#ca8a04';
            }
            
            const form = document.querySelector('form[action="authenticate.php"]');
            if (form) {
                const warning = document.createElement('div');
                warning.style.cssText = 'background:#fefce8; color:#ca8a04; padding:10px; border-radius:6px; margin-bottom:15px; font-size:12px; text-align:center; font-weight:bold; border:1px solid #fef08a;';
                warning.innerText = '📡 No Internet. Verifying locally...';
                form.prepend(warning);
            }
        }
    });

    const loginForm = document.querySelector('form[action="authenticate.php"]');
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            const usernameInput = document.getElementById('login_id').value;
            const passwordInput = document.getElementById('password').value;

            if (navigator.onLine) {
                await localforage.setItem('offline_user', usernameInput);
                await localforage.setItem('offline_pass', btoa(passwordInput)); 
                return true; 
            } else {
                e.preventDefault();
                
                const savedUser = await localforage.getItem('offline_user');
                const savedPass = await localforage.getItem('offline_pass');

                if (savedUser === usernameInput && savedPass === btoa(passwordInput)) {
                    alert('Offline Login Successful!');
                    window.location.href = 'dashboard.php';
                } else {
                    alert('Invalid Offline Credentials. Please connect to the internet to verify new passwords.');
                }
            }
        });
    }
    </script>

    <!-- 🚀 SMARTER PWA JAVASCRIPT LOGIC -->
    <script>
    let deferredPrompt;
    const installBtn = document.getElementById('installAppBtn');

    // Register Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('service-worker.js');
        });
    }

    // Capture the valid install prompt from Chrome
    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent Chrome's default mini-infobar
        e.preventDefault();
        // Save the event to trigger it later
        deferredPrompt = e;
        
        // Show button on mobile & Change the text to show it is officially ready!
        if (installBtn && window.innerWidth <= 768) {
            installBtn.style.display = 'flex';
            installBtn.innerHTML = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg> 📲 Install Mobile App';
        }
    });

    // Trigger installation
    async function triggerAppInstall() {
        if (deferredPrompt) {
            // Show the native Android install prompt
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                installBtn.style.display = 'none';
            }
            deferredPrompt = null;
        } else {
            alert("App install is blocked by your browser right now. Please ensure you are not in Incognito Mode, that the app isn't already installed on your phone, and that your manifest icon files are correct.");
        }
    }

    // Hide button if they already installed it
    window.addEventListener('appinstalled', () => {
        if (installBtn) installBtn.style.display = 'none';
    });
    </script>
</body>
</html>