@extends('layouts.app', ['activePage' => 'notes'])

@section('title', 'Debit Note > New — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-arrow-u-down-right" style="color: #2563eb;"></i> Debit Note &gt; {{ $note ? 'Edit' : 'New' }}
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
        padding: 20px 24px 100px;
        max-width: 1200px;
        margin: 0 auto;
        box-sizing: border-box;
    }

    .dn-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        padding: 24px;
    }

    .dn-label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        display: block;
    }

    .dn-input, .dn-select, .dn-textarea {
        width: 100%;
        box-sizing: border-box;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        transition: all 0.15s ease;
    }
    .dn-input:focus, .dn-select:focus, .dn-textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .dn-tbl-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 12px;
    }
    .dn-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .dn-tbl th {
        background: #f8fafc;
        color: #475569;
        font-size: 11px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 10px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .dn-tbl td {
        padding: 10px 8px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: top;
    }

    .btn-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-badge:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #2563eb;
    }

    .action-bottom-bar {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        margin-top: 24px;
        padding-top: 20px;
        border-top: 1px solid #e2e8f0;
    }

    @media (max-width: 768px) {
        .report-container { padding: 12px 10px 90px !important; }
        .dn-card { padding: 16px; }
        .footer-grid-3 { grid-template-columns: 1fr !important; }
        .header-flex-row { flex-direction: column !important; align-items: flex-start !important; }
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="report-container">

        <!-- Top Breadcrumb & Action Row -->
        <div class="header-flex-row" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <h1 style="font-size: 20px; font-weight: 800; color: #0f172a; margin: 0;">
                    Debit Note (Purchase Return) &gt; {{ $note ? 'Edit' : 'New' }}
                </h1>
                <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #475569; text-decoration: none; font-size: 12.5px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Dashboard
                </a>
            </div>
            <div>
                <a href="{{ route('debit-notes-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #0f172a; text-decoration: none; font-size: 13px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Back to List
                </a>
            </div>
        </div>

        @if($errors->any())
            <div style="background: #fef2f2; border: 1px solid #fca5a5; color: #dc2626; padding: 12px 16px; border-radius: 10px; font-size: 13.5px; font-weight: 600; margin-bottom: 16px;">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="dn-card">
            <form id="dn-form" action="{{ route('save-debit-note') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($note)
                    <input type="hidden" name="id" value="{{ $note->id }}">
                @endif

                <!-- Debit Note Sub-header -->
                <div style="margin-bottom: 18px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
                    <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">
                        Debit Note #{{ $note ? $note->id : 1 }}
                    </h3>
                </div>

                <!-- Party & Debit Note Details Grid -->
                <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; margin-bottom: 24px;">
                    
                    <!-- Left: Party Selection & Phone -->
                    <div style="display: flex; gap: 12px;">
                        <div style="flex: 1;">
                            <label class="dn-label">Party <span style="color: #ef4444;">*</span></label>
                            <input type="text" name="party_name" id="party_name_input" list="parties_list" placeholder="Search by Name/Phone" value="{{ $note && $note->party ? $note->party->party_name : '' }}" required class="dn-input" onchange="autoFillPhone(this)">
                            <datalist id="parties_list">
                                @foreach($parties as $p)
                                    <option value="{{ $p->party_name }}" data-phone="{{ $p->phone_number }}" data-id="{{ $p->id }}">{{ $p->phone_number ? $p->phone_number : '' }}</option>
                                @endforeach
                            </datalist>
                            <input type="hidden" name="party_id" id="party_id_hidden" value="{{ $note ? $note->party_id : '' }}">
                        </div>
                        <div style="width: 140px;">
                            <label class="dn-label">&nbsp;</label>
                            <input type="text" name="phone_no" id="phone_no_input" placeholder="Phone No." value="{{ $note ? $note->phone_no : '' }}" class="dn-input">
                        </div>
                    </div>

                    <!-- Right: Return No, Bill Number, Bill Date, Date & State -->
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dn-label" style="margin: 0;">Return No.</label>
                            <input type="text" name="return_no" value="{{ $note ? $note->return_no : '1' }}" required class="dn-input" style="width: 180px; font-weight: 800; color: #0f172a; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dn-label" style="margin: 0;">Bill Number</label>
                            <input type="text" name="bill_number" value="{{ $note ? $note->bill_number : '' }}" placeholder="Optional" class="dn-input" style="width: 180px; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dn-label" style="margin: 0;">Bill Date</label>
                            <input type="date" name="bill_date" value="{{ $note ? $note->bill_date : '' }}" class="dn-input" style="width: 180px; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dn-label" style="margin: 0;">Date</label>
                            <input type="date" name="return_date" value="{{ $note ? $note->return_date : date('Y-m-d') }}" required class="dn-input" style="width: 180px; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dn-label" style="margin: 0;">State of supply</label>
                            <select name="state_of_supply" class="dn-select" style="width: 180px;">
                                <option value="" {{ ($note && !$note->state_of_supply) ? 'selected' : '' }}>Select</option>
                                <option value="36-TELANGANA" {{ ($note && $note->state_of_supply == '36-TELANGANA') ? 'selected' : '' }}>36-TELANGANA</option>
                                <option value="07-DELHI" {{ ($note && $note->state_of_supply == '07-DELHI') ? 'selected' : '' }}>07-DELHI</option>
                                <option value="27-MAHARASHTRA" {{ ($note && $note->state_of_supply == '27-MAHARASHTRA') ? 'selected' : '' }}>27-MAHARASHTRA</option>
                                <option value="33-TAMIL NADU" {{ ($note && $note->state_of_supply == '33-TAMIL NADU') ? 'selected' : '' }}>33-TAMIL NADU</option>
                                <option value="29-KARNATAKA" {{ ($note && $note->state_of_supply == '29-KARNATAKA') ? 'selected' : '' }}>29-KARNATAKA</option>
                                <option value="24-GUJARAT" {{ ($note && $note->state_of_supply == '24-GUJARAT') ? 'selected' : '' }}>24-GUJARAT</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Line Items Table -->
                <div class="dn-tbl-wrap">
                    <table class="dn-tbl" id="dnItemsTable">
                        <thead>
                            <tr>
                                <th style="width: 32px; text-align: center;">#</th>
                                <th>ITEM</th>
                                <th style="width: 80px;">QTY</th>
                                <th style="width: 110px;">UNIT</th>
                                <th style="width: 110px;">PRICE/UNIT</th>
                                <th style="width: 90px;">DISCOUNT</th>
                                <th style="width: 100px;">TAX</th>
                                <th style="width: 100px; text-align: right;">AMOUNT</th>
                                <th style="width: 32px; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($note && $note->items->isNotEmpty())
                                @foreach($note->items as $idx => $it)
                                    <tr class="item-row">
                                        <td style="text-align: center; font-weight: 700; color: #64748b; padding-top: 14px;" class="row-num">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="text" name="item_name[]" value="{{ $it->item_name }}" placeholder="Item name" required class="dn-input">
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" name="qty[]" value="{{ $it->qty }}" oninput="recalc()" required class="dn-input">
                                        </td>
                                        <td>
                                            <select name="unit[]" class="dn-select">
                                                <option value="BAGS" {{ $it->unit == 'BAGS' ? 'selected' : '' }}>BAGS</option>
                                                <option value="PCS" {{ $it->unit == 'PCS' ? 'selected' : '' }}>PCS</option>
                                                <option value="KG" {{ $it->unit == 'KG' ? 'selected' : '' }}>KG</option>
                                                <option value="BOX" {{ $it->unit == 'BOX' ? 'selected' : '' }}>BOX</option>
                                                <option value="MTR" {{ $it->unit == 'MTR' ? 'selected' : '' }}>MTR</option>
                                                <option value="LTR" {{ $it->unit == 'LTR' ? 'selected' : '' }}>LTR</option>
                                                <option value="NOS" {{ $it->unit == 'NOS' ? 'selected' : '' }}>NOS</option>
                                                <option value="SET" {{ $it->unit == 'SET' ? 'selected' : '' }}>SET</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="price_per_unit[]" value="{{ $it->price_per_unit }}" oninput="recalc()" required class="dn-input">
                                            <div style="font-size: 10.5px; margin-top: 4px;">
                                                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 600;">Without Tax</a>
                                                <input type="hidden" name="tax_type[]" value="without_tax">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="discount[]" value="{{ $it->discount_amount ?? 0 }}" oninput="recalc()" class="dn-input">
                                        </td>
                                        <td>
                                            <select name="tax[]" onchange="recalc()" class="dn-select">
                                                <option value="0" {{ ($it->tax_rate == 0 || !$it->tax_rate) ? 'selected' : '' }}>NONE</option>
                                                <option value="5" {{ $it->tax_rate == 5 ? 'selected' : '' }}>5%</option>
                                                <option value="12" {{ $it->tax_rate == 12 ? 'selected' : '' }}>12%</option>
                                                <option value="18" {{ $it->tax_rate == 18 ? 'selected' : '' }}>18%</option>
                                                <option value="28" {{ $it->tax_rate == 28 ? 'selected' : '' }}>28%</option>
                                            </select>
                                        </td>
                                        <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;">
                                            <span class="row-amt">{{ number_format($it->row_amount, 2) }}</span>
                                        </td>
                                        <td style="text-align: center; padding-top: 12px;">
                                            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 16px;"><i class="ph ph-x"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="item-row">
                                    <td style="text-align: center; font-weight: 700; color: #64748b; padding-top: 14px;" class="row-num">1</td>
                                    <td>
                                        <input type="text" name="item_name[]" placeholder="Item name" required class="dn-input">
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" name="qty[]" value="0" oninput="recalc()" required class="dn-input">
                                    </td>
                                    <td>
                                        <select name="unit[]" class="dn-select">
                                            <option value="BAGS" selected>BAGS</option>
                                            <option value="PCS">PCS</option>
                                            <option value="KG">KG</option>
                                            <option value="BOX">BOX</option>
                                            <option value="MTR">MTR</option>
                                            <option value="LTR">LTR</option>
                                            <option value="NOS">NOS</option>
                                            <option value="SET">SET</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="dn-input">
                                        <div style="font-size: 10.5px; margin-top: 4px;">
                                            <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 600;">Without Tax</a>
                                            <input type="hidden" name="tax_type[]" value="without_tax">
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="dn-input">
                                    </td>
                                    <td>
                                        <select name="tax[]" onchange="recalc()" class="dn-select">
                                            <option value="0" selected>NONE</option>
                                            <option value="5">5%</option>
                                            <option value="12">12%</option>
                                            <option value="18">18%</option>
                                            <option value="28">28%</option>
                                        </select>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;">
                                        <span class="row-amt">0.00</span>
                                    </td>
                                    <td style="text-align: center; padding-top: 12px;">
                                        <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 16px;"><i class="ph ph-x"></i></button>
                                    </td>
                                </tr>
                                <tr class="item-row">
                                    <td style="text-align: center; font-weight: 700; color: #64748b; padding-top: 14px;" class="row-num">2</td>
                                    <td>
                                        <input type="text" name="item_name[]" placeholder="Item name" class="dn-input">
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" name="qty[]" value="0" oninput="recalc()" class="dn-input">
                                    </td>
                                    <td>
                                        <select name="unit[]" class="dn-select">
                                            <option value="BAGS" selected>BAGS</option>
                                            <option value="PCS">PCS</option>
                                            <option value="KG">KG</option>
                                            <option value="BOX">BOX</option>
                                            <option value="MTR">MTR</option>
                                            <option value="LTR">LTR</option>
                                            <option value="NOS">NOS</option>
                                            <option value="SET">SET</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" class="dn-input">
                                        <div style="font-size: 10.5px; margin-top: 4px;">
                                            <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 600;">Without Tax</a>
                                            <input type="hidden" name="tax_type[]" value="without_tax">
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="dn-input">
                                    </td>
                                    <td>
                                        <select name="tax[]" onchange="recalc()" class="dn-select">
                                            <option value="0" selected>NONE</option>
                                            <option value="5">5%</option>
                                            <option value="12">12%</option>
                                            <option value="18">18%</option>
                                            <option value="28">28%</option>
                                        </select>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;">
                                        <span class="row-amt">0.00</span>
                                    </td>
                                    <td style="text-align: center; padding-top: 12px;">
                                        <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 16px;"><i class="ph ph-x"></i></button>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                <!-- Table Summary Row -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
                    <button type="button" onclick="addRow()" style="background: none; border: none; color: #2563eb; font-weight: 800; font-size: 13.5px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; padding: 0;">
                        <i class="ph ph-plus" style="font-weight: 800;"></i> ADD ROW
                    </button>
                    <div style="display: flex; gap: 20px; font-size: 13.5px; font-weight: 700; color: #1e293b;">
                        <span>Total Qty: <span id="lbl_total_qty">0</span></span>
                        <span>Discount: <span id="lbl_total_discount">₹0.00</span></span>
                        <span>Tax: <span id="lbl_total_tax">₹0.00</span></span>
                        <span>Amount: <span id="lbl_total_amount">₹0.00</span></span>
                    </div>
                </div>

                <!-- Footer 3-Column Section -->
                <div class="footer-grid-3" style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 24px; margin-bottom: 24px;">
                    
                    <!-- Left: Payment Type -->
                    <div>
                        <label class="dn-label">Payment Type</label>
                        <select name="payment_type" class="dn-select">
                            <option value="Cash" {{ ($note && $note->payment_type == 'Cash') ? 'selected' : '' }}>Cash</option>
                            <option value="Cheque" {{ ($note && $note->payment_type == 'Cheque') ? 'selected' : '' }}>Cheque</option>
                            <option value="Bank Transfer" {{ ($note && $note->payment_type == 'Bank Transfer') ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="UPI" {{ ($note && $note->payment_type == 'UPI') ? 'selected' : '' }}>UPI</option>
                            <option value="Credit" {{ ($note && $note->payment_type == 'Credit') ? 'selected' : '' }}>Credit</option>
                        </select>
                    </div>

                    <!-- Middle: Attachments -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <button type="button" class="btn-badge" onclick="toggleBox('desc_box')">
                            <i class="ph ph-note-pencil ui-ico" aria-hidden="true"></i> Add Description
                        </button>
                        <div id="desc_box" style="{{ ($note && $note->description) ? 'display: block;' : 'display: none;' }}">
                            <textarea name="description" rows="2" class="dn-textarea" placeholder="Enter additional description...">{{ $note ? $note->description : '' }}</textarea>
                        </div>

                        <button type="button" class="btn-badge" onclick="toggleBox('img_box')">
                            <i class="ph ph-camera ui-ico" aria-hidden="true"></i> Add Image
                        </button>
                        <div id="img_box" style="display: none;">
                            <input type="file" name="image" accept="image/*" class="dn-input">
                        </div>

                        <button type="button" class="btn-badge" onclick="toggleBox('doc_box')">
                            <i class="ph ph-file-text ui-ico" aria-hidden="true"></i> Add Document
                        </button>
                        <div id="doc_box" style="display: none;">
                            <input type="file" name="document" accept=".pdf,.doc,.docx" class="dn-input">
                        </div>
                    </div>

                    <!-- Right: Calculations, Round Off & Total -->
                    <div style="display: flex; flex-direction: column; gap: 12px; background: #f8fafc; padding: 18px; border-radius: 12px; border: 1px solid #e2e8f0;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; cursor: pointer;">
                                <input type="checkbox" id="chk_round" checked onchange="recalc()" style="accent-color: #2563eb;"> Round Off
                            </label>
                            <input type="number" step="0.01" name="round_off" id="val_round" value="{{ $note ? $note->round_off : 0 }}" oninput="recalc()" class="dn-input" style="width: 120px; text-align: right;">
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 15px; font-weight: 800; color: #0f172a;">Total</span>
                            <input type="number" step="0.01" name="total_amount" id="val_total" value="{{ $note ? $note->total_amount : 0 }}" readonly class="dn-input" style="width: 140px; text-align: right; font-size: 18px; font-weight: 900; color: #0f172a;">
                        </div>

                        <input type="hidden" name="discount_total" id="val_discount_total" value="{{ $note ? $note->discount_total : 0 }}">
                        <input type="hidden" name="tax_total" id="val_tax_total" value="{{ $note ? $note->tax_total : 0 }}">
                    </div>
                </div>

                <!-- Action Buttons Bottom Bar -->
                <div class="action-bottom-bar">
                    <button type="button" onclick="navigator.clipboard?.writeText(window.location.href);alert('Link copied to clipboard!');" class="btn-badge" style="padding: 10px 20px;">
                        <i class="ph ph-share-network"></i> Share
                    </button>
                    <button type="button" onclick="window.print()" style="padding: 10px 22px; background: #2563eb; color: #ffffff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 800; cursor: pointer;">
                        <i class="ph ph-printer ui-ico" aria-hidden="true"></i> Print
                    </button>
                    <button type="submit" style="padding: 10px 28px; background: #0b1329; color: #ffffff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(11, 19, 41, 0.25);">
                        <i class="ph ph-floppy-disk ui-ico" aria-hidden="true"></i> Save
                    </button>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
function autoFillPhone(input) {
    const val = input.value;
    const list = document.getElementById('parties_list');
    for (let opt of list.options) {
        if (opt.value === val) {
            if (opt.dataset.id) document.getElementById('party_id_hidden').value = opt.dataset.id;
            if (opt.dataset.phone) document.getElementById('phone_no_input').value = opt.dataset.phone;
            break;
        }
    }
}

function toggleTaxType(link) {
    const hidden = link.nextElementSibling;
    if (hidden.value === 'without_tax') {
        hidden.value = 'with_tax';
        link.innerText = 'With Tax';
    } else {
        hidden.value = 'without_tax';
        link.innerText = 'Without Tax';
    }
    recalc();
}

function toggleBox(boxId) {
    const box = document.getElementById(boxId);
    if (box) {
        box.style.display = box.style.display === 'none' ? 'block' : 'none';
    }
}

function addRow() {
    const tbody = document.querySelector('#dnItemsTable tbody');
    const rowCount = tbody.querySelectorAll('tr.item-row').length + 1;
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td style="text-align: center; font-weight: 700; color: #64748b; padding-top: 14px;" class="row-num">${rowCount}</td>
        <td>
            <input type="text" name="item_name[]" placeholder="Item name" class="dn-input">
        </td>
        <td>
            <input type="number" step="0.001" name="qty[]" value="0" oninput="recalc()" class="dn-input">
        </td>
        <td>
            <select name="unit[]" class="dn-select">
                <option value="BAGS" selected>BAGS</option>
                <option value="PCS">PCS</option>
                <option value="KG">KG</option>
                <option value="BOX">BOX</option>
                <option value="MTR">MTR</option>
                <option value="LTR">LTR</option>
                <option value="NOS">NOS</option>
                <option value="SET">SET</option>
            </select>
        </td>
        <td>
            <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" class="dn-input">
            <div style="font-size: 10.5px; margin-top: 4px;">
                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #2563eb; text-decoration: none; font-weight: 600;">Without Tax</a>
                <input type="hidden" name="tax_type[]" value="without_tax">
            </div>
        </td>
        <td>
            <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="dn-input">
        </td>
        <td>
            <select name="tax[]" onchange="recalc()" class="dn-select">
                <option value="0" selected>NONE</option>
                <option value="5">5%</option>
                <option value="12">12%</option>
                <option value="18">18%</option>
                <option value="28">28%</option>
            </select>
        </td>
        <td style="text-align: right; font-weight: 800; color: #0f172a; padding-top: 14px;">
            <span class="row-amt">0.00</span>
        </td>
        <td style="text-align: center; padding-top: 12px;">
            <button type="button" onclick="removeRow(this)" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 16px;"><i class="ph ph-x"></i></button>
        </td>
    `;
    tbody.appendChild(tr);
    recalc();
}

function removeRow(btn) {
    const tbody = document.querySelector('#dnItemsTable tbody');
    if (tbody.querySelectorAll('tr.item-row').length > 1) {
        btn.closest('tr').remove();
        // Re-index row numbers
        tbody.querySelectorAll('tr.item-row').forEach((row, i) => {
            row.querySelector('.row-num').innerText = i + 1;
        });
        recalc();
    }
}

function recalc() {
    let totQty = 0;
    let totDisc = 0;
    let totTax = 0;
    let grandSubtotal = 0;

    document.querySelectorAll('#dnItemsTable tbody tr.item-row').forEach(row => {
        const qty = parseFloat(row.querySelector('input[name="qty[]"]')?.value || 0);
        const price = parseFloat(row.querySelector('input[name="price_per_unit[]"]')?.value || 0);
        const disc = parseFloat(row.querySelector('input[name="discount[]"]')?.value || 0);
        const gstPercent = parseFloat(row.querySelector('select[name="tax[]"]')?.value || 0);
        const taxType = row.querySelector('input[name="tax_type[]"]')?.value || 'without_tax';

        totQty += qty;
        totDisc += disc;

        let basePrice = price * qty;
        let lineTax = 0;

        if (taxType === 'with_tax' && gstPercent > 0) {
            lineTax = basePrice - (basePrice / (1 + (gstPercent / 100)));
        } else {
            lineTax = (basePrice - disc) * (gstPercent / 100);
        }

        totTax += lineTax;
        let rowAmt = (basePrice - disc) + (taxType === 'without_tax' ? lineTax : 0);
        if (rowAmt < 0) rowAmt = 0;

        grandSubtotal += rowAmt;
        const amtSpan = row.querySelector('.row-amt');
        if (amtSpan) amtSpan.innerText = rowAmt.toFixed(2);
    });

    document.getElementById('lbl_total_qty').innerText = totQty;
    document.getElementById('lbl_total_discount').innerText = '₹' + totDisc.toFixed(2);
    document.getElementById('lbl_total_tax').innerText = '₹' + totTax.toFixed(2);
    document.getElementById('lbl_total_amount').innerText = '₹' + grandSubtotal.toFixed(2);

    document.getElementById('val_discount_total').value = totDisc.toFixed(2);
    document.getElementById('val_tax_total').value = totTax.toFixed(2);

    let finalTotal = grandSubtotal;
    const chkRound = document.getElementById('chk_round');
    if (chkRound && chkRound.checked) {
        finalTotal = Math.round(grandSubtotal);
        document.getElementById('val_round').value = (finalTotal - grandSubtotal).toFixed(2);
    } else {
        const customRound = parseFloat(document.getElementById('val_round').value || 0);
        finalTotal = grandSubtotal + customRound;
    }
    document.getElementById('val_total').value = finalTotal.toFixed(2);
}

document.addEventListener('DOMContentLoaded', recalc);
</script>
@endsection
