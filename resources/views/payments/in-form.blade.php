@extends('layouts.app')

@section('title', ($payment ? 'Edit' : 'Record') . ' Payment-In — Successworks')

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
        grid-template-columns: 1.1fr 0.9fr;
        gap: 36px;
        padding: 28px;
    }

    .form-group {
        margin-bottom: 18px;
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
        border-color: #ef4444;
        box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
    }

    .nested-pay-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 18px;
    }

    .btn-attach {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 14px;
        font-size: 12px;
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
        gap: 10px;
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

    .btn-save-new {
        padding: 9px 20px;
        background: #fff;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
    }

    .btn-save {
        padding: 9px 26px;
        background: #ef4444;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(239,68,68,0.25);
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <div class="pay-card">
            <!-- Header -->
            <div class="pay-header">
                <h1 class="pay-title">Payment-In <span style="display:none;">Payment In</span></h1>
                <a href="{{ route('payments-in-list') }}" class="pay-close-btn">✕</a>
            </div>

            <form method="POST" action="{{ route('save-payment-in') }}" enctype="multipart/form-data" id="paymentInForm">
                @csrf
                @if($payment)
                    <input type="hidden" name="id" value="{{ $payment->id }}">
                @endif
                <input type="hidden" name="action" id="formAction" value="save">

                <div class="pay-body-grid">
                    <!-- Left Column -->
                    <div>
                        <div class="form-group">
                            <label class="form-label">Party <span style="color: #ef4444;">*</span></label>
                            <select name="party_id" required class="form-input">
                                <option value="">Search by Name/Phone</option>
                                @foreach($parties as $p)
                                    <option value="{{ $p->id }}" {{ ($payment && $payment->party_id == $p->id) ? 'selected' : '' }}>
                                        {{ $p->party_name }} {{ $p->mobile_number ? '('.$p->mobile_number.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Nested Payment Box -->
                        <div class="nested-pay-box">
                            <div class="form-group" style="margin-bottom: 12px;">
                                <select name="payment_mode" class="form-input">
                                    <option value="Cash">Cash</option>
                                    @foreach($bankAccounts as $acc)
                                        <option value="{{ $acc->type_name }}">{{ $acc->type_name }}</option>
                                    @endforeach
                                    <option value="Bank Transfer">Bank Transfer</option>
                                    <option value="Cheque">Cheque</option>
                                </select>
                            </div>

                            <div class="form-group" style="margin-bottom: 12px;">
                                <input type="number" step="0.01" id="boxAmount" placeholder="0" class="form-input" oninput="syncAmount(this.value)">
                            </div>

                            <div class="form-group" style="margin-bottom: 12px;">
                                <input type="text" name="reference_no" placeholder="Reference No." class="form-input">
                            </div>

                            <a href="javascript:void(0)" style="font-size: 12px; font-weight: 700; color: #2563eb; text-decoration: none; display: block; margin-bottom: 14px;">+ Add Payment type</a>

                            <div style="font-size: 13.5px; font-weight: 800; color: #0f172a; border-top: 1px solid #e2e8f0; padding-top: 10px;">
                                Total payment: ₹<span id="totalPaymentSpan">0.00</span>
                            </div>
                        </div>

                        <!-- Attachments / Description Buttons -->
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <button type="button" class="btn-attach" onclick="toggleInput('descBox')">
                                <i class="ph ph-pencil-simple ui-ico" aria-hidden="true"></i> Add Description
                            </button>
                            <button type="button" class="btn-attach" onclick="toggleInput('imageBox')">
                                <i class="ph ph-camera ui-ico" aria-hidden="true"></i> Add Image
                            </button>
                        </div>

                        <div id="descBox" style="{{ ($payment && $payment->description) ? '' : 'display: none;' }} margin-top: 10px;">
                            <textarea name="description" rows="2" placeholder="Notes / description..." class="form-input">{{ $payment ? $payment->description : '' }}</textarea>
                        </div>

                        <div id="imageBox" style="display: none; margin-top: 10px;">
                            <input type="file" name="image" class="form-input">
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div>
                        <div class="form-group" style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="form-label" style="margin-bottom: 0; width: 100px;">Receipt No</label>
                            <input type="text" name="receipt_no" value="{{ $payment ? $payment->receipt_no : '1' }}" class="form-input" style="flex: 1;">
                        </div>

                        <div class="form-group" style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="form-label" style="margin-bottom: 0; width: 100px;">Date</label>
                            <input type="date" name="payment_date" value="{{ $payment ? ($payment->payment_date ?? date('Y-m-d')) : date('Y-m-d') }}" required class="form-input" style="flex: 1;">
                        </div>

                        <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; margin-top: 24px;">
                            <label class="form-label" style="margin-bottom: 0; width: 100px; font-size: 14px;">Received</label>
                            <input type="number" step="0.01" min="0.01" name="total_received" id="totalReceivedInput" value="{{ $payment ? $payment->total_received : '' }}" required placeholder="0.00" class="form-input" style="flex: 1; font-size: 16px; font-weight: 800; color: #0f172a;" oninput="syncFromReceived(this.value)">
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pay-footer">
                    <a href="{{ route('payments-in-list') }}" class="btn-cancel">Cancel</a>
                    <button type="submit" onclick="document.getElementById('formAction').value='save_and_new'" class="btn-save-new">Save & New</button>
                    <button type="submit" onclick="document.getElementById('formAction').value='save'" class="btn-save">Save</button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function toggleInput(id) {
    const el = document.getElementById(id);
    if (el) {
        el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
    }
}

function syncAmount(val) {
    const num = parseFloat(val) || 0;
    document.getElementById('totalPaymentSpan').textContent = num.toFixed(2);
    document.getElementById('totalReceivedInput').value = num > 0 ? num.toFixed(2) : '';
}

function syncFromReceived(val) {
    const num = parseFloat(val) || 0;
    document.getElementById('totalPaymentSpan').textContent = num.toFixed(2);
    document.getElementById('boxAmount').value = num > 0 ? num.toFixed(2) : '';
}
</script>
@endsection
