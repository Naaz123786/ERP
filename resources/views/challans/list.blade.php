@extends('layouts.app')

@section('title', 'Delivery Challans — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-truck" style="color: #0A0A0A;"></i> Delivery Challans
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('delivery-challan-new') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #C7FF2E; color: #0A0A0A; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: 800; box-shadow: 0 2px 8px rgba(10,10,10,0.15);">
        <i class="ph ph-plus"></i> New Delivery Challan
    </a>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
    }

    .reports-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .report-container {
        padding: 24px 28px 100px;
        max-width: 1100px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .rep-card {
        background: #fff;
        border: 1px solid var(--border, #F7F7F1);
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(10,10,10,0.03);
        overflow: hidden;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Delivery Challans</h1>
                <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Manage goods dispatch and delivery challans.</p>
            </div>
            <a href="{{ route('delivery-challan-new') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; background: #C7FF2E; color: #0A0A0A; border-radius: 8px; text-decoration: none; font-size: 13.5px; font-weight: 800; box-shadow: 0 2px 8px rgba(10,10,10,0.15);">
                <i class="ph ph-plus"></i> New Delivery Challan
            </a>
        </div>

        <div class="rep-card">
            <table style="width: 100%; border-collapse: collapse; font-size: 13.5px; text-align: left;">
                <thead>
                    <tr style="background: #F7F7F1; border-bottom: 1px solid #F7F7F1; color: #5B626B; font-weight: 700; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="padding: 14px 18px;">Date</th>
                        <th style="padding: 14px 18px;">Challan #</th>
                        <th style="padding: 14px 18px;">Party</th>
                        <th style="padding: 14px 18px; text-align: right;">Total Amount (₹)</th>
                        <th style="padding: 14px 18px; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($challans as $ch)
                        <tr style="border-bottom: 1px solid #F7F7F1;">
                            <td style="padding: 14px 18px; color: #5B626B;">{{ $ch->invoice_date ? \Carbon\Carbon::parse($ch->invoice_date)->format('d M Y') : '—' }}</td>
                            <td style="padding: 14px 18px; font-weight: 700; color: #0A0A0A;">{{ $ch->challan_no }}</td>
                            <td style="padding: 14px 18px; color: #5B626B; font-weight: 600;">{{ $ch->party->party_name ?? '—' }}</td>
                            <td style="padding: 14px 18px; text-align: right; font-weight: 800; color: #0A0A0A;">₹{{ number_format($ch->total_amount, 2) }}</td>
                            <td style="padding: 14px 18px; text-align: center;">
                                <a href="{{ route('delivery-challan-new', ['id' => $ch->id]) }}" style="color: #0A0A0A; text-decoration: none; font-weight: 700;">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding: 48px; text-align: center; color: #5B626B;">
                                <i class="ph ph-truck" style="font-size: 42px; display: block; margin-bottom: 8px; color: #C9D0D6;"></i>
                                No delivery challans found. Click <strong>"New Delivery Challan"</strong> to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            @if($challans->hasPages())
                <div style="padding: 14px 18px; border-top: 1px solid #F7F7F1;">
                    {{ $challans->links() }}
                </div>
            @endif
        </div>

    </div>
</div>
@endsection
