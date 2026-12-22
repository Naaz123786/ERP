@extends('layouts.guest')
@section('title', 'Successworks - Login')

@push('head')
<meta name="description" content="SuccessWorks Business Manager: Secure login portal for enterprise billing, inventory, and production management.">
<style>@media (min-width:769px){#installAppBtn{display:none!important}}</style>
@endpush

@section('content')
<main class="container">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
      <div class="card auth-card p-4">
        <div class="text-center mb-4">
          <i class="fa-solid fa-user-shield fa-3x text-dark-blue mb-3" aria-hidden="true"></i>
          <h1 class="h4 text-dark fw-bold">Secure Login</h1>
          <p class="text-muted small">Login with your mobile number or name</p>
        </div>

        @if($errors->any())
          <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST">
          @csrf
          <div class="mb-3">
            <label for="login_id" class="form-label text-secondary fw-semibold small text-uppercase">Mobile Number / User Name</label>
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-user text-muted" aria-hidden="true"></i></span>
              <input type="text" id="login_id" class="form-control border-start-0" name="login_id" value="{{ old('login_id') }}" placeholder="Enter mobile number or name" required autofocus>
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
            <a href="{{ route('password.forgot') }}" class="text-dark-blue text-decoration-none small fw-bold touch-link">Forgot Password?</a>
          </div>
          <div class="text-center mt-3 mb-3">
            <p class="small text-muted mb-0">Don't have an account?</p>
            <a href="{{ route('register') }}" class="text-dark-blue fw-bold text-decoration-none touch-link">Register Here</a>
          </div>
          <button type="submit" class="btn btn-dark-blue w-100">Sign In</button>
        </form>

        <button id="installAppBtn" aria-label="Install App" onclick="triggerAppInstall()" style="display:none;width:100%;align-items:center;justify-content:center;gap:8px;background:#C7FF2E;border:none;color:#0A0A0A;padding:12px;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;margin-top:14px;min-height:48px;box-shadow:0 4px 15px rgba(10,10,10,0.18);">Loading Installer...</button>
      </div>
    </div>
  </div>
</main>

<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border-radius:16px;border-top:6px solid #0A0A0A;">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-dark-blue" id="changePasswordModalLabel">Change Password</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="cpStep1">
          <p class="text-muted small mb-3">Enter your mobile number or name and your current password.</p>
          <div class="mb-3">
            <label class="form-label text-secondary fw-semibold small text-uppercase">Mobile Number / User Name</label>
            <input type="text" id="cpLoginId" class="form-control" placeholder="Enter mobile number or name">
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
@endsection

@push('scripts')
<script>
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const post = (url, obj) => fetch(url, {
  method: 'POST',
  headers: {'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
  body: JSON.stringify(obj)
}).then(r => r.json());

function pwToggle(inputId, spanEl) {
  const input = document.getElementById(inputId);
  const icon = spanEl.querySelector('i');
  const showing = input.type === 'text';
  input.type = showing ? 'password' : 'text';
  icon.classList.toggle('fa-eye', showing);
  icon.classList.toggle('fa-eye-slash', !showing);
}

document.getElementById('changePasswordModal').addEventListener('show.bs.modal', function () {
  document.getElementById('cpStep1').style.display = 'block';
  document.getElementById('cpStep2').style.display = 'none';
  ['cpLoginId','cpCurrentPassword','cpNewPassword','cpConfirmPassword'].forEach(id => document.getElementById(id).value = '');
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
  if (!login_id || !current_password) { cpShowMsg('cpStep1Msg', 'Please fill in both fields.', true); return; }

  const btn = document.getElementById('cpVerifyBtn');
  btn.disabled = true; btn.textContent = 'Checking...';

  post('{{ route('password.verify-current') }}', {login_id, current_password})
    .then(result => {
      btn.disabled = false; btn.textContent = 'Continue';
      if (result.status === 'success') {
        document.getElementById('cpStep1').style.display = 'none';
        document.getElementById('cpStep2').style.display = 'block';
      } else {
        cpShowMsg('cpStep1Msg', result.message || 'Could not verify your details.', true);
      }
    })
    .catch(() => { btn.disabled = false; btn.textContent = 'Continue'; cpShowMsg('cpStep1Msg', 'Network error. Please try again.', true); });
}

function cpSubmitNewPassword() {
  const new_password = document.getElementById('cpNewPassword').value;
  const confirm_password = document.getElementById('cpConfirmPassword').value;
  if (!new_password || !confirm_password) { cpShowMsg('cpStep2Msg', 'Please fill in both fields.', true); return; }
  if (new_password !== confirm_password) { cpShowMsg('cpStep2Msg', 'New password and confirmation do not match.', true); return; }

  const btn = document.getElementById('cpSubmitBtn');
  btn.disabled = true; btn.textContent = 'Updating...';

  post('{{ route('password.update-by-login') }}', {new_password, confirm_password})
    .then(result => {
      btn.disabled = false; btn.textContent = 'Change Password';
      if (result.success) {
        cpShowMsg('cpStep2Msg', result.message || 'Password changed successfully.', false);
        setTimeout(() => bootstrap.Modal.getInstance(document.getElementById('changePasswordModal'))?.hide(), 1200);
      } else {
        cpShowMsg('cpStep2Msg', result.error || (result.errors && Object.values(result.errors)[0][0]) || 'Could not change password.', true);
      }
    })
    .catch(() => { btn.disabled = false; btn.textContent = 'Change Password'; cpShowMsg('cpStep2Msg', 'Network error. Please try again.', true); });
}

/* ---- PWA install (unchanged behaviour) ---- */
let deferredPrompt;
const installBtn = document.getElementById('installAppBtn');
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('service-worker.js') }}'));
}
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredPrompt = e;
  if (installBtn && window.innerWidth <= 768) {
    installBtn.style.display = 'flex';
    installBtn.innerHTML = '📲 Install Mobile App';
  }
});
async function triggerAppInstall() {
  if (deferredPrompt) {
    deferredPrompt.prompt();
    const { outcome } = await deferredPrompt.userChoice;
    if (outcome === 'accepted') installBtn.style.display = 'none';
    deferredPrompt = null;
  } else {
    alert("App install is blocked by your browser right now. Please ensure you are not in Incognito Mode and that the app isn't already installed.");
  }
}
window.addEventListener('appinstalled', () => { if (installBtn) installBtn.style.display = 'none'; });
</script>
@endpush
