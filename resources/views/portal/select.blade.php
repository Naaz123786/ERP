@extends('layouts.guest')
@section('title', 'Successworks - Select Portal')

@push('head')
<style>
  .role-card{background:#fff;border:2px solid #C9D0D6;border-radius:16px;transition:all .4s cubic-bezier(.175,.885,.32,1.275);cursor:pointer;text-decoration:none;color:inherit;display:block}
  .role-card:hover{border-color:#0A0A0A;transform:translateY(-6px);box-shadow:0 14px 30px rgba(10,10,10,0.07)}
</style>
@endpush

@section('content')
<div class="container" style="max-width:720px">
  <div class="text-center mb-4">
    <h1 class="h3 fw-bold text-dark-blue">Choose your portal</h1>
    <p class="text-muted small">You can switch later from settings.</p>
  </div>
  <div class="row g-3">
    <div class="col-md-6">
      <a class="role-card p-4 text-center" href="{{ route('portal.select', ['type' => 'shop']) }}">
        <i class="fa-solid fa-store fa-2x text-dark-blue mb-3"></i>
        <h2 class="h5 fw-bold">Shop</h2>
        <p class="small text-muted mb-0">Retail billing, counter sales and stock.</p>
      </a>
    </div>
    <div class="col-md-6">
      <a class="role-card p-4 text-center" href="{{ route('portal.select', ['type' => 'company']) }}">
        <i class="fa-solid fa-building fa-2x text-dark-blue mb-3"></i>
        <h2 class="h5 fw-bold">Company</h2>
        <p class="small text-muted mb-0">Full ERP: production, purchase, payroll and reports.</p>
      </a>
    </div>
  </div>
</div>
@endsection
