<?php

/*
|--------------------------------------------------------------------------
| SuccessWorks ERP settings
|--------------------------------------------------------------------------
| Everything that used to be hard-coded inside the legacy PHP pages
| (admin e-mails, sub-domains, trial length, tracking ids) lives here and is
| driven by .env so nothing sensitive is committed to source control.
*/

return [

    // Free 10/15-day trial lengths. The legacy app used 10 days at registration
    // (process_register.php) but 15 days when auto-healing an old account at login
    // (authenticate.php). Both behaviours are preserved; change here to unify.
    'trial_days' => [
        'register' => (int) env('ERP_TRIAL_DAYS_REGISTER', 10),
        'heal'     => (int) env('ERP_TRIAL_DAYS_HEAL', 15),
    ],

    // Business types and the portal each one maps to.
    'business_types' => ['manufacturing', 'garage', 'hotel'],
    'portal_for_business' => [
        'manufacturing' => 'company',
        'garage'        => 'company',
        'hotel'         => 'shop',
    ],
    'placeholder_company_names' => [
        'manufacturing' => 'My Shop',
        'garage'        => 'My Garage',
        'hotel'         => 'My Hotel & Restaurant',
    ],

    // Each business type lives on its own sub-domain in production.
    // Leave blank locally: unknown hosts simply stay on the current host.
    'business_domains' => [
        'manufacturing' => env('ERP_DOMAIN_MANUFACTURING', 'app.successworks.in'),
        'garage'        => env('ERP_DOMAIN_GARAGE', 'garage.successworks.in'),
        'hotel'         => env('ERP_DOMAIN_HOTEL', 'hotel.successworks.in'),
    ],

    // Accounts that see the business-type picker on every login / may own several companies.
    // (Were hard-coded e-mail addresses in select_company.php.)
    'free_access_admins'    => array_filter(array_map('trim', explode(',', env('ERP_FREE_ACCESS_ADMINS', '')))),
    'multi_company_admins'  => array_filter(array_map('trim', explode(',', env('ERP_MULTI_COMPANY_ADMINS', '')))),

    // Routes an un-subscribed user may still open (so they can pay without a redirect loop).
    // Ported from includes/trial_check.php $exemptPages.
    'subscription_exempt_routes' => [
        'dashboard',
        'trial.start', 'plans', 'plans-pricing', 'subscription.order', 'subscription.verify',
        'contact', 'logout', 'company.select', 'company.enter', 'company.store', 'portal.select',
        'invoice.print', 'device.check', 'device.check.pass',
    ],

    // Marketing tracking (was hard-coded in login.php). Leave blank to disable.
    'tracking' => [
        'google_ads_id'  => env('GOOGLE_ADS_ID'),
        'meta_pixel_id'  => env('META_PIXEL_ID'),
    ],

    // Contact details (was contact.php)
    'contact' => [
        'name'    => env('ERP_CONTACT_NAME', 'Customer Support Desk'),
        'phone'   => env('ERP_CONTACT_PHONE', '9876543210'),
        'email'   => env('ERP_CONTACT_EMAIL', 'support@example.com'),
        'address' => env('ERP_CONTACT_ADDRESS', '101, Enterprise Business Park, Main Ring Road, Suite 402, City Center 395001'),
    ],

    // Razorpay (was razorpay_config.php)
    'razorpay' => [
        'key_id'         => env('RAZORPAY_KEY_ID'),
        'key_secret'     => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    // WhatsApp gateway (was hard-coded in logout.php / whatsapp_engine.php)
    'whatsapp' => [
        'api_url' => env('WHATSAPP_API_URL', 'https://success-whatsapp-api.onrender.com'),
    ],
];
