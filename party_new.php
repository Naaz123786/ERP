<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'partydetails';

// ══════════════════════════════════════════════
// 🚀 EDIT MODE LOGIC
// ══════════════════════════════════════════════
$editMode = false;
$existingParty = [];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $partyId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
    $stmt->execute([$partyId, $company_id]);
    $party = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($party) {
        $editMode = true;
        $existingParty = $party;
    }
}

// 🚀 SAFELY EXTRACT CUSTOM FIELDS DATA
$af_data = [];
for ($i = 1; $i <= 4; $i++) {
    $raw = $existingParty['additional_field_'.$i] ?? '';
    $name = '';
    $val = '';
    $en = false;
    if ($raw !== '') {
        $en = true;
        if (strpos($raw, '|||') !== false) {
            $parts = explode('|||', $raw);
            $name = $parts[0];
            $val = $parts[1] ?? '';
        } else {
            $name = 'Custom Field ' . $i;
            $val = $raw;
        }
    }
    $af_data[$i] = ['name' => $name, 'val' => $val, 'en' => $en];
}

$indianStatesForParty = [
    'Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat',
    'Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh',
    'Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab',
    'Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh',
    'Uttarakhand','West Bengal',
    'Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu',
    'Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <title><?php echo $editMode ? 'Edit Party' : 'Add Party'; ?> — Successworks</title>

    <link href="theme.css?v=8" rel="stylesheet">
    <link href="app-layout.css?v=8" rel="stylesheet">

    <style>
        .party-page{max-width:1000px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
        .party-page-hd{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border);}
        .party-page-hd h2{font-size:16px;font-weight:800;margin:0;}
        .party-page-body{padding:22px 24px;}

        /* TABS MOBILE FIX */
        .party-tabs{display:flex;gap:28px;border-bottom:1px solid var(--border);margin:22px 0 20px; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch;}
        .party-tabs::-webkit-scrollbar { display: none; }
        .party-tab{padding-bottom:10px;font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;border-bottom:2px solid transparent;}
        .party-tab.active{color:var(--blue);border-bottom-color:var(--blue);}

        .show-detail-link{color:var(--blue);font-size:11.5px;font-weight:600;cursor:pointer;margin-top:6px;}

        .credit-limit-toggle{display:flex;align-items:center;gap:10px;font-size:12.5px;color:var(--muted);}
        .active-lbl-cl{color:var(--blue);font-weight:700;}
        .credit-limit-toggle .cc-switch{width:38px;height:20px;background:var(--blue);border-radius:100px;position:relative;cursor:pointer;}
        .credit-limit-toggle .cc-switch .knob{width:14px;height:14px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .15s;}
        .credit-limit-toggle .cc-switch.custom .knob{left:21px;}

        /* ADD FIELD CSS */
        .add-field-row { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; }
        .add-field-row input[type=checkbox] { width: 18px; height: 18px; cursor: pointer; margin: 0; accent-color: var(--blue); flex-shrink: 0; }
        .vyapar-input {
            flex: 1; width: 100%; border: 1px solid #d1d5db !important; border-radius: 6px !important;
            padding: 10px 12px !important; font-size: 13.5px !important; color: #334155 !important;
            outline: none !important; background: #fff !important; box-sizing: border-box !important;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .vyapar-input:focus { border-color: var(--blue) !important; box-shadow: 0 0 0 3px rgba(37,99,235,0.1) !important; }

        #detailedAddressBox input{ border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;background:transparent;padding:8px 2px; }
        #detailedAddressBox input:focus{border-bottom-color:var(--blue);box-shadow:none;}
        .party-page-footer{display:flex;justify-content:flex-end;gap:12px;padding:16px 24px;border-top:1px solid var(--border);background:#fff;}

        @media (max-width: 768px) {
            .add-field-row { gap: 10px; }
            .mobile-wrap { flex-wrap: wrap; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Parties &gt; <?php echo $editMode ? 'Edit Party' : 'Add Party'; ?></div>
            <div class="topbar-actions">
                <a href="parties.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
            <div class="party-page">
                <form action="add_party.php" method="POST">
                    
                    <input type="hidden" name="party_id" value="<?php echo $editMode ? $existingParty['id'] : ''; ?>">

                    <div class="party-page-hd">
                        <h2><?php echo $editMode ? 'Edit Party' : 'Add Party'; ?></h2>
                    </div>

                    <div class="party-page-body">
                        <!-- MAIN FORM ROW -->
                        <div class="mrow">
                            <div class="mfg">
                                <label class="req">Party Name</label>
                                <input type="text" name="party_name" id="partyNameInput" value="<?php echo $editMode ? htmlspecialchars($existingParty['party_name']) : ''; ?>" required>
                            </div>
                            <div class="mfg">
                                <label>GSTIN <span title="Goods and Services Tax Identification Number" style="color:var(--muted);cursor:help;">ⓘ</span></label>
                                <input type="text" name="gstin" id="gstinInput" maxlength="15" style="text-transform:uppercase;" 
                                       value="<?php echo $editMode ? htmlspecialchars($existingParty['gstin'] ?? '') : ''; ?>" 
                                       oninput="this.value=this.value.toUpperCase(); handleGstinInput(this.value);">
                                <div style="font-size:11px;color:var(--blue) !important;margin-top:3px;">Enter GSTIN to auto-fill business name &amp; address</div>
                                <div id="gstinHint" style="font-size:11.5px;margin-top:3px;min-height:14px;"></div>
                            </div>
                            <div class="mfg">
                                <label>Phone Number</label>
                                <input type="text" name="phone_number" value="<?php echo $editMode ? htmlspecialchars($existingParty['phone_number'] ?? '') : ''; ?>">
                            </div>
                        </div>

                        <!-- 🚀 MAGIC CUSTOM FIELDS SECTION (APPEARS ON MAIN FORM) -->
                        <div class="mrow" id="main-custom-fields" style="margin-top: 16px; flex-wrap: wrap; gap: 14px; display: none !important;">
                            <?php for($i=1; $i<=4; $i++): ?>
                            <div class="mfg" id="main_af_group_<?php echo $i; ?>" style="flex:1; min-width:200px; display: <?php echo $af_data[$i]['en'] ? 'block' : 'none'; ?> !important;">
                                <label id="main_af_label_<?php echo $i; ?>" style="color:var(--blue); font-weight:700;">
                                    <?php echo htmlspecialchars($af_data[$i]['name'] ?: 'Custom Field '.$i); ?>
                                </label>
                                <input type="text" name="additional_field_<?php echo $i; ?>_value" 
                                       id="main_af_val_<?php echo $i; ?>"
                                       class="vyapar-input"
                                       value="<?php echo htmlspecialchars($af_data[$i]['val']); ?>" 
                                       placeholder="Enter Value">
                            </div>
                            <?php endfor; ?>
                        </div>

                        <div class="party-tabs">
                            <div class="party-tab active" onclick="switchPartyTab(this,'tab-gst')">GST &amp; Address</div>
                            <div class="party-tab" onclick="switchPartyTab(this,'tab-credit')">Credit &amp; Balance</div>
                            <div class="party-tab" onclick="switchPartyTab(this,'tab-additional')">Additional Fields</div>
                        </div>

                        <!-- TAB 1: GST & ADDRESS -->
                        <div id="tab-gst" class="party-tab-panel">
                            <div class="mgrid3">
                                <div style="display:flex;flex-direction:column;gap:14px">
                                    <div class="mfg"><label>GST Type</label>
                                        <?php $gType = $editMode ? ($existingParty['gst_type'] ?? '') : ''; ?>
                                        <select name="gst_type" id="gstTypeSelect">
                                            <option <?php echo $gType==='Unregistered/Consumer' ? 'selected' : ''; ?>>Unregistered/Consumer</option>
                                            <option <?php echo $gType==='Registered Business - Regular' ? 'selected' : ''; ?>>Registered Business - Regular</option>
                                            <option <?php echo $gType==='Registered Business - Composition' ? 'selected' : ''; ?>>Registered Business - Composition</option>
                                        </select>
                                    </div>
                                    <div class="mfg"><label>State</label>
                                        <select name="state" id="stateSelect">
                                            <option value="">Select State</option>
                                            <?php foreach ($indianStatesForParty as $st): ?>
                                                <option <?php echo ($editMode && ($existingParty['state'] ?? '') === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mfg"><label>Email ID</label>
                                        <input type="email" name="email" value="<?php echo $editMode ? htmlspecialchars($existingParty['email'] ?? '') : ''; ?>">
                                    </div>
                                </div>
                                <div>
                                    <div class="msec-title">Billing Address</div>
                                    <div class="mfg">
                                        <textarea name="billing_address" id="billingAddressTa" rows="4" placeholder="Billing Address"><?php echo $editMode ? htmlspecialchars($existingParty['billing_address'] ?? '') : ''; ?></textarea>
                                    </div>
                                    <div class="show-detail-link" onclick="toggleDetailedAddress()">👁 Show Detailed Address</div>
                                    
                                    <?php $hasDetailAddress = $editMode && (!empty($existingParty['billing_pincode']) || !empty($existingParty['billing_city'])); ?>
                                    <div id="detailedAddressBox" style="display:<?php echo $hasDetailAddress ? 'flex' : 'none'; ?>; margin-top:10px; flex-direction:column; gap:8px;">
                                        <input type="text" name="billing_pincode" placeholder="Pincode" value="<?php echo $editMode ? htmlspecialchars($existingParty['billing_pincode'] ?? '') : ''; ?>">
                                        <input type="text" name="billing_city" placeholder="City" value="<?php echo $editMode ? htmlspecialchars($existingParty['billing_city'] ?? '') : ''; ?>">
                                    </div>
                                </div>
                                <div>
                                    <div class="msec-title">Shipping Address</div>
                                    <div class="mfg">
                                        <textarea name="shipping_address" rows="4" placeholder="Same as billing if left blank"><?php echo $editMode ? htmlspecialchars($existingParty['shipping_address'] ?? '') : ''; ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: CREDIT & BALANCE -->
                        <div id="tab-credit" class="party-tab-panel" style="display:none;">
                            <div class="mrow">
                                <div class="mfg"><label>Opening Balance</label>
                                    <input type="number" step="0.01" name="opening_balance" placeholder="0" value="<?php echo $editMode ? htmlspecialchars($existingParty['opening_balance'] ?? '') : ''; ?>">
                                </div>
                                <div class="mfg"><label>As Of Date</label>
                                    <input type="date" name="opening_balance_date" id="openingBalDate" value="<?php echo $editMode ? htmlspecialchars($existingParty['opening_balance_date'] ?? '') : ''; ?>">
                                </div>
                            </div>
                            <div style="margin-top:20px;">
                                <?php 
                                    $clType = $editMode ? ($existingParty['credit_limit_type'] ?? 'no_limit') : 'no_limit';
                                    $isCustomLimit = ($clType === 'custom');
                                ?>
                                <label style="font-size:12.5px;font-weight:600;color:var(--text);">Credit Limit <span title="Maximum outstanding balance allowed for this party" style="color:var(--muted);cursor:help;">ⓘ</span></label>
                                <div class="credit-limit-toggle" style="margin-top:10px;">
                                    <span id="lblNoLimit" class="<?php echo !$isCustomLimit ? 'active-lbl-cl' : ''; ?>">No Limit</span>
                                    <div class="cc-switch <?php echo $isCustomLimit ? 'custom' : ''; ?>" id="creditLimitSwitch" onclick="toggleCreditLimit()"><div class="knob"></div></div>
                                    <span id="lblCustomLimit" class="<?php echo $isCustomLimit ? 'active-lbl-cl' : ''; ?>">Custom Limit</span>
                                </div>
                                <input type="hidden" name="credit_limit_type" id="creditLimitType" value="<?php echo $clType; ?>">
                                <div id="customLimitInput" style="display:<?php echo $isCustomLimit ? 'block' : 'none'; ?>; margin-top:12px; max-width:240px;">
                                    <input type="number" step="0.01" name="credit_limit" placeholder="Credit Limit" value="<?php echo $editMode ? htmlspecialchars($existingParty['credit_limit'] ?? '') : ''; ?>">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: CONFIGURATION FOR ADDITIONAL FIELDS -->
                        <div id="tab-additional" class="party-tab-panel" style="display:none;">
                            <p style="font-size: 12.5px; color: var(--muted); margin-top: 0; margin-bottom: 20px;">Check the box to enable a custom field for this party, then name it. <b>The input box will instantly appear on the main form above!</b></p>
                            
                            <div class="add-field-row">
                                <input type="checkbox" id="af_chk_1" name="additional_field_1_enabled" value="1" onchange="syncFields()" <?php echo $af_data[1]['en'] ? 'checked' : ''; ?>>
                                <input type="text" class="vyapar-input" id="af_name_1" name="additional_field_1_name" placeholder="Custom Field 1 (e.g. Pan card)" value="<?php echo htmlspecialchars($af_data[1]['name']); ?>" oninput="syncFields()">
                            </div>
                            
                            <div class="add-field-row">
                                <input type="checkbox" id="af_chk_2" name="additional_field_2_enabled" value="1" onchange="syncFields()" <?php echo $af_data[2]['en'] ? 'checked' : ''; ?>>
                                <input type="text" class="vyapar-input" id="af_name_2" name="additional_field_2_name" placeholder="Custom Field 2 (e.g. Aadhar Card)" value="<?php echo htmlspecialchars($af_data[2]['name']); ?>" oninput="syncFields()">
                            </div>
                            
                            <div class="add-field-row">
                                <input type="checkbox" id="af_chk_3" name="additional_field_3_enabled" value="1" onchange="syncFields()" <?php echo $af_data[3]['en'] ? 'checked' : ''; ?>>
                                <input type="text" class="vyapar-input" id="af_name_3" name="additional_field_3_name" placeholder="Custom Field 3 Name" value="<?php echo htmlspecialchars($af_data[3]['name']); ?>" oninput="syncFields()">
                            </div>
                            
                            <!-- 🚀 FIXED: UN-SQUISHED LAYOUT FOR FIELD 4 -->
                            <div class="add-field-row mobile-wrap">
                                <input type="checkbox" id="af_chk_4" name="additional_field_4_enabled" value="1" onchange="syncFields()" <?php echo $af_data[4]['en'] ? 'checked' : ''; ?>>
                                <input type="text" class="vyapar-input" id="af_name_4" name="additional_field_4_name" placeholder="Custom Field 4 Name" value="<?php echo htmlspecialchars($af_data[4]['name']); ?>" oninput="syncFields()">
                                
                                <?php $af4_fmt = $editMode ? ($existingParty['additional_field_4_format'] ?? 'text') : 'text'; ?>
                                <select name="additional_field_4_format" class="vyapar-input" style="max-width: 130px; padding: 10px;">
                                    <option value="text" <?php echo $af4_fmt==='text'?'selected':''; ?>>Text</option>
                                    <option value="dd/mm/yy" <?php echo $af4_fmt==='dd/mm/yy'?'selected':''; ?>>Date</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="party-page-footer">
                        <a href="parties.php" class="btn-cancel" style="text-decoration:none;display:inline-flex;align-items:center;">Cancel</a>
                        <button type="submit" name="save_action" value="save_new" class="btn-cancel" style="color:var(--blue);border-color:var(--blue);">Save &amp; New</button>
                        <button type="submit" name="save_action" value="save" class="btn-save2">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// 🚀 MAGIC SYNC: MIRRORS ENABLED FIELDS TO THE MAIN FORM (WITH !IMPORTANT OVERRIDE)
function syncFields() {
    let anyVisible = false;
    for (let i = 1; i <= 4; i++) {
        const chk = document.getElementById('af_chk_' + i);
        const nameInp = document.getElementById('af_name_' + i);
        const mainGroup = document.getElementById('main_af_group_' + i);
        const mainLabel = document.getElementById('main_af_label_' + i);
        const mainVal = document.getElementById('main_af_val_' + i);

        if (chk && mainGroup) {
            if (chk.checked) {
                // FORCE visibility to overcome global CSS
                mainGroup.style.setProperty('display', 'block', 'important');
                if (nameInp && mainLabel && mainVal) {
                    const fName = nameInp.value.trim() || ('Custom Field ' + i);
                    mainLabel.textContent = fName;
                    mainVal.placeholder = 'Enter ' + fName;
                }
                anyVisible = true;
            } else {
                // FORCE hide
                mainGroup.style.setProperty('display', 'none', 'important');
            }
        }
    }
    const container = document.getElementById('main-custom-fields');
    if (container) {
        container.style.setProperty('display', anyVisible ? 'flex' : 'none', 'important');
    }
}

// Run on page load so it draws saved fields properly
document.addEventListener('DOMContentLoaded', syncFields);

function switchPartyTab(el, panelId){
    document.querySelectorAll('.party-tab').forEach(t=>t.classList.remove('active'));
    el.classList.add('active');
    document.querySelectorAll('.party-tab-panel').forEach(p=>p.style.display='none');
    document.getElementById(panelId).style.display='block';
}

function toggleCreditLimit(){
    const sw = document.getElementById('creditLimitSwitch');
    const isCustom = sw.classList.toggle('custom');
    document.getElementById('lblNoLimit').classList.toggle('active-lbl-cl', !isCustom);
    document.getElementById('lblCustomLimit').classList.toggle('active-lbl-cl', isCustom);
    document.getElementById('creditLimitType').value = isCustom ? 'custom' : 'no_limit';
    document.getElementById('customLimitInput').style.display = isCustom ? 'block' : 'none';
}

function toggleDetailedAddress(){
    const box = document.getElementById('detailedAddressBox');
    box.style.display = box.style.display === 'none' ? 'flex' : 'none';
}

<?php if (!$editMode): ?>
document.getElementById('openingBalDate') && (document.getElementById('openingBalDate').value = new Date().toISOString().split('T')[0]);
<?php endif; ?>

const GSTIN_STATE_CODES = {
    '01':'Jammu and Kashmir','02':'Himachal Pradesh','03':'Punjab','04':'Chandigarh',
    '05':'Uttarakhand','06':'Haryana','07':'Delhi','08':'Rajasthan','09':'Uttar Pradesh',
    '10':'Bihar','11':'Sikkim','12':'Arunachal Pradesh','13':'Nagaland','14':'Manipur',
    '15':'Mizoram','16':'Tripura','17':'Meghalaya','18':'Assam','19':'West Bengal',
    '20':'Jharkhand','21':'Odisha','22':'Chhattisgarh','23':'Madhya Pradesh','24':'Gujarat',
    '25':'Dadra and Nagar Haveli and Daman and Diu','26':'Dadra and Nagar Haveli and Daman and Diu',
    '27':'Maharashtra','28':'Andhra Pradesh','29':'Karnataka','30':'Goa','31':'Lakshadweep',
    '32':'Kerala','33':'Tamil Nadu','34':'Puducherry','35':'Andaman and Nicobar Islands',
    '36':'Telangana','37':'Andhra Pradesh','38':'Ladakh'
};
const GSTIN_FORMAT = /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/;

function handleGstinInput(value){
    const hint = document.getElementById('gstinHint');
    const stateSelect = document.getElementById('stateSelect');
    value = (value || '').trim();

    if (!value) { hint.textContent = ''; return; }

    const stateCode = value.slice(0, 2);
    if (/^[0-9]{2}$/.test(stateCode) && GSTIN_STATE_CODES[stateCode] && value.length >= 2) {
        const stateName = GSTIN_STATE_CODES[stateCode];
        if ([...stateSelect.options].some(o => o.value === stateName)) {
            stateSelect.value = stateName;
        }
    }

    if (value.length < 15) { hint.textContent = ''; return; }

    if (GSTIN_FORMAT.test(value)) {
        hint.textContent = '✓ Valid GSTIN format — looking up business details…';
        hint.style.color = '#16a34a';
        const gstTypeSelect = document.getElementById('gstTypeSelect');
        if (gstTypeSelect.value === 'Unregistered/Consumer') {
            gstTypeSelect.value = 'Registered Business - Regular';
        }
        fetchGstinBusinessDetails(value);
    } else {
        hint.textContent = '✗ Doesn\'t match a valid GSTIN format';
        hint.style.color = '#dc2626';
    }
}

// 🚀 GSTIN AUTO-FILL — fetches real business name/address once the GSTIN
// format is valid, on top of the instant local state-code inference above.
// Only fills Party Name / Billing Address if the person hasn't already typed
// something into them, so manual entry is never silently overwritten.
let gstinLookupLastValue = '';
function fetchGstinBusinessDetails(gstin) {
    if (gstin === gstinLookupLastValue) return;
    gstinLookupLastValue = gstin;

    const hint = document.getElementById('gstinHint');

    fetch('lookup_gstin.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'gstin=' + encodeURIComponent(gstin)
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            hint.textContent = '⚠️ ' + (data.message || 'Could not find this GSTIN — please enter details manually.');
            hint.style.color = '#c9770a';
            return;
        }

        const nameEl = document.getElementById('partyNameInput');
        if (nameEl && !nameEl.value.trim() && data.business_name) {
            nameEl.value = data.business_name;
        }

        const addrEl = document.getElementById('billingAddressTa');
        if (addrEl && !addrEl.value.trim() && data.address) {
            addrEl.value = data.address + (data.pincode ? ' - ' + data.pincode : '');
        }

        // State from the API confirms/overrides the quick local code-based
        // guess with the real registered address's state.
        const stateSelect = document.getElementById('stateSelect');
        if (stateSelect && data.state) {
            const match = [...stateSelect.options].find(o => o.value.toLowerCase() === data.state.toLowerCase());
            if (match) stateSelect.value = match.value;
        }

        if (data.is_active) {
            hint.textContent = '✅ ' + (data.trade_name || data.legal_name || 'Business found') + ' — details filled in';
            hint.style.color = '#16a34a';
        } else {
            hint.textContent = '⚠️ Found, but GSTIN status is "' + data.status + '" — please double-check before saving.';
            hint.style.color = '#c9770a';
        }
    })
    .catch(() => {
        hint.textContent = '⚠️ Could not reach lookup service — please enter details manually.';
        hint.style.color = '#c9770a';
    });
}
</script>
</body>
</html>