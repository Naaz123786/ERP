@extends('layouts.app')

@section('title', 'Product Costing & BOM Formulation — Successworks')

@section('topbar-title')
    <div style="font-size: 17px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph-bold ph-calculator" style="color: #2563eb;"></i>
        <span>Product Costing &amp; BOM Formulation</span>
    </div>
@endsection

@section('topbar-actions')
    <div style="display: flex; align-items: center; gap: 8px;">
        <button type="button" onclick="openAddDeptModal()" class="btn-topbar-sec">
            <i class="ph-bold ph-plus-circle"></i> Add Department
        </button>
        <a href="{{ route('product-costing', ['hide_list' => 1]) }}" class="btn-topbar-add">
            <i class="ph-bold ph-plus-circle"></i> + Add Costing
        </a>
    </div>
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

    .cost-container {
        padding: 24px 28px 120px;
        max-width: 1250px;
        margin: 0 auto;
        box-sizing: border-box;
    }
    @media (max-width: 768px) {
        .cost-container {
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

    .cost-top-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 22px;
        flex-wrap: wrap;
        gap: 12px;
    }
    .cost-top-strip h1 {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
        letter-spacing: -0.4px;
    }
    .cost-top-strip p {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0;
    }

    .btn-topbar-sec {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        background: #eff6ff;
        color: #2563eb;
        border: 1px solid #bfdbfe;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-topbar-sec:hover {
        background: #dbeafe;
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
    .kpi-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 900px) {
        .kpi-grid {
            grid-template-columns: 1fr;
            gap: 12px;
        }
    }

    .kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .kpi-icon-wrap {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        flex-shrink: 0;
    }
    .kpi-label {
        font-size: 11px;
        font-weight: 800;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
    }
    .kpi-value {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        margin-top: 2px;
        letter-spacing: -0.5px;
    }

    /* Panel Card */
    .card-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        margin-bottom: 24px;
    }
    .trans-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid #edf2f7;
        background: #ffffff;
        flex-wrap: wrap;
    }
    .trans-title-lbl {
        font-size: 15px;
        font-weight: 800;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .tb-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #475569;
        padding: 7px 12px;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .tb-btn:hover {
        border-color: #2563eb;
        color: #2563eb;
    }
    .tb-btn.xls-btn {
        background: #f0fdf4;
        border-color: #86efac;
        color: #16a34a;
    }
    .tb-btn.xls-btn:hover {
        background: #dcfce7;
    }

    .trans-search-bar {
        padding: 12px 20px;
        border-bottom: 1px solid #edf2f7;
        background: #f8fafc;
    }
    .trans-search-bar input {
        width: 100%;
        max-width: 400px;
        padding: 9px 14px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        outline: none;
        font-size: 13.5px;
        box-sizing: border-box;
        background: #ffffff;
        color: #0f172a;
    }
    .trans-search-bar input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    /* Table */
    .tbl {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .tbl th {
        background: #f8fafc;
        color: #64748b;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 12px 18px;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .tbl td {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }
    .tbl tr:hover td {
        background: #f8fbff;
    }

    /* Modals */
    .sw-modal-backdrop {
        position: fixed;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(4px);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    }
    .sw-modal-backdrop.active {
        display: flex;
    }
    .sw-modal-card {
        background: #ffffff;
        border-radius: 16px;
        width: 100%;
        max-width: 460px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.18);
        overflow: hidden;
    }
    .sw-modal-header {
        padding: 18px 22px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .sw-modal-body {
        padding: 22px;
    }
    .sw-modal-footer {
        padding: 16px 22px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
</style>
@endpush

@section('content')
<div class="reports-scroll-wrapper">
    <div class="cost-container">

        @if(session('success'))
            <div style="background: #f0fdf4; border: 1px solid #86efac; color: #15803d; padding: 12px 18px; border-radius: 10px; font-size: 13.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
                <i class="ph-fill ph-check-circle" style="font-size: 20px;"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- Desktop Back Navigation & Top Header --}}
        <div class="cost-top-strip">
            <div>
                <a href="{{ route('module.hub', 'costing') }}" class="desktop-back-nav">
                    <i class="ph-bold ph-arrow-left"></i> Costing &amp; BOM Hub
                </a>
                <h1>Product Costing &amp; BOM Formulation</h1>
                <p>Track manufacturing recipes, department formulation costs, and unit profit margins.</p>
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <button type="button" onclick="openAddDeptModal()" class="btn-topbar-sec">
                    <i class="ph-bold ph-plus-circle"></i> Add Department
                </button>
                <a href="{{ route('product-costing', ['hide_list' => 1]) }}" class="btn-topbar-add">
                    <i class="ph-bold ph-calculator"></i> + Add Costing
                </a>
            </div>
        </div>

        {{-- Summary KPI Cards --}}
        <div class="kpi-grid">
            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #eff6ff; color: #2563eb;">
                    <i class="ph-duotone ph-coins"></i>
                </div>
                <div>
                    <div class="kpi-label">Total Formulations Value</div>
                    <div class="kpi-value">₹ {{ number_format($totalStockValue ?? 0, 2) }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #f0fdf4; color: #16a34a;">
                    <i class="ph-duotone ph-buildings"></i>
                </div>
                <div>
                    <div class="kpi-label">Manufacturing Departments</div>
                    <div class="kpi-value" style="color: #16a34a;">{{ count($mfgDepartments ?? []) }}</div>
                </div>
            </div>

            <div class="kpi-card">
                <div class="kpi-icon-wrap" style="background: #faf5ff; color: #9333ea;">
                    <i class="ph-duotone ph-package"></i>
                </div>
                <div>
                    <div class="kpi-label">Active Formulated Items</div>
                    <div class="kpi-value" style="color: #9333ea;">{{ count($itemsWithCosting ?? []) }}</div>
                </div>
            </div>
        </div>

        {{-- Manufacturing Departments Panel --}}
        <div class="card-panel">
            <div class="trans-toolbar">
                <span class="trans-title-lbl">
                    <i class="ph-bold ph-factory" style="color: #2563eb;"></i>
                    Manufacturing Departments ({{ count($mfgDepartments ?? []) }})
                </span>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="tb-btn xls-btn" onclick="exportTableToExcel('productListTable','Product_Departments')">
                        <i class="ph-bold ph-file-xls"></i> Excel
                    </button>
                    <button type="button" class="tb-btn" onclick="window.print()">
                        <i class="ph-bold ph-printer"></i> Print
                    </button>
                    <button type="button" onclick="openAddDeptModal()" class="tb-btn" style="background: #eff6ff; color: #2563eb; border-color: #bfdbfe;">
                        <i class="ph-bold ph-plus"></i> Add Dept
                    </button>
                </div>
            </div>

            <div class="trans-search-bar">
                <input type="text" id="itemSearchInput" placeholder="🔍 Search department by name..." oninput="applyFilter()">
            </div>

            @if(empty($mfgDepartments) || $mfgDepartments->isEmpty())
                <div style="text-align: center; padding: 48px 20px; color: #64748b;">
                    <i class="ph-duotone ph-buildings" style="font-size: 40px; color: #cbd5e1; display: block; margin-bottom: 10px;"></i>
                    <h2 style="margin: 0 0 6px 0; font-size: 17px; color: #0f172a; font-weight: 800;">No departments yet</h2>
                    <p style="margin: 0 0 18px 0; color: #64748b; font-size: 13px;">Add your manufacturing department or create a BOM costing formulation to get started.</p>
                    <div style="display: flex; gap: 10px; justify-content: center; align-items: center;">
                        <button type="button" onclick="openAddDeptModal()" class="btn-topbar-add">+ Add Department</button>
                    </div>
                </div>
            @else
                <div style="overflow-x: auto;">
                    <table class="tbl" id="productListTable">
                        <thead>
                            <tr>
                                <th style="width: 60px;">S.No</th>
                                <th>Department Name</th>
                                <th>Created Date</th>
                                <th style="text-align: right; width: 140px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mfgDepartments as $idx => $dept)
                                <tr class="product-row" onclick="window.location.href='{{ route('product-costing', ['item_id' => $dept->id]) }}'" style="cursor: pointer;">
                                    <td style="color: #94a3b8; font-weight: 700;">{{ $idx + 1 }}</td>
                                    <td>
                                        <div style="font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                                            <i class="ph-bold ph-buildings" style="color: #2563eb;"></i>
                                            <span>{{ $dept->department_name }}</span>
                                        </div>
                                    </td>
                                    <td style="color: #64748b;">{{ date('d-m-Y', strtotime($dept->created_at ?: now())) }}</td>
                                    <td style="text-align: right;" onclick="event.stopPropagation();">
                                        <a href="{{ route('product-costing', ['item_id' => $dept->id]) }}" style="padding: 6px 14px; background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; border-radius: 8px; font-size: 12.5px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="ph-bold ph-calculator"></i> View / Edit
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Catalog Items Costing Formulations Section --}}
        @if(isset($itemsWithCosting) && $itemsWithCosting->isNotEmpty())
        <div class="card-panel">
            <div class="trans-toolbar">
                <span class="trans-title-lbl">
                    <i class="ph-bold ph-package" style="color: #2563eb;"></i>
                    Catalog Products &amp; Costed Items ({{ count($itemsWithCosting) }})
                </span>
            </div>
            <div style="overflow-x: auto;">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th>Product Name</th>
                            <th>Code / SKU</th>
                            <th style="text-align: center;">Unit</th>
                            <th style="text-align: right;">Cost Price / BOM</th>
                            <th style="text-align: right;">Selling Price</th>
                            <th>Costing Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($itemsWithCosting as $index => $row)
                        @php $item = $row['item']; @endphp
                        <tr>
                            <td style="color: #94a3b8; font-weight: 700;">{{ $index + 1 }}</td>
                            <td style="font-weight: 800; color: #0f172a;">{{ $item->item_name }}</td>
                            <td style="font-family: ui-monospace, SFMono-Regular, monospace; color: #64748b; font-weight: 600;">{{ $item->item_code ?: '—' }}</td>
                            <td style="text-align: center; font-weight: 700; color: #475569;">{{ $item->unit ?: 'PCS' }}</td>
                            <td style="text-align: right; font-weight: 800; color: #0f172a;">{{ number_format($row['unit_cost'], 2) }}</td>
                            <td style="text-align: right; font-weight: 700; color: #334155;">{{ number_format($row['sale_price'], 2) }}</td>
                            <td>
                                @if($row['is_costed'])
                                    <span style="background: #eff6ff; color: #1d4ed8; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 700; border: 1px solid #bfdbfe;">
                                        BOM Active
                                    </span>
                                @else
                                    <span style="background: #f1f5f9; color: #64748b; padding: 3px 10px; border-radius: 20px; font-size: 11.5px; font-weight: 700; border: 1px solid #cbd5e1;">
                                        Uncosted
                                    </span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('product-costing', ['item_id' => $item->id]) }}" style="padding: 6px 14px; background: #2563eb; color: #fff; border-radius: 8px; font-size: 12.5px; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                                    View / Edit
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

    </div>
</div>

{{-- Add Department Modal --}}
<div class="sw-modal-backdrop" id="addDeptModal">
    <div class="sw-modal-card">
        <form method="POST" action="{{ route('save-department') }}">
            @csrf
            <input type="hidden" name="dept_type" value="manufacturing">
            <div class="sw-modal-header">
                <div style="font-size: 16px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <i class="ph-bold ph-buildings" style="color: #2563eb;"></i> Add Manufacturing Department
                </div>
                <button type="button" onclick="closeAddDeptModal()" style="background: none; border: none; font-size: 20px; color: #64748b; cursor: pointer;">&times;</button>
            </div>
            <div class="sw-modal-body">
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 800; color: #475569; text-transform: uppercase; margin-bottom: 8px;">DEPARTMENT NAME *</label>
                    <input type="text" name="department_name" required placeholder="e.g. Cutting &amp; Stitching, Injection Molding..." style="width: 100%; padding: 11px 14px; border: 1.5px solid #cbd5e1; border-radius: 9px; font-size: 14px; box-sizing: border-box; outline: none;">
                </div>
            </div>
            <div class="sw-modal-footer">
                <button type="button" onclick="closeAddDeptModal()" style="padding: 10px 18px; background: #fff; color: #475569; border: 1.5px solid #cbd5e1; border-radius: 9px; font-size: 13.5px; font-weight: 700; cursor: pointer;">Cancel</button>
                <button type="submit" style="padding: 10px 22px; background: #2563eb; color: #fff; border: none; border-radius: 9px; font-size: 13.5px; font-weight: 700; cursor: pointer; box-shadow: 0 4px 12px rgba(37,99,235,0.25);">Save Department</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddDeptModal() {
        document.getElementById('addDeptModal').classList.add('active');
    }
    function closeAddDeptModal() {
        document.getElementById('addDeptModal').classList.remove('active');
    }
    window.openMfgAddDeptModal = openAddDeptModal;

    function applyFilter() {
        const q = document.getElementById('itemSearchInput').value.trim().toLowerCase();
        const rows = document.querySelectorAll('#productListTable tbody tr.product-row');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = (q.length === 0 || text.includes(q)) ? '' : 'none';
        });
    }

    function exportTableToExcel(tableID, filename = ''){
        const tableSelect = document.getElementById(tableID);
        if(!tableSelect) return;
        let tableHTML = tableSelect.outerHTML.replace(/ /g, '%20');
        const downloadLink = document.createElement("a");
        filename = filename ? filename + '.xls' : 'excel_data.xls';
        downloadLink.href = 'data:application/vnd.ms-excel,' + tableHTML;
        downloadLink.download = filename;
        document.body.appendChild(downloadLink);
        downloadLink.click();
        document.body.removeChild(downloadLink);
    }
</script>
@endsection
