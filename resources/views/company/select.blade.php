@extends('layouts.guest')
@section('title', 'Select Company — Successworks')

@push('head')
<style>
  .wrap{max-width:820px;width:100%;padding:20px}
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px}
  .co-card{background:#fff;border:2px solid #F7F7F1;border-radius:14px;padding:24px 20px;text-align:center;cursor:pointer;transition:all .2s;text-decoration:none;color:inherit}
  .co-card:hover{border-color:#0A0A0A;box-shadow:0 10px 24px rgba(10,10,10,0.07);transform:translateY(-4px)}
  .co-icon{width:56px;height:56px;background:#F7F7F1;color:#0A0A0A;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:24px;margin:0 auto 14px}
  .co-name{font-weight:700;font-size:14.5px;color:#0A0A0A;margin-bottom:4px}
  .co-type{font-size:11.5px;color:#5B626B}
  .add-card{border-style:dashed;color:#0A0A0A}.add-card .co-icon{background:#0A0A0A;color:#fff}
  .modal-overlay{display:none;position:fixed;inset:0;background:rgba(10,10,10,.5);align-items:center;justify-content:center;z-index:200}
  .modal-overlay.open{display:flex}
</style>
@endpush

@section('content')
<div class="wrap">
  <div class="text-center mb-4">
    <h1 style="font-size:1.8rem;font-weight:800;color:#0A0A0A">Welcome, {{ $username ?: 'User' }} 👋</h1>
    <p class="text-muted small">{{ $companies->isEmpty() ? "Let's add your first company to get started" : 'Select a company to continue, or add a new one' }}</p>
  </div>

  @if(session('error'))<div class="alert alert-warning small">{{ session('error') }}</div>@endif

  <div class="grid">
    @foreach($companies as $c)
      <a href="{{ route('company.enter', $c->id) }}" class="co-card">
        <div class="co-icon"><i class="ph ph-buildings ui-ico" aria-hidden="true"></i> </div>
        <div class="co-name">{{ $c->company_name }}</div>
        <div class="co-type">{{ $c->business_type ?: 'Business' }}</div>
      </a>
    @endforeach
    <div class="co-card add-card" onclick="document.getElementById('addCoModal').classList.add('open')">
      <div class="co-icon">+</div>
      <div class="co-name">Add Company</div>
      <div class="co-type">Create a new business</div>
    </div>
  </div>

  <div class="text-center mt-4">
    <a href="#" class="small text-muted text-decoration-none" onclick="event.preventDefault();document.getElementById('lo').submit()">← Logout</a>
    <form id="lo" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
  </div>
</div>

<div class="modal-overlay" id="addCoModal">
  <div style="background:#fff;border-radius:14px;width:480px;max-width:95vw;padding:24px;">
    <h5 class="fw-bold mb-3">Add New Company</h5>
    <form action="{{ route('company.store') }}" method="POST">
      @csrf
      <div class="d-flex flex-column gap-3">
        <div><label class="small text-muted fw-semibold">Company Name *</label><input type="text" name="company_name" required class="form-control mt-1"></div>
        <div>
          <label class="small text-muted fw-semibold">Business Type</label>
          <select name="business_type" class="form-select mt-1">
            <option>Retail Shop</option><option>Textile / Manufacturing</option><option>Wholesale / Distributor</option><option>Services</option><option>Other</option>
          </select>
        </div>
        <div class="d-flex gap-2">
          <div class="flex-fill"><label class="small text-muted fw-semibold">GSTIN</label><input type="text" name="gstin" class="form-control mt-1"></div>
          <div class="flex-fill"><label class="small text-muted fw-semibold">Phone Number</label><input type="text" name="phone_number" class="form-control mt-1"></div>
        </div>
        <div><label class="small text-muted fw-semibold">Address</label><textarea name="address" rows="2" class="form-control mt-1"></textarea></div>
      </div>
      <div class="d-flex justify-content-end gap-2 mt-4">
        <button type="button" class="btn btn-light" onclick="document.getElementById('addCoModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-dark-blue">Create Company</button>
      </div>
    </form>
  </div>
</div>
@endsection
