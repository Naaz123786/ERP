@extends('layouts.app', ['activePage' => 'challans'])

@section('title', 'Delivery Challan > New — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-truck" style="color: #2563eb;"></i> Delivery Challan &gt; {{ $challan ? 'Edit' : 'New' }}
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

    .dc-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        padding: 24px;
    }

    .dc-label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        margin-bottom: 6px;
        display: block;
    }

    .dc-input, .dc-select, .dc-textarea {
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
    .dc-input:focus, .dc-select:focus, .dc-textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .dc-tbl-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        margin-bottom: 12px;
    }
    .dc-tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .dc-tbl th {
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
    .dc-tbl td {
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
        .dc-card { padding: 16px; }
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
                    Delivery Challan &gt; {{ $challan ? 'Edit' : 'New' }}
                </h1>
                <a href="{{ route('dashboard') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #475569; text-decoration: none; font-size: 12.5px; font-weight: 700;">
                    <i class="ph ph-arrow-left"></i> Dashboard
                </a>
            </div>
            <div>
                <a href="{{ route('delivery-challans-list') }}" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; color: #0f172a; text-decoration: none; font-size: 13px; font-weight: 700;">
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

        <div class="dc-card">
            <form id="dc-form" action="{{ route('save-delivery-challan') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if($challan)
                    <input type="hidden" name="id" value="{{ $challan->id }}">
                @endif
                <input type="hidden" name="save_action" id="save_action" value="save">

                <!-- Delivery Challan Number Sub-header -->
                <div style="margin-bottom: 18px; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;">
                    <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0;">
                        Delivery Challan #{{ $challan ? $challan->id : 2 }}
                    </h3>
                </div>

                <!-- Party & Delivery Challan Details Grid -->
                <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 24px; margin-bottom: 24px;">
                    
                    <!-- Left: Party Selection -->
                    <div>
                        <label class="dc-label">Party <span style="color: #ef4444;">*</span></label>
                        <input type="text" name="party_name" id="party_name_input" list="parties_list" placeholder="Search by Name/Phone" value="{{ $challan && $challan->party ? $challan->party->party_name : '' }}" required class="dc-input" onchange="autoFillPhone(this)">
                        <datalist id="parties_list">
                            @foreach($parties as $p)
                                <option value="{{ $p->party_name }}" data-phone="{{ $p->phone_number }}" data-id="{{ $p->id }}">{{ $p->phone_number ? $p->phone_number : '' }}</option>
                            @endforeach
                        </datalist>
                        <input type="hidden" name="party_id" id="party_id_hidden" value="{{ $challan ? $challan->party_id : '' }}">
                    </div>

                    <!-- Right: Challan No, Dates & State -->
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dc-label" style="margin: 0;">Challan No.</label>
                            <input type="text" name="challan_no" value="{{ $challan ? $challan->challan_no : '2' }}" required class="dc-input" style="width: 180px; font-weight: 800; color: #0f172a; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dc-label" style="margin: 0;">Invoice Date</label>
                            <input type="date" name="invoice_date" value="{{ $challan ? $challan->invoice_date : date('Y-m-d') }}" required class="dc-input" style="width: 180px; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dc-label" style="margin: 0;">Due Date</label>
                            <input type="date" name="due_date" value="{{ $challan ? $challan->due_date : '' }}" class="dc-input" style="width: 180px; text-align: right;">
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between;">
                            <label class="dc-label" style="margin: 0;">State of supply</label>
                            <select name="state_of_supply" class="dc-select" style="width: 180px;">
                                <option value="" {{ ($challan && !$challan->state_of_supply) ? 'selected' : '' }}>Select</option>
                                <option value="36-TELANGANA" {{ ($challan && $challan->state_of_supply == '36-TELANGANA') ? 'selected' : '' }}>36-TELANGANA</option>
                                <option value="07-DELHI" {{ ($challan && $challan->state_of_supply == '07-DELHI') ? 'selected' : '' }}>07-DELHI</option>
                                <option value="27-MAHARASHTRA" {{ ($challan && $challan->state_of_supply == '27-MAHARASHTRA') ? 'selected' : '' }}>27-MAHARASHTRA</option>
                                <option value="33-TAMIL NADU" {{ ($challan && $challan->state_of_supply == '33-TAMIL NADU') ? 'selected' : '' }}>33-TAMIL NADU</option>
                                <option value="29-KARNATAKA" {{ ($challan && $challan->state_of_supply == '29-KARNATAKA') ? 'selected' : '' }}>29-KARNATAKA</option>
                                <option value="24-GUJARAT" {{ ($challan && $challan->state_of_supply == '24-GUJARAT') ? 'selected' : '' }}>24-GUJARAT</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Line Items Table -->
                <div class="dc-tbl-wrap">
                    <table class="dc-tbl" id="dcItemsTable">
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
                            @if($challan && $challan->items->isNotEmpty())
                                @foreach($challan->items as $idx => $it)
                                    <tr class="item-row">
                                        <td style="text-align: center; font-weight: 700; color: #64748b; padding-top: 14px;" class="row-num">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="text" name="item_name[]" value="{{ $it->item_name }}" placeholder="Item name" required class="dc-input">
                                        </td>
                                        <td>
                                            <input type="number" step="0.001" name="qty[]" value="{{ $it->qty }}" oninput="recalc()" required class="dc-input">
                                        </td>
                                        <td>
                                            <select name="unit[]" class="dc-select">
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
                                            <input type="number" step="0.01" name="price_per_unit[]" value="{{ $it->price_per_unit }}" oninput="recalc()" required class="dc-input">
                                            <div style="font-size: 10.5px; margin-top: 4px;">
                                                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #ef4444; text-decoration: none; font-weight: 600;">Without Tax</a>
                                                <input type="hidden" name="tax_type[]" value="without_tax">
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" name="discount[]" value="{{ $it->discount_amount ?? 0 }}" oninput="recalc()" class="dc-input">
                                        </td>
                                        <td>
                                            <select name="tax[]" onchange="recalc()" class="dc-select">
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
                                        <input type="text" name="item_name[]" placeholder="Item name" required class="dc-input">
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" name="qty[]" value="0" oninput="recalc()" required class="dc-input">
                                    </td>
                                    <td>
                                        <select name="unit[]" class="dc-select">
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
                                        <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="dc-input">
                                        <div style="font-size: 10.5px; margin-top: 4px;">
                                            <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #ef4444; text-decoration: none; font-weight: 600;">Without Tax</a>
                                            <input type="hidden" name="tax_type[]" value="without_tax">
                                        </div>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="dc-input">
                                    </td>
                                    <td>
                                        <select name="tax[]" onchange="recalc()" class="dc-select">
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
                        <span>Discount: <span id="lbl_total_discount">₹0</span></span>
                        <span>Tax: <span id="lbl_total_tax">₹0</span></span>
                        <span>Amount: <span id="lbl_total_amount">₹0</span></span>
                    </div>
                </div>

                <!-- Footer 3-Column Section -->
                <div class="footer-grid-3" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 24px; margin-bottom: 24px;">
                    
                    <!-- Left: Terms & Conditions -->
                    <div>
                        <label class="dc-label">Terms &amp; Conditions</label>
                        <select class="dc-select" style="margin-bottom: 10px;" onchange="applyTermsPreset(this)">
                            <option value="">Select Title</option>
                            <option value="1">Standard Delivery Terms</option>
                            <option value="2">Goods once delivered cannot be returned</option>
                            <option value="3">Goods subject to physical verification on receipt</option>
                        </select>
                        <textarea name="terms_conditions" id="terms_input" rows="3" class="dc-textarea" placeholder="Selected terms and conditions appear here">{{ $challan ? $challan->terms_conditions : '' }}</textarea>
                    </div>

                    <!-- Middle: Attachments -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <button type="button" class="btn-badge" onclick="toggleBox('desc_box')">
                            <i class="ph ph-note-pencil ui-ico" aria-hidden="true"></i> Add Description
                        </button>
                        <div id="desc_box" style="{{ ($challan && $challan->description) ? 'display: block;' : 'display: none;' }}">
                            <textarea name="description" rows="2" class="dc-textarea" placeholder="Enter additional description...">{{ $challan ? $challan->description : '' }}</textarea>
                        </div>

                        <button type="button" class="btn-badge" onclick="toggleBox('img_box')">
                            <i class="ph ph-camera ui-ico" aria-hidden="true"></i> Add Image
                        </button>
                        <div id="img_box" style="display: none;">
                            <input type="file" name="image" accept="image/*" class="dc-input">
                        </div>

                        <button type="button" class="btn-badge" onclick="toggleBox('doc_box')">
                            <i class="ph ph-file-text ui-ico" aria-hidden="true"></i> Add Document
                        </button>
                        <div id="doc_box" style="display: none;">
                            <input type="file" name="document" accept=".pdf,.doc,.docx" class="dc-input">
                        </div>
                    </div>

                    <!-- Right: Calculations & Totals -->
                    <div style="display: flex; flex-direction: column; gap: 12px; background: #f8fafc; padding: 18px; border-radius: 12px; border: 1px solid #e2e8f0;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; cursor: pointer;">
                                <input type="checkbox" id="chk_round" checked onchange="recalc()" style="accent-color: #2563eb;"> Round Off
                            </label>
                            <input type="number" step="0.01" name="round_off" id="val_round" value="{{ $challan ? $challan->round_off : 0 }}" oninput="recalc()" class="dc-input" style="width: 120px; text-align: right;">
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="font-size: 15px; font-weight: 800; color: #0f172a;">Total</span>
                            <input type="number" step="0.01" name="total_amount" id="val_total" value="{{ $challan ? $challan->total_amount : 0 }}" readonly class="dc-input" style="width: 140px; text-align: right; font-size: 18px; font-weight: 900; color: #0f172a;">
                        </div>

                        <input type="hidden" name="discount_total" id="val_discount_total" value="{{ $challan ? $challan->discount_total : 0 }}">
                        <input type="hidden" name="tax_total" id="val_tax_total" value="{{ $challan ? $challan->tax_total : 0 }}">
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
                    <button type="submit" onclick="document.getElementById('save_action').value='save';" style="padding: 10px 28px; background: #0b1329; color: #ffffff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 800; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 14px rgba(11, 19, 41, 0.25);">
                        <i class="ph ph-floppy-disk ui-ico" aria-hidden="true"></i> Save
                    </button>
                    <button type="submit" onclick="document.getElementById('save_action').value='save_and_new';" style="padding: 10px 24px; background: #2563eb; color: #ffffff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 800; cursor: pointer;">
                        Save &amp; New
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

function applyTermsPreset(select) {
    const txt = document.getElementById('terms_input');
    if (select.value === '1') {
        txt.value = "1. Goods delivered according to specifications.\n2. Receiver must verify goods on receipt.\n3. Subject to local jurisdiction only.";
    } else if (select.value === '2') {
        txt.value = "1. Goods once delivered cannot be returned or exchanged.\n2. Any breakage during transit must be reported immediately.";
    } else if (select.value === '3') {
        txt.value = "1. Goods subject to physical verification on receipt by customer representative.";
    }
}

function addRow() {
    const tbody = document.querySelector('#dcItemsTable tbody');
    const rowCount = tbody.querySelectorAll('tr.item-row').length + 1;
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    tr.innerHTML = `
        <td style="text-align: center; font-weight: 700; color: #64748b; padding-top: 14px;" class="row-num">${rowCount}</td>
        <td>
            <input type="text" name="item_name[]" placeholder="Item name" required class="dc-input">
        </td>
        <td>
            <input type="number" step="0.001" name="qty[]" value="0" oninput="recalc()" required class="dc-input">
        </td>
        <td>
            <select name="unit[]" class="dc-select">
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
            <input type="number" step="0.01" name="price_per_unit[]" value="0" oninput="recalc()" required class="dc-input">
            <div style="font-size: 10.5px; margin-top: 4px;">
                <a href="javascript:void(0)" onclick="toggleTaxType(this)" style="color: #ef4444; text-decoration: none; font-weight: 600;">Without Tax</a>
                <input type="hidden" name="tax_type[]" value="without_tax">
            </div>
        </td>
        <td>
            <input type="number" step="0.01" name="discount[]" value="0" oninput="recalc()" class="dc-input">
        </td>
        <td>
            <select name="tax[]" onchange="recalc()" class="dc-select">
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
    const tbody = document.querySelector('#dcItemsTable tbody');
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

    document.querySelectorAll('#dcItemsTable tbody tr.item-row').forEach(row => {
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
    document.getElementById('lbl_total_discount').innerText = '₹' + totDisc.toFixed(0);
    document.getElementById('lbl_total_tax').innerText = '₹' + totTax.toFixed(0);
    document.getElementById('lbl_total_amount').innerText = '₹' + grandSubtotal.toFixed(0);

    document.getElementById('val_discount_total').value = totDisc.toFixed(2);
    document.getElementById('val_tax_total').value = totTax.toFixed(2);

    let roundVal = 0;
    const chkRound = document.getElementById('chk_round');
    if (chkRound && chkRound.checked) {
        const rounded = Math.round(grandSubtotal);
        roundVal = rounded - grandSubtotal;
        document.getElementById('val_round').value = roundVal.toFixed(2);
        document.getElementById('val_total').value = rounded.toFixed(2);
    } else {
        const customRound = parseFloat(document.getElementById('val_round').value || 0);
        document.getElementById('val_total').value = (grandSubtotal + customRound).toFixed(2);
    }
}

document.addEventListener('DOMContentLoaded', recalc);
</script>
@endsection
