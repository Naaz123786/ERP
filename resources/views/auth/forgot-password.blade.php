@extends('layouts.guest')
@section('title', 'Reset Password — Successworks')

@push('head')
<style>
  body{background:#F7F7F1;font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif}
  .step{display:none;animation:fadeIn .4s ease}.step.active{display:block}
  @keyframes fadeIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
  .reset-card{background:#fff;border-radius:24px;padding:40px 32px;border-top:8px solid #8DBA12;box-shadow:0 20px 40px rgba(10,10,10,0.05);width:100%;max-width:440px}
  .reset-card h4{font-weight:800;color:#0A0A0A;margin-bottom:12px;font-size:26px}
  .subtitle,#display-question{color:#5B626B;font-size:15px;margin-bottom:28px;font-weight:600;line-height:1.5}
</style>
@endpush

@section('content')
<div class="p-3 w-100 d-flex justify-content-center">
  <div class="reset-card">

    <div class="step active" id="step1">
      <h4>Reset Password</h4>
      <p class="subtitle">Enter the mobile number you registered with.</p>
      <input type="text" id="mobile" class="form-control mb-3" placeholder="10-digit mobile number" inputmode="numeric">
      <div id="msg1" class="small text-danger mb-2"></div>
      <button class="btn btn-dark-blue w-100" onclick="getQuestion()">Continue</button>
    </div>

    <div class="step" id="step2">
      <h4>Security Question</h4>
      <p id="display-question"></p>
      <input type="text" id="answer" class="form-control mb-3" placeholder="Your answer">
      <div id="msg2" class="small text-danger mb-2"></div>
      <button class="btn btn-dark-blue w-100" onclick="verifyAnswer()">Verify</button>
    </div>

    <div class="step" id="step3">
      <h4>New Password</h4>
      <p class="subtitle">Choose a new password (min 6 characters).</p>
      <div class="input-group mb-3">
        <input type="password" id="new_password" class="form-control border-end-0" placeholder="New password" minlength="6">
        <span class="input-group-text bg-white border-start-0" style="cursor:pointer;" onclick="pwToggle('new_password', this)">
          <i class="fa-solid fa-eye text-muted" aria-hidden="true"></i>
        </span>
      </div>
      <div id="msg3" class="small text-danger mb-2"></div>
      <button class="btn btn-dark-blue w-100" onclick="resetPassword()">Update Password</button>
    </div>

    <div class="text-center mt-4"><a href="{{ route('login') }}" class="small fw-bold text-dark-blue text-decoration-none">← Back to Login</a></div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function pwToggle(inputId, spanEl) {
  const input = document.getElementById(inputId);
  const icon = spanEl.querySelector('i');
  const showing = input.type === 'text';
  input.type = showing ? 'password' : 'text';
  icon.classList.toggle('fa-eye', showing);
  icon.classList.toggle('fa-eye-slash', !showing);
}

const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const post = (url, obj) => fetch(url, {method:'POST',headers:{'X-CSRF-TOKEN':CSRF,'Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify(obj)}).then(r=>r.json());
const show = n => document.querySelectorAll('.step').forEach((s,i)=>s.classList.toggle('active', i===n-1));
const val = id => document.getElementById(id).value.trim();

function getQuestion(){
  post('{{ route('password.question') }}', {mobile: val('mobile')}).then(r=>{
    if(r.status==='success'){ document.getElementById('display-question').textContent=r.question; show(2); }
    else document.getElementById('msg1').textContent=r.message||'Something went wrong.';
  }).catch(()=>document.getElementById('msg1').textContent='Network error.');
}
function verifyAnswer(){
  post('{{ route('password.verify-answer') }}', {mobile: val('mobile'), answer: val('answer')}).then(r=>{
    if(r.status==='success') show(3); else document.getElementById('msg2').textContent=r.message||'Incorrect answer.';
  }).catch(()=>document.getElementById('msg2').textContent='Network error.');
}
function resetPassword(){
  post('{{ route('password.reset') }}', {new_password: document.getElementById('new_password').value}).then(r=>{
    if(r.success){ alert(r.message); location.href='{{ route('login') }}'; }
    else document.getElementById('msg3').textContent=r.error||(r.errors&&Object.values(r.errors)[0][0])||'Could not update password.';
  }).catch(()=>document.getElementById('msg3').textContent='Network error.');
}
</script>
@endpush
