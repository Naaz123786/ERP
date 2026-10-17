@extends('layouts.app')

@section('title', 'Production Log & Register — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-factory" style="color: #2563eb;"></i>
        <span>Production</span>
        @if(!empty($dropdownOptions))
            <span style="color: #cbd5e1; font-weight: 400;">/</span>
            <select onchange="window.location.href='{{ route('production-list') }}?department_id=' + this.value" style="font-size: 13.5px; font-weight: 700; color: #0f172a; border: 1.5px solid #cbd5e1; border-radius: 8px; padding: 5px 10px; background: #fff; cursor: pointer; outline: none;">
                @foreach($dropdownOptions as $opt)
                    <option value="{{ $opt['value'] }}" {{ $opt['value'] === $preselectVal ? 'selected' : '' }}>{{ $opt['name'] }}</option>
                @endforeach
            </select>
        @endif
    </div>
@endsection

@section('topbar-actions')
    @if(!empty($dropdownOptions))
        <a href="{{ route('production-new', ['department_id' => $selectedOpt['real_id'] ?? '']) }}" class="btn-topbar-add">
            <i class="ph-bold ph-plus-circle"></i> Add Production
        </a>
    @endif
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
        background: #f8fafc;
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

    .prod-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .prod-container {
            padding: 14px 14px 110px !important;
        }
    }

    .desktop-back-nav {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        text-decoration: none;
        margin-bottom: 8px;
        transition: color 0.15s;
    }
    .desktop-back-nav:hover {
        color: #2563eb;
    }

    .prod-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 22px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .prod-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.4px;
    }
    .prod-top-strip p {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0;
    }

    .btn-topbar-add {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        background: #2563eb;
        color: #ffffff;
        border-radius: 9px;
        border: none;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        transition: all 0.15s ease;
    }
    .btn-topbar-add:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
    }

    /* KPI Grid */
    .stat-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 22px;
    }
    @media (max-width: 600px) {
        .stat-row {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }

    .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .stat-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .stat-label {
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .stat-value {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
        letter-spacing: -0.5px;
    }
    .stat-value.val-red {
        color: #ef4444;
    }

    /* Table Container */
    .table-responsive-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
    }
    .prod-card-header {
        padding: 16px 20px;
        background: #ffffff;
        border-bottom: 1px solid #edf2f7;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .prod-card-title {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .tbl th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
        white-space: nowrap;
    }
    .tbl td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        color: #0f172a;
        font-weight: 500;
        vertical-align: middle;
        white-space: nowrap;
    }
    .tbl tr:hover td {
        background: #f8fbff;
    }
    .align-right {
        text-align: right !important;
    }

    /* Mobile Cards Feed (Hidden on Desktop) */
    .prod-mobile-feed {
        display: none;
    }
    .prod-desktop-wrap {
        display: block;
    }

    @media (max-width: 768px) {
        .prod-desktop-wrap {
            display: none;
        }
        .prod-mobile-feed {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .prod-card-mobile {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        }
        .prod-card-mobile-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }
        .prod-card-mobile-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 14px 0;
            padding: 12px;
            background: #f8fafc;
            border-radius: 10px;
            border: 1px solid #edf2f7;
        }
        .prod-card-mobile-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            padding-top: 10px;
            border-top: 1px solid #f1f5f9;
        }
        .prod-card-mobile-actions a, .prod-card-mobile-actions button {
            height: 40px;
            font-size: 13px;
        }
    }

    /* Floating Action Button (FAB) on Mobile */
    .prod-mobile-fab {
        display: none;
        position: fixed;
        bottom: 74px;
        right: 18px;
        z-index: 100;
        background: #2563eb;
        color: #fff;
        width: 54px;
        height: 54px;
        border-radius: 50%;
        box-shadow: 0 6px 20px rgba(37, 99, 235, 0.4);
        align-items: center;
        justify-content: center;
        font-size: 24px;
        border: none;
        cursor: pointer;
    }
    @media (max-width: 768px) {
        .prod-mobile-fab {
            display: flex;
        }
    }

    .am-wrap {
        position: relative;
        display: inline-block;
    }
    .am-trigger {
        background: none;
        border: none;
        font-size: 20px;
        font-weight: 700;
        cursor: pointer;
        color: #94a3b8;
        padding: 4px 8px;
        border-radius: 6px;
    }
    .am-trigger:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .am-dropdown {
        display: none;
        position: absolute;
        right: 0;
        top: 30px;
        min-width: 160px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,.15);
        z-index: 9999;
        overflow: hidden;
    }
    .am-dropdown.am-open {
        display: block;
    }
    .am-item {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 10px 14px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        background: none;
        border: none;
        text-decoration: none;
        cursor: pointer;
        text-align: left;
        box-sizing: border-box;
    }
    .am-item:hover {
        background: #f8fafc;
        color: #2563eb;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="prod-container">

        @if(session('success'))
            <div style="background: #f0fdf4; border: 1px solid #86efac; color: #15803d; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-fill ph-check-circle" style="font-size: 20px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Desktop Back Navigation & Top Header --}}
        <div class="prod-top-strip">
            <div>
                <a href="{{ route('module.hub', 'production') }}" class="desktop-back-nav">
                    <i class="ph-bold ph-arrow-left"></i> Production Hub
                </a>
                <h1>Production Log &amp; Manufacturing Register</h1>
                <p>Track production runs, finished good output, waste quantities, and conversions to sales.</p>
            </div>

            @if(!empty($dropdownOptions))
                <a href="{{ route('production-new', ['department_id' => $selectedOpt['real_id'] ?? '']) }}" class="btn-topbar-add">
                    <i class="ph-bold ph-plus-circle"></i> + Add Production
                </a>
            @endif
        </div>

        @if(empty($dropdownOptions))
            <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 60px 20px; text-align: center; color: #64748b; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);">
                <i class="ph-duotone ph-factory" style="font-size: 50px; color: #2563eb; display: block; margin-bottom: 12px;"></i>
                <h3 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0 0 6px;">No departments or products yet</h3>
                <p style="font-size: 13.5px; margin: 0 0 20px;">Add a manufacturing department or create a BOM costing formulation first.</p>
                <a href="{{ route('product-costing') }}" class="btn-topbar-add">+ Create Costing</a>
            </div>
        @else
            {{-- Summary KPI Cards --}}
            <div class="stat-row">
                <div class="stat-card">
                    <div class="stat-icon-wrap" style="background: #eff6ff; color: #2563eb;">
                        <i class="ph-duotone ph-gear-six"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Output Produced</div>
                        <div class="stat-value">{{ number_format($totalQty, 2) }}</div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon-wrap" style="background: #fff1f2; color: #ef4444;">
                        <i class="ph-duotone ph-warning-circle"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Damaged / Scrap</div>
                        <div class="stat-value val-red">{{ number_format($totalDamageQty, 2) }}</div>
                    </div>
                </div>
            </div>

            {{-- Desktop Table View --}}
            <div class="prod-desktop-wrap table-responsive-card">
                <div class="prod-card-header">
                    <div class="prod-card-title">
                        <i class="ph-bold ph-list-dashes" style="color: #2563eb;"></i>
                        <span>Production Batches</span>
                    </div>
                    <span style="font-size: 12.5px; color: #64748b; font-weight: 600;">Showing active production entries</span>
                </div>

                @if($productions->isEmpty())
                    <div style="padding: 56px 20px; text-align: center; color: #94a3b8; font-size: 14px;">
                        <i class="ph-duotone ph-factory" style="font-size: 40px; display: block; margin-bottom: 10px; color: #cbd5e1;"></i>
                        No production entries recorded yet for this department/product.
                    </div>
                @else
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th style="width: 36px;"><input type="checkbox"></th>
                                <th>DATE</th>
                                <th>PRODUCTION NO.</th>
                                <th>PARTY / CLIENT</th>
                                <th class="align-right">TOTAL QTY</th>
                                <th class="align-right">TOTAL AMOUNT</th>
                                <th class="align-right">DAMAGE QTY</th>
                                <th class="align-right">DAMAGE AMOUNT</th>
                                <th style="text-align: right; width: 220px;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($productions as $p)
                            <tr onclick="window.location.href='{{ route('production-new', ['id' => $p->id]) }}'" style="cursor: pointer;">
                                <td onclick="event.stopPropagation();"><input type="checkbox"></td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div style="width: 28px; height: 28px; background: #eff6ff; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 13px; color: #2563eb; flex-shrink: 0;">
                                            <i class="ph-bold ph-factory"></i> 
                                        </div>
                                        <span style="font-weight: 600;">{{ \Carbon\Carbon::parse($p->production_date ?: $p->entry_date)->format('d/m/Y') }}</span>
                                    </div>
                                </td>
                                <td style="font-weight: 800; color: #0f172a;">{{ $p->production_no ?: $p->entry_number }}</td>
                                <td style="color: #334155; font-weight: 600;">{{ $p->party?->party_name ?? '—' }}</td>
                                <td class="align-right" style="font-weight: 800; color: #0f172a;">{{ number_format($p->total_qty ?: 0, 2) }}</td>
                                <td class="align-right" style="font-weight: 800; color: #2563eb;">₹{{ number_format($p->total_amount ?: 0, 2) }}</td>
                                <td class="align-right" style="font-weight: 700; color: {{ ($p->total_damage_qty ?: 0) > 0 ? '#ef4444' : '#64748b' }};">{{ number_format($p->total_damage_qty ?: 0, 2) }}</td>
                                <td class="align-right" style="font-weight: 700; color: {{ ($p->total_damage_amount ?: 0) > 0 ? '#ef4444' : '#64748b' }};">₹{{ number_format($p->total_damage_amount ?: 0, 2) }}</td>
                                <td style="text-align: right;" onclick="event.stopPropagation();">
                                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                        @if($p->status === 'converted')
                                            <span style="background: #f1f5f9; color: #94a3b8; border: 1px solid #cbd5e1; padding: 4px 10px; border-radius: 6px; font-size: 11.5px; font-weight: 700;">
                                                ✓ Converted
                                            </span>
                                        @else
                                            <a href="{{ route('sale-invoice-new', ['from_production' => $p->id]) }}" style="padding: 5px 12px; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; border-radius: 6px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="ph-bold ph-shopping-bag"></i> To Sale
                                            </a>
                                        @endif

                                        <div class="am-wrap">
                                            <button type="button" class="am-trigger" onclick="toggleMenu(this)">⋮</button>
                                            <div class="am-dropdown">
                                                <a class="am-item" href="{{ route('production-new', ['id' => $p->id]) }}"><i class="ph-bold ph-pencil-simple"></i> View / Edit</a>
                                                <form action="{{ route('production.delete', $p->id) }}" method="POST" onsubmit="return confirm('Delete this production entry?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="am-item" style="color: #ef4444; width: 100%;"><i class="ph-bold ph-trash"></i> Delete</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if($productions->hasPages())
                    <div style="padding: 14px 18px; border-top: 1px solid #e2e8f0;">
                        {{ $productions->links() }}
                    </div>
                @endif
            </div>

            {{-- Mobile Cards Feed --}}
            <div class="prod-mobile-feed">
                @forelse($productions as $p)
                <div class="prod-card-mobile" onclick="window.location.href='{{ route('production-new', ['id' => $p->id]) }}'">
                    <div class="prod-card-mobile-top">
                        <div>
                            <div style="font-size: 15px; font-weight: 800; color: #0f172a;">{{ $p->production_no ?: $p->entry_number }}</div>
                            <div style="font-size: 12px; color: #64748b; margin-top: 2px;">
                                <i class="ph-bold ph-calendar"></i> {{ \Carbon\Carbon::parse($p->production_date ?: $p->entry_date)->format('d M Y') }}
                            </div>
                        </div>
                        @if($p->status === 'converted')
                            <span style="background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 700;">
                                ✓ Converted
                            </span>
                        @else
                            <span style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 700;">
                                Active Run
                            </span>
                        @endif
                    </div>

                    <div class="prod-card-mobile-info">
                        <div>
                            <div style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">Total Produced</div>
                            <div style="font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 2px;">{{ number_format($p->total_qty ?: 0, 2) }}</div>
                        </div>
                        <div>
                            <div style="font-size: 10.5px; font-weight: 800; color: #64748b; text-transform: uppercase;">Total Amount</div>
                            <div style="font-size: 14px; font-weight: 800; color: #2563eb; margin-top: 2px;">₹{{ number_format($p->total_amount ?: 0, 2) }}</div>
                        </div>
                        @if(($p->total_damage_qty ?: 0) > 0)
                        <div style="grid-column: span 2; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 6px; padding: 6px 10px; color: #e11d48; font-size: 11.5px; font-weight: 700;">
                            Damaged: {{ number_format($p->total_damage_qty, 2) }} (₹{{ number_format($p->total_damage_amount ?: 0, 2) }})
                        </div>
                        @endif
                    </div>

                    <div class="prod-card-mobile-actions" onclick="event.stopPropagation();">
                        @if($p->status !== 'converted')
                            <a href="{{ route('sale-invoice-new', ['from_production' => $p->id]) }}" style="padding: 8px; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; border-radius: 8px; font-size: 12.5px; font-weight: 700; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 4px;">
                                <i class="ph-bold ph-shopping-bag"></i> To Sale
                            </a>
                        @endif
                        <a href="{{ route('production-new', ['id' => $p->id]) }}" style="padding: 8px; background: #f8fafc; color: #334155; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 12.5px; font-weight: 700; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 4px;">
                            <i class="ph-bold ph-pencil-simple"></i> Edit
                        </a>
                    </div>
                </div>
                @empty
                <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 40px 20px; text-align: center; color: #94a3b8;">
                    No production entries recorded yet.
                </div>
                @endforelse
            </div>
        @endif

    </div>
</div>

{{-- Mobile Floating Action Button --}}
@if(!empty($dropdownOptions))
    <button type="button" class="prod-mobile-fab" onclick="window.location.href='{{ route('production-new', ['department_id' => $selectedOpt['real_id'] ?? '']) }}'" title="Add Production">
        <i class="ph-bold ph-plus"></i>
    </button>
@endif

<script>
    function toggleMenu(btn) {
        const dd = btn.nextElementSibling;
        if (!dd) return;
        const isOpen = dd.classList.contains('am-open');
        document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open'));
        if (!isOpen) {
            dd.classList.add('am-open');
        }
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.am-wrap')) {
            document.querySelectorAll('.am-dropdown.am-open').forEach(d => d.classList.remove('am-open'));
        }
    });
</script>
@endsection
