@extends('layouts.app')

@section('title', ($payment ? 'Edit' : 'Record') . ' Payment-Out — Successworks')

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
        background: #f1f5f9;
    }

    .report-container {
        padding: 30px 24px 100px;
        max-width: 950px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .pay-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }

    .pay-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 28px;
        border-bottom: 1px solid #f1f5f9;
    }

    .pay-title {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }

    .pay-close-btn {
        color: #94a3b8;
        font-size: 18px;
        text-decoration: none;
        font-weight: bold;
        transition: color 0.15s;
    }

    .pay-close-btn:hover {
        color: #0f172a;
    }

    .pay-body-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 32px;
        padding: 28px;
        position: relative;
    }

    /* Vertical Dashed Line Divider */
    .pay-body-grid::before {
        content: "";
        position: absolute;
        top: 28px;
        bottom: 28px;
        left: 50%;
        border-left: 1px dashed #e2e8f0;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 8px;
    }

    .form-input {
        width: 100%;
        box-sizing: border-box;
        padding: 10px 14px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: #0f172a;
        background: #fff;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }

    .form-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37,99,235,0.1);
    }

    .btn-attach {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .pay-footer {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
        padding: 16px 28px;
        background: #fafafa;
        border-top: 1px solid #f1f5f9;
    }

    .btn-cancel {
        padding: 9px 20px;
        background: #fff;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .btn-save-entry {
        padding: 9px 24px;
        background: #2563eb;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(37,99,235,0.25);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <div class="pay-card">
            <!-- Header -->
            <div class="pay-header">
                <h1 class="pay-title">Payment-Out <span style="display:none;">Payment Out</span></h1>
                <a href="{{ route('payment-out-list') }}" class="pay-close-btn">✕</a>
            </div>

            <form method="POST" action="{{ route('save-payment-out') }}" enctype="multipart/form-data">
                @csrf
                @if($payment)
                    <input type="hidden" name="id" value="{{ $payment->id }}">
                @endif

                <div class="pay-body-grid">
                    <!-- Left Column -->
                    <div>
                        <div class="form-group">
                            <label class="form-label">Search by Name/Phone <span style="color: #ef4444;">*</span></label>
                            <select name="party_id" required class="form-input">
                                <option value="">-- Select Party --</option>
                                @foreach($parties as $p)
                                    <option value="{{ $p->id }}" {{ ($payment && $payment->party_id == $p->id) ? 'selected' : '' }}>
                                        {{ $p->party_name }} {{ $p->mobile_number ? '('.$p->mobile_number.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Payment Type</label>
                            <select name="payment_type" class="form-input">
                                <option value="Cash" {{ ($payment && $payment->payment_type == 'Cash') ? 'selected' : '' }}>Cash</option>
                                @foreach($bankAccounts as $acc)
                                    <option value="{{ $acc->type_name }}" {{ ($payment && $payment->payment_type == $acc->type_name) ? 'selected' : '' }}>{{ $acc->type_name }}</option>
                                @endforeach
                                <option value="Bank Transfer" {{ ($payment && $payment->payment_type == 'Bank Transfer') ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="NEFT / RTGS" {{ ($payment && $payment->payment_type == 'NEFT / RTGS') ? 'selected' : '' }}>NEFT / RTGS</option>
                                <option value="Cheque" {{ ($payment && $payment->payment_type == 'Cheque') ? 'selected' : '' }}>Cheque</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <textarea name="description" rows="3" placeholder="Description" class="form-input">{{ $payment ? $payment->description : '' }}</textarea>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Attachment File</label>
                            <div>
                                <label class="btn-attach">
                                    <i class="ph ph-camera ui-ico" aria-hidden="true"></i> Attach Photo
                                    <input type="file" name="image" style="display: none;" onchange="this.parentElement.innerHTML = '📷 ' + this.files[0].name;">
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;" class="form-group">
                            <div>
                                <label class="form-label">Receipt No</label>
                                <input type="text" name="receipt_no" value="{{ $payment ? $payment->receipt_no : ($nextReceiptNo ?? '2') }}" class="form-input">
                            </div>
                            <div>
                                <label class="form-label">Date</label>
                                <input type="date" name="payment_date" value="{{ $payment ? ($payment->payment_date ?? date('Y-m-d')) : date('Y-m-d') }}" required class="form-input">
                            </div>
                        </div>

                        <div class="form-group" style="margin-top: 32px;">
                            <label class="form-label">Paid Amount <span style="color: #ef4444;">*</span></label>
                            <div style="position: relative;">
                                <span style="position: absolute; left: 14px; top: 11px; font-weight: 700; color: #64748b; font-size: 15px;">₹</span>
                                <input type="number" step="0.01" min="0.01" name="total_amount" value="{{ $payment ? $payment->total_amount : '' }}" required placeholder="0.00" class="form-input" style="padding-left: 32px; font-size: 16px; font-weight: 700;">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pay-footer">
                    <a href="{{ route('payment-out-list') }}" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-save-entry">Save Entry</button>
                </div>
            </form>
        </div>

    </div>
</div>
@endsection
