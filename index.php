<?php
session_start();

if (isset($_SESSION['logged_in'])) {
    header("Location: select_company.php");
    exit();
}
session_write_close();

$contact = [
    'name'    => 'ERP Software Enterprise Support',
    'phone'   => '0000000000',
    'email'   => 'support@erpsoftware.com'
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth dark">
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
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0f7ff',
                            100: '#e0effe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; overflow-x: hidden; transition: background-color 0.3s ease, color 0.3s ease; }
        
        /* Dark / Light Theme Styles */
        html.dark body { background-color: #090d16; color: #f8fafc; }
        html:not(.dark) body { background-color: #f8fafc; color: #0f172a; }

        html:not(.dark) .nav-glass {
            background: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid rgba(0, 0, 0, 0.08);
        }
        html.dark .nav-glass {
            background: rgba(9, 13, 22, 0.85);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        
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
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        /* Subtle Hero Glow */
        html.dark .hero-glow {
            background: radial-gradient(circle at 50% 30%, rgba(59, 130, 246, 0.18) 0%, rgba(99, 102, 241, 0.06) 50%, transparent 80%);
        }
        html:not(.dark) .hero-glow {
            background: radial-gradient(circle at 50% 30%, rgba(59, 130, 246, 0.12) 0%, rgba(99, 102, 241, 0.04) 50%, transparent 80%);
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

        /* AI Glowing Particle Ring */
        @keyframes floatSlow {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-12px) rotate(3deg); }
        }
        .animate-float { animation: floatSlow 6s ease-in-out infinite; }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #475569; }
    </style>
</head>
<body class="antialiased">

    <!-- AI ANIMATED BACKGROUND CANVAS -->
    <canvas id="aiCanvas" class="fixed inset-0 pointer-events-none z-0 opacity-40 dark:opacity-50 transition-opacity duration-300"></canvas>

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
            <div class="hidden lg:flex items-center gap-8 text-[14px] font-semibold text-slate-600 dark:text-slate-300">
                <a href="#features" class="hover:text-blue-500 transition">Features</a>
                <a href="#ai-modules" class="hover:text-blue-500 transition flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-400 animate-ping"></span> AI Automation</a>
                <a href="#dashboard" class="hover:text-blue-500 transition">Live Demo</a>
                <a href="#pricing" class="hover:text-blue-500 transition">Pricing</a>
                <a href="#contact" class="hover:text-blue-500 transition">Contact</a>
            </div>

            <div class="flex items-center gap-3">
                <!-- LIGHT / DARK MODE TOGGLE SWITCH -->
                <button id="themeToggleBtn" onclick="toggleTheme()" aria-label="Toggle Light Dark Theme" class="w-10 h-10 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-amber-400 border border-slate-300 dark:border-slate-700 flex items-center justify-center text-lg hover:scale-105 transition">
                    <i id="themeIcon" class="fa-solid fa-moon"></i>
                </button>

                <a href="login.php" class="px-4 sm:px-5 py-2.5 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 font-bold rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition text-xs sm:text-sm whitespace-nowrap">
                    <i class="fa-solid fa-right-to-bracket mr-1.5 text-blue-500"></i> Login
                </a>
                <a href="select_business_type.php" class="px-4 sm:px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-extrabold rounded-xl hover:from-blue-500 hover:to-indigo-500 transition text-xs sm:text-sm shadow-lg shadow-blue-600/30 whitespace-nowrap">
                    Start Free Trial <i class="fa-solid fa-rocket ml-1.5"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- ==================== HERO SECTION ==================== -->
    <header class="hero-glow pt-32 pb-20 lg:pt-44 lg:pb-32 relative overflow-hidden min-h-[90vh] flex items-center z-10">
        <div class="max-w-7xl mx-auto px-6 flex flex-col lg:flex-row items-center justify-between gap-12 w-full relative z-10">
            
            <div class="lg:w-7/12 flex flex-col justify-center animate-entrance delay-100">
                <div class="inline-flex items-center gap-2 bg-blue-500/10 dark:bg-slate-800/90 border border-blue-500/30 text-blue-600 dark:text-blue-400 text-xs font-bold px-4 py-2 rounded-full shadow-lg mb-6 w-max backdrop-blur">
                    <i class="fa-solid fa-bolt-lightning text-amber-400"></i> Next-Gen Enterprise Billing & Production Engine
                </div>

                <h1 class="text-4xl sm:text-6xl lg:text-7xl font-black text-slate-900 dark:text-white leading-tight mb-6 tracking-tight">
                    Smart ERP Software <br>
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-500 via-indigo-500 to-sky-400">Built for Growth.</span>
                </h1>
                
                <p class="text-slate-600 dark:text-slate-300 text-lg sm:text-xl mb-8 leading-relaxed max-w-2xl font-normal">
                    Unify your entire business operations in one powerful platform: <b>GST Invoicing, Multi-Warehouse Inventory, Production BOM, Live GPS Salesmen Tracking</b>, and AI-powered Financial Fraud Protection.
                </p>
                
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 mb-10">
                    <a href="select_business_type.php" class="px-9 py-4 bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-600 text-white font-extrabold rounded-2xl text-base shadow-xl shadow-blue-600/30 hover:shadow-2xl hover:scale-105 transition transform text-center flex items-center justify-center gap-3">
                        Start 10-Day Free Trial <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    
                    <a href="#dashboard" class="px-8 py-4 bg-slate-200 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 font-bold rounded-2xl text-base hover:bg-slate-300 dark:hover:bg-slate-700/80 transition text-center flex items-center justify-center gap-2">
                        <i class="fa-solid fa-circle-play text-blue-500"></i> Watch Live Demo
                    </a>
                </div>

                <!-- Metrics & Badges -->
                <div class="grid grid-cols-3 gap-6 pt-8 border-t border-slate-200 dark:border-slate-800 max-w-xl">
                    <div>
                        <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white">10,000+</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-semibold mt-1">Active Companies</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-black text-blue-600 dark:text-blue-400">99.99%</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-semibold mt-1">Cloud Uptime</div>
                    </div>
                    <div>
                        <div class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400">₹500Cr+</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 font-semibold mt-1">Billed Annually</div>
                    </div>
                </div>
            </div>

            <!-- Hero Action Login/Register Card -->
            <div class="lg:w-5/12 w-full relative z-10 animate-entrance delay-300 flex justify-center lg:justify-end">
                <div class="bg-white dark:bg-slate-900/90 backdrop-blur-xl rounded-3xl p-8 border border-slate-200 dark:border-slate-800 shadow-2xl w-full max-w-[440px] relative">
                    <div class="absolute -top-4 -right-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-[11px] font-black px-3.5 py-1 rounded-full uppercase tracking-wider shadow-lg">
                        10 Days Free Access
                    </div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 rounded-xl bg-blue-600/20 text-blue-500 dark:text-blue-400 border border-blue-500/30 flex items-center justify-center text-lg">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-900 dark:text-white">Get Started Instantly</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Zero credit card required for trial.</p>
                        </div>
                    </div>

                    <div class="space-y-4 mb-6">
                        <a href="select_business_type.php" class="w-full py-4 bg-blue-600 hover:bg-blue-500 text-white font-extrabold rounded-2xl flex items-center justify-center gap-3 shadow-lg shadow-blue-600/25 transition">
                            <i class="fa-solid fa-user-plus"></i> Create New Business Account
                        </a>
                        <a href="login.php" class="w-full py-4 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 font-bold rounded-2xl flex items-center justify-center gap-3 transition">
                            <i class="fa-solid fa-right-to-bracket text-blue-500"></i> Login to Existing Workspace
                        </a>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 pt-4 border-t border-slate-200 dark:border-slate-800">
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-green-500"></i> GST Ready</span>
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-green-500"></i> E-Invoicing API</span>
                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-green-500"></i> PWA App</span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ==================== CORE MODULES BENTO GRID ==================== -->
    <section id="features" class="py-24 bg-slate-100 dark:bg-slate-950 border-t border-slate-200 dark:border-slate-800 relative z-10">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-16">
                <span class="bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 text-xs font-bold px-4 py-1.5 rounded-full border border-indigo-500/30 uppercase tracking-widest inline-block mb-3">
                    Complete Enterprise Stack
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white mb-4">All Your Business Modules in One ERP</h2>
                <p class="text-slate-600 dark:text-slate-400 text-base sm:text-lg max-w-2xl mx-auto">Seamlessly connected modules ensuring 100% data sync between sales, stock, accounting, and field teams.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Module 1 -->
                <div class="feature-card bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between shadow-sm">
                    <div>
                        <div class="w-14 h-14 bg-blue-600/20 text-blue-600 dark:text-blue-400 border border-blue-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-cash-register"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white mb-3">Sales & POS Billing</h3>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">Ultra-fast GST sale invoices, proforma quotes, delivery challans, and credit notes with HSN code auto-search.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 pt-4 border-t border-slate-200 dark:border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-500"></i> E-Way & E-Invoice Integration</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-blue-500"></i> WhatsApp Bill Sharing & Thermal Printing</li>
                    </ul>
                </div>

                <!-- Module 2 -->
                <div class="feature-card bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between shadow-sm">
                    <div>
                        <div class="w-14 h-14 bg-indigo-600/20 text-indigo-600 dark:text-indigo-400 border border-indigo-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-industry"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white mb-3">Manufacturing & BOM</h3>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">Manage multi-stage production lines, Bill of Materials (BOM), raw material depletion, and finished goods costing.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 pt-4 border-t border-slate-200 dark:border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-indigo-500"></i> Automatic Raw Material Deduction</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-indigo-500"></i> Product Unit Cost Calculator</li>
                    </ul>
                </div>

                <!-- Module 3 -->
                <div class="feature-card bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between shadow-sm">
                    <div>
                        <div class="w-14 h-14 bg-purple-600/20 text-purple-600 dark:text-purple-400 border border-purple-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white mb-3">GPS Salesman Tracking</h3>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">Track field salesmen live on GPS map, monitor route history, daily order collection, and salesman attendance.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 pt-4 border-t border-slate-200 dark:border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-purple-500"></i> Live GPS Location Map</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-purple-500"></i> Salesman Mobile App Portal</li>
                    </ul>
                </div>

                <!-- Module 4 -->
                <div class="feature-card bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between shadow-sm">
                    <div>
                        <div class="w-14 h-14 bg-emerald-600/20 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-boxes-packing"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white mb-3">Purchase & Vendor</h3>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">Log vendor purchase bills, purchase orders, debit notes, and track operational expenditure by category.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 pt-4 border-t border-slate-200 dark:border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-500"></i> Vendor Ledger Reconciliation</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-500"></i> Vyapar / Excel Bulk Importer</li>
                    </ul>
                </div>

                <!-- Module 5 -->
                <div class="feature-card bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between shadow-sm">
                    <div>
                        <div class="w-14 h-14 bg-sky-600/20 text-sky-600 dark:text-sky-400 border border-sky-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-building-columns"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white mb-3">Cash & Bank Accounts</h3>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">Track cash-in-hand, multiple bank account ledgers, PDC cheques clearance, and business loan accounts.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 pt-4 border-t border-slate-200 dark:border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sky-500"></i> Cheque Clearance Log</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sky-500"></i> Real-time Cash Register Sync</li>
                    </ul>
                </div>

                <!-- Module 6 -->
                <div class="feature-card bg-white dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between shadow-sm">
                    <div>
                        <div class="w-14 h-14 bg-amber-600/20 text-amber-600 dark:text-amber-400 border border-amber-500/30 rounded-2xl flex items-center justify-center text-2xl mb-6">
                            <i class="fa-solid fa-users-gear"></i>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white mb-3">HR & Staff Payroll</h3>
                        <p class="text-slate-600 dark:text-slate-400 text-sm leading-relaxed mb-6">Manage employee profiles, daily attendance logs, salary payment calculations, and staff advance loans.</p>
                    </div>
                    <ul class="space-y-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300 pt-4 border-t border-slate-200 dark:border-slate-800/80">
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-amber-500"></i> Daily Attendance Register</li>
                        <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-amber-500"></i> Salary Advance Deductions</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== NEXT-GEN AI FEATURES SECTION ==================== -->
    <section id="ai-modules" class="py-24 bg-gradient-to-b from-slate-900 via-slate-800 to-slate-900 text-white relative overflow-hidden z-10">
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
                    <p class="text-slate-400 text-sm leading-relaxed">Speak naturally in English ("Sell 50 bags of cement to Ramesh at 350 rate") and let AI auto-generate complete invoices in seconds.</p>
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
    <section id="dashboard" class="py-24 bg-slate-950 border-t border-slate-800 overflow-hidden relative z-10">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14">
                <span class="bg-blue-500/20 text-blue-400 text-xs font-bold px-4 py-1.5 rounded-full border border-blue-500/30 uppercase tracking-widest inline-block mb-3">
                    🖥️ Interactive Interface
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-white mb-4">Experience the ERP Software Interface</h2>
                <p class="text-slate-400 text-base sm:text-lg">Clean, responsive dashboard built for maximum speed and daily ease of use.</p>
            </div>

            <!-- Live Dashboard Quick Metrics Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl text-left">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-semibold text-slate-400">Today's Total Revenue</span>
                        <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full">+14.2%</span>
                    </div>
                    <div class="text-2xl font-black text-white">₹ 1,48,500</div>
                    <div class="text-[11px] text-slate-500 mt-1">412 Paid Invoices</div>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl text-left">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-semibold text-slate-400">Inventory Items</span>
                        <span class="text-[10px] font-bold text-blue-400 bg-blue-500/10 px-2 py-0.5 rounded-full">Live Sync</span>
                    </div>
                    <div class="text-2xl font-black text-white">2,840 Items</div>
                    <div class="text-[11px] text-slate-500 mt-1">Multi-Warehouse Stock</div>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl text-left">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-semibold text-slate-400">GPS Salesmen Active</span>
                        <span class="text-[10px] font-bold text-purple-400 bg-purple-500/10 px-2 py-0.5 rounded-full">Live Track</span>
                    </div>
                    <div class="text-2xl font-black text-white">18 On Field</div>
                    <div class="text-[11px] text-slate-500 mt-1">Real-time GPS Tracking</div>
                </div>

                <div class="bg-slate-900/90 border border-slate-800 p-5 rounded-2xl text-left">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-semibold text-slate-400">AI Fraud Protection</span>
                        <span class="text-[10px] font-bold text-indigo-400 bg-indigo-500/10 px-2 py-0.5 rounded-full">100% Active</span>
                    </div>
                    <div class="text-2xl font-black text-white">0 Anomalies</div>
                    <div class="text-[11px] text-slate-500 mt-1">SHA-256 Block Ledger</div>
                </div>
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
    <section id="pricing" class="py-24 bg-slate-100 dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 relative z-10">
        <div class="max-w-6xl mx-auto px-6">
            <div class="text-center mb-14">
                <span class="bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-xs font-bold px-4 py-1.5 rounded-full border border-emerald-500/30 uppercase tracking-widest inline-block mb-3">
                    Transparent Plans
                </span>
                <h2 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white mb-4">Transparent Pricing for Every Scale</h2>
                <p class="text-slate-600 dark:text-slate-400 text-base sm:text-lg">Start with your 10-day full access free trial. Choose your plan when ready.</p>
                
                <!-- Duration Switcher Tabs -->
                <div class="inline-flex bg-white dark:bg-slate-800 p-1.5 rounded-full mt-8 border border-slate-200 dark:border-slate-700 shadow-inner">
                    <button onclick="setPricingPlan('1')" id="btn-plan-1" class="px-7 py-2.5 rounded-full font-bold text-sm transition-all bg-blue-600 text-white shadow-md">1 Year</button>
                    <button onclick="setPricingPlan('2')" id="btn-plan-2" class="px-7 py-2.5 rounded-full font-bold text-sm transition-all text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-white">2 Years</button>
                    <button onclick="setPricingPlan('3')" id="btn-plan-3" class="px-7 py-2.5 rounded-full font-bold text-sm transition-all text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-white">3 Years</button>
                </div>
            </div>

            <div class="space-y-5 max-w-4xl mx-auto">
                <!-- Plan 1 -->
                <div class="pricing-card bg-white dark:bg-slate-950 rounded-3xl border border-slate-200 dark:border-slate-800 p-7 flex flex-col md:flex-row items-center justify-between gap-6 shadow-sm">
                    <div class="flex items-center gap-5 w-full md:w-auto">
                        <div class="w-14 h-14 bg-blue-600/20 text-blue-600 dark:text-blue-400 border border-blue-500/30 rounded-2xl flex items-center justify-center text-2xl shrink-0">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-bold text-slate-900 dark:text-white">Mobile Only Plan</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-xs mt-1">For mobile cashiers and smartphone field sales.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-3xl font-black text-slate-900 dark:text-white" id="m1-price">₹ 1,499 <span class="text-xs font-normal text-slate-400 line-through" id="m1-strike">₹ 3,499</span></div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1" id="m1-desc">per year (plus GST) • <span class="text-emerald-500 font-bold" id="m1-save">Save ₹1</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-7 py-3.5 text-center border-2 border-blue-500 text-blue-600 dark:text-blue-400 font-extrabold rounded-2xl hover:bg-blue-600 hover:text-white transition text-sm whitespace-nowrap">
                        Start Trial
                    </a>
                </div>

                <!-- Plan 2 -->
                <div class="pricing-card bg-white dark:bg-slate-950 rounded-3xl border-2 border-blue-500 p-7 flex flex-col md:flex-row items-center justify-between gap-6 relative shadow-xl shadow-blue-500/10">
                    <div class="absolute -top-3.5 left-8 bg-blue-600 text-white text-[11px] font-black px-4 py-1 rounded-full uppercase tracking-wider shadow-lg">
                        ⭐ Most Popular Choice
                    </div>
                    <div class="flex items-center gap-5 w-full md:w-auto mt-2 md:mt-0">
                        <div class="w-14 h-14 bg-blue-600 text-white rounded-2xl flex items-center justify-center text-2xl shrink-0 shadow-lg shadow-blue-600/30">
                            <i class="fa-solid fa-laptop-code"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-bold text-slate-900 dark:text-white">Desktop + Mobile ERP</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-xs mt-1">Full web dashboard, multi-user role access, and printing.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-3xl font-black text-slate-900 dark:text-white" id="m2-price">₹ 2,999 <span class="text-xs font-normal text-slate-400 line-through" id="m2-strike">₹ 5,999</span></div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1" id="m2-desc">per year (plus GST) • <span class="text-emerald-500 font-bold" id="m2-save">Save 9%</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-8 py-3.5 text-center bg-blue-600 hover:bg-blue-500 text-white font-extrabold rounded-2xl transition text-sm shadow-lg shadow-blue-600/30 whitespace-nowrap">
                        Get Started
                    </a>
                </div>

                <!-- Plan 3 -->
                <div class="pricing-card bg-white dark:bg-slate-950 rounded-3xl border border-amber-500/40 p-7 flex flex-col md:flex-row items-center justify-between gap-6 relative shadow-sm">
                    <div class="absolute -top-3.5 left-8 bg-amber-500 text-white text-[11px] font-black px-4 py-1 rounded-full uppercase tracking-wider shadow-lg">
                        👑 Platinum Enterprise
                    </div>
                    <div class="flex items-center gap-5 w-full md:w-auto mt-2 md:mt-0">
                        <div class="w-14 h-14 bg-amber-500/20 text-amber-600 dark:text-amber-400 border border-amber-500/30 rounded-2xl flex items-center justify-center text-2xl shrink-0">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <div>
                            <h3 class="text-2xl font-bold text-slate-900 dark:text-white">Platinum Suite</h3>
                            <p class="text-slate-500 dark:text-slate-400 text-xs mt-1">E-Invoicing API, E-Way bills, AI Fraud Guard & WhatsApp Bot.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-3xl font-black text-slate-900 dark:text-white" id="m3-price">₹ 5,382 <span class="text-xs font-normal text-slate-400 line-through" id="m3-strike">₹ 10,999</span></div>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1" id="m3-desc">per year (plus GST) • <span class="text-emerald-500 font-bold" id="m3-save">Save 10%</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-7 py-3.5 text-center bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold rounded-2xl transition text-sm shadow-lg shadow-amber-500/20 whitespace-nowrap">
                        Upgrade Platinum
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== UPGRADED CONTACT SECTION ==================== -->
    <section id="contact" class="py-24 bg-white dark:bg-slate-950 border-t border-slate-200 dark:border-slate-800 relative z-10">
        <div class="max-w-6xl mx-auto px-6">
            <div class="text-center mb-14">
                <span class="bg-blue-500/20 text-blue-600 dark:text-blue-400 text-xs font-bold px-4 py-1.5 rounded-full border border-blue-500/30 uppercase tracking-widest inline-block mb-3">
                    24/7 Priority Support
                </span>
                <h2 class="text-4xl sm:text-5xl font-black text-slate-900 dark:text-white mb-4">Contact ERP Software Support</h2>
                <p class="text-slate-600 dark:text-slate-400 text-lg max-w-2xl mx-auto">Get in touch with our expert team for live product demo, custom enterprise setup, or onboarding help.</p>
            </div>
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
                <!-- Phone Card -->
                <div class="bg-slate-50 dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col items-center text-center">
                    <div class="w-14 h-14 bg-blue-600/20 text-blue-500 dark:text-blue-400 rounded-2xl flex items-center justify-center text-2xl border border-blue-500/30 mb-6">
                        <i class="fa-solid fa-headset"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-1">Direct Phone Support</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Call us anytime for urgent onboarding</p>
                    <a href="tel:+91<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>" class="text-2xl font-black text-blue-600 dark:text-blue-400 hover:underline">
                        +91 <?php echo htmlspecialchars($contact['phone']); ?>
                    </a>
                </div>

                <!-- WhatsApp Card -->
                <div class="bg-slate-50 dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col items-center text-center">
                    <div class="w-14 h-14 bg-emerald-600/20 text-emerald-500 dark:text-emerald-400 rounded-2xl flex items-center justify-center text-2xl border border-emerald-500/30 mb-6">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-1">WhatsApp Chat</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Instant messaging & demo videos</p>
                    <a href="https://wa.me/91<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="px-6 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold rounded-2xl transition shadow-md inline-flex items-center gap-2 text-sm">
                        <i class="fa-brands fa-whatsapp text-lg"></i> Chat on WhatsApp
                    </a>
                </div>

                <!-- Email Card -->
                <div class="bg-slate-50 dark:bg-slate-900 p-8 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col items-center text-center">
                    <div class="w-14 h-14 bg-indigo-600/20 text-indigo-500 dark:text-indigo-400 rounded-2xl flex items-center justify-center text-2xl border border-indigo-500/30 mb-6">
                        <i class="fa-solid fa-paper-plane"></i>
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-1">Email Support</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">Official billing & custom queries</p>
                    <a href="https://mail.google.com/mail/?view=cm&fs=1&to=<?php echo htmlspecialchars(urlencode($contact['email']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="text-sm font-extrabold text-blue-600 dark:text-blue-400 hover:underline break-all">
                        <?php echo htmlspecialchars($contact['email']); ?>
                    </a>
                </div>
            </div>

            <!-- Instant WhatsApp Inquiry Box -->
            <div class="bg-gradient-to-r from-blue-900/40 via-indigo-900/40 to-slate-900 p-8 sm:p-10 rounded-3xl border border-blue-500/30 shadow-2xl max-w-3xl mx-auto">
                <h3 class="text-2xl font-bold text-white text-center mb-2">Request a Personalized Live Demo</h3>
                <p class="text-sm text-slate-300 text-center mb-6">Fill in your business details and send directly to WhatsApp in 1 click!</p>
                
                <form onsubmit="sendDemoWhatsApp(event)" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <input type="text" id="demo-name" placeholder="Your Full Name" required class="w-full px-5 py-3.5 rounded-2xl bg-slate-950/80 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 text-sm">
                        <input type="text" id="demo-biz" placeholder="Company / Shop Name" required class="w-full px-5 py-3.5 rounded-2xl bg-slate-950/80 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 text-sm">
                    </div>
                    <textarea id="demo-msg" rows="3" placeholder="Tell us your requirements (e.g. Retail POS, Production BOM, Salesman GPS)" class="w-full px-5 py-3.5 rounded-2xl bg-slate-950/80 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-blue-500 text-sm"></textarea>
                    
                    <button type="submit" class="w-full py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-extrabold rounded-2xl shadow-xl shadow-blue-600/30 transition text-center flex items-center justify-center gap-2">
                        <i class="fa-brands fa-whatsapp text-lg"></i> Send Demo Request via WhatsApp
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="bg-slate-950 text-slate-400 py-16 border-t border-slate-800/80 relative z-10">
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

    <!-- JS LOGIC: THEME TOGGLE, AI CANVAS ANIMATION, PRICING & DEMO SCRIPT -->
    <script>
        // 1. LIGHT / DARK MODE THEME TOGGLE
        function initTheme() {
            const savedTheme = localStorage.getItem('theme');
            const themeIcon = document.getElementById('themeIcon');
            if (savedTheme === 'light') {
                document.documentElement.classList.remove('dark');
                if (themeIcon) themeIcon.className = "fa-solid fa-sun text-amber-500";
            } else {
                document.documentElement.classList.add('dark');
                if (themeIcon) themeIcon.className = "fa-solid fa-moon text-amber-400";
            }
        }

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            const themeIcon = document.getElementById('themeIcon');
            if (isDark) {
                localStorage.setItem('theme', 'dark');
                if (themeIcon) themeIcon.className = "fa-solid fa-moon text-amber-400";
            } else {
                localStorage.setItem('theme', 'light');
                if (themeIcon) themeIcon.className = "fa-solid fa-sun text-amber-500";
            }
        }
        initTheme();

        // 2. AI ANIMATED CANVAS BACKGROUND
        (function() {
            const canvas = document.getElementById('aiCanvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            let width, height;
            let particles = [];

            function resize() {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
            }
            window.addEventListener('resize', resize);
            resize();

            const particleCount = Math.min(60, Math.floor(width / 25));
            for (let i = 0; i < particleCount; i++) {
                particles.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    vx: (Math.random() - 0.5) * 0.6,
                    vy: (Math.random() - 0.5) * 0.6,
                    radius: Math.random() * 2 + 1.5,
                    color: i % 3 === 0 ? '#38bdf8' : (i % 3 === 1 ? '#6366f1' : '#3b82f6')
                });
            }

            function animate() {
                ctx.clearRect(0, 0, width, height);

                // Draw connecting lines
                for (let i = 0; i < particles.length; i++) {
                    for (let j = i + 1; j < particles.length; j++) {
                        const dx = particles[i].x - particles[j].x;
                        const dy = particles[i].y - particles[j].y;
                        const dist = Math.sqrt(dx * dx + dy * dy);
                        if (dist < 140) {
                            ctx.beginPath();
                            ctx.moveTo(particles[i].x, particles[i].y);
                            ctx.lineTo(particles[j].x, particles[j].y);
                            ctx.strokeStyle = `rgba(59, 130, 246, ${0.15 * (1 - dist / 140)})`;
                            ctx.lineWidth = 0.8;
                            ctx.stroke();
                        }
                    }
                }

                // Draw moving particles
                for (let i = 0; i < particles.length; i++) {
                    const p = particles[i];
                    p.x += p.vx;
                    p.y += p.vy;

                    if (p.x < 0 || p.x > width) p.vx *= -1;
                    if (p.y < 0 || p.y > height) p.vy *= -1;

                    ctx.beginPath();
                    ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
                    ctx.fillStyle = p.color;
                    ctx.shadowBlur = 10;
                    ctx.shadowColor = p.color;
                    ctx.fill();
                    ctx.shadowBlur = 0;
                }

                requestAnimationFrame(animate);
            }
            animate();
        })();

        // 3. PRICING DURATION SWITCHER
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
                    btn.className = "px-7 py-2.5 rounded-full font-bold text-sm transition-all text-slate-600 dark:text-slate-400 hover:text-blue-600 dark:hover:text-white";
                }
            });

            document.getElementById('m1-price').innerHTML = `${pricingData[years].m1.price} <span class="text-xs font-normal text-slate-400 line-through">${pricingData[years].m1.strike}</span>`;
            document.getElementById('m1-desc').innerHTML = `${pricingData[years].m1.desc} • <span class="text-emerald-500 font-bold">${pricingData[years].m1.save}</span>`;

            document.getElementById('m2-price').innerHTML = `${pricingData[years].m2.price} <span class="text-xs font-normal text-slate-400 line-through">${pricingData[years].m2.strike}</span>`;
            document.getElementById('m2-desc').innerHTML = `${pricingData[years].m2.desc} • <span class="text-emerald-500 font-bold">${pricingData[years].m2.save}</span>`;

            document.getElementById('m3-price').innerHTML = `${pricingData[years].m3.price} <span class="text-xs font-normal text-slate-400 line-through">${pricingData[years].m3.strike}</span>`;
            document.getElementById('m3-desc').innerHTML = `${pricingData[years].m3.desc} • <span class="text-emerald-500 font-bold">${pricingData[years].m3.save}</span>`;
        }

        // 4. DEMO REQUEST WHATSAPP SUBMISSION
        function sendDemoWhatsApp(e) {
            e.preventDefault();
            const name = document.getElementById('demo-name').value;
            const biz = document.getElementById('demo-biz').value;
            const msg = document.getElementById('demo-msg').value;

            const text = `*New ERP Software Demo Request*%0A%0A*Name:* ${encodeURIComponent(name)}%0A*Business Name:* ${encodeURIComponent(biz)}%0A*Requirements:* ${encodeURIComponent(msg)}`;
            const phone = "<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>";
            if(phone === '0000000000' || !phone) {
                alert('Thank you ' + name + '! Your demo request has been submitted. Our team will contact you shortly.');
                e.target.reset();
            } else {
                window.open(`https://wa.me/91${phone}?text=${text}`, '_blank');
            }
        }
    </script>
</body>
</html>