<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'sale';

// Fetch items list for fuzzy autocomplete matching
$stmtItems = $pdo->prepare("SELECT id, item_name, sale_price, tax_rate FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmtItems->execute([$company_id]);
$itemsList = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Fetch parties list for customer matching
$stmtParties = $pdo->prepare("SELECT id, party_name, phone_number FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmtParties->execute([$company_id]);
$partiesList = $stmtParties->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AI Voice-to-Invoice Assistant — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .modal-overlay { display: none !important; }
        .modal-overlay.open { display: flex !important; }

        .voice-page-wrapper {
            padding: 24px;
            max-width: 1100px;
            margin: 0 auto;
        }
        .voice-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            padding: 24px;
        }
        .mic-btn-container {
            position: relative;
            width: 130px;
            height: 130px;
            margin: 20px auto;
        }
        .mic-btn {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border: none;
            color: white;
            font-size: 2.8rem;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mic-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 35px rgba(168, 85, 247, 0.5);
        }
        .mic-btn.listening {
            animation: pulse-ring 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
            background: linear-gradient(135deg, #ef4444, #f97316);
        }
        @keyframes pulse-ring {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { box-shadow: 0 0 0 30px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        .transcript-box {
            background: #f8fafc;
            border: 1.5px dashed #cbd5e1;
            border-radius: 10px;
            padding: 16px;
            font-size: 14px;
            color: #1e293b;
            min-height: 80px;
        }
        .parsed-table {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
        }
        .parsed-table th {
            background: #f1f5f9;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            padding: 12px 16px;
            border-bottom: 1px solid #e2e8f0;
        }
        .parsed-table td {
            padding: 12px 16px;
            font-size: 13.5px;
            border-bottom: 1px solid #f1f5f9;
        }
        .grid-voice-layout {
            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 24px;
        }
        .manual-input-box {
            display: flex;
            gap: 8px;
            margin-top: 12px;
        }
        .manual-input-box input {
            flex: 1;
            padding: 10px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
            outline: none;
        }
        .btn-parse-ai {
            background: #6366f1;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px 18px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-send-invoice {
            background: #16a34a;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-weight: 700;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-send-invoice:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .grid-voice-layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Sale &gt; 🎙️ AI Voice POS Assistant</div>
            <div class="topbar-actions">
                <a href="sale_invoice_new.php" class="btn btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">← Back to Sale Invoice</a>
            </div>
        </div>

        <div class="content" style="padding:0;">
            <div class="voice-page-wrapper">
                
                <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2 style="font-size: 22px; font-weight: 800; color: #0f172a; margin: 0;"><i class="fas fa-microphone-alt text-primary me-2"></i> AI Voice-to-Invoice POS Assistant</h2>
                        <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">Speak natural voice commands in English (e.g. <em>"Sell 50 bags of cement to Ramesh at rate 350 with 18% GST"</em>)</p>
                    </div>
                    <div>
                        <span style="background: linear-gradient(135deg, #6366f1, #a855f7); color: #fff; padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 700;"><i class="fas fa-bolt me-1"></i> AI Speech Engine v4.0 Active</span>
                    </div>
                </div>

                <div class="grid-voice-layout">
                    <!-- LEFT COLUMN: MIC & INPUT -->
                    <div class="voice-card" style="display: flex; flex-direction: column; justify-content: space-between; text-align: center;">
                        <div>
                            <h4 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">Voice Command Control</h4>
                            <p style="font-size: 12.5px; color: #64748b;">Click the microphone button and speak clearly into your mic</p>

                            <div class="mic-btn-container">
                                <button id="micBtn" class="mic-btn" onclick="toggleListening()">
                                    <i class="fas fa-microphone" id="micIcon"></i>
                                </button>
                            </div>

                            <div id="statusText" style="font-family: monospace; font-size: 13px; color: #2563eb; font-weight: 700; margin-bottom: 16px;">Status: Ready to listen</div>
                        </div>

                        <div>
                            <label style="display: block; text-align: left; font-size: 11.5px; font-weight: 700; color: #475569; margin-bottom: 4px;">OR TYPE NATURAL COMMAND:</label>
                            <div class="manual-input-box">
                                <input type="text" id="manualTextInput" placeholder="e.g. Sell 10 laptops to Ramesh at rate 45000 with 18% GST">
                                <button class="btn-parse-ai" onclick="parseManualText()"><i class="fas fa-magic me-1"></i> Parse AI</button>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: TRANSCRIPT & PARSED DATA -->
                    <div class="voice-card">
                        <h4 style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 12px;"><i class="fas fa-quote-left text-warning me-2"></i> Recognized Speech Transcript</h4>
                        <div id="transcriptBox" class="transcript-box mb-4">
                            <span style="color: #94a3b8; font-style: italic;">Waiting for your voice input... Try saying: "Add 20 bags of cement for customer Suresh at rate 380 with 18% tax"</span>
                        </div>

                        <h4 style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 12px;"><i class="fas fa-robot text-success me-2"></i> AI Extracted Invoice Parameters</h4>
                        <div class="parsed-table mb-4">
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr>
                                        <th>Param</th>
                                        <th>Detected Value</th>
                                        <th>Confidence / Source</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Customer / Party</td>
                                        <td id="resParty" style="font-weight: 700; color: #d97706;">-- Not Detected --</td>
                                        <td id="resPartyConf" style="font-size: 12px; color: #64748b;">-</td>
                                    </tr>
                                    <tr>
                                        <td>Item Name</td>
                                        <td id="resItem" style="font-weight: 700; color: #0284c7;">-- Not Detected --</td>
                                        <td id="resItemConf" style="font-size: 12px; color: #64748b;">-</td>
                                    </tr>
                                    <tr>
                                        <td>Quantity</td>
                                        <td id="resQty" style="font-weight: 700; color: #16a34a;">0</td>
                                        <td id="resQtyConf" style="font-size: 12px; color: #64748b;">-</td>
                                    </tr>
                                    <tr>
                                        <td>Price / Rate</td>
                                        <td id="resRate" style="font-weight: 700; color: #0f172a;">₹0.00</td>
                                        <td id="resRateConf" style="font-size: 12px; color: #64748b;">-</td>
                                    </tr>
                                    <tr>
                                        <td>GST / Tax Rate</td>
                                        <td id="resTax" style="font-weight: 700; color: #2563eb;">0%</td>
                                        <td id="resTaxConf" style="font-size: 12px; color: #64748b;">-</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px;">
                            <button class="btn btn-outline" onclick="resetForm()"><i class="fas fa-redo me-1"></i> Clear</button>
                            <button id="sendToInvoiceBtn" class="btn-send-invoice" onclick="applyToInvoice()" disabled>
                                <i class="fas fa-file-invoice-dollar me-1"></i> Send to Sale Invoice
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
const knownItems = <?php echo json_encode($itemsList); ?>;
const knownParties = <?php echo json_encode($partiesList); ?>;

let recognition;
let isListening = false;

let detectedData = {
    partyId: null,
    partyName: '',
    phone: '',
    itemId: null,
    itemName: '',
    qty: 1,
    unit: 'PCS',
    rate: 0,
    taxRate: 0
};

if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    recognition = new SpeechRecognition();
    recognition.continuous = false;
    recognition.interimResults = true;
    recognition.lang = 'en-IN'; // Default to English context

    recognition.onstart = function() {
        isListening = true;
        document.getElementById('micBtn').classList.add('listening');
        document.getElementById('statusText').innerText = "Status: Listening... Speak now!";
    };

    recognition.onresult = function(event) {
        let transcript = '';
        for (let i = event.resultIndex; i < event.results.length; i++) {
            transcript += event.results[i][0].transcript;
        }
        document.getElementById('transcriptBox').innerText = transcript;
        parseSpeechText(transcript);
    };

    recognition.onerror = function(event) {
        document.getElementById('statusText').innerText = "Error: " + event.error;
        stopListening();
    };

    recognition.onend = function() {
        stopListening();
    };
} else {
    document.getElementById('statusText').innerText = "Web Speech API not supported in this browser. Use Chrome or Edge.";
    document.getElementById('micBtn').disabled = true;
}

function toggleListening() {
    if (!recognition) return;
    if (isListening) {
        recognition.stop();
    } else {
        recognition.start();
    }
}

function stopListening() {
    isListening = false;
    document.getElementById('micBtn').classList.remove('listening');
    document.getElementById('statusText').innerText = "Status: Idle";
}

function parseManualText() {
    const text = document.getElementById('manualTextInput').value;
    if (!text.trim()) return;
    document.getElementById('transcriptBox').innerText = text;
    parseSpeechText(text);
}

function parseSpeechText(text) {
    const lower = text.toLowerCase();
    
    // 0. Extract Phone Number first (10-12 digits) so it doesn't pollute quantity or rate
    let phoneMatch = lower.match(/(?:phone|mobile|number|nuber|no|num)?\s*([6-9]\d{9}|\d{10,12})/i);
    if (phoneMatch) {
        detectedData.phone = phoneMatch[1];
    } else {
        detectedData.phone = '';
    }

    // Mask out 10+ digit numbers from text copy used for Qty/Rate extraction
    const textWithoutPhone = lower.replace(/\b\d{10,12}\b/g, '');

    // 1. Detect Customer / Party Name
    let matchedParty = null;
    for (let p of knownParties) {
        if (p.party_name && lower.includes(p.party_name.toLowerCase())) {
            matchedParty = p;
            break;
        }
    }

    if (matchedParty) {
        detectedData.partyId = matchedParty.id;
        detectedData.partyName = matchedParty.party_name;
        if (matchedParty.phone_number) detectedData.phone = matchedParty.phone_number;
        document.getElementById('resParty').innerText = matchedParty.party_name;
        document.getElementById('resPartyConf').innerText = "Matched Party Database";
    } else {
        const partyMatch = lower.match(/(?:name|customer\s*name|party\s*name|customer|party|to|for)\s+([a-z0-9\s]+?)(?=\s+(?:and|nuber|number|phone|mobile|item|qty|quantity|rate|price|per|gst|tax|\d{10})|$)/i);
        if (partyMatch && partyMatch[1].trim()) {
            let pName = partyMatch[1].trim();
            pName = pName.replace(/^(demo|test)\s+and$/i, '$1');
            detectedData.partyName = pName;
            document.getElementById('resParty').innerText = pName + " (Unregistered)";
            document.getElementById('resPartyConf').innerText = "NLP Extracted";
        }
    }

    // 2. Detect Item Name
    let matchedItem = null;
    for (let item of knownItems) {
        if (item.item_name && lower.includes(item.item_name.toLowerCase())) {
            matchedItem = item;
            break;
        }
    }

    if (matchedItem) {
        detectedData.itemId = matchedItem.id;
        detectedData.itemName = matchedItem.item_name;
        if (!detectedData.rate || detectedData.rate === 0) detectedData.rate = parseFloat(matchedItem.sale_price) || 0;
        if (!detectedData.taxRate || detectedData.taxRate === 0) detectedData.taxRate = parseFloat(matchedItem.tax_rate) || 0;

        document.getElementById('resItem').innerText = matchedItem.item_name;
        document.getElementById('resItemConf').innerText = "Matched Catalog Item";
    } else {
        const itemMatch = lower.match(/(?:item\s*name|item|product|sell|sale)\s+([a-z0-9\s]+?)(?=\s+(?:quantity|qty|\d+\s*(?:qty|qtr|pcs|unit|kg|box|bag)|rate|price|per|cost)|$)/i);
        if (itemMatch && itemMatch[1].trim()) {
            detectedData.itemName = itemMatch[1].trim();
            document.getElementById('resItem').innerText = itemMatch[1].trim();
            document.getElementById('resItemConf').innerText = "Heuristic Extracted";
        } else {
            detectedData.itemName = "Voice Bill Item";
            document.getElementById('resItem').innerText = "Voice Bill Item";
            document.getElementById('resItemConf').innerText = "Default";
        }
    }

    // 3. Detect Unit (e.g. qtr, kg, pcs, box, bag, ltr, meter, unit)
    const unitMatch = lower.match(/(?:unit|per|in)?\s*(qtr|ltr|kg|pcs|pc|piece|pieces|box|boxes|bag|bags|meter|mtr|sqft|pkt|packet|units|unit|unity|nos)/i);
    if (unitMatch) {
        let uStr = unitMatch[1].toUpperCase();
        if (uStr === 'PC' || uStr === 'PIECE' || uStr === 'PIECES' || uStr === 'UNITS' || uStr === 'UNIT' || uStr === 'UNITY' || uStr === 'NOS') uStr = 'PCS';
        if (uStr === 'BOXES') uStr = 'BOX';
        if (uStr === 'BAGS') uStr = 'BAG';
        detectedData.unit = uStr;
    } else {
        detectedData.unit = 'PCS';
    }

    // 4. Detect Quantity (using textWithoutPhone to ignore 10-digit mobile numbers)
    const qtyMatch = textWithoutPhone.match(/(\d+(?:\.\d+)?)\s*(?:qty|quantity|qtr|pcs|pc|piece|pieces|unit|units|box|boxes|bag|bags|nos)/i) 
                  || textWithoutPhone.match(/(?:quantity|qty|count|num|number)\s*(\d+(?:\.\d+)?)/i);
    if (qtyMatch) {
        detectedData.qty = parseFloat(qtyMatch[1]);
    } else {
        detectedData.qty = 1;
    }
    document.getElementById('resQty').innerText = detectedData.qty + " " + detectedData.unit;
    document.getElementById('resQtyConf').innerText = "Extracted Number";

    // 5. Detect Price / Rate (using textWithoutPhone)
    const rateMatch = textWithoutPhone.match(/(?:rate|price|per\s*unit|per\s*unity|unity|unit|cost|@|at|\/unit|\/pc)\s*(\d+(?:\.\d+)?)/i) 
                   || textWithoutPhone.match(/(\d+(?:\.\d+)?)\s*(?:rupess|rupees|rs|inr|per\s*unit|each)/i);
    if (rateMatch) {
        detectedData.rate = parseFloat(rateMatch[1]);
        document.getElementById('resRate').innerText = "₹" + detectedData.rate.toFixed(2);
        document.getElementById('resRateConf').innerText = "Extracted Rate";
    } else if (detectedData.rate > 0) {
        document.getElementById('resRate').innerText = "₹" + detectedData.rate.toFixed(2);
        document.getElementById('resRateConf').innerText = "From Master Catalog";
    }

    // 6. Detect Tax / GST
    const taxMatch = lower.match(/(\d+)\s*%\s*(?:gst|tax)?/i) || lower.match(/(?:gst|tax)\s*(\d+)/i);
    if (taxMatch) {
        detectedData.taxRate = parseFloat(taxMatch[1]);
        document.getElementById('resTax').innerText = detectedData.taxRate + "%";
        document.getElementById('resTaxConf').innerText = "Extracted GST %";
    } else {
        document.getElementById('resTax').innerText = detectedData.taxRate + "%";
        document.getElementById('resTaxConf').innerText = "Catalog Default";
    }

    document.getElementById('sendToInvoiceBtn').disabled = false;
}

function resetForm() {
    document.getElementById('transcriptBox').innerText = 'Waiting for your voice input...';
    document.getElementById('resParty').innerText = '-- Not Detected --';
    document.getElementById('resItem').innerText = '-- Not Detected --';
    document.getElementById('resQty').innerText = '0';
    document.getElementById('resRate').innerText = '₹0.00';
    document.getElementById('resTax').innerText = '0%';
    document.getElementById('sendToInvoiceBtn').disabled = true;
}

function applyToInvoice() {
    const params = new URLSearchParams({
        ai_voice: 1,
        party_id: detectedData.partyId || '',
        party_name: detectedData.partyName || '',
        phone_no: detectedData.phone || '',
        item_id: detectedData.itemId || '',
        item_name: detectedData.itemName || '',
        qty: detectedData.qty || 1,
        unit: detectedData.unit || 'PCS',
        rate: detectedData.rate || 0,
        tax_rate: detectedData.taxRate || 0
    });
    window.location.href = 'sale_invoice_new.php?' + params.toString();
}
</script>
</body>
</html>
