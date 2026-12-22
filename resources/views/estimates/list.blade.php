@extends('layouts.app')
@section('title', 'Estimates & Quotations – Successworks')
@section('topbar-title') Estimates & Quotations @endsection
@section('topbar-actions')
    <a href="{{ route('estimate-new') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:#C7FF2E;color:#0A0A0A;border-radius:6px;text-decoration:none;font-size:13px;font-weight:500;">
        <i class="bi bi-plus-lg"></i> Create Estimate
    </a>
@endsection

@section('content')
<div style="padding: 20px 20px 110px; max-width: 1200px; margin: 0 auto; width: 100%; box-sizing: border-box;">
    {{-- Desktop Back Navigation --}}
    <a href="{{ url('hub/sales') }}" class="desktop-back-nav" style="text-decoration: none; font-size: 13px; font-weight: 700; color: #5B626B; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 14px;">
        <i class="ph-bold ph-arrow-left"></i> Back to Sales
    </a>

    <div style="background:#fff;border:1px solid #F7F7F1;border-radius:14px;overflow-x:auto;-webkit-overflow-scrolling:touch;box-shadow:0 1px 3px rgba(10,10,10,0.03);width:100%;box-sizing:border-box;">
        <table style="width:100%;min-width:600px;border-collapse:collapse;font-size:13px;text-align:left;">
            <thead>
                <tr style="background:#F7F7F1;border-bottom:1.5px solid #F7F7F1;color:#5B626B;font-weight:700;font-size:11.5px;text-transform:uppercase;letter-spacing:0.5px;">
                    <th style="padding:14px 18px;">Date</th>
                    <th style="padding:14px 18px;">Estimate #</th>
                    <th style="padding:14px 18px;">Party</th>
                    <th style="padding:14px 18px;text-align:right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($estimates as $est)
                    <tr style="border-bottom:1px solid #F7F7F1;">
                        <td style="padding:14px 18px;color:#5B626B;">{{ \Carbon\Carbon::parse($est->estimate_date)->format('d M Y') }}</td>
                        <td style="padding:14px 18px;font-weight:700;color:#0A0A0A;">{{ $est->estimate_number }}</td>
                        <td style="padding:14px 18px;color:#5B626B;">{{ $est->party->party_name ?? '—' }}</td>
                        <td style="padding:14px 18px;text-align:right;font-weight:800;color:#0A0A0A;">₹{{ number_format($est->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="padding:48px 20px;text-align:center;color:#5B626B;">
                            <i class="ph-bold ph-file-text" style="font-size:36px;display:block;margin-bottom:10px;color:#C9D0D6;"></i>
                            No estimates or quotations created yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
