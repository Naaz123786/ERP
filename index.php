<?php
session_start();

if (isset($_SESSION['logged_in'])) {
    header("Location: select_company.php");
    exit();
}
session_write_close();

$contact = [
    'name'    => 'ERP Software Support',
    'phone'   => '8530062761',
    'email'   => 'successworks1997@gmail.com'
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=AW-18424216908"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());

      gtag('config', 'AW-18424216908');
    </script>
    <!-- Meta Pixel Code -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '1281555550643668');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=1281555550643668&ev=PageView&noscript=1"/></noscript>
    <!-- End Meta Pixel Code -->

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">
    <meta name="description" content="ERP Software - Complete Business Management, Billing, Stock, Manufacturing, GPS Salesman Tracking, and AI Financial Automation System.">
    <title>ERP Software - Complete Business Management & Smart Billing System</title>
    
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/logo.png">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; background-color: #0f172a; color: #f8fafc; overflow-x: hidden; }
        
        .bg-brand-dark { background-color: #0f172a; } 
        .text-brand-dark { color: #0f172a; }
        
        /* Ultra Modern Animated Gradient Logo */
        .logo-gradient {
            font-weight: 900;
            letter-spacing: -0.03em;
            background: linear-gradient(135deg, #38bdf8 0%, #3b82f6 50%, #6366f1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: clamp(1.3rem, 2.5vw, 1.9rem);
            white-space: nowrap;
        }

        /* Glassmorphism Navigation */
        .nav-glass {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* Subtle Hero Glow */
        .hero-glow {
            background: radial-gradient(circle at 50% 30%, rgba(59, 130, 246, 0.15) 0%, rgba(99, 102, 241, 0.05) 50%, transparent 80%);
        }

        /* Entrance Animations */
        @keyframes fadeInUp {
            0% { opacity: 0; transform: translateY(30px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .animate-entrance { animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
        .delay-100 { animation-delay: 100ms; }
        .delay-300 { animation-delay: 300ms; }
        .delay-500 { animation-delay: 500ms; }

        /* Card Hover Effects */
        .feature-card {
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .feature-card:hover {
            transform: translateY(-6px);
            border-color: rgba(59, 130, 246, 0.4);
            box-shadow: 0 20px 40px -15px rgba(37, 99, 235, 0.3);
        }

        /* Pricing Card Hover */
        .pricing-card {
            transition: all 0.3s ease;
        }
        .pricing-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 35px -10px rgba(59, 130, 246, 0.25);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
</head>
<body class="antialiased">

    <!-- ==================== HEADER / NAVIGATION ==================== -->
    <nav class="nav-glass fixed w-full top-0 z-50 transition-all duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex justify-between items-center gap-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 via-indigo-600 to-sky-400 flex items-center justify-center text-white font-black text-xl shadow-lg shadow-blue-500/30">
                    <i class="fa-solid fa-cube"></i>
                </div>
                <a href="#" class="logo-gradient flex items-center gap-1.5">
                    ERP SOFTWARE
                    <span class="bg-blue-500/20 text-blue-400 text-[10px] font-bold px-2 py-0.5 rounded-full border border-blue-500/30 uppercase tracking-widest ml-1 hidden sm:inline-block">v4.0 PRO</span>
                </a>
            </div>

            <!-- Quick Nav Links -->
            <div class="hidden lg:flex items-center gap-8 text-[14px] font-semibold text-slate-300">
                <a href="#features" class="hover:text-blue-400 transition">Features</a>
                <a href="#ai-modules" class="hover:text-blue-400 transition flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-400 animate-ping"></span> AI Automation</a>
                <a href="#dashboard" class="hover:text-blue-400 transition">Live Demo</a>
                <a href="#pricing" class="hover:text-blue-400 transition">Pricing</a>
                <a href="#contact" class="hover:text-blue-400 transition">Contact</a>
            </div>

            <div class="flex items-center gap-3">
                <a href="login.php" class="px-5 py-2.5 border border-slate-700 text-slate-200 font-bold rounded-xl hover:bg-slate-800 hover:text-white transition text-xs sm:text-sm whitespace-nowrap">
                    <i class="fa-solid fa-right-to-bracket mr-1.5 text-blue-400"></i> Login
                </a>
                <a href="select_business_type.php" class="px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-extrabold rounded-xl hover:from-blue-500 hover:to-indigo-500 transition text-xs sm:text-sm shadow-lg shadow-blue-600/30 whitespace-nowrap">
                    Start Free Trial <i class="fa-solid fa-rocket ml-1.5"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- ==================== HERO SECTION ==================== -->
    <header class="hero-glow pt-32 pb-20 lg:pt-44 lg:pb-32 relative overflow-hidden min-h-[90vh] flex items-center">
        <div class="max-w-7xl mx-auto px-6 flex flex-col lg:flex-row items-center justify-between gap-12 w-full relative z-10">
            
            <div class="lg:w-7/12 flex flex-col justify-center animate-entrance delay-100">
                <div class="inline-flex items-center gap-2 bg-slate-800/90 border border-blue-500/30 text-blue-400 text-xs font-bold px-4 py-2 rounded-full shadow-lg mb-6 w-max backdrop-blur">
                    <i class="fa-solid fa-bolt-lightning text-amber-400"></i> Next-Gen Enterprise Billing & Production Engine
                </div>

                <h1 class="text-4xl sm:text-6xl lg:text-7xl font-black text-white leading-tight mb-6 tracking-tight">
                    Smart ERP Software <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-indigo-400 to-sky-400">Built for Growth.</span>
                </h1>
                
                <p class="text-slate-300 text-lg sm:text-xl mb-8 leading-relaxed max-w-2xl font-normal">
                    Unify your entire business operations in one powerful platform: <b>GST Invoicing, Multi-Warehouse Inventory, Production BOM, Live GPS Salesmen Tracking</b>, and AI-powered Financial Fraud Protection.
                </p>
                
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 mb-10">
                    <a href="select_business_type.php" class="px-9 py-4 bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-600 text-white font-extrabold rounded-2xl text-base shadow-xl shadow-blue-600/30 hover:shadow-2xl hover:scale-105 transition transform text-center flex items-center justify-center gap-3">
                        Start 10-Day Free Trial <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    
                    <a href="#dashboard" class="px-8 py-4 bg-slate-800/80 border border-slate-700 text-slate-200 font-bold rounded-2xl text-base hover:bg-slate-700/80 transition text-center flex items-center justify-center gap-2">
                        <i class="fa-solid fa-circle-play text-blue-400"></i> Watch Live Demo
                    </a>
                </div>

                <!-- Metrics & Badges -->
                <div class="grid grid-cols-3 gap-6 pt-8 border-t border-slate-800 max-w-xl">
                    <div>
                        <div class="text-2xl sm:text-3xl font-black text-white">10,000+</div>
                        <div class="text-xs text-slate-400 font-semibold mt-1">Active Companies</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-black text-blue-400">99.99%</div>
                        <div class="text-xs text-slate-400 font-semibold mt-1">Cloud Uptime</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-black text-indigo-400">₹500Cr+</div>
                        <div class="text-xs text-slate-400 font-semibold mt-1">Billed Annually</div>
                    </div>
                </div>
            </div>

            <!-- Hero Action Login/Register Card -->
            <div class="lg:w-5/12 w-full relative z-10 animate-entrance delay-300 flex justify-center lg:justify-end">
                <div class="bg-slate-900/90 backdrop-blur-xl rounded-3xl p-8 border border-slate-800 shadow-2xl w-full max-w-[440px] relative">
                    <div class="absolute -top-4 -right-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-[11px] font-black px-3.5 py-1 rounded-full uppercase tracking-wider shadow-lg">
                        10 Days Free Access
                    </div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-blue-600/20 text-blue-400 border border-blue-500/30 flex items-center justify-center text-lg">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white">Get Started Instantly</h3>
                            <p class="text-xs text-slate-400">Zero credit card required for trial.</p>
                        </div>
                    </div>

                    <div class="space-y-4 mb-6">
                        <a href="select_business_type.php" class="w-full py-4 bg-blue-600 hover:bg-blue-500 text-white font-extrabold rounded-2xl flex items-center justify-center gap-3 shadow-lg shadow-blue-600/25 transition">
                            <i class="fa-solid fa-user-plus"></i> Create New Business Account
                        </a>
                        <a href="login.php" class="w-full py-4 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 font-bold rounded-2xl flex items-center justify-center gap-3 transition">
                            <i class="fa-solid fa-right-to-bracket text-blue-400"></i> Login to Existing Workspace
                        </a>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-400 pt-4 border-t border-slate-800">
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-green-400"></i> GST Ready</span>
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-green-400"></i> E-Invoicing API</span>
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-green-400"></i> PWA App</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ==================== CORE MODULES BENTO GRID ==================== -->
    <section id="features" class="py-24 bg-slate-950 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16">
                <span class="bg-indigo-500/20 text-indigo-400 text-xs font-bold px-4 py-1.5 rounded-full border border-indigo-500/30 uppercase tracking-widest inline-block mb-3">
                    Complete Enterprise Stack
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-white mb-4">All Your Business Modules in One ERP</h2>
                <p class="text-slate-400 text-base sm:text-lg max-w-2xl mx-auto">Seamlessly connected modules ensuring 100% data sync between sales, stock, accounting, and field teams.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Module 1: Sales & POS -->
                <div class="feature-card bg-slate-900 p-8 rounded-3xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 bg-blue-600/20 text-blue-400 border border-blue-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-cash-register"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">Sales & POS Billing</h3>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Ultra-fast GST sale invoices, proforma quotes, delivery challans, and credit notes with HSN code auto-search.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-300 pt-4 border-t border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-400"></i> E-Way & E-Invoice Integration</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-400"></i> WhatsApp Bill Sharing & Thermal Printing</li>
                    </ul>
                </div>

                <!-- Module 2: Manufacturing BOM -->
                <div class="feature-card bg-slate-900 p-8 rounded-3xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-industry"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">Manufacturing & BOM</h3>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Manage multi-stage production lines, Bill of Materials (BOM), raw material depletion, and finished goods costing.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-300 pt-4 border-t border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-indigo-400"></i> Automatic Raw Material Deduction</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-indigo-400"></i> Product Unit Cost Calculator</li>
                    </ul>
                </div>

                <!-- Module 3: GPS Salesman Tracking -->
                <div class="feature-card bg-slate-900 p-8 rounded-3xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 bg-purple-600/20 text-purple-400 border border-purple-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">GPS Salesman Tracking</h3>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Track field salesmen live on GPS map, monitor route history, daily order collection, and salesman attendance.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-300 pt-4 border-t border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-purple-400"></i> Live GPS Location Map</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-purple-400"></i> Salesman Mobile App Portal</li>
                    </ul>
                </div>

                <!-- Module 4: Purchase & Expenses -->
                <div class="feature-card bg-slate-900 p-8 rounded-3xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 bg-emerald-600/20 text-emerald-400 border border-emerald-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-boxes-packing"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">Purchase & Vendor Management</h3>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Log vendor purchase bills, purchase orders, debit notes, and track operational expenditure by category.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-300 pt-4 border-t border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i> Vendor Ledger Reconciliation</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i> Vyapar / Excel Bulk Importer</li>
                    </ul>
                </div>

                <!-- Module 5: Banking & Cash Flow -->
                <div class="feature-card bg-slate-900 p-8 rounded-3xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 bg-sky-600/20 text-sky-400 border border-sky-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">Cash & Bank Accounts</h3>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Track cash-in-hand, multiple bank account ledgers, PDC cheques clearance, and business loan accounts.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-300 pt-4 border-t border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sky-400"></i> Cheque Clearance Log</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sky-400"></i> Real-time Cash Register Sync</li>
                    </ul>
                </div>

                <!-- Module 6: HR & Staff Payroll -->
                <div class="feature-card bg-slate-900 p-8 rounded-3xl border border-slate-800 flex flex-col justify-between">
                    <div>
                        <div class="w-14 h-14 bg-amber-600/20 text-amber-400 border border-amber-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-users-gear"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">HR & Staff Payroll</h3>
                        <p class="text-slate-400 text-sm leading-relaxed mb-6">Manage employee profiles, daily attendance logs, salary payment calculations, and staff advance loans.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-300 pt-4 border-t border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-amber-400"></i> Daily Attendance Register</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-amber-400"></i> Salary Advance Deductions</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== NEXT-GEN AI FEATURES SECTION ==================== -->
    <section id="ai-modules" class="py-24 bg-gradient-to-b from-slate-900 via-slate-800 to-slate-900 text-white relative overflow-hidden">
        <div class="max-w-7xl mx-auto px-6 relative z-10">
            <div class="text-center mb-16">
                <span class="bg-blue-500/20 text-blue-400 text-xs font-bold px-4 py-1.5 rounded-full border border-blue-500/30 uppercase tracking-widest inline-block mb-3">
                    ⚡ Cutting-Edge Intelligence
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-white mb-4">Next-Gen AI & Automation Engine</h2>
                <p class="text-slate-400 text-base sm:text-lg max-w-2xl mx-auto">Futuristic features designed to eliminate manual billing errors, prevent financial fraud, and accelerate cash flow.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-slate-900/80 border border-slate-700/60 p-8 rounded-3xl hover:border-blue-500/50 transition">
                    <div class="w-12 h-12 bg-blue-600/20 text-blue-400 border border-blue-500/30 rounded-2xl flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-microphone-lines"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Voice-to-Invoice AI POS</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Speak naturally in Hindi or English ("Ramesh ko 50 bag cement 350 me do") and let AI auto-generate complete invoices in seconds.</p>
                </div>

                <div class="bg-slate-900/80 border border-slate-700/60 p-8 rounded-3xl hover:border-indigo-500/50 transition">
                    <div class="w-12 h-12 bg-indigo-600/20 text-indigo-400 border border-indigo-500/30 rounded-2xl flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-shield-cat"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">AI Fraud & Anomaly Guard</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Scans every transaction in real time to detect discount manipulation (>25%), duplicate bill numbers, and salesman GPS location spoofing.</p>
                </div>

                <div class="bg-slate-900/80 border border-slate-700/60 p-8 rounded-3xl hover:border-purple-500/50 transition">
                    <div class="w-12 h-12 bg-purple-600/20 text-purple-400 border border-purple-500/30 rounded-2xl flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-chart-line-up"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Predictive Cashflow CCRI</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Computes 0-100 Customer Credit Risk Index per party, forecasts 7/30/90-day cash inflows, and suggests dynamic early payment discounts.</p>
                </div>

                <div class="bg-slate-900/80 border border-slate-700/60 p-8 rounded-3xl hover:border-emerald-500/50 transition">
                    <div class="w-12 h-12 bg-emerald-600/20 text-emerald-400 border border-emerald-500/30 rounded-2xl flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-link"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">SHA-256 Audit Ledger</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Cryptographically links every financial entry into an immutable hash chain, preventing backdated edits or record tampering for 100% audit compliance.</p>
                </div>

                <div class="bg-slate-900/80 border border-slate-700/60 p-8 rounded-3xl hover:border-amber-500/50 transition">
                    <div class="w-12 h-12 bg-amber-600/20 text-amber-400 border border-amber-500/30 rounded-2xl flex items-center justify-center text-xl mb-6">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Interactive WhatsApp Pay Bot</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Customers receive interactive WhatsApp messages with embedded 1-click Razorpay UPI payment buttons and instant PDF ledger statements.</p>
                </div>

                <div class="bg-slate-900/80 border border-slate-700/60 p-8 rounded-3xl hover:border-teal-500/50 transition">
                    <div class="w-12 h-12 bg-teal-600/20 text-teal-400 border border-teal-500/30 rounded-2xl flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-leaf"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">ESG Eco-Invoice Meter</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Calculates environmental carbon footprint estimates per line item and appends a green sustainability certificate badge on printed invoices.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== LIVE DASHBOARD PREVIEW SECTION ==================== -->
    <section id="dashboard" class="py-24 bg-slate-950 border-t border-slate-800 overflow-hidden">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14">
                <span class="bg-blue-500/20 text-blue-400 text-xs font-bold px-4 py-1.5 rounded-full border border-blue-500/30 uppercase tracking-widest inline-block mb-3">
                    🖥️ Interactive Interface
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-white mb-4">Experience the ERP Software Interface</h2>
                <p class="text-slate-400 text-base sm:text-lg">Clean, responsive dashboard built for maximum speed and daily ease of use.</p>
            </div>

            <!-- Software Mockup Window -->
            <div class="relative w-full mx-auto rounded-3xl shadow-2xl border border-slate-800 bg-slate-900 overflow-hidden">
                <div class="h-11 bg-slate-800/90 border-b border-slate-700/80 flex items-center px-5 gap-2.5 w-full">
                    <div class="w-3.5 h-3.5 rounded-full bg-red-500/80"></div>
                    <div class="w-3.5 h-3.5 rounded-full bg-yellow-500/80"></div>
                    <div class="w-3.5 h-3.5 rounded-full bg-green-500/80"></div>
                    <div class="mx-auto text-xs font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2">
                        <i class="fa-solid fa-lock text-emerald-400 text-[10px]"></i> ERP Software Secure Portal
                    </div>
                </div>

                <div class="block w-full bg-slate-900 flex justify-center p-2">
                    <img src="images/shop%20dash.JPG" alt="ERP Software Dashboard UI" class="w-full h-auto block max-w-full object-contain rounded-2xl" onerror="this.src='images/shop-dashboard.png';">
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== PRICING SECTION ==================== -->
    <section id="pricing" class="py-24 bg-slate-900 border-t border-slate-800">
        <div class="max-w-6xl mx-auto px-6">
            <div class="text-center mb-14">
                <span class="bg-emerald-500/20 text-emerald-400 text-xs font-bold px-4 py-1.5 rounded-full border border-emerald-500/30 uppercase tracking-widest inline-block mb-3">
                    Transparent Plans
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-white mb-4">Transparent Pricing for Every Scale</h2>
                <p class="text-slate-400 text-base sm:text-lg">Start with your 10-day full access free trial. Choose your plan when ready.</p>
                
                <!-- Duration Switcher Tabs -->
                <div class="inline-flex bg-slate-800 p-1.5 rounded-full mt-8 border border-slate-700 shadow-inner">
                    <button onclick="setPricingPlan('1')" id="btn-plan-1" class="px-7 py-2.5 rounded-full font-bold text-sm transition-all bg-blue-600 text-white shadow-md">1 Year</button>
                    <button onclick="setPricingPlan('2')" id="btn-plan-2" class="px-7 py-2.5 rounded-full font-bold text-sm transition-all text-slate-400 hover:text-white">2 Years</button>
                    <button onclick="setPricingPlan('3')" id="btn-plan-3" class="px-7 py-2.5 rounded-full font-bold text-sm transition-all text-slate-400 hover:text-white">3 Years</button>
                </div>
            </div>

            <div class="space-y-5 max-w-4xl mx-auto">
                <!-- Plan 1: Mobile Only -->
                <div class="pricing-card bg-slate-950 rounded-3xl border border-slate-800 p-7 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-5 w-full md:w-auto">
                        <div class="w-14 h-14 bg-blue-600/20 text-blue-400 border border-blue-500/30 rounded-2xl flex items-center justify-center text-2xl shrink-0">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-bold text-white">Mobile Only Plan</h3>
                            <p class="text-slate-400 text-xs mt-1">For mobile cashiers and smartphone field sales.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-3xl font-black text-white" id="m1-price">₹ 1,499 <span class="text-xs font-normal text-slate-500 line-through" id="m1-strike">₹ 3,499</span></div>
                        <div class="text-xs text-slate-400 mt-1" id="m1-desc">per year (plus GST) • <span class="text-emerald-400 font-bold" id="m1-save">Save ₹1</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-7 py-3.5 text-center border-2 border-blue-500 text-blue-400 font-extrabold rounded-2xl hover:bg-blue-600 hover:text-white transition text-sm whitespace-nowrap">
                        Start Trial
                    </a>
                </div>

                <!-- Plan 2: Desktop + Mobile (Popular Choice) -->
                <div class="pricing-card bg-slate-950 rounded-3xl border-2 border-blue-500 p-7 flex flex-col md:flex-row items-center justify-between gap-6 relative shadow-xl shadow-blue-500/10">
                    <div class="absolute -top-3.5 left-8 bg-blue-600 text-white text-[11px] font-black px-4 py-1 rounded-full uppercase tracking-wider shadow-lg">
                        ⭐ Most Popular Choice
                    </div>
                    <div class="flex items-center gap-5 w-full md:w-auto mt-2 md:mt-0">
                        <div class="w-14 h-14 bg-blue-600 text-white rounded-2xl flex items-center justify-center text-2xl shrink-0 shadow-lg shadow-blue-600/30">
                            <i class="fa-solid fa-laptop-code"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-bold text-white">Desktop + Mobile ERP</h3>
                            <p class="text-slate-400 text-xs mt-1">Full web dashboard, multi-user role access, and printing.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-3xl font-black text-white" id="m2-price">₹ 2,999 <span class="text-xs font-normal text-slate-500 line-through" id="m2-strike">₹ 5,999</span></div>
                        <div class="text-xs text-slate-400 mt-1" id="m2-desc">per year (plus GST) • <span class="text-emerald-400 font-bold" id="m2-save">Save 9%</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-8 py-3.5 text-center bg-blue-600 hover:bg-blue-500 text-white font-extrabold rounded-2xl transition text-sm shadow-lg shadow-blue-600/30 whitespace-nowrap">
                        Get Started
                    </a>
                </div>

                <!-- Plan 3: Platinum Enterprise -->
                <div class="pricing-card bg-slate-950 rounded-3xl border border-amber-500/40 p-7 flex flex-col md:flex-row items-center justify-between gap-6 relative">
                    <div class="absolute -top-3.5 left-8 bg-amber-500 text-white text-[11px] font-black px-4 py-1 rounded-full uppercase tracking-wider shadow-lg">
                        👑 Platinum Enterprise
                    </div>
                    <div class="flex items-center gap-5 w-full md:w-auto mt-2 md:mt-0">
                        <div class="w-14 h-14 bg-amber-500/20 text-amber-400 border border-amber-500/30 rounded-2xl flex items-center justify-center text-2xl shrink-0">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-bold text-white">Platinum Suite</h3>
                            <p class="text-slate-400 text-xs mt-1">E-Invoicing API, E-Way bills, AI Fraud Guard & WhatsApp Bot.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-3xl font-black text-white" id="m3-price">₹ 5,382 <span class="text-xs font-normal text-slate-500 line-through" id="m3-strike">₹ 10,999</span></div>
                        <div class="text-xs text-slate-400 mt-1" id="m3-desc">per year (plus GST) • <span class="text-emerald-400 font-bold" id="m3-save">Save 10%</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-7 py-3.5 text-center bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold rounded-2xl transition text-sm shadow-lg shadow-amber-500/20 whitespace-nowrap">
                        Upgrade Platinum
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== CONTACT SECTION ==================== -->
    <section id="contact" class="py-24 bg-slate-950 border-t border-slate-800">
        <div class="max-w-5xl mx-auto px-6 text-center">
            <h2 class="text-4xl sm:text-5xl font-black text-white mb-4">Need Personalized Assistance?</h2>
            <p class="text-slate-400 text-lg mb-12 max-w-2xl mx-auto">Connect directly with our ERP Software support team for live demo and setup support.</p>
            
            <div class="flex flex-col md:flex-row justify-center items-center gap-6 bg-slate-900 p-8 rounded-3xl border border-slate-800 shadow-2xl">
                <div class="flex items-center gap-4 text-left w-full md:w-auto">
                    <div class="w-12 h-12 bg-blue-600/20 text-blue-400 rounded-2xl flex items-center justify-center text-xl border border-blue-500/30">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 uppercase font-bold tracking-wider">Direct Phone Support</p>
                        <p class="text-xl font-bold text-white mt-0.5"><a href="tel:+91<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>" class="hover:text-blue-400 transition"><?php echo htmlspecialchars($contact['phone']); ?></a></p>
                    </div>
                </div>

                <div class="hidden md:block w-px h-12 bg-slate-800"></div>

                <div class="flex items-center gap-4 text-left w-full md:w-auto">
                    <div class="w-12 h-12 bg-emerald-600/20 text-emerald-400 rounded-2xl flex items-center justify-center text-xl border border-emerald-500/30">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 uppercase font-bold tracking-wider">WhatsApp Connect</p>
                        <p class="text-xl font-bold text-white mt-0.5"><a href="https://wa.me/91<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="hover:text-emerald-400 transition">Chat on WhatsApp</a></p>
                    </div>
                </div>

                <a href="https://mail.google.com/mail/?view=cm&fs=1&to=<?php echo htmlspecialchars(urlencode($contact['email']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="w-full md:w-auto bg-blue-600 hover:bg-blue-500 text-white font-extrabold px-8 py-4 rounded-2xl shadow-lg shadow-blue-600/30 transition text-center whitespace-nowrap">
                    Email Support <i class="fa-solid fa-paper-plane ml-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="bg-slate-950 text-slate-400 py-16 border-t border-slate-800/80">
        <div class="max-w-7xl mx-auto px-6">
            <div class="grid md:grid-cols-12 gap-10 mb-12">
                <div class="md:col-span-12 lg:col-span-6">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white font-bold text-sm">
                            <i class="fa-solid fa-cube"></i>
                        </div>
                        <span class="text-white font-black text-xl tracking-wider">ERP SOFTWARE</span>
                    </div>
                    <p class="text-sm mb-8 leading-relaxed text-slate-400 max-w-md">The modern all-in-one ERP software designed to automate billing, control multi-warehouse stock, track salesmen GPS location, and safeguard cash flows.</p>

                    <div class="flex flex-wrap items-center gap-4 bg-slate-900 p-4 rounded-2xl border border-slate-800 w-max">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-shield-check text-emerald-400 text-lg"></i>
                            <span class="text-xs font-bold text-slate-300">100% Encrypted Data</span>
                        </div>
                        <div class="w-px h-4 bg-slate-700"></div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-cloud-check text-blue-400 text-lg"></i>
                            <span class="text-xs font-bold text-slate-300">Auto DB Cloud Backup</span>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-6 lg:col-span-3">
                    <h4 class="text-white font-bold mb-5 uppercase text-xs tracking-wider">ERP Modules</h4>
                    <ul class="space-y-3 text-sm">
                        <li><a href="select_business_type.php" class="hover:text-blue-400 transition">Retail POS & Billing</a></li>
                        <li><a href="select_business_type.php" class="hover:text-blue-400 transition">Manufacturing & BOM</a></li>
                        <li><a href="select_business_type.php" class="hover:text-blue-400 transition">GPS Salesman Tracker</a></li>
                        <li><a href="select_business_type.php" class="hover:text-blue-400 transition">E-Invoice & E-Way Bill</a></li>
                    </ul>
                </div>
                
                <div class="md:col-span-6 lg:col-span-3">
                    <h4 class="text-white font-bold mb-5 uppercase text-xs tracking-wider">Legal & Account</h4>
                    <ul class="space-y-3 text-sm mb-6">
                        <li><a href="login.php" class="hover:text-blue-400 transition">Account Login</a></li>
                        <li><a href="select_business_type.php" class="hover:text-blue-400 transition">Free Trial Registration</a></li>
                        <li><a href="privacy.php" class="hover:text-blue-400 transition">Privacy Policy</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-800/80 pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-slate-500">
                <div>
                    &copy; <?php echo date('Y'); ?> ERP Software. All rights reserved. Made in India.
                </div>
                <div class="flex items-center gap-3">
                    <span>Secured payments by</span>
                    <img src="https://upload.wikimedia.org/wikipedia/commons/8/89/Razorpay_logo.svg" alt="Razorpay" class="h-4 filter invert opacity-70">
                </div>
            </div>
        </div>
    </footer>

    <!-- Pricing Switch Script -->
    <script>
        const pricingData = {
            '1': {
                m1: { price: '₹ 1,499', strike: '₹ 3,499', desc: 'per year (plus GST)', save: 'Save ₹1' },
                m2: { price: '₹ 2,999', strike: '₹ 5,999', desc: 'per year (plus GST)', save: 'Save 9%' },
                m3: { price: '₹ 5,382', strike: '₹ 10,999', desc: 'per year (plus GST)', save: 'Save 10%' }
            },
            '2': {
                m1: { price: '₹ 2,699', strike: '₹ 6,998', desc: 'per 2 years (plus GST)', save: 'Save ₹301 (10%)' },
                m2: { price: '₹ 5,399', strike: '₹ 11,998', desc: 'per 2 years (plus GST)', save: 'Save 18%' },
                m3: { price: '₹ 9,985', strike: '₹ 21,998', desc: 'per 2 years (plus GST)', save: 'Save 17%' }
            },
            '3': {
                m1: { price: '₹ 3,499', strike: '₹ 10,497', desc: 'per 3 years (plus GST)', save: 'Save ₹1,001 (22%)' },
                m2: { price: '₹ 6,999', strike: '₹ 17,997', desc: 'per 3 years (plus GST)', save: 'Save 29%' },
                m3: { price: '₹ 12,999', strike: '₹ 32,997', desc: 'per 3 years (plus GST)', save: 'Save 28%' }
            }
        };

        function setPricingPlan(years) {
            ['1', '2', '3'].forEach(y => {
                const btn = document.getElementById('btn-plan-' + y);
                if (y === years) {
                    btn.className = "px-7 py-2.5 rounded-full font-bold text-sm transition-all bg-blue-600 text-white shadow-md";
                } else {
                    btn.className = "px-7 py-2.5 rounded-full font-bold text-sm transition-all text-slate-400 hover:text-white";
                }
            });

            document.getElementById('m1-price').innerHTML = `${pricingData[years].m1.price} <span class="text-xs font-normal text-slate-500 line-through">${pricingData[years].m1.strike}</span>`;
            document.getElementById('m1-desc').innerHTML = `${pricingData[years].m1.desc} • <span class="text-emerald-400 font-bold">${pricingData[years].m1.save}</span>`;

            document.getElementById('m2-price').innerHTML = `${pricingData[years].m2.price} <span class="text-xs font-normal text-slate-500 line-through">${pricingData[years].m2.strike}</span>`;
            document.getElementById('m2-desc').innerHTML = `${pricingData[years].m2.desc} • <span class="text-emerald-400 font-bold">${pricingData[years].m2.save}</span>`;

            document.getElementById('m3-price').innerHTML = `${pricingData[years].m3.price} <span class="text-xs font-normal text-slate-500 line-through">${pricingData[years].m3.strike}</span>`;
            document.getElementById('m3-desc').innerHTML = `${pricingData[years].m3.desc} • <span class="text-emerald-400 font-bold">${pricingData[years].m3.save}</span>`;
        }
    </script>
</body>
</html>