@extends('layouts.app')
@section('title', 'Cash & Bank – Successworks')
@section('topbar-title') Cash & Bank Overview @endsection

@section('content')
<div style="padding:20px;max-width:1000px;">

    {{-- Stats Cards --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:24px;">
        <div style="background:#fff;border:1px solid #F7F7F1;border-radius:10px;padding:20px;box-shadow:0 1px 3px rgba(10,10,10,0.03);">
            <div style="font-size:12px;font-weight:600;color:#5B626B;text-transform:uppercase;margin-bottom:6px;">Net Cash Balance</div>
            <div style="font-size:24px;font-weight:700;color:{{ $cashBalance >= 0 ? '#059669' : '#dc2626' }};">
                ₹{{ number_format($cashBalance, 2) }}
            </div>
        </div>

        <div style="background:#fff;border:1px solid #F7F7F1;border-radius:10px;padding:20px;box-shadow:0 1px 3px rgba(10,10,10,0.03);">
            <div style="font-size:12px;font-weight:600;color:#5B626B;text-transform:uppercase;margin-bottom:6px;">Total Payments In</div>
            <div style="font-size:24px;font-weight:700;color:#059669;">
                ₹{{ number_format($paymentIns, 2) }}
            </div>
        </div>

        <div style="background:#fff;border:1px solid #F7F7F1;border-radius:10px;padding:20px;box-shadow:0 1px 3px rgba(10,10,10,0.03);">
            <div style="font-size:12px;font-weight:600;color:#5B626B;text-transform:uppercase;margin-bottom:6px;">Total Payments Out</div>
            <div style="font-size:24px;font-weight:700;color:#dc2626;">
                ₹{{ number_format($paymentOuts, 2) }}
            </div>
        </div>

        <div style="background:#fff;border:1px solid #F7F7F1;border-radius:10px;padding:20px;box-shadow:0 1px 3px rgba(10,10,10,0.03);">
            <div style="font-size:12px;font-weight:600;color:#5B626B;text-transform:uppercase;margin-bottom:6px;">Total Expenses</div>
            <div style="font-size:24px;font-weight:700;color:#0A0A0A;">
                ₹{{ number_format($expenses, 2) }}
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <div style="display:flex;gap:12px;margin-bottom:24px;">
        <a href="{{ route('payments-in-list') }}" style="padding:10px 18px;background:#ecfdf5;color:#059669;border:1px solid #a7f3d0;border-radius:8px;font-size:14px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;">
            <i class="bi bi-arrow-down-left-circle"></i> View Payments Received
        </a>
        <a href="{{ route('payment-out-list') }}" style="padding:10px 18px;background:#F7F7F1;color:#dc2626;border:1px solid #fecaca;border-radius:8px;font-size:14px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:8px;">
            <i class="bi bi-arrow-up-right-circle"></i> View Payments Sent
        </a>
    </div>

</div>
@endsection
