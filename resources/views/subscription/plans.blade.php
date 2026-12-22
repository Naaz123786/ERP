@extends('layouts.app')

@section('title', 'Plans & Pricing — Successworks')

@push('head')
<style>
    .main {
        background: #F7F7F1 !important;
        padding-bottom: 80px;
    }
    .main .content {
        background: transparent !important;
    }

    .pricing-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
        box-sizing: border-box;
    }

    .pricing-header {
        text-align: center;
        margin-bottom: 36px;
    }
    .pricing-header h1 {
        font-size: 38px;
        font-weight: 800;
        color: #0A0A0A;
        margin-bottom: 10px;
        letter-spacing: -0.02em;
    }
    .pricing-header p {
        font-size: 17px;
        color: #5B626B;
    }

    .toggle-container {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        margin-bottom: 50px;
    }
    
    .pricing-toggle {
        display: inline-flex;
        background: #F7F7F1;
        border-radius: 9999px;
        padding: 4px;
        position: relative;
        box-shadow: inset 0 2px 4px rgba(10,10,10,0.03);
    }
    
    .toggle-slider {
        position: absolute;
        top: 4px;
        left: 4px;
        bottom: 4px;
        width: 0;
        background: #C7FF2E;
        border-radius: 9999px;
        transition: all 0.3s cubic-bezier(0.4, 0.0, 0.2, 1);
        box-shadow: 0 2px 5px rgba(10,10,10,0.18);
        z-index: 1;
    }

    .pricing-toggle button {
        position: relative;
        z-index: 2;
        border: none;
        background: transparent;
        padding: 8px 24px;
        border-radius: 9999px;
        font-size: 14px;
        font-weight: 700;
        color: #5B626B;
        cursor: pointer;
        transition: color 0.3s;
    }
    .pricing-toggle button.active {
        color: white;
    }
    .pricing-toggle button:not(.active):hover {
        color: #0A0A0A;
    }

    .cards-wrapper {
        display: flex;
        justify-content: center;
        align-items: stretch;
        gap: 20px;
        margin-bottom: 60px;
        flex-wrap: nowrap;
        width: 100%;
        box-sizing: border-box;
    }

    .pricing-card {
        background: white;
        border: 1px solid #F7F7F1;
        border-radius: 18px;
        padding: 32px 22px;
        flex: 1 1 0;
        min-width: 0;
        max-width: 380px;
        display: flex;
        flex-direction: column;
        box-shadow: 0 4px 12px rgba(10,10,10,0.03);
        position: relative;
        box-sizing: border-box;
    }

    .pricing-card.best-value {
        border-color: #8DBA12;
        border-top-width: 8px;
        box-shadow: 0 12px 24px -4px rgba(10,10,10,0.09);
    }

    .premium-badge {
        position: absolute;
        top: -18px;
        left: 50%;
        transform: translateX(-50%);
        background: #ca8a04;
        color: white;
        padding: 4px 14px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }
    .best-value-badge {
        position: absolute;
        top: -18px;
        left: 50%;
        transform: translateX(-50%);
        background: #C7FF2E;
        color: #0A0A0A;
        padding: 4px 14px;
        border-radius: 9999px;
        font-size: 11.5px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }

    .card-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        margin-bottom: 16px;
    }
    .icon-mobile { background: #EEFBC9; color: #0A0A0A; }
    .icon-desktop { background: #dcfce7; color: #16a34a; }
    .icon-platinum { background: #fef3c7; color: #0A0A0A; }

    .card-title {
        font-size: 20px;
        font-weight: 800;
        margin-bottom: 8px;
        color: #0A0A0A;
    }
    .card-desc {
        font-size: 13.5px;
        color: #5B626B;
        margin-bottom: 20px;
        min-height: 40px;
        line-height: 1.4;
    }

    .card-price-area {
        margin-bottom: 20px;
    }
    .card-price {
        font-size: 34px;
        font-weight: 900;
        color: #0A0A0A;
        display: flex;
        align-items: flex-start;
        line-height: 1;
    }
    .price-currency {
        font-size: 20px;
        margin-top: 4px;
        margin-right: 2px;
    }
    .card-price-sub {
        font-size: 13.5px;
        color: #5B626B;
        margin-top: 8px;
    }

    .card-btn {
        width: 100%;
        padding: 12px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 700;
        text-align: center;
        cursor: pointer;
        border: 1.5px solid #C9D0D6;
        background: white;
        color: #0A0A0A;
        transition: all 0.2s;
    }
    .card-btn:hover {
        background: #EEFBC9;
        border-color: #8DBA12;
    }
    .card-btn.primary-btn {
        background: #C7FF2E;
        color: #0A0A0A;
        border-color: #8DBA12;
    }
    .card-btn.primary-btn:hover {
        background: #C7FF2E;
    }

    .card-btn.platinum-btn {
        background: #ca8a04;
        color: white;
        border-color: #ca8a04;
    }
    .card-btn.platinum-btn:hover {
        background: #a16207;
    }

    .card-summary {
        margin-top: 24px;
        font-size: 13px;
        color: #5B626B;
    }
    .card-summary ul {
        list-style: none;
        padding: 0;
        margin: 12px 0 0 0;
    }
    .card-summary li {
        margin-bottom: 8px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .card-summary li::before {
        content: "•";
        color: #5B626B;
    }
    
    .savings-label {
        font-size: 12px;
        color: #16a34a;
        font-weight: 700;
        margin-top: 4px;
        display: block;
        min-height: 18px;
    }

    .feature-table-wrapper {
        margin-top: 60px;
        background: white;
        border: 1px solid #F7F7F1;
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(10,10,10,0.02);
    }

    .feature-table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }
    .feature-table th, .feature-table td {
        padding: 16px 24px;
        border-bottom: 1px solid #F7F7F1;
    }
    .feature-table th {
        background: #F7F7F1;
        font-weight: 700;
        color: #5B626B;
        font-size: 14px;
    }
    .feature-table td {
        font-size: 14px;
        color: #5B626B;
    }
    .feature-table tr:last-child td {
        border-bottom: none;
    }
    .feature-group-header {
        background: #F7F7F1;
        font-weight: 800;
        color: #0A0A0A;
        padding: 12px 24px;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .check-icon {
        color: #10b981;
        width: 20px;
        height: 20px;
    }
    .dash-icon {
        color: #5B626B;
        width: 20px;
        height: 20px;
    }
    .text-center {
        text-align: center;
    }

    .pp-err {
        color: #ef4444;
        font-size: 13px;
        margin-top: 8px;
        text-align: center;
        display: none;
    }

    @media (max-width: 768px) {
        .pricing-container {
            padding: 24px 16px;
        }
        .cards-wrapper {
            flex-direction: column;
            align-items: center;
            gap: 36px;
            flex-wrap: wrap;
        }
        .pricing-card {
            max-width: 400px;
            width: 100%;
        }
        .feature-table-wrapper {
            overflow-x: auto;
        }
    }
</style>
@endpush

@section('topbar-title')
    <div style="font-size: 18px; font-weight: 800; color: #0A0A0A;">
        <i class="ph ph-tag" style="color: #0A0A0A; margin-right: 6px;"></i> Plans &amp; Pricing
    </div>
@endsection

@section('content')
<div class="content">
    <div class="pricing-container">
    
        <div class="pricing-header">
            <h1>Pricing that works</h1>
            <p>Choose your perfect plan and get started.</p>
        </div>

        @if($hasActivePaidPlan && $activeSub)
        <div style="max-width: 580px; margin: 0 auto 32px; background: linear-gradient(135deg, #ecfdf5, #f0fdf4); border: 1.5px solid #a7f3d0; border-radius: 16px; padding: 20px 24px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <div>
                <div style="font-size: 11px; font-weight: 800; color: #059669; text-transform: uppercase; letter-spacing: 0.05em;">Your Current Plan</div>
                <div style="font-size: 16px; font-weight: 800; color: #065f46; margin-top: 4px; text-transform: capitalize;">
                    {{ $activeSub->billing_period }} Plan &mdash; Active
                </div>
                <div style="font-size: 13px; color: #047857; margin-top: 2px;">
                    Expires on {{ $activePlanExpiryFormatted }}
                    ({{ $activePlanDaysLeft }} days left)
                </div>
            </div>
            <div style="font-size: 13px; color: #059669; font-weight: 600; display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
                <span>Want to extend or switch plans? Pick one below.</span>
                @if($canUpgradeToPlatinum)
                <a href="{{ url('upgrade-to-platinum') }}" style="display:inline-flex; align-items:center; gap:6px; background:linear-gradient(90deg,#C7FF2E,#f59e0b); color:#0A0A0A; padding:8px 16px; border-radius:8px; font-size:12.5px; font-weight:700; text-decoration:none;">👑 Upgrade to Platinum</a>
                @endif
            </div>
        </div>
        @endif

        <div class="toggle-container">
            <div class="pricing-toggle" id="durationToggle">
                <div class="toggle-slider" id="toggleSlider"></div>
                
                <button type="button" class="active" data-val="yearly" onclick="setDuration('yearly', this)">1 Year</button>
                <button type="button" data-val="2 year" onclick="setDuration('2 year', this)">2 Years</button>
                <button type="button" data-val="3 year" onclick="setDuration('3 year', this)">3 Years</button>
            </div>
        </div>

        <div class="cards-wrapper">
            
            {{-- Mobile Plan --}}
            <div class="pricing-card" style="border-color: #5B626B; border-top-width: 8px;">
                <div class="card-icon icon-mobile"><i class="ph ph-device-mobile"></i></div>
                <div class="card-title">Mobile Only</div>
                <div class="card-desc">For small businesses that operate purely from a smartphone.</div>
                <div class="monthly-equiv" id="monthlyEqMobile" style="font-size: 1.05rem; color: #0A0A0A; margin-bottom: 0.5rem; font-weight: 700;">monthly price ₹ --</div>
                
                <div class="card-price-area">
                    <div class="card-price">
                        <span class="price-currency">₹</span>
                        <span id="priceMobile">--</span>
                        <span id="origPriceMobile" style="text-decoration: line-through; color: #5B626B; font-size: 20px; margin-left: 8px; font-weight: normal; display: none;"></span>
                    </div>
                    <div class="card-price-sub" id="priceSubMobile">per year (plus GST)</div>
                    <div class="savings-label" id="saveMobile"></div>
                </div>

                <button type="button" class="card-btn" id="payBtnMobile" onclick="startPayment('mobile_only', 'payBtnMobile', 'errMobile')">Buy Now</button>
                <div class="pp-err" id="errMobile"></div>

                <div class="card-summary">
                    <strong>Includes:</strong>
                    <ul>
                        <li>Mobile App Access</li>
                        <li>Basic Billing & Invoicing</li>
                        <li>Standard Support</li>
                    </ul>
                </div>
            </div>

            {{-- Desktop + Mobile (Best Value) --}}
            <div class="pricing-card best-value">
                <div class="best-value-badge">
                    <i class="ph ph-star-fill" style="font-size: 12px;"></i>
                    Best Value
                </div>
                <div class="card-icon icon-desktop"><i class="ph ph-desktop"></i></div>
                <div class="card-title">Desktop + Mobile</div>
                <div class="card-desc">For growing businesses that need full web and cloud access.</div>
                <div class="monthly-equiv" id="monthlyEqDesktop" style="font-size: 1.05rem; color: #0A0A0A; margin-bottom: 0.5rem; font-weight: 700;">monthly price ₹ --</div>
                
                <div class="card-price-area">
                    <div class="card-price">
                        <span class="price-currency">₹</span>
                        <span id="priceDesktop">--</span>
                        <span id="origPriceDesktop" style="text-decoration: line-through; color: #5B626B; font-size: 20px; margin-left: 8px; font-weight: normal; display: none;"></span>
                    </div>
                    <div class="card-price-sub" id="priceSubDesktop">per year (plus GST)</div>
                    <div class="savings-label" id="saveDesktop"></div>
                </div>

                <button type="button" class="card-btn primary-btn" id="payBtnDesktop" onclick="startPayment('desktop_mobile', 'payBtnDesktop', 'errDesktop')">Buy Now</button>
                <div class="pp-err" id="errDesktop"></div>

                <div class="card-summary">
                    <strong>Everything in Mobile +</strong>
                    <ul>
                        <li>Web Browser Access</li>
                        <li>Advanced Dashboard</li>
                        <li>Priority Support</li>
                    </ul>
                </div>
            </div>

            {{-- Platinum Plan --}}
            <div class="pricing-card" style="border-color: #ca8a04; border-top-width: 8px;">
                <div class="premium-badge"><i class="ph ph-crown-simple"></i> Premium</div>
                <div class="card-icon icon-platinum"><i class="ph ph-crown"></i></div>
                <div class="card-title">Platinum</div>
                <div class="card-desc">For organizations requiring high-volume enterprise billing.</div>
                <div class="monthly-equiv" id="monthlyEqPlatinum" style="font-size: 1.05rem; color: #0A0A0A; margin-bottom: 0.5rem; font-weight: 700;">monthly price ₹ --</div>
                
                <div class="card-price-area">
                    <div class="card-price">
                        <span class="price-currency">₹</span>
                        <span id="pricePlatinum">--</span>
                        <span id="origPricePlatinum" style="text-decoration: line-through; color: #5B626B; font-size: 20px; margin-left: 8px; font-weight: normal; display: none;"></span>
                    </div>
                    <div class="card-price-sub" id="priceSubPlatinum">per year (plus GST)</div>
                    <div class="savings-label" id="savePlatinum"></div>
                </div>

                <button type="button" class="card-btn platinum-btn" id="payBtnPlatinum" onclick="startPayment('platinum', 'payBtnPlatinum', 'errPlatinum')">Buy Now</button>
                <div class="pp-err" id="errPlatinum"></div>

                <div class="card-summary">
                    <strong>Everything in Desktop +</strong>
                    <ul>
                        <li>E-bill generation</li>
                        <li>E-invoice generation</li>
                        <li>GST Auto-Fill details</li>
                    </ul>
                </div>
            </div>

        </div>

        {{-- Feature Comparison Table --}}
        <div class="feature-table-wrapper">
            <table class="feature-table">
                <thead>
                    <tr>
                        <th style="width: 40%">Features</th>
                        <th class="text-center">Mobile Only</th>
                        <th class="text-center">Desktop + Mobile</th>
                        <th class="text-center">Platinum</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td colspan="4" class="feature-group-header">Core Features</td></tr>
                    @foreach($planFeatures as $f)
                    <tr>
                        <td>{{ $f }}</td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                    </tr>
                    @endforeach
                    
                    <tr><td colspan="4" class="feature-group-header">Access & Platforms</td></tr>
                    <tr>
                        <td>Android App Access</td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                    </tr>
                    <tr>
                        <td>Web Browser Access</td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                    </tr>

                    <tr><td colspan="4" class="feature-group-header">Premium Features</td></tr>
                    <tr>
                        <td>E-bill generation</td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                    </tr>
                    <tr>
                        <td>E-invoice generation</td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                    </tr>
                    <tr>
                        <td>GST Auto-Fill details</td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-minus dash-icon" style="font-size: 18px;"></i></td>
                        <td class="text-center"><i class="ph ph-check-circle-fill check-icon" style="font-size: 18px;"></i></td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
const PRICING = {!! json_encode($planPricing) !!};
const PORTAL_LABEL = {!! json_encode($planLabel) !!};
const GST_RATE = {{ $gstRate }};
const IS_LOGGED_IN = {{ $isLoggedIn ? 'true' : 'false' }};
let currentDuration = 'yearly';

function updatePriceDisplay(){
    const termLabels = {
        'monthly': 'per month',
        'yearly': 'per year',
        '2 year': 'per 2 years',
        '3 year': 'per 3 years'
    };
    
    const termMonths = {
        'monthly': 1,
        'yearly': 12,
        '2 year': 24,
        '3 year': 36
    };

    if (!PRICING[currentDuration]) return;

    // Mobile price
    const baseM = PRICING[currentDuration]['mobile_only'].price;
    const monthsM = termMonths[currentDuration];
    const monthlyEqM = (baseM / monthsM);
    document.getElementById('priceMobile').textContent = baseM.toLocaleString('en-IN');
    if (PRICING[currentDuration]['mobile_only'].original_price) {
        document.getElementById('origPriceMobile').textContent = PRICING[currentDuration]['mobile_only'].original_price.toLocaleString('en-IN');
        document.getElementById('origPriceMobile').style.display = 'inline';
    } else {
        document.getElementById('origPriceMobile').style.display = 'none';
    }
    document.getElementById('monthlyEqMobile').textContent = `monthly price ₹ ${monthlyEqM.toLocaleString('en-IN', {maximumFractionDigits: 2})}`;
    document.getElementById('priceSubMobile').textContent = termLabels[currentDuration] + ' (plus GST)';

    const monthlyRateM = PRICING['monthly']['mobile_only'].price;
    const normalCostM = monthlyRateM * monthsM;
    const savedM = normalCostM - baseM;
    const saveElM = document.getElementById('saveMobile');
    if (savedM > 0) {
        const pctM = Math.round((savedM / normalCostM) * 100);
        saveElM.textContent = `Save ₹${savedM.toLocaleString('en-IN')} (${pctM}%)`;
    } else {
        saveElM.textContent = '';
    }

    // Desktop price
    const baseD = PRICING[currentDuration]['desktop_mobile'].price;
    const monthsD = termMonths[currentDuration];
    const monthlyEqD = (baseD / monthsD);
    document.getElementById('priceDesktop').textContent = baseD.toLocaleString('en-IN');
    if (PRICING[currentDuration]['desktop_mobile'].original_price) {
        document.getElementById('origPriceDesktop').textContent = PRICING[currentDuration]['desktop_mobile'].original_price.toLocaleString('en-IN');
        document.getElementById('origPriceDesktop').style.display = 'inline';
    } else {
        document.getElementById('origPriceDesktop').style.display = 'none';
    }
    document.getElementById('monthlyEqDesktop').textContent = `monthly price ₹ ${monthlyEqD.toLocaleString('en-IN', {maximumFractionDigits: 2})}`;
    document.getElementById('priceSubDesktop').textContent = termLabels[currentDuration] + ' (plus GST)';

    const monthlyRateD = PRICING['monthly']['desktop_mobile'].price;
    const normalCostD = monthlyRateD * monthsD;
    const savedD = normalCostD - baseD;
    const saveElD = document.getElementById('saveDesktop');
    if (savedD > 0) {
        const pctD = Math.round((savedD / normalCostD) * 100);
        saveElD.textContent = `Save up to ${pctD}%`;
    } else {
        saveElD.textContent = '';
    }

    // Platinum price
    if (PRICING[currentDuration]['platinum']) {
        const baseP = PRICING[currentDuration]['platinum'].price;
        const monthsP = termMonths[currentDuration];
        const monthlyEqP = (baseP / monthsP);
        document.getElementById('pricePlatinum').textContent = baseP.toLocaleString('en-IN');
        if (PRICING[currentDuration]['platinum'].original_price) {
            document.getElementById('origPricePlatinum').textContent = PRICING[currentDuration]['platinum'].original_price.toLocaleString('en-IN');
            document.getElementById('origPricePlatinum').style.display = 'inline';
        } else {
            document.getElementById('origPricePlatinum').style.display = 'none';
        }
        document.getElementById('monthlyEqPlatinum').textContent = `monthly price ₹ ${monthlyEqP.toLocaleString('en-IN', {maximumFractionDigits: 2})}`;
        document.getElementById('priceSubPlatinum').textContent = termLabels[currentDuration] + ' (plus GST)';

        const monthlyRateP = PRICING['monthly']['platinum'].price;
        const normalCostP = monthlyRateP * monthsP;
        const savedP = normalCostP - baseP;
        const saveElP = document.getElementById('savePlatinum');
        if (savedP > 0) {
            const pctP = Math.round((savedP / normalCostP) * 100);
            saveElP.textContent = `Save up to ${pctP}%`;
        } else {
            saveElP.textContent = '';
        }
    }
}

function setDuration(val, btnEl){
    if(currentDuration === val) return;
    currentDuration = val;
    
    if (!btnEl) {
        btnEl = document.querySelector(`#durationToggle button[data-val="${val}"]`);
    }

    if (btnEl) {
        document.querySelectorAll('#durationToggle button').forEach(b => b.classList.remove('active'));
        btnEl.classList.add('active');
        
        const slider = document.getElementById('toggleSlider');
        if (slider) {
            slider.style.width = btnEl.offsetWidth + 'px';
            slider.style.left = btnEl.offsetLeft + 'px';
        }
    }
    
    updatePriceDisplay();
}

window.addEventListener('load', () => {
    const activeBtn = document.querySelector('#durationToggle button.active');
    if (activeBtn) {
        const slider = document.getElementById('toggleSlider');
        if (slider) {
            slider.style.width = activeBtn.offsetWidth + 'px';
            slider.style.left = activeBtn.offsetLeft + 'px';
        }
    }
    updatePriceDisplay();
});

function showError(errId, msg){
    const el = document.getElementById(errId);
    if (el) {
        el.textContent = msg;
        el.style.display = 'block';
    }
}

function startPayment(deviceType, btnId, errId){
    if (!IS_LOGGED_IN) {
        window.location.href = "{{ url('register') }}";
        return;
    }

    const btn = document.getElementById(btnId);
    const originalText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Preparing payment...';
    document.getElementById(errId).style.display = 'none';

    const fd = new FormData();
    fd.append('device_type', deviceType);
    fd.append('billing_period', currentDuration);

    fetch("{{ url('create-subscription-order') }}", { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.error) {
                showError(errId, data.details || data.error);
                btn.disabled = false;
                btn.textContent = originalText;
                return;
            }

            const basePrice = PRICING[currentDuration][deviceType].price;
            const gstAmount = +(basePrice * GST_RATE).toFixed(2);
            const totalAmount = +(basePrice + gstAmount).toFixed(2);

            const options = {
                key: data.key_id,
                subscription_id: data.subscription_id,
                name: 'Successworks',
                description: `${PORTAL_LABEL} Plan - ${currentDuration} | ₹${basePrice} + ₹${gstAmount} GST = ₹${totalAmount} total`,
                handler: function(response){
                    btn.textContent = 'Verifying payment...';
                    const vfd = new FormData();
                    vfd.append('razorpay_subscription_id', response.razorpay_subscription_id);
                    vfd.append('razorpay_payment_id', response.razorpay_payment_id);
                    vfd.append('razorpay_signature', response.razorpay_signature);

                    fetch("{{ url('verify-subscription-payment') }}", { method: 'POST', body: vfd })
                        .then(r => r.json())
                        .then(result => {
                            if (result.success) {
                                window.location.href = "{{ url('dashboard') }}";
                            } else {
                                showError(errId, result.error || 'Payment could not be verified.');
                                btn.disabled = false;
                                btn.textContent = originalText;
                            }
                        })
                        .catch(() => {
                            showError(errId, 'Network error while verifying payment.');
                            btn.disabled = false;
                            btn.textContent = originalText;
                        });
                },
                modal: {
                    ondismiss: function(){
                        btn.disabled = false;
                        btn.textContent = originalText;
                    }
                },
                theme: { color: '#2563eb' }
            };

            const rzp = new Razorpay(options);
            rzp.on('payment.failed', function(resp){
                showError(errId, 'Payment failed: ' + (resp.error.description || 'Please try again.'));
                btn.disabled = false;
                btn.textContent = originalText;
            });
            rzp.open();
            btn.textContent = originalText;
            btn.disabled = false;
        })
        .catch(() => {
            showError(errId, 'Could not start payment. Please check connection.');
            btn.disabled = false;
            btn.textContent = originalText;
        });
}
</script>
@endpush
