@extends('layouts.guest')
@section('title', 'Successworks - Register')

@section('content')
<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
      <div class="auth-card text-center p-4">
        <i class="fa-solid fa-user-plus fa-3x text-dark-blue mb-3"></i>
        <h4 class="fw-bold text-dark mb-4">Create Account</h4>

        @if($errors->any())
          <div class="alert alert-danger py-2 small text-start">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('register.store') }}" method="POST">
          @csrf
          <input type="hidden" name="referral_code" value="{{ old('referral_code', $ref) }}">
          <input type="hidden" name="acquisition_source" value="{{ old('acquisition_source', $source) }}">

          <input type="hidden" name="business_type" value="manufacturing">
          <div class="mb-3 text-start"><input type="text" name="username" value="{{ old('username') }}" class="form-control" placeholder="Your Name" required></div>
          <div class="mb-3 text-start"><input type="text" name="mobile" value="{{ old('mobile') }}" class="form-control" placeholder="Mobile Number" inputmode="numeric" required></div>
          <div class="mb-3 text-start">
            <div class="input-group">
              <input type="password" id="regPassword" name="password" class="form-control border-end-0" placeholder="Password (min 6 characters)" minlength="6" required>
              <span class="input-group-text bg-white border-start-0" style="cursor:pointer;" onclick="pwToggle('regPassword', this)">
                <i class="fa-solid fa-eye text-muted" aria-hidden="true"></i>
              </span>
            </div>
          </div>
          <div class="mb-3 text-start">
            <select name="security_question" class="form-select" required>
              <option value="">Select Security Question</option>
              @foreach(['What is your favorite color?', 'What was your first school?', "What is your mother's name?"] as $q)
                <option value="{{ $q }}" @selected(old('security_question') === $q)>{{ $q }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-4 text-start"><input type="text" name="security_answer" value="{{ old('security_answer') }}" class="form-control" placeholder="Your Answer" required></div>

          <button type="submit" class="btn btn-dark-blue w-100 py-2 mb-3">Register</button>
        </form>

        <p class="small text-muted mb-0">Already have an account? <a href="{{ route('login') }}" class="text-decoration-none fw-bold text-dark-blue">Login Here</a></p>
      </div>
    </div>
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
</script>
@endpush
