@extends('layouts.app')

@section('title', 'Settings — Successworks')

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 8px;">
        <i class="ph ph-gear" style="color: #2563eb;"></i> Settings
    </div>
@endsection

@push('head')
<style>
    :root {
        --blue: #2563eb;
        --blue-hover: #1d4ed8;
        --border: #e2e8f0;
        --muted: #64748b;
        --text: #0f172a;
        --bg-subtle: #f8fafc;
    }

    html body .app .main {
        height: 100vh;
        display: flex;
        flex-direction: column;
        overflow: hidden !important;
    }

    .settings-content-wrapper {
        flex: 1 1 auto;
        overflow-y: auto !important;
        overflow-x: hidden;
        padding: 0 !important;
        width: 100%;
        height: calc(100vh - 60px);
        -webkit-overflow-scrolling: touch;
    }

    .settings-container {
        padding: 20px 24px 100px;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
    }

    .settings-wrap {
        display: flex;
        flex-direction: row;
        gap: 24px;
        align-items: flex-start;
        width: 100%;
    }

    .settings-col {
        flex: 1;
        min-width: 320px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    @media (max-width: 900px) {
        .settings-wrap {
            flex-direction: column;
        }
        .settings-col {
            width: 100%;
            min-width: 0;
        }
        .settings-container {
            padding: 16px;
        }
    }

    .settings-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    .settings-card h3 {
        font-size: 15px;
        font-weight: 700;
        color: var(--text);
        margin: 0 0 4px;
    }

    .settings-subtext {
        font-size: 12px;
        color: var(--muted);
        margin-bottom: 18px;
    }

    /* Logo Preview */
    .logo-preview-box {
        width: 110px;
        height: 110px;
        border-radius: 10px;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        color: var(--muted);
        overflow: hidden;
        border: 2px dashed #cbd5e1;
        margin-bottom: 14px;
        position: relative;
    }
    .logo-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .upload-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #f8fafc;
        border: 1px solid var(--border);
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        color: var(--blue);
        cursor: pointer;
        transition: all 0.15s;
    }
    .upload-btn:hover {
        background: #eff6ff;
        border-color: #bfdbfe;
    }

    /* Firms List */
    .firm-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 14px;
        border: 1px solid var(--border);
        border-radius: 8px;
        margin-bottom: 10px;
        position: relative;
        background: #fff;
        transition: border-color 0.15s;
    }
    .firm-row.active-firm {
        border-color: #93c5fd;
        background: #f0f7ff;
    }
    .firm-name {
        font-weight: 700;
        font-size: 13.5px;
        color: var(--text);
    }
    .firm-meta {
        font-size: 11.5px;
        color: var(--muted);
        margin-top: 3px;
    }
    .firm-active-badge {
        font-size: 10.5px;
        font-weight: 700;
        color: var(--blue);
        text-transform: uppercase;
        letter-spacing: .4px;
        background: #dbeafe;
        padding: 4px 10px;
        border-radius: 9999px;
        margin-right: 8px;
    }
    .firm-switch-btn {
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        background: #e2e8f0;
        padding: 4px 10px;
        border-radius: 9999px;
        margin-right: 8px;
        transition: background 0.15s;
    }
    .firm-switch-btn:hover {
        background: #cbd5e1;
    }

    /* 3-Dot Action Menu */
    .firm-dots-btn {
        background: none;
        border: none;
        font-size: 18px;
        color: var(--muted);
        cursor: pointer;
        padding: 4px 8px;
        line-height: 1;
        border-radius: 4px;
    }
    .firm-dots-btn:hover {
        background: #f1f5f9;
        color: var(--text);
    }
    .firm-action-menu {
        display: none;
        position: absolute;
        right: 12px;
        top: 42px;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 8px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        z-index: 50;
        min-width: 130px;
        overflow: hidden;
    }
    .firm-action-menu.open {
        display: block;
    }
    .firm-action-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        text-decoration: none;
        cursor: pointer;
        background: none;
        border: none;
        width: 100%;
        text-align: left;
        border-bottom: 1px solid #f1f5f9;
    }
    .firm-action-item:last-child {
        border-bottom: none;
    }
    .firm-action-item:hover {
        background: #f8fafc;
        color: var(--blue);
    }
    .firm-action-item.delete {
        color: #dc2626;
    }
    .firm-action-item.delete:hover {
        background: #fef2f2;
        color: #b91c1c;
    }

    /* Form Fields */
    .form-group {
        margin-bottom: 16px;
    }
    .form-label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .5px;
        margin-bottom: 6px;
    }
    .form-control {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: 6px;
        padding: 9px 12px;
        font-size: 13px;
        color: var(--text);
        background: #fff;
        box-sizing: border-box;
        outline: none;
        transition: border-color 0.15s;
    }
    .form-control:focus {
        border-color: var(--blue);
        box-shadow: 0 0 0 2px rgba(37,99,235,0.1);
    }
    .form-helper {
        font-size: 11px;
        color: var(--muted);
        margin-top: 4px;
    }

    .btn-primary {
        background: var(--blue);
        color: #fff;
        border: none;
        padding: 10px 20px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        transition: background 0.15s;
    }
    .btn-primary:hover {
        background: var(--blue-hover);
    }
    .btn-primary:disabled {
        background: #94a3b8;
        cursor: not-allowed;
    }

    /* Modal */
    .firm-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.5);
        z-index: 1000;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .firm-modal-overlay.open {
        display: flex;
    }
    .firm-modal-box {
        background: #fff;
        border-radius: 14px;
        max-width: 480px;
        width: 100%;
        padding: 28px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    .firm-modal-box h3 {
        font-size: 16px;
        font-weight: 700;
        margin: 0 0 18px;
    }
</style>
@endpush

@section('content')
<div class="content settings-content-wrapper">
    <div class="settings-container">

    @if(session('success') || request('saved'))
        <div style="background: #e7f7ee; color: #166534; border: 1px solid #bbf7d0; padding: 12px 18px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-bottom: 20px; display: flex; align-items: center; gap: 8px;">
            <i class="ph-fill ph-check-circle" style="font-size: 18px; color: #16a34a;"></i> Settings saved successfully!
        </div>
    @endif

    <div class="settings-wrap">
        {{-- LEFT COLUMN: Manage Firms, Change Password, Page Security --}}
        <div class="settings-col">

            {{-- 1. Manage Firms --}}
            <div class="settings-card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                    <h3>Manage Firms</h3>
                    <span style="font-size: 12px; color: var(--muted); font-weight: 600;">
                        <b>{{ $totalFirms }}</b> of <b>{{ $isAdminUser ? '∞' : $firmLimit }}</b> firms
                    </span>
                </div>
                <div class="settings-subtext">Switch between companies, add new business branches, or update existing details.</div>

                <div style="margin-bottom: 16px;">
                    @foreach($allFirms as $firm)
                        @php $isActive = ((int)$firm->id === (int)$companyId); @endphp
                        <div class="firm-row {{ $isActive ? 'active-firm' : '' }}">
                            <div>
                                <div class="firm-name">{{ $firm->company_name }}</div>
                                <div class="firm-meta">
                                    {{ $firm->business_type ?: 'Business' }} · Added {{ $firm->created_at ? date('d M Y', strtotime($firm->created_at)) : 'Recently' }}
                                </div>
                            </div>
                            <div style="display: flex; align-items: center;">
                                @if($isActive)
                                    <span class="firm-active-badge">Active</span>
                                @else
                                    <a href="{{ route('company.enter', $firm->id) }}" class="firm-switch-btn">Switch</a>
                                @endif

                                <button type="button" class="firm-dots-btn" onclick="toggleFirmMenu(event, {{ $firm->id }})">⋮</button>
                                <div class="firm-action-menu" id="firm-menu-{{ $firm->id }}">
                                    <button type="button" class="firm-action-item" onclick="openEditFirmModal({{ json_encode($firm) }})"><i class="ph ph-pencil-simple ui-ico" aria-hidden="true"></i> Edit</button>
                                    <button type="button" class="firm-action-item delete" onclick="deleteFirm({{ $firm->id }}, {{ $totalFirms }})"><i class="ph ph-trash ui-ico" aria-hidden="true"></i> Delete</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($canAddMoreFirms)
                    <button type="button" class="btn-primary" onclick="openAddFirmModal()">
                        <i class="ph ph-plus" style="font-size: 15px;"></i> Add New Firm
                    </button>
                @else
                    <button type="button" class="btn-primary" disabled>
                        <i class="ph ph-plus" style="font-size: 15px;"></i> Add New Firm
                    </button>
                    <div style="font-size: 11.5px; color: var(--muted); margin-top: 8px;">
                        {{ $hasActiveSubscription ? "You have reached the limit of " . $firmLimit . " firms." : 'Subscribe to a plan to add multiple firms.' }}
                    </div>
                @endif
            </div>

            {{-- 2. Change Password --}}
            <div class="settings-card">
                <h3>Change Password</h3>
                <div class="settings-subtext">Update the account password used to sign in to Successworks.</div>

                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <div style="position: relative;">
                        <input type="password" id="cpCurrentPassword" class="form-control" autocomplete="current-password" style="padding-right: 40px;">
                        <button type="button" class="pw-toggle-btn" data-target="cpCurrentPassword" aria-label="Toggle password" style="position: absolute; right: 0; top: 0; height: 100%; width: 38px; border: none; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--muted);"></button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="cpNewPassword" class="form-control" autocomplete="new-password" style="padding-right: 40px;">
                        <button type="button" class="pw-toggle-btn" data-target="cpNewPassword" aria-label="Toggle password" style="position: absolute; right: 0; top: 0; height: 100%; width: 38px; border: none; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--muted);"></button>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <div style="position: relative;">
                        <input type="password" id="cpConfirmPassword" class="form-control" autocomplete="new-password" style="padding-right: 40px;">
                        <button type="button" class="pw-toggle-btn" data-target="cpConfirmPassword" aria-label="Toggle password" style="position: absolute; right: 0; top: 0; height: 100%; width: 38px; border: none; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--muted);"></button>
                    </div>
                </div>

                <div id="cpMessage" style="display:none; font-size: 12.5px; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px;"></div>

                <button type="button" id="cpSubmitBtn" class="btn-primary" onclick="submitChangePassword()">Change Password</button>
            </div>

            {{-- 3. Page Security (Page Locks) --}}
            <div class="settings-card">
                <h3>Page Security</h3>
                <div class="settings-subtext">Protect sensitive financial and management screens with a password/PIN lock.</div>

                <div style="margin-bottom: 20px;">
                    <label class="form-label">Select Pages to Lock</label>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; margin-top: 8px;">
                        @foreach($protectablePages as $key => $label)
                            @php $isLocked = isset($lockedPagesMap[$key]); @endphp
                            <label style="display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid {{ $isLocked ? '#fca5a5' : 'var(--border)' }}; background: {{ $isLocked ? '#fef2f2' : '#fff' }}; border-radius: 8px; cursor: pointer; transition: all 0.2s;">
                                <input type="checkbox" class="page-lock-checkbox" value="{{ $key }}" {{ $isLocked ? 'checked' : '' }} style="width: 16px; height: 16px; accent-color: var(--blue);" onchange="this.parentElement.style.background = this.checked ? '#fef2f2' : '#fff'; this.parentElement.style.borderColor = this.checked ? '#fca5a5' : 'var(--border)';">
                                <span style="font-size: 13px; font-weight: 600; color: #334155;">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Set One Password for All Locked Pages</label>
                    <div style="position: relative; max-width: 400px;">
                        <input type="password" id="bulkLockPassword" class="form-control" autocomplete="new-password" placeholder="Enter PIN / Password (min 4 chars)" style="padding-right: 40px;">
                        <button type="button" class="pw-toggle-btn" data-target="bulkLockPassword" aria-label="Toggle password" style="position: absolute; right: 0; top: 0; height: 100%; width: 38px; border: none; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--muted);"></button>
                    </div>
                    <div class="form-helper">If you already have locked pages, you can leave this blank to keep using the existing password.</div>
                </div>

                <div id="bulkLockMessage" style="display:none; padding: 10px 14px; border-radius: 6px; font-size: 12.5px; margin-bottom: 14px;"></div>

                <button type="button" class="btn-primary" onclick="saveBulkPageLocks()">Save Security Settings</button>
            </div>

        </div>

        {{-- RIGHT COLUMN: Invoice Branding & Company Profile --}}
        <div class="settings-col">
            <div class="settings-card">
                <h3>Invoice Branding &amp; Company Profile</h3>
                <div class="settings-subtext">Information shown on printed invoices, delivery challans, and vouchers.</div>

                <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- Logo Upload --}}
                    <div class="form-group">
                        <label class="form-label">Company Logo</label>
                        <div class="logo-preview-box" id="logoPreview">
                            @if($hasLogo)
                                <img src="{{ asset($company->logo_path) }}" id="logoImg" alt="Company Logo">
                            @else
                                <span id="logoPlaceholder">NO LOGO</span>
                            @endif
                        </div>
                        <label for="logoInput" class="upload-btn">
                            <i class="ph ph-upload-simple" style="font-size: 16px;"></i> Choose New Logo
                        </label>
                        <input type="file" name="company_logo" id="logoInput" accept="image/jpeg,image/png,image/webp,image/svg+xml" style="display:none;" onchange="previewLogo(this)">
                        <div class="form-helper">Recommended: square PNG with transparent background. Resized automatically up to 500px.</div>
                    </div>

                    {{-- Signatory Name --}}
                    <div class="form-group">
                        <label class="form-label">Authorized Signatory Name</label>
                        <input type="text" name="signatory_name" class="form-control" placeholder="e.g. Authorized Signatory" value="{{ old('signatory_name', $company->signatory_name) }}">
                        <div class="form-helper">Printed below the signature line on bills &amp; invoices.</div>
                    </div>

                    <hr style="border: 0; border-top: 1px solid var(--border); margin: 20px 0;">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                        <div class="form-group" style="grid-column: span 2;">
                            <label class="form-label">Company / Firm Name *</label>
                            <input type="text" name="company_name" class="form-control" required value="{{ old('company_name', $company->company_name) }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label">GSTIN</label>
                            <input type="text" name="gstin" class="form-control" maxlength="15" placeholder="e.g. 24AAAAA0000A1Z5" value="{{ old('gstin', $company->gstin) }}" style="text-transform: uppercase;">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone_number" class="form-control" placeholder="e.g. +91 98765 43210" value="{{ old('phone_number', $company->phone_number) }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="e.g. info@business.com" value="{{ old('email', $company->email) }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label">State</label>
                            <input type="text" name="state" class="form-control" placeholder="e.g. Gujarat" value="{{ old('state', $company->state) }}">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Invoice Prefix</label>
                            <input type="text" name="invoice_prefix" class="form-control" placeholder="e.g. INV-" value="{{ old('invoice_prefix', $company->invoice_prefix) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Full Business Address</label>
                        <textarea name="address" rows="2" class="form-control" placeholder="Shop/Plot no., Street, City, Pincode">{{ old('address', $company->address) }}</textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Invoice Footer Terms / Note</label>
                        <textarea name="invoice_note" rows="2" class="form-control" placeholder="e.g. Subject to local jurisdiction. Goods once sold will not be taken back.">{{ old('invoice_note', $company->invoice_note) }}</textarea>
                    </div>

                    <hr style="border: 0; border-top: 1px solid var(--border); margin: 20px 0;">

                    <h4 style="font-size: 13.5px; font-weight: 700; margin: 0 0 14px; color: var(--text);">Bank &amp; Payment Details</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                        <div class="form-group">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control" placeholder="e.g. HDFC Bank" value="{{ old('bank_name', $company->bank_name) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="bank_account_no" class="form-control" placeholder="e.g. 50200012345678" value="{{ old('bank_account_no', $company->bank_account_no) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">IFSC Code</label>
                            <input type="text" name="bank_ifsc" class="form-control" placeholder="e.g. HDFC0001234" value="{{ old('bank_ifsc', $company->bank_ifsc) }}" style="text-transform: uppercase;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">UPI ID</label>
                            <input type="text" name="upi_id" class="form-control" placeholder="e.g. merchant@okhdfcbank" value="{{ old('upi_id', $company->upi_id) }}">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="margin-top: 10px; width: 100%; height: 42px;">
                        <i class="ph ph-floppy-disk" style="font-size: 16px;"></i> Save All Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
</div>

{{-- Add / Edit Firm Modal --}}
<div class="firm-modal-overlay" id="addFirmModal" onclick="if(event.target===this) this.classList.remove('open')">
    <div class="firm-modal-box">
        <h3 id="firmModalTitle">Add New Firm</h3>
        <form action="{{ route('company.store') }}" method="POST" id="firmForm">
            @csrf
            <input type="hidden" name="company_id" id="editFirmId" value="">

            <div class="form-group">
                <label class="form-label">Firm / Company Name *</label>
                <input type="text" name="company_name" id="firmNameInput" class="form-control" required placeholder="e.g. Shreenath Traders">
            </div>
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" id="firmEmailInput" class="form-control" placeholder="e.g. info@shreenath.com">
            </div>
            <div class="form-group">
                <label class="form-label">Business Type</label>
                <input type="text" name="business_type" id="firmTypeInput" class="form-control" placeholder="e.g. Manufacturing / Retail Shop">
            </div>
            <div class="form-group">
                <label class="form-label">GSTIN</label>
                <input type="text" name="gstin" id="firmGstinInput" class="form-control" maxlength="15" style="text-transform:uppercase;" placeholder="Optional 15-digit GSTIN" oninput="this.value=this.value.toUpperCase(); handleFirmGstinInput(this.value);">
                <div id="firmGstinHint" style="font-size:11.5px; margin-top:4px; min-height:16px;"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone_number" id="firmPhoneInput" class="form-control" placeholder="Optional">
            </div>
            <div class="form-group">
                <label class="form-label">Address</label>
                <input type="text" name="address" id="firmAddressInput" class="form-control" placeholder="Optional">
            </div>
            <div style="display:flex; gap:12px; margin-top:24px;">
                <button type="button" class="upload-btn" onclick="document.getElementById('addFirmModal').classList.remove('open')" style="flex:1; justify-content:center;">Cancel</button>
                <button type="submit" class="btn-primary" id="firmSubmitBtn" style="flex:1;">Create Firm</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
const PW_EYE_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
const PW_EYE_OFF_SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.62 21.62 0 0 1 5.06-6.06M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.6 21.6 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

document.querySelectorAll('.pw-toggle-btn').forEach(function(btn) {
    btn.innerHTML = PW_EYE_SVG;
});

document.addEventListener('click', function(e) {
    const btn = e.target.closest ? e.target.closest('.pw-toggle-btn') : null;
    if (!btn) return;

    const input = document.getElementById(btn.getAttribute('data-target'));
    if (!input) return;

    const isShowing = input.type === 'text';
    input.type = isShowing ? 'password' : 'text';
    btn.innerHTML = isShowing ? PW_EYE_SVG : PW_EYE_OFF_SVG;
    btn.setAttribute('aria-label', isShowing ? 'Show password' : 'Hide password');
});

function toggleFirmMenu(e, id) {
    e.stopPropagation();
    document.querySelectorAll('.firm-action-menu').forEach(m => m.classList.remove('open'));
    const menu = document.getElementById('firm-menu-' + id);
    if (menu) menu.classList.toggle('open');
}

document.addEventListener('click', function() {
    document.querySelectorAll('.firm-action-menu').forEach(m => m.classList.remove('open'));
});

function openAddFirmModal() {
    document.getElementById('firmModalTitle').textContent = 'Add New Firm';
    document.getElementById('firmSubmitBtn').textContent = 'Create Firm';
    document.getElementById('firmForm').reset();
    document.getElementById('editFirmId').value = '';
    document.getElementById('addFirmModal').classList.add('open');
}

function openEditFirmModal(firmData) {
    document.getElementById('firmModalTitle').textContent = 'Edit Firm Details';
    document.getElementById('firmSubmitBtn').textContent = 'Save Changes';
    
    document.getElementById('editFirmId').value = firmData.id;
    document.getElementById('firmNameInput').value = firmData.company_name || '';
    document.getElementById('firmEmailInput').value = firmData.email || '';
    document.getElementById('firmTypeInput').value = firmData.business_type || '';
    document.getElementById('firmGstinInput').value = firmData.gstin || '';
    document.getElementById('firmPhoneInput').value = firmData.phone_number || '';
    document.getElementById('firmAddressInput').value = firmData.address || '';
    
    document.getElementById('addFirmModal').classList.add('open');
}

const FIRM_GSTIN_FORMAT = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/;
function handleFirmGstinInput(value) {
    const hint = document.getElementById('firmGstinHint');
    value = (value || '').trim();
    if (!value || value.length < 15) {
        hint.textContent = '';
        return;
    }
    if (FIRM_GSTIN_FORMAT.test(value)) {
        hint.textContent = '✓ Looking up GSTIN…';
        hint.style.color = '#16a34a';

        fetch("{{ route('lookup-gstin') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}'
            },
            body: 'gstin=' + encodeURIComponent(value)
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const nameEl = document.getElementById('firmNameInput');
                if (nameEl && !nameEl.value.trim() && data.business_name) {
                    nameEl.value = data.business_name;
                }
                const addrEl = document.getElementById('firmAddressInput');
                if (addrEl && !addrEl.value.trim() && data.address) {
                    addrEl.value = data.address + (data.pincode ? ' - ' + data.pincode : '');
                }
                hint.textContent = '✅ ' + (data.trade_name || data.legal_name || 'Business found') + ' — details auto-filled';
                hint.style.color = '#16a34a';
            } else {
                hint.textContent = '⚠️ ' + (data.message || 'Details not found. Enter manually.');
                hint.style.color = '#c9770a';
            }
        })
        .catch(() => {
            hint.textContent = '⚠️ Could not lookup GSTIN.';
            hint.style.color = '#c9770a';
        });
    } else {
        hint.textContent = '✗ Invalid GSTIN format';
        hint.style.color = '#dc2626';
    }
}

function deleteFirm(id, totalFirms) {
    document.querySelectorAll('.firm-action-menu').forEach(m => m.classList.remove('open'));
    if (totalFirms <= 1) {
        alert("You cannot delete your only firm.");
        return;
    }

    if (confirm("Are you sure you want to delete this firm? This action cannot be undone.")) {
        fetch("{{ url('/company/delete') }}/" + id, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Could not delete firm'));
            }
        })
        .catch(() => {
            alert('Network error while deleting firm.');
        });
    }
}

function previewLogo(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('logoPreview').innerHTML = '<img src="' + e.target.result + '" id="logoImg" alt="Company Logo">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function showChangePasswordMessage(text, isError) {
    const box = document.getElementById('cpMessage');
    box.textContent = text;
    box.style.display = 'block';
    box.style.background = isError ? '#fef2f2' : '#f0fdf4';
    box.style.color = isError ? '#dc2626' : '#16a34a';
    box.style.border = isError ? '1px solid #fecaca' : '1px solid #bbf7d0';
}

function submitChangePassword() {
    const currentPassword = document.getElementById('cpCurrentPassword').value;
    const newPassword = document.getElementById('cpNewPassword').value;
    const confirmPassword = document.getElementById('cpConfirmPassword').value;
    const btn = document.getElementById('cpSubmitBtn');

    if (!currentPassword || !newPassword || !confirmPassword) {
        showChangePasswordMessage('Please fill in all fields.', true);
        return;
    }
    if (newPassword !== confirmPassword) {
        showChangePasswordMessage('New password and confirmation do not match.', true);
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Updating...';

    const formData = new FormData();
    formData.append('current_password', currentPassword);
    formData.append('new_password', newPassword);
    formData.append('confirm_password', confirmPassword);

    fetch("{{ route('password.change') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(result => {
        btn.disabled = false;
        btn.textContent = 'Change Password';
        if (result.success) {
            showChangePasswordMessage(result.message || 'Password changed successfully.', false);
            document.getElementById('cpCurrentPassword').value = '';
            document.getElementById('cpNewPassword').value = '';
            document.getElementById('cpConfirmPassword').value = '';
        } else {
            showChangePasswordMessage(result.error || 'Could not change password.', true);
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.textContent = 'Change Password';
        showChangePasswordMessage('Network error. Please try again.', true);
    });
}

function saveBulkPageLocks() {
    const checkboxes = document.querySelectorAll('.page-lock-checkbox');
    const selectedKeys = [];
    checkboxes.forEach(cb => {
        if (cb.checked) selectedKeys.push(cb.value);
    });

    const pwd = document.getElementById('bulkLockPassword').value;
    const msgBox = document.getElementById('bulkLockMessage');

    const fd = new FormData();
    selectedKeys.forEach(key => fd.append('locked_keys[]', key));
    fd.append('password', pwd);

    fetch("{{ route('settings.page-lock') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        msgBox.style.display = 'block';
        if (res.success) {
            msgBox.style.background = '#f0fdf4';
            msgBox.style.color = '#15803d';
            msgBox.style.border = '1px solid #bbf7d0';
            msgBox.textContent = res.message || 'Security settings saved successfully!';
            setTimeout(() => location.reload(), 900);
        } else {
            msgBox.style.background = '#fef2f2';
            msgBox.style.color = '#dc2626';
            msgBox.style.border = '1px solid #fecaca';
            msgBox.textContent = res.message || 'Error saving security settings.';
        }
    })
    .catch(() => {
        msgBox.style.display = 'block';
        msgBox.style.background = '#fef2f2';
        msgBox.style.color = '#dc2626';
        msgBox.style.border = '1px solid #fecaca';
        msgBox.textContent = 'Network error. Please try again.';
    });
}
</script>
@endpush
@endsection
