@extends('layouts.app')

@section('title', ($party ? 'Edit' : 'Create') . ' Party — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-user-plus" style="color: #16a34a;"></i>
        <span>{{ $party ? 'Edit Party' : 'Add New Customer / Supplier' }}</span>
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
        padding: 24px 28px 120px;
        max-width: 980px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .report-container {
            padding: 14px 12px 110px !important;
        }
    }

    /* ── CARD & FORM CONTAINER ────────────────────────────────────── */
    .party-form-card {
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.9);
        border-radius: 20px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        padding: 30px;
    }
    @media (max-width: 768px) {
        .party-form-card {
            padding: 18px 16px;
            border-radius: 16px;
        }
    }

    /* ── SECTION CARDS ────────────────────────────────────────────── */
    .form-section-box {
        margin-bottom: 28px;
        padding-bottom: 24px;
        border-bottom: 1px solid #f1f5f9;
    }
    .form-section-box:last-of-type {
        border-bottom: none;
        margin-bottom: 12px;
        padding-bottom: 0;
    }

    .section-head {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 18px;
    }
    .section-icon-pill {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #f0fdf4;
        color: #16a34a;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
    }
    .section-head h3 {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.3px;
    }

    /* ── FORM ELEMENTS ────────────────────────────────────────────── */
    .form-group {
        margin-bottom: 16px;
    }
    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .form-input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    .form-input:focus {
        border-color: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.12);
        background: #ffffff;
    }

    /* ── RESPONSIVE GRIDS ─────────────────────────────────────────── */
    .grid-3-col {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
    }
    .grid-2-col {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }
    .grid-4-col {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
    }

    @media (max-width: 900px) {
        .grid-3-col, .grid-4-col {
            grid-template-columns: 1fr 1fr;
        }
    }
    @media (max-width: 600px) {
        .grid-3-col, .grid-2-col, .grid-4-col {
            grid-template-columns: 1fr !important;
            gap: 12px;
        }
    }

    /* ── ACTION BAR (Bottom) ──────────────────────────────────────── */
    .party-form-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        border-top: 1px solid #e2e8f0;
        padding-top: 22px;
        margin-top: 16px;
        flex-wrap: wrap;
    }
    @media (max-width: 600px) {
        .party-form-actions {
            flex-direction: column;
            gap: 10px;
        }
        .party-form-actions button, .party-form-actions a {
            width: 100% !important;
            justify-content: center;
        }
    }

    .btn-cancel {
        padding: 11px 22px;
        background: #f8fafc;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        transition: all 0.15s ease;
    }
    .btn-cancel:hover { background: #f1f5f9; color: #0f172a; }

    .btn-save-party {
        padding: 11px 26px;
        background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 4px 14px rgba(22, 163, 74, 0.35);
        transition: all 0.2s ease;
    }
    .btn-save-party:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(22, 163, 74, 0.45);
    }
    .btn-save-party:active { transform: translateY(0); }

    .btn-save-add-more {
        padding: 11px 22px;
        background: #ffffff;
        color: #16a34a;
        border: 1.5px solid #16a34a;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 800;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.15s ease;
    }
    .btn-save-add-more:hover {
        background: #f0fdf4;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- Top Breadcrumb & Action Row (Desktop) -->
        <div class="header-flex-row" style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <h1 style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="ph-bold ph-users-three" style="color: #16a34a;"></i>
                    {{ $party ? 'Edit Party' : 'Create New Party / Customer' }}
                </h1>
                <a href="{{ route('parties') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #475569; text-decoration: none; font-size: 12.5px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Back to Parties
                </a>
            </div>
        </div>

        @if(session('success') || request('added'))
            <div style="background: #f0fdf4; border: 1px solid #86efac; color: #166534; padding: 14px 18px; border-radius: 12px; font-size: 13.5px; font-weight: 700; margin-bottom: 22px; display: flex; align-items: center; gap: 10px;">
                <i class="ph-bold ph-check-circle" style="font-size: 20px; color: #16a34a;"></i>
                <span>Party account saved successfully!</span>
            </div>
        @endif

        <div class="party-form-card">
            <form action="{{ route('party.store') }}" method="POST">
                @csrf
                @if($party)
                    <input type="hidden" name="party_id" value="{{ $party->id }}">
                @endif

                {{-- ── 1. Party Information ─────────────────────────────── --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-icon-pill">
                            <i class="ph-bold ph-user"></i>
                        </div>
                        <h3>Basic Contact Details</h3>
                    </div>

                    <div class="grid-3-col">
                        <div class="form-group">
                            <label class="form-label">Party / Customer Name <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="party_name" value="{{ old('party_name', $party->party_name ?? '') }}" required placeholder="e.g. Rahul Enterprises / Sharmaji" class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Mobile / Phone Number</label>
                            <input type="text" name="phone_number" value="{{ old('phone_number', $party->phone_number ?? '') }}" placeholder="10-digit mobile number" class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" value="{{ old('email', $party->email ?? '') }}" placeholder="party@example.com" class="form-input">
                        </div>
                    </div>
                </div>

                {{-- ── 2. GST & Address Details ─────────────────────────── --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-icon-pill">
                            <i class="ph-bold ph-receipt"></i>
                        </div>
                        <h3>GST &amp; Location Details</h3>
                    </div>

                    <div class="grid-3-col" style="margin-bottom: 8px;">
                        <div class="form-group">
                            <label class="form-label">GST Treatment Type</label>
                            <select name="gst_type" class="form-input">
                                @foreach(['Unregistered/Consumer', 'Registered Regular', 'Registered Composition', 'Overseas', 'SEZ'] as $type)
                                    <option value="{{ $type }}" {{ old('gst_type', $party->gst_type ?? '') === $type ? 'selected' : '' }}>{{ $type }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">GSTIN (Tax ID)</label>
                            <input type="text" name="gstin" value="{{ old('gstin', $party->gstin ?? '') }}" placeholder="e.g. 36AAAAA0000A1Z5" class="form-input" style="text-transform: uppercase;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">State</label>
                            <input type="text" name="state" value="{{ old('state', $party->state ?? '') }}" placeholder="e.g. Telangana / Maharashtra" class="form-input">
                        </div>
                    </div>

                    <div class="grid-2-col">
                        <div class="form-group">
                            <label class="form-label">Billing Address</label>
                            <textarea name="billing_address" rows="3" placeholder="Full street or office address" class="form-input" style="resize: vertical;">{{ old('billing_address', $party->billing_address ?? '') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Shipping / Delivery Address</label>
                            <textarea name="shipping_address" rows="3" placeholder="Leave empty if same as billing" class="form-input" style="resize: vertical;">{{ old('shipping_address', $party->shipping_address ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="grid-2-col">
                        <div class="form-group">
                            <label class="form-label">City</label>
                            <input type="text" name="billing_city" value="{{ old('billing_city', $party->billing_city ?? '') }}" placeholder="e.g. Hyderabad / Mumbai" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pincode</label>
                            <input type="text" name="billing_pincode" value="{{ old('billing_pincode', $party->billing_pincode ?? '') }}" placeholder="e.g. 500001" class="form-input">
                        </div>
                    </div>
                </div>

                {{-- ── 3. Opening Balance & Credit Limit ────────────────── --}}
                <div class="form-section-box">
                    <div class="section-head">
                        <div class="section-icon-pill">
                            <i class="ph-bold ph-wallet"></i>
                        </div>
                        <h3>Opening Balance &amp; Credit Limit</h3>
                    </div>

                    <div class="grid-4-col">
                        <div class="form-group">
                            <label class="form-label">Opening Balance (₹)</label>
                            <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', $party->opening_balance ?? 0) }}" class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Balance As of Date</label>
                            <input type="date" name="opening_balance_date" value="{{ old('opening_balance_date', $party->opening_balance_date ?? date('Y-m-d')) }}" class="form-input">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Credit Limit Type</label>
                            <select name="credit_limit_type" class="form-input" onchange="toggleLimitField(this.value)">
                                <option value="no_limit" {{ old('credit_limit_type', $party->credit_limit_type ?? 'no_limit') === 'no_limit' ? 'selected' : '' }}>No Limit</option>
                                <option value="custom" {{ old('credit_limit_type', $party->credit_limit_type ?? '') === 'custom' ? 'selected' : '' }}>Custom Credit Limit</option>
                            </select>
                        </div>

                        <div class="form-group" id="creditLimitGroup">
                            <label class="form-label">Max Credit Limit (₹)</label>
                            <input type="number" step="0.01" name="credit_limit" value="{{ old('credit_limit', $party->credit_limit ?? 0) }}" placeholder="e.g. 50000" class="form-input">
                        </div>
                    </div>
                </div>

                <!-- ── 4. Action Buttons ─────────────────────────────────── -->
                <div class="party-form-actions">
                    <a href="{{ route('parties') }}" class="btn-cancel">Cancel</a>
                    <button type="submit" name="save_action" value="save" class="btn-save-party">
                        <i class="ph-bold ph-check"></i> Save Party
                    </button>
                    <button type="submit" name="save_action" value="save_new" class="btn-save-add-more">
                        <i class="ph-bold ph-plus-circle"></i> Save &amp; Add Another
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function toggleLimitField(val) {
    var grp = document.getElementById('creditLimitGroup');
    if (grp) {
        grp.style.opacity = (val === 'custom') ? '1' : '0.6';
    }
}
</script>
@endsection
