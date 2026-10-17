@extends('layouts.app')

@section('title', 'Stock Movement Ledger — Successworks')

@push('head')
<style>
    html body .app .main { height: 100vh; display: flex; flex-direction: column; overflow: hidden !important; }
    .reports-scroll-wrapper { flex: 1 1 auto; overflow-y: auto !important; overflow-x: hidden; -webkit-overflow-scrolling: touch; }
</style>
@endpush

@section('content')
@php
    $unit = $selectedItem->unit ?? 'Pcs';
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
    $typeTone = [
        'Opening Stock'   => 'tone-stone',
        'Purchase'        => 'tone-green',
        'Sales Return'    => 'tone-blue',
        'Sale'            => 'tone-orange',
        'Purchase Return' => 'tone-red',
    ];
@endphp
<div class="reports-scroll-wrapper">
    <div class="fx-page">

        <div class="fx-head">
            <div>
                <a href="{{ route('reports') }}" class="fx-back"><i class="ph ph-arrow-left"></i> Reports</a>
                <div class="fx-head-main">
                    <span class="fx-icon"><i class="ph ph-arrows-left-right"></i></span>
                    <div>
                        <h1 class="fx-title">Stock Movement Ledger</h1>
                        <p class="fx-sub">Every unit in and out of stock — opening, purchases, sales and returns.</p>
                    </div>
                </div>
            </div>

            @if($items->isNotEmpty())
                <form method="GET" action="{{ route('stock-ledger') }}" class="fx-tools">
                    <select name="item_id" onchange="this.form.submit()" aria-label="Choose item">
                        @foreach($items as $it)
                            <option value="{{ $it->id }}" @selected($selectedItem && $selectedItem->id == $it->id)>{{ $it->item_name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if($selectedItem)
            <div class="fx-stats">
                <div class="fx-stat">
                    <span class="fx-stat-ic tone-orange"><i class="ph ph-package"></i></span>
                    <div>
                        <div class="fx-stat-lbl">Current stock</div>
                        <div class="fx-stat-val" style="{{ $totals['closing'] < 0 ? 'color:#b91c1c' : '' }}">{{ $qty($totals['closing']) }} <small style="font-size:13px;color:var(--ui-muted)">{{ $unit }}</small></div>
                        @if($selectedItem->min_stock && $totals['closing'] <= $selectedItem->min_stock)
                            <div class="fx-stat-note" style="color:#b91c1c">At or below minimum ({{ $qty($selectedItem->min_stock) }})</div>
                        @else
                            <div class="fx-stat-note">{{ $selectedItem->item_name }}</div>
                        @endif
                    </div>
                </div>
                <div class="fx-stat">
                    <span class="fx-stat-ic tone-green"><i class="ph ph-arrow-down-left"></i></span>
                    <div>
                        <div class="fx-stat-lbl">Total in</div>
                        <div class="fx-stat-val">{{ $qty($totals['in']) }}</div>
                        <div class="fx-stat-note">Opening, purchases, returns</div>
                    </div>
                </div>
                <div class="fx-stat">
                    <span class="fx-stat-ic tone-red"><i class="ph ph-arrow-up-right"></i></span>
                    <div>
                        <div class="fx-stat-lbl">Total out</div>
                        <div class="fx-stat-val">{{ $qty($totals['out']) }}</div>
                        <div class="fx-stat-note">Sales, purchase returns</div>
                    </div>
                </div>
                <div class="fx-stat">
                    <span class="fx-stat-ic tone-blue"><i class="ph ph-currency-inr"></i></span>
                    <div>
                        <div class="fx-stat-lbl">Stock value</div>
                        <div class="fx-stat-val">₹{{ number_format(max(0, $totals['closing']) * (float) ($selectedItem->purchase_price ?? 0), 0) }}</div>
                        <div class="fx-stat-note">At purchase price ₹{{ number_format((float) ($selectedItem->purchase_price ?? 0), 2) }}</div>
                    </div>
                </div>
            </div>

            <div class="fx-card">
                <div class="fx-card-head">
                    <span class="fx-card-title">Movement history</span>
                    <span class="fx-card-note">{{ $movements->count() }} {{ Str::plural('entry', $movements->count()) }}</span>
                </div>
                <div class="fx-scroll">
                    <table class="fx-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Voucher #</th>
                                <th>Party</th>
                                <th class="num">In</th>
                                <th class="num">Out</th>
                                <th class="num">Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($movements as $m)
                                <tr>
                                    <td class="muted">{{ \Illuminate\Support\Carbon::parse($m['date'])->format('d M Y') }}</td>
                                    <td><span class="fx-pill {{ $typeTone[$m['type']] ?? 'tone-stone' }}">{{ $m['type'] }}</span></td>
                                    <td class="strong">{{ $m['ref'] }}</td>
                                    <td>{{ $m['party'] ?? '—' }}</td>
                                    <td class="num" style="color:#15803d">{{ $m['in'] > 0 ? '+' . $qty($m['in']) : '' }}</td>
                                    <td class="num" style="color:#b91c1c">{{ $m['out'] > 0 ? '−' . $qty($m['out']) : '' }}</td>
                                    <td class="num strong">{{ $qty($m['balance']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">Closing balance</td>
                                <td class="num" style="color:#15803d">+{{ $qty($totals['in']) }}</td>
                                <td class="num" style="color:#b91c1c">−{{ $qty($totals['out']) }}</td>
                                <td class="num">{{ $qty($totals['closing']) }} {{ $unit }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @else
            <div class="fx-card">
                <div class="fx-empty">
                    <i class="ph ph-package"></i>
                    <strong>No items yet</strong>
                    Add an item to start tracking its stock movements.
                    <div style="margin-top:14px"><a href="{{ url('items') }}" class="btn btn-blue">Go to Items</a></div>
                </div>
            </div>
        @endif

    </div>
</div>
@endsection
