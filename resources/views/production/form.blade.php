@extends('layouts.app', ['activePage' => 'production'])

@section('title', ($production ? 'Edit Production Entry' : 'New Production Entry') . ' — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0A0A0A; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-factory" style="color: #0A0A0A;"></i>
        <span>{{ $production ? 'Edit Production Entry' : 'New Production Entry' }}</span>
    </div>
@endsection

@section('topbar-actions')
    <a href="{{ route('production-list') }}" class="btn-topbar-back">
        <i class="ph-bold ph-arrow-left"></i> Back to Production
    </a>
@endsection

@push('head')
<style>
    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
        background: #F7F7F1;
    }

    .reports-scroll-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 24px 20px 120px !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .reports-scroll-wrapper {
            padding: 14px 14px 110px !important;
        }
    }

    .desktop-back-nav {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #5B626B;
        text-decoration: none;
        margin-bottom: 12px;
        transition: color 0.15s;
    }
    .desktop-back-nav:hover {
        color: #0A0A0A;
    }

    .btn-topbar-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #ffffff;
        color: #5B626B;
        border: 1px solid #C9D0D6;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-topbar-back:hover {
        background: #F7F7F1;
        color: #0A0A0A;
    }

    .form-container {
        max-width: 980px;
        margin: 0 auto;
    }

    .rep-card {
        background: #ffffff;
        border: 1px solid #F7F7F1;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(10,10,10,0.03);
        overflow: hidden;
        padding: 28px;
    }
    @media (max-width: 768px) {
        .rep-card {
            padding: 18px;
        }
    }

    .form-section-title {
        font-size: 15px;
        font-weight: 800;
        color: #0A0A0A;
        margin: 0 0 16px 0;
        padding-bottom: 12px;
        border-bottom: 1px solid #F7F7F1;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-group {
        margin-bottom: 16px;
    }
    .form-label {
        display: block;
        font-size: 11.5px;
        font-weight: 800;
        color: #5B626B;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .form-input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1.5px solid #C9D0D6;
        border-radius: 9px;
        font-size: 13.5px;
        font-family: inherit;
        outline: none;
        transition: all 0.15s ease;
        background: #ffffff;
        color: #0A0A0A;
    }
    .form-input:focus {
        border-color: #8DBA12;
        box-shadow: 0 0 0 3px rgba(10,10,10,0.07);
    }

    .grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    @media (max-width: 650px) {
        .grid-2 {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }

    /* Items Lines Wrap */
    .exp-tbl-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border: 1px solid #F7F7F1;
        border-radius: 12px;
        margin-bottom: 16px;
        background: #F7F7F1;
        padding: 12px;
    }
    .item-row {
        display: grid;
        grid-template-columns: 2fr 1.3fr 1fr 1fr 44px;
        gap: 10px;
        align-items: center;
        margin-bottom: 10px;
        min-width: 680px;
    }
    .item-row:last-child {
        margin-bottom: 0;
    }

    .btn-del-row {
        background: #F7F7F1;
        color: #ef4444;
        border: 1px solid #F7F7F1;
        border-radius: 8px;
        height: 42px;
        width: 44px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s;
    }
    .btn-del-row:hover {
        background: #F7F7F1;
    }

    .btn-add-line {
        padding: 9px 16px;
        background: #EEFBC9;
        color: #0A0A0A;
        border: 1.5px solid #C9D0D6;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        margin-bottom: 24px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }
    .btn-add-line:hover {
        background: #EEFBC9;
    }

    .form-actions-bar {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        border-top: 1px solid #F7F7F1;
        padding-top: 20px;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="form-container">

        {{-- Desktop Back Navigation --}}
        <a href="{{ route('production-list') }}" class="desktop-back-nav">
            <i class="ph-bold ph-arrow-left"></i> Back to Production List
        </a>

        <div class="rep-card">
            <form action="{{ route('production.store') }}" method="POST">
                @csrf
                @if($production)
                    <input type="hidden" name="id" value="{{ $production->id }}">
                @endif

                {{-- Entry Header Info --}}
                <div class="form-section-title">
                    <i class="ph-bold ph-gear-six" style="color: #0A0A0A; font-size: 19px;"></i>
                    <span>Production Run Details</span>
                </div>

                <div class="grid-2" style="margin-bottom: 24px;">
                    <div class="form-group">
                        <label class="form-label">Entry / Batch Number <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="entry_number" class="form-input" value="{{ old('entry_number', $production?->entry_number ?? $production?->production_no ?? 'PROD-'.date('YmdHis')) }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Production Date <span style="color:#ef4444;">*</span></label>
                        <input type="date" name="entry_date" class="form-input" value="{{ old('entry_date', $production?->production_date ?? $production?->entry_date ?? date('Y-m-d')) }}" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Production Department <span style="color:#ef4444;">*</span></label>
                        <select name="department_id" class="form-input" id="productionDeptId" required>
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ (old('department_id', request('department_id', $production?->department_id)) == $dept->id) ? 'selected' : '' }}>
                                    {{ $dept->department_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Party / Client (Optional)</label>
                        <select name="party_id" class="form-input">
                            <option value="">-- Select Party --</option>
                            @foreach($parties as $p)
                                <option value="{{ $p->id }}" {{ (old('party_id', $production?->party_id) == $p->id) ? 'selected' : '' }}>{{ $p->party_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Raw Materials & Finished Goods --}}
                <div class="form-section-title">
                    <i class="ph-bold ph-package" style="color: #0A0A0A; font-size: 19px;"></i>
                    <span>Materials &amp; Goods Allocation</span>
                </div>

                <div class="exp-tbl-wrap">
                    <div id="items-container">
                        @if($production && $production->items && $production->items->isNotEmpty())
                            @foreach($production->items as $idx => $pItem)
                            <div class="item-row">
                                <select name="items[{{ $idx }}][item_id]" class="form-input" required>
                                    <option value="">-- Select Item --</option>
                                    @foreach($items as $i)
                                        <option value="{{ $i->id }}" {{ $pItem->item_id == $i->id ? 'selected' : '' }}>
                                            {{ $i->item_name }} (Stock: {{ $i->opening_qty ?? $i->opening_stock ?? 0 }})
                                        </option>
                                    @endforeach
                                </select>

                                <select name="items[{{ $idx }}][type]" class="form-input" required>
                                    <option value="raw" {{ $pItem->type === 'raw' ? 'selected' : '' }}>Raw Material (Deduct)</option>
                                    <option value="finished" {{ $pItem->type === 'finished' ? 'selected' : '' }}>Finished Good (Add)</option>
                                </select>

                                <input type="number" step="0.001" name="items[{{ $idx }}][quantity]" class="form-input" value="{{ $pItem->quantity }}" placeholder="Qty" required>
                                <input type="number" step="0.01" name="items[{{ $idx }}][rate]" class="form-input" value="{{ $pItem->rate }}" placeholder="Cost (₹)">

                                <button type="button" onclick="this.closest('.item-row').remove()" class="btn-del-row" title="Remove line">
                                    <i class="ph-bold ph-trash"></i>
                                </button>
                            </div>
                            @endforeach
                        @else
                            <div class="item-row">
                                <select name="items[0][item_id]" class="form-input" required>
                                    <option value="">-- Select Item --</option>
                                    @foreach($items as $i)
                                        <option value="{{ $i->id }}">{{ $i->item_name }} (Stock: {{ $i->opening_qty ?? $i->opening_stock ?? 0 }})</option>
                                    @endforeach
                                </select>

                                <select name="items[0][type]" class="form-input" required>
                                    <option value="raw">Raw Material (Deduct)</option>
                                    <option value="finished">Finished Good (Add)</option>
                                </select>

                                <input type="number" step="0.001" name="items[0][quantity]" class="form-input" placeholder="Qty" required>
                                <input type="number" step="0.01" name="items[0][rate]" class="form-input" placeholder="Cost (₹)">

                                <button type="button" onclick="this.closest('.item-row').remove()" class="btn-del-row" title="Remove line">
                                    <i class="ph-bold ph-trash"></i>
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                <button type="button" id="add-row-btn" class="btn-add-line">
                    <i class="ph-bold ph-plus"></i> + Add Item Line
                </button>

                {{-- Notes / Remarks --}}
                <div class="form-group" style="margin-bottom: 24px;">
                    <label class="form-label">Notes &amp; Internal Remarks</label>
                    <textarea name="notes" rows="3" class="form-input" placeholder="Additional production notes, machine details, batch operators, or remarks...">{{ old('notes', $production?->notes) }}</textarea>
                </div>

                {{-- Action Bar --}}
                <div class="form-actions-bar">
                    <a href="{{ route('production-list') }}" style="padding: 10px 20px; background: #ffffff; color: #5B626B; border: 1.5px solid #C9D0D6; border-radius: 9px; text-decoration: none; font-size: 13.5px; font-weight: 700;">
                        Cancel
                    </a>
                    <button type="submit" style="padding: 10px 24px; background: #C7FF2E; color: #0A0A0A; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(10,10,10,0.15);">
                        <i class="ph-bold ph-check"></i> Save Production Entry
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let rowIdx = {{ $production && $production->items ? $production->items->count() : 1 }};
document.getElementById('add-row-btn').addEventListener('click', function() {
    const container = document.getElementById('items-container');
    const div = document.createElement('div');
    div.className = 'item-row';
    div.innerHTML = `
        <select name="items[${rowIdx}][item_id]" class="form-input" required>
            <option value="">-- Select Item --</option>
            @foreach($items as $i)
                <option value="{{ $i->id }}">{{ $i->item_name }} (Stock: {{ $i->opening_qty ?? $i->opening_stock ?? 0 }})</option>
            @endforeach
        </select>
        <select name="items[${rowIdx}][type]" class="form-input" required>
            <option value="raw">Raw Material (Deduct)</option>
            <option value="finished">Finished Good (Add)</option>
        </select>
        <input type="number" step="0.001" name="items[${rowIdx}][quantity]" class="form-input" placeholder="Qty" required>
        <input type="number" step="0.01" name="items[${rowIdx}][rate]" class="form-input" placeholder="Cost (₹)">
        <button type="button" onclick="this.closest('.item-row').remove()" class="btn-del-row" title="Remove line">
            <i class="ph-bold ph-trash"></i>
        </button>
    `;
    container.appendChild(div);
    rowIdx++;
});
</script>
@endsection
