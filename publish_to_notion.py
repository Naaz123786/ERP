import urllib.request
import json
import sys

if hasattr(sys.stdout, 'reconfigure'):
    sys.stdout.reconfigure(encoding='utf-8')

NOTION_VERSION = "2022-06-28"
NOTION_TOKEN = "ntn_h27337390141vyIs8LZDB6jLIxpPQ8EhshdAiaMlU7RftJ"
DATABASE_ID = "3d70a2f18c06809d9fa1c0b9f46827d1"

def create_notion_task(title, description_items, priority="High", status="Done"):
    headers = {
        "Authorization": f"Bearer {NOTION_TOKEN}",
        "Content-Type": "application/json",
        "Notion-Version": NOTION_VERSION
    }
    
    url = "https://api.notion.com/v1/pages"
    
    children_blocks = [
        {
            "object": "block",
            "type": "heading_2",
            "heading_2": {
                "rich_text": [{"type": "text", "text": {"content": f"✅ Feature Details ({status})"}}]
            }
        }
    ]
    
    for item in description_items:
        children_blocks.append({
            "object": "block",
            "type": "bulleted_list_item",
            "bulleted_list_item": {
                "rich_text": [{"type": "text", "text": {"content": item}}]
            }
        })

    payload = {
        "parent": {"database_id": DATABASE_ID},
        "properties": {
            "Project name": {
                "title": [{"text": {"content": title}}]
            },
            "Status": {
                "status": {"name": status}
            },
            "Priority": {
                "select": {"name": priority}
            }
        },
        "children": children_blocks
    }

    req = urllib.request.Request(url, data=json.dumps(payload).encode('utf-8'), headers=headers, method='POST')
    try:
        with urllib.request.urlopen(req) as resp:
            res_data = json.loads(resp.read().decode('utf-8'))
            print(f"SUCCESS: '{title}' published to Notion -> {res_data.get('url')}")
            return res_data.get("url")
    except Exception as e:
        print(f"Error publishing '{title}' to Notion: {e}")
        return None

if __name__ == "__main__":
    tasks = [
        {
            "title": "🎙️ AI Voice-to-Invoice POS Assistant (ai_voice_billing.php)",
            "priority": "High",
            "status": "Done",
            "items": [
                "Built hands-free voice billing portal with Web Speech API.",
                "Implemented natural language Hindi/English parser for quantity, rates, GST tax, and customer names.",
                "Integrated 1-click 'Send to Sale Invoice' prefilling into sale_invoice_new.php.",
                "Added '🎙️ AI Voice POS' quick button into topbar and sidebar navigation."
            ]
        },
        {
            "title": "🛡️ AI Fraud & Anomaly Guard Engine (ai_anomaly_detector.php)",
            "priority": "High",
            "status": "Done",
            "items": [
                "Built real-time pre-save scanner for discount abuse (>25%) and loss-making sales below purchase cost.",
                "Integrated duplicate invoice transaction detection within 60-second window.",
                "Added salesman GPS velocity spoofing validation (>50km jump in 10 mins).",
                "Returns automated Anomaly Score (0-100%) and Risk Severity classification."
            ]
        },
        {
            "title": "🔐 Zero-Trust SHA-256 Cryptographic Audit Ledger (crypto_audit_ledger.php)",
            "priority": "High",
            "status": "Done",
            "items": [
                "Built blockchain-style cryptographic block chain ledger engine.",
                "Calculates immutable SHA-256 hash linking previous entry for every sale invoice.",
                "Auto-creates crypto_audit_blocks table and records transaction hashes upon commit in save_sale_invoice.php.",
                "Added '🔐 Verified Immutable' SHA-256 Hash badge on printed invoices (invoice_print.php)."
            ]
        },
        {
            "title": "💬 Interactive WhatsApp UPI Pay & Self-Service Bot (whatsapp_self_service.php)",
            "priority": "Medium",
            "status": "Done",
            "items": [
                "Built 1-click Razorpay/UPI payment link generator and QR code builder.",
                "Formats automated interactive WhatsApp template messages with payment and PDF download links.",
                "Provides direct click-to-chat WhatsApp API integration."
            ]
        },
        {
            "title": "📈 Predictive Cash Flow & Customer Credit Risk Index (predictive_cashflow.php)",
            "priority": "Medium",
            "status": "Done",
            "items": [
                "Built AI scoring engine analyzing payment overdue history to calculate 0-100 CCRI score.",
                "Provides automated risk classification (LOW, MODERATE, CRITICAL) and advance payment recommendations."
            ]
        },
        {
            "title": "🌿 ESG Carbon Footprint & Eco-Invoice Meter (esg_carbon_calculator.php)",
            "priority": "Medium",
            "status": "Done",
            "items": [
                "Calculates itemized CO2 footprint (kg CO2e) per invoice based on materials and quantities.",
                "Appends '🌿 ESG Eco Verified' sustainability score badge and tree offset metrics on invoice_print.php."
            ]
        }
    ]

    for t in tasks:
        create_notion_task(t["title"], t["items"], t["priority"], t["status"])
