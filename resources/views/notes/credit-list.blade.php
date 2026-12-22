@extends('layouts.app', ['activePage' => 'sales'])

@section('title', 'Credit Notes — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-receipt" style="color: #0A0A0A;"></i> Credit Notes (Sales Return)
    </div>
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
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

    @if(session('success'))
        <div style="background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 12px 16px; border-radius: 8px; font-size: 13.5px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
            <i class="ph ph-check-circle" style="font-size: 18px;"></i>
            {{ session('success') }}
        </div>
    @endif

    <!-- Header Actions -->
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 20px;">
        <div>
            <h1 style="font-size: 22px; font-weight: 800; color: #0A0A0A; margin: 0;">Credit Notes (Sales Returns)</h1>
            <p style="font-size: 13px; color: #5B626B; margin: 2px 0 0;">Manage customer returns, credit notes issued against sales invoices, and customer credit adjustments.</p>
        </div>

        <div>
            <a href="{{ route('credit-note-new') }}" style="padding: 9px 18px; background: #C7FF2E; color: #0A0A0A; border-radius: 8px; font-weight: 700; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(10,10,10,0.12);">
                <i class="ph ph-plus-circle"></i> + Add Credit Note
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="background: #fff; border: 1px solid #F7F7F1; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px;">
        <form method="GET" action="{{ route('credit-notes-list') }}" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search note #, invoice #, or customer name..." style="padding: 8px 14px; border: 1px solid #C9D0D6; border-radius: 8px; font-size: 13px; min-width: 280px;">
            <button type="submit" style="padding: 8px 14px; background: #F7F7F1; color: #5B626B; border: 1px solid #C9D0D6; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer;">
                Search
            </button>
            @if(!empty($search))
                <a href="{{ route('credit-notes-list') }}" style="font-size: 12.5px; color: #ef4444; text-decoration: none; font-weight: 600;">Clear</a>
            @endif
        </form>
    </div>

    <!-- Table -->
    <div style="background:#fff; border:1px solid #F7F7F1; border-radius:12px; overflow:hidden; box-shadow:0 1px 3px rgba(10,10,10,0.03);">
        <table style="width:100%; border-collapse:collapse; font-size:13px; text-align:left;">
            <thead>
                <tr style="background:#F7F7F1; border-bottom:1px solid #F7F7F1; color:#5B626B; font-weight:700; font-size:11.5px; text-transform:uppercase;">
                    <th style="padding:12px 16px; width:40px;">#</th>
                    <th style="padding:12px 16px;">Date</th>
                    <th style="padding:12px 16px;">Credit Note #</th>
                    <th style="padding:12px 16px;">Customer / Party</th>
                    <th style="padding:12px 16px;">Ref Invoice #</th>
                    <th style="padding:12px 16px; text-align:right;">Amount (₹)</th>
                    <th style="padding:12px 16px; text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notes as $index => $n)
                    @php
                        $noteDate = $n->return_date ?? $n->invoice_date ?? $n->created_at;
                        $noteNumber = $n->return_no ?? $n->invoice_number ?? ('CN-' . $n->id);
                    @endphp
                    <tr style="border-bottom:1px solid #F7F7F1;">
                        <td style="padding:12px 16px; color:#5B626B; font-weight:600;">{{ $index + 1 }}</td>
                        <td style="padding:12px 16px; color:#5B626B;">{{ $noteDate ? \Carbon\Carbon::parse($noteDate)->format('d M Y') : '—' }}</td>
                        <td style="padding:12px 16px; font-weight:700; color:#0A0A0A;">{{ $noteNumber }}</td>
                        <td style="padding:12px 16px; color:#5B626B; font-weight:600;">{{ $n->party->party_name ?? '—' }}</td>
                        <td style="padding:12px 16px; font-family:monospace; color:#5B626B;">{{ $n->invoice_number ?: '—' }}</td>
                        <td style="padding:12px 16px; text-align:right; font-weight:700; color:#0A0A0A;">₹{{ number_format($n->total_amount, 2) }}</td>
                        <td style="padding:12px 16px; text-align:right;">
                            <a href="{{ route('credit-note-new', ['id' => $n->id]) }}" style="padding:4px 10px; background:#F7F7F1; color:#5B626B; border:1px solid #C9D0D6; border-radius:6px; font-size:12px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                                <i class="ph ph-pencil"></i> Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:48px; text-align:center; color:#5B626B;">
                            <i class="ph ph-receipt" style="font-size:36px; display:block; margin-bottom:8px;"></i>
                            No credit notes recorded yet. Click "+ Add Credit Note" to record your first sales return.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:16px;">
        {{ $notes->links() }}
    </div>
    </div>
</div>
@endsection
