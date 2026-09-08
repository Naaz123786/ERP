<?php
/**
 * quick_add_menu.php — Vyapar-style "+ Quick Add" popup
 * SuccessWorks Business Manager
 *
 * HOW TO USE:
 *   1. Include this file right before </body> on every page that shows the topbar:
 *      <?php include 'quick_add_menu.php'; ?>
 *
 *   2. Add this button in your topbar HTML (inside .topbar-actions):
 *      <button class="qam-trigger-btn" onclick="openQuickAddMenu()" title="Quick Add (Ctrl+Enter)">
 *          <span class="qam-plus-icon">+</span>
 *          <span class="qam-trigger-label">Add New</span>
 *      </button>
 *
 *   3. Add the keyboard shortcut listener (already included at the bottom of this file).
 */
?>

<!-- ═══════════════════════════════════════════════════════════════
     QUICK ADD MENU — Vyapar-style popup overlay
     Include once, right before </body>
     ═══════════════════════════════════════════════════════════════ -->

<style>
/* ── Trigger Button (goes in topbar-actions) ── */
.qam-trigger-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 18px;
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    letter-spacing: 0.2px;
    box-shadow: 0 4px 14px rgba(37,99,235,0.35), 0 1px 3px rgba(37,99,235,0.2);
    transition: transform 0.15s, box-shadow 0.15s, background 0.15s;
    font-family: inherit;
    position: relative;
    overflow: hidden;
}
.qam-trigger-btn::before {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, transparent 60%);
    border-radius: inherit;
}
.qam-trigger-btn:hover {
    background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
    box-shadow: 0 6px 20px rgba(37,99,235,0.45), 0 2px 6px rgba(37,99,235,0.25);
    transform: translateY(-1px);
}
.qam-trigger-btn:active { transform: translateY(0); }

.qam-plus-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    background: rgba(255,255,255,0.22);
    border-radius: 6px;
    font-size: 17px;
    font-weight: 800;
    line-height: 1;
    flex-shrink: 0;
}

/* ── Overlay Backdrop ── */
.qam-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(10, 20, 40, 0.55);
    z-index: 99998;
    backdrop-filter: blur(3px);
    -webkit-backdrop-filter: blur(3px);
    animation: qamBgIn 0.18s ease;
    overflow-y: auto; /* allow scroll on very small screens */
    -webkit-overflow-scrolling: touch;
}
.qam-overlay.qam-open { display: flex; align-items: flex-start; justify-content: center; padding: 70px 16px 24px; }

@media (max-width: 480px) {
    .qam-overlay.qam-open { padding: 16px 12px 24px; align-items: center; }
}

@keyframes qamBgIn {
    from { opacity: 0; }
    to   { opacity: 1; }
}

/* ── Modal Box ── */
.qam-box {
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.22), 0 8px 20px rgba(0,0,0,0.1);
    width: min(820px, calc(100vw - 24px));
    max-height: calc(100vh - 80px); /* prevent overflow on small screens */
    overflow-y: auto;
    overflow-x: hidden;
    -webkit-overflow-scrolling: touch;
    animation: qamSlideIn 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
    position: relative;
}

@keyframes qamSlideIn {
    from { opacity: 0; transform: translateY(-16px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* ── Header ── */
.qam-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 18px 24px 14px;
    border-bottom: 1px solid #f1f5f9;
    background: linear-gradient(135deg, #0b1121 0%, #1e293b 100%);
}
.qam-header-left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.qam-header-icon {
    width: 34px;
    height: 34px;
    background: linear-gradient(135deg, #2563eb, #3b82f6);
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 800;
    color: #fff;
    box-shadow: 0 4px 10px rgba(37,99,235,0.4), inset 0 1px 0 rgba(255,255,255,0.2);
}
.qam-header h2 {
    font-size: 15px;
    font-weight: 800;
    color: #fff;
    margin: 0;
    letter-spacing: 0.2px;
}
.qam-header-sub {
    font-size: 11.5px;
    color: #94a3b8;
    margin-top: 1px;
}
.qam-close {
    background: rgba(255,255,255,0.1);
    border: none;
    color: #94a3b8;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 700;
    transition: 0.15s;
    flex-shrink: 0;
}
.qam-close:hover { background: rgba(255,255,255,0.18); color: #fff; }

/* ── Content Grid ── */
.qam-content {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0;
    padding: 0;
}

@media (max-width: 680px) {
    .qam-content { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 420px) {
    .qam-content { grid-template-columns: 1fr; }
    .qam-overlay { padding-top: 20px; }
}

/* ── Column ── */
.qam-col {
    padding: 20px 18px;
    border-right: 1px solid #f1f5f9;
}
.qam-col:last-child { border-right: none; }

.qam-col-title {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    margin-bottom: 14px;
    padding-bottom: 10px;
    border-bottom: 2px solid;
}

.qam-col-title .qam-col-icon {
    width: 22px;
    height: 22px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    flex-shrink: 0;
}

/* Column accent colors */
.qam-col.sale    .qam-col-title { color: #16a34a; border-color: #16a34a; }
.qam-col.sale    .qam-col-icon  { background: linear-gradient(135deg,#dcfce7,#bbf7d0); color: #16a34a; box-shadow: 0 2px 6px rgba(22,163,74,0.2); }

.qam-col.purchase .qam-col-title { color: #ea580c; border-color: #ea580c; }
.qam-col.purchase .qam-col-icon  { background: linear-gradient(135deg,#ffedd5,#fed7aa); color: #ea580c; box-shadow: 0 2px 6px rgba(234,88,12,0.2); }

.qam-col.others  .qam-col-title { color: #7c3aed; border-color: #7c3aed; }
.qam-col.others  .qam-col-icon  { background: linear-gradient(135deg,#ede9fe,#ddd6fe); color: #7c3aed; box-shadow: 0 2px 6px rgba(124,58,237,0.2); }

.qam-col.cash    .qam-col-title { color: #0891b2; border-color: #0891b2; }
.qam-col.cash    .qam-col-icon  { background: linear-gradient(135deg,#cffafe,#a5f3fc); color: #0891b2; box-shadow: 0 2px 6px rgba(8,145,178,0.2); }

/* ── Items ── */
.qam-item {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 8px 9px;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    margin-bottom: 2px;
    transition: background 0.12s, transform 0.1s;
    color: #1e293b;
}
.qam-item:hover {
    background: #f8fafc;
    transform: translateX(2px);
}
.qam-item:active { transform: translateX(0); }

/* 3D icon pill per item */
.qam-item-icon {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 15px;
    flex-shrink: 0;
    transition: transform 0.15s, box-shadow 0.15s;
}
.qam-item:hover .qam-item-icon {
    transform: translateY(-1px) scale(1.05);
}

.qam-item-text { flex: 1; min-width: 0; }
.qam-item-name {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.qam-item-sub {
    font-size: 10.5px;
    color: #94a3b8;
    display: block;
    margin-top: 0.5px;
}

.qam-shortcut {
    font-size: 10px;
    color: #cbd5e1;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 4px;
    padding: 1px 5px;
    font-weight: 600;
    flex-shrink: 0;
    white-space: nowrap;
    letter-spacing: 0.3px;
}

/* Icon colour palettes per module (3D gradient style) */
.icon-sale-inv  { background: linear-gradient(135deg,#dcfce7,#86efac); color:#16a34a; box-shadow:0 2px 6px rgba(22,163,74,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-pay-in    { background: linear-gradient(135deg,#d1fae5,#6ee7b7); color:#059669; box-shadow:0 2px 6px rgba(5,150,105,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-sal-rtn   { background: linear-gradient(135deg,#fef9c3,#fde047); color:#ca8a04; box-shadow:0 2px 6px rgba(202,138,4,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-sal-ord   { background: linear-gradient(135deg,#dbeafe,#93c5fd); color:#2563eb; box-shadow:0 2px 6px rgba(37,99,235,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-estimate  { background: linear-gradient(135deg,#e0e7ff,#a5b4fc); color:#4f46e5; box-shadow:0 2px 6px rgba(79,70,229,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-proforma  { background: linear-gradient(135deg,#fce7f3,#f9a8d4); color:#db2777; box-shadow:0 2px 6px rgba(219,39,119,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-challan   { background: linear-gradient(135deg,#e0f2fe,#7dd3fc); color:#0284c7; box-shadow:0 2px 6px rgba(2,132,199,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }

.icon-pur-bill  { background: linear-gradient(135deg,#ffedd5,#fdba74); color:#ea580c; box-shadow:0 2px 6px rgba(234,88,12,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-pay-out   { background: linear-gradient(135deg,#fee2e2,#fca5a5); color:#dc2626; box-shadow:0 2px 6px rgba(220,38,38,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-pur-rtn   { background: linear-gradient(135deg,#fef3c7,#fcd34d); color:#d97706; box-shadow:0 2px 6px rgba(217,119,6,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-pur-ord   { background: linear-gradient(135deg,#ffe4e6,#fda4af); color:#e11d48; box-shadow:0 2px 6px rgba(225,29,72,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }

.icon-expense   { background: linear-gradient(135deg,#ede9fe,#c4b5fd); color:#7c3aed; box-shadow:0 2px 6px rgba(124,58,237,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-party     { background: linear-gradient(135deg,#dbeafe,#93c5fd); color:#1d4ed8; box-shadow:0 2px 6px rgba(29,78,216,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-item      { background: linear-gradient(135deg,#d1fae5,#6ee7b7); color:#047857; box-shadow:0 2px 6px rgba(4,120,87,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }

.icon-bank      { background: linear-gradient(135deg,#cffafe,#67e8f9); color:#0e7490; box-shadow:0 2px 6px rgba(14,116,144,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-cash      { background: linear-gradient(135deg,#d1fae5,#6ee7b7); color:#065f46; box-shadow:0 2px 6px rgba(6,95,70,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-cheque    { background: linear-gradient(135deg,#e0e7ff,#a5b4fc); color:#3730a3; box-shadow:0 2px 6px rgba(55,48,163,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-loan      { background: linear-gradient(135deg,#fce7f3,#f9a8d4); color:#9d174d; box-shadow:0 2px 6px rgba(157,23,77,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-employee  { background: linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d; box-shadow:0 2px 6px rgba(21,128,61,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }
.icon-prod      { background: linear-gradient(135deg,#fef9c3,#fde047); color:#92400e; box-shadow:0 2px 6px rgba(146,64,14,0.18),inset 0 1px 0 rgba(255,255,255,0.6); }

/* ── Footer bar ── */
.qam-footer {
    padding: 10px 24px;
    background: #fefce8;
    border-top: 1px solid #fef08a;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: #713f12;
    font-weight: 500;
}
.qam-footer kbd {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-bottom-width: 2px;
    border-radius: 5px;
    padding: 2px 7px;
    font-size: 11.5px;
    font-weight: 700;
    color: #374151;
    font-family: monospace;
}
</style>

<!-- ── Overlay ── -->
<div class="qam-overlay" id="qamOverlay" onclick="if(event.target===this) closeQuickAddMenu()">
    <div class="qam-box" role="dialog" aria-modal="true" aria-label="Quick Add">

        <!-- Header -->
        <div class="qam-header">
            <div class="qam-header-left">
                <div class="qam-header-icon">+</div>
                <div>
                    <h2>Quick Add</h2>
                    <div class="qam-header-sub">Create anything in your business</div>
                </div>
            </div>
            <button class="qam-close" onclick="closeQuickAddMenu()" title="Close (Esc)">&times;</button>
        </div>

        <!-- 4-column grid -->
        <div class="qam-content">

            <!-- ─── SALE column ─── -->
            <div class="qam-col sale">
                <div class="qam-col-title">
                    <div class="qam-col-icon">🧾</div>
                    SALE
                </div>

                <a class="qam-item" href="sale_invoice_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-sale-inv">🧾</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Sale Invoice</span>
                        <span class="qam-item-sub">Create a new sale bill</span>
                    </div>
                    <span class="qam-shortcut">ALT+S</span>
                </a>

                <a class="qam-item" href="payments_in_list.php?add=1" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-pay-in">💰</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Payment-In</span>
                        <span class="qam-item-sub">Record a payment received</span>
                    </div>
                    <span class="qam-shortcut">ALT+I</span>
                </a>

                <a class="qam-item" href="credit_note_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-sal-rtn">↩</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Sale Return</span>
                        <span class="qam-item-sub">Credit Note</span>
                    </div>
                    <span class="qam-shortcut">ALT+R</span>
                </a>

                <a class="qam-item" href="sale_order_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-sal-ord">📋</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Sale Order</span>
                        <span class="qam-item-sub">Customer order booking</span>
                    </div>
                    <span class="qam-shortcut">ALT+F</span>
                </a>

                <a class="qam-item" href="estimate_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-estimate">📄</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Estimate / Quotation</span>
                        <span class="qam-item-sub">Price quote to customer</span>
                    </div>
                    <span class="qam-shortcut">ALT+M</span>
                </a>

                <a class="qam-item" href="proforma_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-proforma">📃</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Proforma Invoice</span>
                        <span class="qam-item-sub">Pre-invoice document</span>
                    </div>
                    <span class="qam-shortcut">ALT+K</span>
                </a>

                <a class="qam-item" href="delivery_challan_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-challan">🚛</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Delivery Challan</span>
                        <span class="qam-item-sub">Goods dispatch slip</span>
                    </div>
                    <span class="qam-shortcut">ALT+D</span>
                </a>
            </div>

            <!-- ─── PURCHASE column ─── -->
            <div class="qam-col purchase">
                <div class="qam-col-title">
                    <div class="qam-col-icon">🛒</div>
                    PURCHASE
                </div>

                <a class="qam-item" href="purchase_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-pur-bill">🛒</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Purchase Bill</span>
                        <span class="qam-item-sub">Supplier invoice entry</span>
                    </div>
                    <span class="qam-shortcut">ALT+P</span>
                </a>

                <a class="qam-item" href="payment_out_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-pay-out">💸</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Payment-Out</span>
                        <span class="qam-item-sub">Pay a supplier</span>
                    </div>
                    <span class="qam-shortcut">ALT+O</span>
                </a>

                <a class="qam-item" href="debit_note_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-pur-rtn">↪</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Purchase Return</span>
                        <span class="qam-item-sub">Debit Note</span>
                    </div>
                    <span class="qam-shortcut">ALT+L</span>
                </a>

                <a class="qam-item" href="purchase_order_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-pur-ord">📦</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Purchase Order</span>
                        <span class="qam-item-sub">Order placed to supplier</span>
                    </div>
                    <span class="qam-shortcut">ALT+G</span>
                </a>
            </div>

            <!-- ─── OTHERS column ─── -->
            <div class="qam-col others">
                <div class="qam-col-title">
                    <div class="qam-col-icon">✨</div>
                    OTHERS
                </div>

                <a class="qam-item" href="expense_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-expense">💳</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Expense</span>
                        <span class="qam-item-sub">Record business expense</span>
                    </div>
                    <span class="qam-shortcut">ALT+E</span>
                </a>

                <a class="qam-item" href="parties.php?action=add" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-party">👤</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Add Party</span>
                        <span class="qam-item-sub">Customer or supplier</span>
                    </div>
                </a>

                <a class="qam-item" href="items.php?action=add" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-item">📦</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Add Item</span>
                        <span class="qam-item-sub">Product or service</span>
                    </div>
                </a>

                <a class="qam-item" href="employee_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-employee">👨‍💼</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Add Employee</span>
                        <span class="qam-item-sub">Staff member</span>
                    </div>
                </a>

                <a class="qam-item" href="production_new.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-prod">🏭</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Production Entry</span>
                        <span class="qam-item-sub">Manufacturing record</span>
                    </div>
                </a>
            </div>

            <!-- ─── CASH & BANK column ─── -->
            <div class="qam-col cash">
                <div class="qam-col-title">
                    <div class="qam-col-icon">🏦</div>
                    CASH &amp; BANK
                </div>

                <a class="qam-item" href="cash_in_hand.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-cash">💵</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Cash In Hand</span>
                        <span class="qam-item-sub">View / adjust cash</span>
                    </div>
                </a>

                <a class="qam-item" href="bank_accounts_list.php?add=1" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-bank">🏦</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Bank Account</span>
                        <span class="qam-item-sub">Add new bank account</span>
                    </div>
                </a>

                <a class="qam-item" href="cheques_list.php?add=1" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-cheque">🗒</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Cheque</span>
                        <span class="qam-item-sub">Record a cheque</span>
                    </div>
                </a>

                <a class="qam-item" href="loan_accounts_list.php?add=1" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-loan">🤝</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Loan Account</span>
                        <span class="qam-item-sub">Track loan / borrowing</span>
                    </div>
                </a>

                <a class="qam-item" href="save_cash_adjustment.php" onclick="closeQuickAddMenu()">
                    <div class="qam-item-icon icon-bank" style="background:linear-gradient(135deg,#d1fae5,#6ee7b7);color:#059669;">🔧</div>
                    <div class="qam-item-text">
                        <span class="qam-item-name">Cash Adjustment</span>
                        <span class="qam-item-sub">Adjust cash balance</span>
                    </div>
                </a>
            </div>

        </div><!-- /.qam-content -->

        <!-- Footer shortcut hint -->
        <div class="qam-footer">
            💡 Shortcut to open this menu:
            <kbd>Ctrl</kbd> + <kbd>Enter</kbd>
        </div>

    </div><!-- /.qam-box -->
</div><!-- /.qam-overlay -->

<script>
/* ── Open / Close ── */
function openQuickAddMenu() {
    document.getElementById('qamOverlay').classList.add('qam-open');
    document.body.style.overflow = 'hidden';
}
function closeQuickAddMenu() {
    document.getElementById('qamOverlay').classList.remove('qam-open');
    document.body.style.overflow = '';
}

/* ── Keyboard: Ctrl+Enter to open, Escape to close ── */
document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        openQuickAddMenu();
        return;
    }
    if (e.key === 'Escape' && document.getElementById('qamOverlay').classList.contains('qam-open')) {
        closeQuickAddMenu();
    }
});

/* ── ALT + key shortcuts (matches Vyapar shortcuts) ── */
const qamShortcuts = {
    's': 'sale_invoice_new.php',
    'i': 'payments_in_list.php?add=1',
    'r': 'credit_note_new.php',
    'f': 'sale_order_new.php',
    'm': 'estimate_new.php',
    'k': 'proforma_new.php',
    'd': 'delivery_challan_new.php',
    'p': 'purchase_new.php',
    'o': 'payment_out_new.php',
    'l': 'debit_note_new.php',
    'g': 'purchase_order_new.php',
    'e': 'expense_new.php',
};
document.addEventListener('keydown', function(e) {
    if (e.altKey && qamShortcuts[e.key.toLowerCase()]) {
        e.preventDefault();
        window.location.href = qamShortcuts[e.key.toLowerCase()];
    }
});
</script>
