# SuccessWorks ERP — PHP → Laravel conversion (phase 1)

This folder is a **Laravel overlay**: the app-specific code (migrations, models, middleware, controllers,
services, views, routes) to drop on top of a fresh Laravel 11/12 project. It is not a full project because
the sandbox that produced it could not reach Packagist, so `vendor/` could not be installed there.

**Status: written and syntax-checked (`php -l` on every file) and the money maths / audit-hash logic was
tested against the legacy code. It has NOT been booted inside a real Laravel install yet — expect to fix a
few small things on first run.**

## Install (Windows: XAMPP/Laragon, PHP 8.2+, Composer)

1. `composer create-project laravel/laravel erp-laravel` then `cd erp-laravel`
2. **Delete** `database/migrations/0001_01_01_000000_create_users_table.php` (it would clash with your existing `users` table; the overlay ships a guarded `sessions` migration instead).
3. Copy everything in this overlay over the project (overwrite `bootstrap/app.php` and `app/Providers/AppServiceProvider.php`).
4. Copy the legacy static folders into `public/`: `fonts`, `icons`, `images`, `videos`, `uploads`, `assets`, `error_pages`, `.well-known` (the CSS references `fonts/phosphor/...`).
5. Put the settings from `.env.additions` into `.env` (DB name/user/password, `SESSION_DRIVER=database`, Razorpay keys, admin e-mails).
6. **Back up the database**, then `php artisan key:generate` and `php artisan migrate`.
   Every migration is guarded (`hasTable` / `hasColumn`), so it can run against your existing database: it creates missing tables and adds missing columns, and never drops or changes existing data.
7. `php artisan serve` and log in with an existing account — old passwords (bcrypt) keep working. Everyone is signed out once at cut-over because sessions move to Laravel's own table.

## What is converted

| Area | Laravel code |
|---|---|
| Database | 67 guarded migrations + 67 Eloquent models reconstructed from every `CREATE/ALTER/INSERT/UPDATE` in the legacy code (there was no full schema dump). Multi-tenancy: `BelongsToCompany` trait adds `company_id` filtering/filling automatically — no more hand-written `WHERE company_id = …` |
| Login / register / logout / forgot & change password | `Auth\*Controller`, Blade views |
| Company & portal selection, add/edit company | `CompanyController`, `PortalController` |
| Trial / plan gate, mobile-only device check, page PIN locks | `CheckSubscription`, `EnforcePageLock` middleware + `SubscriptionService` |
| Sidebar & app shell | `partials/sidebar.blade.php` + `SidebarComposer`, `layouts/app.blade.php` |
| Save party | `PartyController` |
| Save sale invoice (totals, GST with/without tax, items, e-invoice fields, source-document conversion) | `SaleInvoiceController` + `SaleInvoiceService` |
| SHA-256 invoice audit chain | `Services\CryptoAuditLedger` |
| Config / secrets | `config/erp.php` + `.env` |

## What is NOT converted yet

`MIGRATION_MAP.md` lists all 233 legacy files with their new URL and status. **175 pages/endpoints are
placeholders** (`routes/pending.php` → “This page hasn't been converted yet”), including the *screens* for
parties and sales (only their save logic is done), plus purchases, estimates, production, payroll, reports,
Razorpay payments, WhatsApp, backup, dashboards and AI pages.

URLs keep the legacy names in kebab-case (`sales_list.php` → `/sales-list`), and `/anything.php` 301-redirects,
so the JavaScript inside pages that are still to be ported keeps working. To port a page: create its
controller, register the real route in `routes/web.php`, delete its line from `routes/pending.php`.

Porting notes for the remaining views: add `@csrf` to every `<form method="post">`
(`fetch()` calls get the CSRF header automatically from `layouts/app.blade.php`); replace `$_SESSION[...]` with `session(...)`;
move the SQL at the top of each page into the controller/Eloquent.

## Things I found in the old code that you should know about

1. **Live Razorpay key + secret are hard-coded in `razorpay_config.php`**, and `E:\ERP` is a git repository — treat them as leaked: rotate them in the Razorpay dashboard, and keep the new ones only in `.env`.
2. **Any account's password could be reset with just its mobile number** (`update_password.php` never checked the security answer). Rebuilt properly: answer verified server-side, rate-limited, time-limited.
3. Security answers were stored in plain text → new ones are hashed (old plain-text ones are still accepted).
4. The login page stored the user's password (base64) in the browser's localStorage for "offline login" — removed.
5. `db.php` guessed passwords (`root`, empty, `123456`) and auto-created databases — replaced by `.env`.
6. Debug/one-off scripts (`debug_*`, `delete_user_80*`, `fix_final`, `test123`, …) are not carried over — don't deploy them.
7. Hard-coded admin e-mails moved to `.env` (`ERP_FREE_ACCESS_ADMINS`, `ERP_MULTI_COMPANY_ADMINS`).
8. The audit-chain verifier flagged *every* block as tampered (it hashed a date but re-hashed a datetime). Fixed; chains written by the old app still verify. Two invoices saved at the same instant could also fork the chain — now serialised with a row lock.
9. Trial length is inconsistent in the old code (10 days at sign-up, 15 days when auto-healing at login). Preserved; both are `.env` settings now.
10. Sidebar links to `whatsapp.php`, `payment_in_new.php`, `ajax_create_mfg_dept.php` — those files were not in the folder you gave me. Check whether they exist on your live server.
