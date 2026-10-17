@extends('layouts.guest')
@section('title', 'Choose your business - Successworks')

@php
  $cards = [
    'manufacturing' => ['Manufacturing / Retail', 'fa-industry',    'Billing, GST, stock, production and costing for shops and factories.'],
    'garage'        => ['Automobile Garage',      'fa-car-wrench',  'Job cards, workshop floor, spare parts and WhatsApp updates.'],
    'hotel'         => ['Hotel & Restaurant',     'fa-utensils',    'Orders, tables, kitchen and billing for hotels and restaurants.'],
  ];
@endphp

@section('content')
<div class="container py-5" style="max-width:980px">
  <div class="text-center mb-4">
    <h1 class="fw-bold text-dark-blue h3">What kind of business do you run?</h1>
    <p class="text-muted small">Pick one to start your free trial.</p>
  </div>
  <div class="row g-3 justify-content-center">
    @foreach($types as $type)
      @php [$label, $icon, $blurb] = $cards[$type]; @endphp
      <div class="col-md-4">
        <a href="{{ route('register.business', ['business' => $type] + $carry) }}" class="text-decoration-none">
          <div class="auth-card h-100 p-4 text-center">
            <i class="fa-solid {{ $icon }} fa-2x text-dark-blue mb-3"></i>
            <h2 class="h6 fw-bold text-dark">{{ $label }}</h2>
            <p class="small text-muted mb-0">{{ $blurb }}</p>
          </div>
        </a>
      </div>
    @endforeach
  </div>
  @if($loggedIn)
    <div class="text-center mt-4"><a href="{{ route('logout') }}" class="small text-muted text-decoration-none" onclick="event.preventDefault();document.getElementById('lo').submit()">← Logout</a></div>
    <form id="lo" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
  @endif
</div>
@endsection
