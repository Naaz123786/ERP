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
$stmtItems = $pdo->prepare("SELECT id, item_name, sale_price, tax_rate FROM items WHERE company_id = ? AND item_type = 'Product'");
$stmtItems->execute([$company_id]);
$itemsList = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Fetch parties list for customer matching
$stmtParties = $pdo->prepare("SELECT id, party_name, phone_number FROM parties WHERE company_id = ? AND party_type IN ('Customer', 'Both')");
$stmtParties->execute([$company_id]);
$partiesList = $stmtParties->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Voice-to-Invoice Assistant | ERP SOFTWARE v4.0 PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ai-glow: #6366f1;
            --ai-accent: #a855f7;
            --bg-dark: #0f172a;
            --card-dark: #1e293b;
        }
        body {
            background-color: var(--bg-dark);
            color: #f8fafc;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
        }
        .voice-card {
            background: rgba(30, 41, 59, 0.85);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }
        .mic-btn-container {
            position: relative;
            width: 140px;
            height: 140px;
            margin: 0 auto;
        }
        .mic-btn {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--ai-glow), var(--ai-accent));
            border: none;
            color: white;
            font-size: 3rem;
            cursor: pointer;
            box-shadow: 0 0 30px rgba(99, 102, 241, 0.5);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .mic-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 0 50px rgba(168, 85, 247, 0.7);
        }
        .mic-btn.listening {
            animation: pulse-ring 1.5s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
            background: linear-gradient(135deg, #ef4444, #f97316);
        }
        @keyframes pulse-ring {
            0% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
            }
            70% {
                box-shadow: 0 0 0 35px rgba(239, 68, 68, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
            }
        }
        .transcript-box {
            background: rgba(15, 23, 42, 0.6);
            border: 1px dashed rgba(99, 102, 241, 0.4);
            border-radius: 12px;
            padding: 1.25rem;
            font-size: 1.1rem;
            min-height: 80px;
        }
        .parsed-table {
            background: rgba(15, 23, 42, 0.4);
            border-radius: 12px;
            overflow: hidden;
        }
        .parsed-table th {
            background: rgba(99, 102, 241, 0.2);
            color: #c7d2fe;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .badge-ai {
            background: linear-gradient(135deg, #6366f1, #a855f7);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <a href="sale_invoice_new.php" class="btn btn-outline-light btn-sm mb-2"><i class="fas fa-arrow-left me-1"></i> Back to Invoice</a>
            <h2 class="fw-bold"><i class="fas fa-microphone-alt text-primary me-2"></i> AI Voice-to-Invoice POS Assistant</h2>
            <p class="text-secondary mb-0">Speak natural commands in Hindi or English (e.g., "Ramesh ko 50 bag cement 350 me do 18% GST")</p>
        </div>
        <div>
            <span class="badge-ai"><i class="fas fa-bolt me-1"></i> AI Speech Engine v4.0 Active</span>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="voice-card p-4 text-center h-100 d-flex flex-column justify-content-between">
                <div>
                    <h5 class="fw-bold text-light mb-3">Voice Command Control</h5>
                    <p class="text-muted small">Click the microphone button and speak clearly into your mic</p>
                    
                    <div class="mic-btn-container my-4">
                        <button id="micBtn" class="mic-btn" onclick="toggleListening()">
                            <i class="fas fa-microphone" id="micIcon"></i>
                        </button>
                    </div>

                    <div id="statusText" class="text-info font-monospace mb-3">Status: Ready to listen</div>
                </div>

                <div>
                    <label class="form-label text-start w-100 text-secondary small fw-bold">OR TYPE NATURAL COMMAND:</label>
                    <div class="input-group mb-3">
                        <input type="text" id="manualTextInput" class="form-control bg-dark text-light border-secondary" placeholder="e.g. Ramesh ko 10 laptop 45000 rate par 18% GST me do">
                        <button class="btn btn-primary" onclick="parseManualText()"><i class="fas fa-magic me-1"></i> Parse AI</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="voice-card p-4 h-100">
                <h5 class="fw-bold text-light mb-3"><i class="fas fa-quote-left text-warning me-2"></i> Recognized Speech Transcript</h5>
                <div id="transcriptBox" class="transcript-box text-light mb-4">
                    <span class="text-muted italic">Waiting for your voice input... Try saying: "Customer Suresh ko 20 bag cement 380 rate me 18 tax me becho"</span>
                </div>

                <h5 class="fw-bold text-light mb-3"><i class="fas fa-robot text-success me-2"></i> AI Extracted Invoice Parameters</h5>
                <div class="parsed-table mb-4">
                    <table class="table table-dark table-hover mb-0">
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
                                <td id="resParty" class="fw-bold text-warning">-- Not Detected --</td>
                                <td id="resPartyConf" class="small text-muted">-</td>
                            </tr>
                            <tr>
                                <td>Item Name</td>
                                <td id="resItem" class="fw-bold text-info">-- Not Detected --</td>
                                <td id="resItemConf" class="small text-muted">-</td>
                            </tr>
                            <tr>
                                <td>Quantity</td>
                                <td id="resQty" class="fw-bold text-success">0</td>
                                <td id="resQtyConf" class="small text-muted">-</td>
                            </tr>
                            <tr>
                                <td>Price / Rate</td>
                                <td id="resRate" class="fw-bold text-light">₹0.00</td>
                                <td id="resRateConf" class="small text-muted">-</td>
                            </tr>
                            <tr>
                                <td>GST / Tax Rate</td>
                                <td id="resTax" class="fw-bold text-primary">0%</td>
                                <td id="resTaxConf" class="small text-muted">-</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex gap-2 justify-content-end">
                    <button class="btn btn-outline-secondary" onclick="resetForm()"><i class="fas fa-redo me-1"></i> Clear</button>
                    <button id="sendToInvoiceBtn" class="btn btn-success fw-bold px-4" onclick="applyToInvoice()" disabled>
                        <i class="fas fa-file-invoice-dollar me-1"></i> Send to Sale Invoice
                    </button>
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
    itemId: null,
    itemName: '',
    qty: 1,
    rate: 0,
    taxRate: 0
};

if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    recognition = new SpeechRecognition();
    recognition.continuous = false;
    recognition.interimResults = true;
    recognition.lang = 'hi-IN'; // Default to Hindi / Indian English context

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
    
    // 1. Detect Customer / Party Name
    let matchedParty = null;
    for (let p of knownParties) {
        if (lower.includes(p.party_name.toLowerCase())) {
            matchedParty = p;
            break;
        }
    }
    // Simple fallback word matching for party if "ko" or "customer" precedes
    if (matchedParty) {
        detectedData.partyId = matchedParty.id;
        detectedData.partyName = matchedParty.party_name;
        document.getElementById('resParty').innerText = matchedParty.party_name;
        document.getElementById('resPartyConf').innerText = "Matched Party Database";
    } else {
        // Look for word before "ko"
        const koMatch = lower.match(/([a-z0-9]+)\s+ko/i);
        if (koMatch) {
            detectedData.partyName = koMatch[1];
            document.getElementById('resParty').innerText = koMatch[1] + " (Unregistered)";
            document.getElementById('resPartyConf').innerText = "NLP Extracted";
        }
    }

    // 2. Detect Item Name
    let matchedItem = null;
    for (let item of knownItems) {
        if (lower.includes(item.item_name.toLowerCase())) {
            matchedItem = item;
            break;
        }
    }

    if (matchedItem) {
        detectedData.itemId = matchedItem.id;
        detectedData.itemName = matchedItem.item_name;
        detectedData.rate = parseFloat(matchedItem.sale_price) || 0;
        detectedData.taxRate = parseFloat(matchedItem.tax_rate) || 0;

        document.getElementById('resItem').innerText = matchedItem.item_name;
        document.getElementById('resItemConf').innerText = "Matched Catalog Item";
    } else {
        // Fallback item detection
        const itemWords = lower.match(/(?:bag|kg|piece|box|laptop|cement|steel|unit|item)\s*([a-z0-9]+)/i);
        if (itemWords) {
            detectedData.itemName = itemWords[0];
            document.getElementById('resItem').innerText = itemWords[0];
            document.getElementById('resItemConf').innerText = "Heuristic Extracted";
        } else {
            detectedData.itemName = "Custom Voice Item";
            document.getElementById('resItem').innerText = "Custom Voice Item";
            document.getElementById('resItemConf').innerText = "Default";
        }
    }

    // 3. Detect Quantity
    const qtyMatch = lower.match(/(\d+)\s*(?:bag|kg|pc|pcs|piece|pieces|unit|units|box|boxes|nos)?/i);
    if (qtyMatch) {
        detectedData.qty = parseFloat(qtyMatch[1]);
        document.getElementById('resQty').innerText = detectedData.qty;
        document.getElementById('resQtyConf').innerText = "Extracted Number";
    }

    // 4. Detect Price / Rate
    const rateMatch = lower.match(/(?:rate|price|me|par|@|at)\s*(\d+(?:\.\d+)?)/i) || lower.match(/(\d+(?:\.\d+)?)\s*(?:rupee|rupees|rs|inr)/i);
    if (rateMatch) {
        detectedData.rate = parseFloat(rateMatch[1]);
        document.getElementById('resRate').innerText = "₹" + detectedData.rate.toFixed(2);
        document.getElementById('resRateConf').innerText = "Extracted Rate";
    } else if (detectedData.rate > 0) {
        document.getElementById('resRate').innerText = "₹" + detectedData.rate.toFixed(2);
        document.getElementById('resRateConf').innerText = "From Master Catalog";
    }

    // 5. Detect Tax / GST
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
        item_id: detectedData.itemId || '',
        item_name: detectedData.itemName || '',
        qty: detectedData.qty || 1,
        rate: detectedData.rate || 0,
        tax_rate: detectedData.taxRate || 0
    });
    window.location.href = 'sale_invoice_new.php?' + params.toString();
}
</script>
</body>
</html>
