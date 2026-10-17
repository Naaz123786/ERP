@extends(auth()->check() && session()->has('company_id') ? 'layouts.app' : 'layouts.guest')
@section('title', 'Not migrated yet')
@section('topbar-title', 'Not migrated yet')

@section('content')
<div class="container py-5" style="max-width:640px">
  <div class="p-4 bg-white border rounded-3 text-center">
    <div style="font-size:42px"><i class="ph ph-barricade ui-ico" aria-hidden="true"></i> </div>
    <h1 class="h5 fw-bold mt-2">This page hasn't been converted to Laravel yet</h1>
    <p class="text-muted small mb-3">Legacy file: <code>{{ $legacy }}</code><br>See <code>MIGRATION_MAP.md</code> for the conversion status of every page.</p>
    <a href="{{ route('dashboard') }}" class="btn btn-dark-blue">Back to dashboard</a>
  </div>
</div>
@endsection
