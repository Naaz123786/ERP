SUCCESSWORKS — FILES TO DEPLOY
================================
All 19 files below go to the SAME root folder on app.successworks.in
(overwrite by filename — no folder changes needed).

1. index.php                    — landing page, manifest fix (PWABuilder detection)
2. login.php                    — login page, same manifest fix
3. dashboard.php                — removed the service-worker reload loop (flash/blink fix)
4. device_check.php             — Mobile Only device enforcement (OFF by default — see below)
5. create_subscription_order.php — real Razorpay Subscriptions/autopay (see below)
6. plans_pricing.php            — removed misleading text + viewport fix

Mobile layout fixes (grid + viewport, safe to deploy any time):
7. payment_out_new.php
8. credit_note_new.php
9. debit_note_new.php
10. delivery_challan_new.php
11. estimate_new.php
12. expense_new.php
13. employee_new.php
14. item_new.php
15. proforma_new.php
16. purchase_new.php
17. purchase_order_new.php
18. sale_invoice_new.php
19. sale_order_new.php

BEFORE THESE GO LIVE FOR REAL MONEY:
- razorpay_config.php: set RAZORPAY_WEBHOOK_SECRET (get it from Razorpay
  Dashboard > Settings > Webhooks after pointing the webhook at
  https://app.successworks.in/razorpay_webhook.php)
- Test one real ₹1 trial payment end-to-end before telling customers it's live

AFTER THE APK IS ON PLAY STORE (not before):
- device_check.php: update PLAYSTORE_URL to your real listing
- device_check.php: flip REQUIRE_INSTALLED_APK_FOR_MOBILE_ONLY to true

ALSO NEEDED (from your PWABuilder download, not in this zip):
- assetlinks.json -> upload to https://app.successworks.in/.well-known/assetlinks.json
  (use the one PWABuilder generated for you, not the placeholder in your codebase)
