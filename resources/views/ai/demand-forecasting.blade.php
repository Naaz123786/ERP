@extends('layouts.app')

@section('title', 'AI Demand Forecasting — Successworks')

@push('head')
<style>
    html body .app .main { height: 100vh; display: flex; flex-direction: column; overflow: hidden !important; }
    .reports-scroll-wrapper { flex: 1 1 auto; overflow-y: auto !important; overflow-x: hidden; -webkit-overflow-scrolling: touch; }
</style>
@endpush

@section('content')
@php
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 1), '0'), '.');
    $statusMeta = [
        'out'      => ['Out of stock', 'tone-red'],
        'reorder'  => ['Reorder now', 'tone-red'],
        'watch'    => ['Running low', 'tone-amber'],
        'healthy'  => ['Healthy', 'tone-green'],
        'no_sales' => ['No recent sales', 'tone-stone'],
        'empty'    => ['No stock', 'tone-stone'],
    ];
@endphp
<div class="reports-scroll-wrapper">
    <div class="fx-page">

        <div class="fx-head">
            <div class="fx-head-main">
                <span class="fx-icon"><i class="ph ph-chart-line-up"></i></span>
                <div>
                    <h1 class="fx-title">AI Demand Forecasting &amp; Reorder</h1>
                    <p class="fx-sub">Based on your last 90 days of sales — what will run out, and how much to reorder.</p>
                </div>
            </div>
        </div>

        <div class="fx-stats">
            <div class="fx-stat">
                <span class="fx-stat-ic tone-red"><i class="ph ph-warning-circle"></i></span>
                <div>
                    <div class="fx-stat-lbl">Reorder now</div>
                    <div class="fx-stat-val">{{ $summary['reorder'] }}</div>
                    <div class="fx-stat-note">Out of stock or under 15 days left</div>
                </div>
            </div>
            <div class="fx-stat">
                <span class="fx-stat-ic tone-amber"><i class="ph ph-hourglass-medium"></i></span>
                <div>
                    <div class="fx-stat-lbl">Running low</div>
                    <div class="fx-stat-val">{{ $summary['watch'] }}</div>
                    <div class="fx-stat-note">15–30 days of stock left</div>
                </div>
            </div>
            <div class="fx-stat">
                <span class="fx-stat-ic tone-orange"><i class="ph ph-package"></i></span>
                <div>
                    <div class="fx-stat-lbl">Items tracked</div>
                    <div class="fx-stat-val">{{ $summary['items'] }}</div>
                    <div class="fx-stat-note">All inventory items</div>
                </div>
            </div>
            <div class="fx-stat">
                <span class="fx-stat-ic tone-blue"><i class="ph ph-currency-inr"></i></span>
                <div>
                    <div class="fx-stat-lbl">Stock value</div>
                    <div class="fx-stat-val">₹{{ number_format($summary['stock_value'], 0) }}</div>
                    <div class="fx-stat-note">At purchase price</div>
                </div>
            </div>
        </div>

        <div class="fx-card">
            <div class="fx-card-head">
                <span class="fx-card-title">Reorder recommendations</span>
                <span class="fx-card-note">Most urgent first · targets 45 days of stock</span>
            </div>
            @if($forecast->isEmpty())
                <div class="fx-empty">
                    <i class="ph ph-chart-line-up"></i>
                    <strong>Nothing to forecast yet</strong>
                    Add items and record a few sales — forecasts appear automatically.
                </div>
            @else
                <div class="fx-scroll">
                    <table class="fx-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th class="num">In stock</th>
                                <th class="num">Sold (90 days)</th>
                                <th class="num">Avg / month</th>
                                <th>Stock lasts</th>
                                <th class="num">Reorder qty</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($forecast as $row)
                                @php
                                    $unit = $row['item']->unit ?? 'Pcs';
                                    $cover = $row['days_cover'];
                                    $pct = $cover === null ? 0 : min(100, $cover / 60 * 100);
                                    $barColor = $cover === null ? '#d6d3d1' : ($cover < 15 ? '#dc2626' : ($cover < 30 ? '#d97706' : '#16a34a'));
                                    [$label, $tone] = $statusMeta[$row['status']];
                                @endphp
                                <tr>
                                    <td>
                                        <div class="strong">{{ $row['item']->item_name }}</div>
                                        @if($row['item']->item_code)<div class="muted">{{ $row['item']->item_code }}</div>@endif
                                    </td>
                                    <td class="num strong" style="{{ $row['stock'] < 0 ? 'color:#b91c1c' : '' }}">{{ $qty($row['stock']) }} <span class="muted">{{ $unit }}</span></td>
                                    <td class="num">{{ $qty($row['sold_90d']) }}</td>
                                    <td class="num">{{ $qty($row['monthly_rate']) }}</td>
                                    <td style="min-width:150px">
                                        @if($cover === null)
                                            <span class="muted">—</span>
                                        @else
                                            <div style="display:flex;align-items:center;gap:8px">
                                                <div class="fx-bar" style="flex:1"><span style="width:{{ $pct }}%;background:{{ $barColor }}"></span></div>
                                                <span class="muted" style="white-space:nowrap">{{ $cover >= 365 ? '1 yr+' : round($cover) . ' days' }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="num strong" style="color:{{ $row['reorder_qty'] > 0 ? 'var(--ui-accent)' : 'var(--ui-muted)' }}">
                                        {{ $row['reorder_qty'] > 0 ? $qty($row['reorder_qty']) . ' ' . $unit : '—' }}
                                    </td>
                                    <td><span class="fx-pill {{ $tone }}">{{ $label }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <p class="fx-help"><i class="ph ph-info"></i> Stock = opening + purchases − sales ± returns. Reorder qty brings each item up to 45 days of cover at its recent sales rate.</p>

    </div>
</div>
@endsection
