<?php
session_start();

if (isset($_SESSION['logged_in'])) {
    header("Location: select_company.php");
    exit();
}
session_write_close();

$contact = [
    'name'    => 'Karri Ganesh',
    'phone'   => '8530062761',
    'email'   => 'successworks1997@gmail.com'
];
?>
<!DOCTYPE html>
<html lang="en">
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
    <meta name="description" content="Successworks Business Management Software. Login or register to access premium tools, track salesman locations, and scale your business easily.">
    <title>Successworks - Business Management Software</title>
    
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/images/logo.png">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; background-color: #f8fafc; overflow-x: hidden; color: #1e293b; }
        
        /* Unified Brand Colors */
        .bg-brand-dark { background-color: #0f172a; } 
        .text-brand-dark { color: #0f172a; }
        
        /* Fluid Animated Logo Text */
        .logo-animated {
            font-weight: 900;
            letter-spacing: -0.02em;
            font-size: clamp(1.2rem, 2.5vw, 2rem);
            animation: colorPulse 3s infinite alternate ease-in-out;
            white-space: nowrap;
        }
        @keyframes colorPulse {
            0% { color: #1e3a8a; text-shadow: 0 0 10px rgba(30, 58, 138, 0.2); } 
            100% { color: #2563eb; text-shadow: 0 0 25px rgba(59, 130, 246, 0.5); } 
        }
        
        /* Entrance Animations */
        @keyframes fadeInUp {
            0% { opacity: 0; transform: translateY(40px); }
            100% { opacity: 1; transform: translateY(0); }
        }
        .animate-entrance { animation: fadeInUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; }
        .delay-100 { animation-delay: 100ms; }
        .delay-300 { animation-delay: 300ms; }
        .delay-500 { animation-delay: 500ms; }

        /* Sleek Card Hover Effects */
        .bento-img-card { transition: box-shadow 0.4s ease, transform 0.4s ease; cursor: pointer; }
        .bento-img-card:hover { transform: translateY(-5px); box-shadow: 0 25px 50px -12px rgba(37, 99, 235, 0.25); z-index: 50; }
        .bento-img-card img { transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1); }
        .bento-img-card:hover img { transform: scale(1.08); }

        /* Bento Box Hover */
        .bento-card { transition: all 0.3s ease; cursor: pointer; }
        .bento-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); border-color: #cbd5e1; }
        .bento-card:hover .bento-icon { transform: scale(1.1); }
        .bento-icon { transition: transform 0.3s ease; }

        /* Pricing Card Hover */
        .pricing-row { transition: all 0.2s ease; }
        .pricing-row:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.08); border-color: #3b82f6; }

        /* Toggle Switch */
        .toggle-checkbox:checked { right: 0; border-color: #68D391;}
        .toggle-checkbox:checked + .toggle-label { background-color: #3b82f6;}
        
        /* Modals */
        .modal-overlay { display: none; backdrop-filter: blur(4px); animation: fadeIn 0.25s ease forwards; opacity: 0; }
        .modal-content { transform: scale(0.95); transition: all 0.3s ease; }
        .modal-overlay.active { display: flex; opacity: 1; }
        .modal-overlay.active .modal-content { transform: scale(1); }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>
<body>

    <!-- ==================== HEADER ==================== -->
    <nav class="bg-white/95 backdrop-blur-md shadow-sm fixed w-full top-0 z-50 border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex justify-between items-center gap-2">
            <!-- Logo Removed: Only Text Remains -->
            <div class="flex items-center overflow-hidden">
                <a href="#" class="text-decoration-none">
                    <span class="logo-animated">SUCCESS WORKS</span>
                </a>
            </div>
            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <a href="#contact" class="hidden md:flex items-center font-bold text-slate-600 hover:text-blue-700 bg-slate-50 hover:bg-blue-50 border border-slate-200 transition text-[13px] px-4 py-2 rounded-full shadow-sm whitespace-nowrap">
                    <i class="fa-solid fa-phone-volume mr-2 text-blue-500"></i> Contact Us
                </a>
                <div class="flex gap-2 sm:gap-3 md:border-l md:pl-4 border-gray-200">
                    <a href="login.php" class="px-4 sm:px-5 py-2 border-2 border-blue-600 text-blue-600 font-bold rounded-xl hover:bg-blue-50 transition text-center text-[13px] sm:text-[14px] whitespace-nowrap">
                        Login
                    </a>
                    <a href="select_business_type.php" class="px-4 sm:px-5 py-2 bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition text-center text-[13px] sm:text-[14px] shadow-md whitespace-nowrap">
                        Register
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- ==================== HERO SECTION ==================== -->
    <header class="bg-gradient-to-b from-slate-50 to-white pt-32 pb-16 lg:pt-40 lg:pb-24 overflow-hidden min-h-[85vh] flex items-center">
        <div class="max-w-7xl mx-auto px-6 flex flex-col lg:flex-row items-center justify-center gap-12 w-full">
            
            <div class="lg:w-1/2 flex flex-col justify-center relative z-20 animate-entrance delay-100">
                <div class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-xs font-bold px-4 py-1.5 rounded-full shadow-md mb-6 w-max">
                    <i class="fa-solid fa-bolt-lightning text-yellow-300"></i> 10 Days Free Trial • Full Access
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-brand-dark leading-tight mb-6">
                    Scale Your Business <br><span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-indigo-600">in One Tap.</span>
                </h1>
                <p class="text-[16px] sm:text-[17px] text-slate-500 mb-6 leading-relaxed max-w-md">
                    Manage your Retail Shop, Manufacturing Unit, and Garage all from a single, powerful platform. Enjoy <b>10 days of full access</b> with zero restrictions before choosing your plan!
                </p>
                
                <div class="flex flex-col sm:flex-row gap-4 mb-8">
                    <a href="select_business_type.php" class="px-8 py-4 bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 text-white font-extrabold rounded-xl text-[16px] shadow-xl hover:shadow-2xl hover:scale-105 transition transform text-center inline-flex items-center justify-center w-max">
                        Start 10-Day Free Trial <i class="fa-solid fa-rocket ml-3"></i>
                    </a>
                    
                    <button id="installAppBtn" aria-label="Install App" onclick="triggerAppInstall()" class="hidden md:hidden px-8 py-4 bg-blue-600 text-white font-bold rounded-xl text-[15px] hover:bg-blue-700 shadow-xl transition transform hover:-translate-y-1 items-center justify-center gap-2">
                        <i class="fa-solid fa-mobile-screen-button"></i> Install Mobile App
                    </button>
                </div>

                <!-- Trust Badges -->
                <div class="flex flex-wrap items-center gap-4 pt-6 border-t border-gray-200">
                    <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-lg shadow-sm border border-gray-100">
                        <img src="https://upload.wikimedia.org/wikipedia/en/4/41/Flag_of_India.svg" alt="India Flag" class="w-8 h-5 object-cover rounded-sm border border-gray-200 shadow-sm">
                        <div class="flex flex-col">
                            <span class="font-black text-slate-800 text-[12px] leading-none tracking-wide">MAKE IN INDIA</span>
                            <span class="text-[9px] text-slate-500 font-bold tracking-widest mt-0.5">PROUDLY BUILT</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-lg shadow-sm border border-gray-100">
                        <i class="fa-solid fa-shield-check text-green-600 text-xl"></i>
                        <div class="flex flex-col">
                            <span class="font-black text-slate-800 text-[12px] leading-none tracking-wide">100% SECURE</span>
                            <span class="text-[9px] text-slate-500 font-bold tracking-widest mt-0.5">PLATFORM</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Auto-Scaling Flexible Grid -->
            <div class="lg:w-1/2 w-full mt-10 lg:mt-0 relative z-10 animate-entrance delay-300 flex justify-center lg:justify-end">
                <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-blue-100/60 w-[120%] h-[120%] rounded-full blur-3xl -z-10"></div>

                <div class="bg-white rounded-3xl shadow-2xl border border-gray-100 w-full max-w-[420px] p-8 sm:p-10">
                    <div class="inline-flex items-center gap-2 bg-blue-50 text-blue-600 text-xs font-bold px-4 py-1.5 rounded-full mb-5">
                        <i class="fa-solid fa-bolt-lightning text-amber-400"></i> 10 Days Free Trial
                    </div>
                    <h2 class="text-2xl font-black text-brand-dark mb-2">Get started today</h2>
                    <p class="text-slate-500 text-[14.5px] mb-7 leading-relaxed">Manage your Retail Shop, Manufacturing Unit, and Garage all from one platform.</p>

                    <div class="grid grid-cols-2 gap-3">
                        <a href="login.php" class="flex flex-col items-center justify-center bg-slate-50 border-2 border-slate-200 rounded-2xl py-6 px-3 text-center hover:border-blue-300 hover:-translate-y-1 transition transform">
                            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2" class="mb-2.5"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                            <span class="font-black text-brand-dark text-[15px]">Login</span>
                            <span class="text-slate-400 text-[11.5px] mt-0.5">Have an account?</span>
                        </a>
                        <a href="select_business_type.php" class="flex flex-col items-center justify-center bg-blue-600 rounded-2xl py-6 px-3 text-center shadow-lg shadow-blue-600/30 hover:-translate-y-1 transition transform">
                            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" class="mb-2.5"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                            <span class="font-black text-white text-[15px]">Register</span>
                            <span class="text-blue-100 text-[11.5px] mt-0.5">Start free trial</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ==================== BENTO GRID SECTION ==================== -->
    <section class="py-20 bg-white border-y border-gray-200">
        <div class="max-w-6xl mx-auto px-6">
            <div class="text-center mb-16 animate-entrance delay-100">
                <h2 class="text-3xl font-bold text-brand-dark mb-3">Everything you need, perfectly organized.</h2>
                <p class="text-slate-500">A unified dashboard integrating all your core operations.</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div onclick="openModal('shop-modal')" class="bento-card bg-[#f4f8ff] rounded-2xl p-8 border border-blue-100 flex flex-col h-full animate-entrance delay-100">
                    <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center mb-5 bento-icon">
                        <i class="fa-solid fa-store text-xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brand-dark mb-3">Shop Operations</h3>
                    <p class="text-slate-600 text-[14px] mb-8 flex-grow">Automate daily billing, track real-time inventory, and manage retail point-of-sale effortlessly.</p>
                    <span class="text-blue-600 font-bold text-sm">Learn more &rarr;</span>
                </div>

                <div onclick="openModal('shop-modal')" class="bento-card bg-[#fbf5ff] rounded-2xl p-8 border border-purple-100 flex flex-col h-full animate-entrance delay-300">
                    <div class="w-12 h-12 bg-purple-500 rounded-xl flex items-center justify-center mb-5 bento-icon">
                        <i class="fa-solid fa-industry text-xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brand-dark mb-3">Manufacturing Hub</h3>
                    <p class="text-slate-600 text-[14px] mb-8 flex-grow">Control production lines, track raw materials (BOM), and monitor assembly line outputs.</p>
                    <span class="text-purple-600 font-bold text-sm">Learn more &rarr;</span>
                </div>

                <div onclick="openModal('garage-modal')" class="bento-card bg-[#fff9f0] rounded-2xl p-8 border border-orange-100 flex flex-col h-full animate-entrance delay-500">
                    <div class="w-12 h-12 bg-orange-500 rounded-xl flex items-center justify-center mb-5 bento-icon">
                        <i class="fa-solid fa-screwdriver-wrench text-xl text-white"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brand-dark mb-3">Auto Garage</h3>
                    <p class="text-slate-600 text-[14px] mb-8 flex-grow">Generate digital job cards, track mechanic workflows, and manage spare parts pricing instantly.</p>
                    <span class="text-orange-500 font-bold text-sm">Learn more &rarr;</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== NEXT-GEN AI FEATURES SECTION ==================== -->
    <section class="py-20 bg-gradient-to-b from-slate-900 via-slate-800 to-slate-900 text-white relative overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(#3b82f6_1px,transparent_1px)] [background-size:24px_24px] opacity-10"></div>
        <div class="max-w-6xl mx-auto px-6 relative z-10">
            <div class="text-center mb-16">
                <span class="bg-blue-500/20 text-blue-400 text-xs font-bold px-4 py-1.5 rounded-full border border-blue-500/30 uppercase tracking-widest inline-block mb-4">
                    ⚡ Cutting-Edge Technology
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-white mb-4">Next-Gen AI & Smart Automation</h2>
                <p class="text-slate-400 text-[16px] max-w-2xl mx-auto">Futuristic features designed to eliminate manual billing errors, prevent financial fraud, and accelerate cash flow.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- AI Feature 1 -->
                <div class="bg-slate-800/80 backdrop-blur border border-slate-700/60 p-7 rounded-2xl hover:border-blue-500/50 hover:bg-slate-800 transition duration-300 shadow-xl group">
                    <div class="w-12 h-12 bg-blue-600/20 border border-blue-500/40 rounded-xl flex items-center justify-center text-blue-400 text-xl mb-5 group-hover:scale-110 transition">
                        <i class="fa-solid fa-microphone-lines"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Voice-to-Invoice AI POS</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Speak naturally in Hindi or English ("Ramesh ko 50 bag cement 350 me do") and let AI auto-generate complete invoices in seconds.</p>
                </div>

                <!-- AI Feature 2 -->
                <div class="bg-slate-800/80 backdrop-blur border border-slate-700/60 p-7 rounded-2xl hover:border-indigo-500/50 hover:bg-slate-800 transition duration-300 shadow-xl group">
                    <div class="w-12 h-12 bg-indigo-600/20 border border-indigo-500/40 rounded-xl flex items-center justify-center text-indigo-400 text-xl mb-5 group-hover:scale-110 transition">
                        <i class="fa-solid fa-shield-cat"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">AI Fraud & Anomaly Guard</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Scans every transaction in real time to detect discount manipulation (>25%), duplicate bill numbers, and salesman GPS location spoofing.</p>
                </div>

                <!-- AI Feature 3 -->
                <div class="bg-slate-800/80 backdrop-blur border border-slate-700/60 p-7 rounded-2xl hover:border-purple-500/50 hover:bg-slate-800 transition duration-300 shadow-xl group">
                    <div class="w-12 h-12 bg-purple-600/20 border border-purple-500/40 rounded-xl flex items-center justify-center text-purple-400 text-xl mb-5 group-hover:scale-110 transition">
                        <i class="fa-solid fa-chart-line-up"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Predictive Cashflow CCRI</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Computes 0-100 Customer Credit Risk Index per party, forecasts 7/30/90-day cash inflows, and suggests dynamic early payment discounts.</p>
                </div>

                <!-- AI Feature 4 -->
                <div class="bg-slate-800/80 backdrop-blur border border-slate-700/60 p-7 rounded-2xl hover:border-emerald-500/50 hover:bg-slate-800 transition duration-300 shadow-xl group">
                    <div class="w-12 h-12 bg-emerald-600/20 border border-emerald-500/40 rounded-xl flex items-center justify-center text-emerald-400 text-xl mb-5 group-hover:scale-110 transition">
                        <i class="fa-solid fa-link"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">SHA-256 Audit Ledger</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Cryptographically links every financial entry into an immutable hash chain, preventing backdated edits or record tampering for 100% audit compliance.</p>
                </div>

                <!-- AI Feature 5 -->
                <div class="bg-slate-800/80 backdrop-blur border border-slate-700/60 p-7 rounded-2xl hover:border-amber-500/50 hover:bg-slate-800 transition duration-300 shadow-xl group">
                    <div class="w-12 h-12 bg-amber-600/20 border border-amber-500/40 rounded-xl flex items-center justify-center text-amber-400 text-xl mb-5 group-hover:scale-110 transition">
                        <i class="fa-brands fa-whatsapp"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Interactive WhatsApp Pay Bot</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Customers receive interactive WhatsApp messages with embedded 1-click Razorpay UPI payment buttons and instant PDF ledger statements.</p>
                </div>

                <!-- AI Feature 6 -->
                <div class="bg-slate-800/80 backdrop-blur border border-slate-700/60 p-7 rounded-2xl hover:border-teal-500/50 hover:bg-slate-800 transition duration-300 shadow-xl group">
                    <div class="w-12 h-12 bg-teal-600/20 border border-teal-500/40 rounded-xl flex items-center justify-center text-teal-400 text-xl mb-5 group-hover:scale-110 transition">
                        <i class="fa-solid fa-leaf"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">ESG Eco-Invoice Meter</h3>
                    <p class="text-slate-400 text-sm leading-relaxed">Calculates environmental carbon footprint estimates per line item and appends a green sustainability certificate badge on printed invoices.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== REDESIGNED LIVE DASHBOARD SECTION ==================== -->
    <section class="py-24 bg-slate-50 border-t border-gray-200 overflow-hidden">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12 animate-entrance delay-100">
                <h2 class="text-4xl font-black text-brand-dark mb-4">Experience the Live Dashboard</h2>
                <p class="text-lg text-slate-500">Switch between industry views to see your exact layout and analytics.</p>
            </div>

            <!-- Custom Toggle -->
            <div class="flex justify-center items-center gap-5 mb-14 animate-entrance delay-300">
                <span id="label-shop" class="text-[17px] font-bold text-blue-600 transition-colors">Shop / Mfg</span>
                <div class="relative inline-block w-16 align-middle select-none transition duration-200 ease-in">
                    <input type="checkbox" name="toggle" id="dashToggle" class="toggle-checkbox absolute block w-8 h-8 rounded-full bg-white border-4 appearance-none cursor-pointer z-10 transition-transform duration-300"/>
                    <label for="dashToggle" class="toggle-label block overflow-hidden h-8 rounded-full bg-slate-300 cursor-pointer transition-colors"></label>
                </div>
                <span id="label-garage" class="text-[17px] font-bold text-slate-400 transition-colors">Auto Garage</span>
            </div>

            <!-- Fluid Auto-Fitting Software Mockup Container -->
            <div class="relative w-full mx-auto rounded-xl shadow-[0_20px_50px_rgba(8,_112,_184,_0.15)] border border-gray-200/80 bg-slate-800 animate-entrance delay-500 overflow-hidden">
                
                <div class="h-10 bg-[#f1f5f9] border-b border-gray-200 flex items-center px-4 gap-2 w-full">
                    <div class="w-3 h-3 rounded-full bg-red-400"></div>
                    <div class="w-3 h-3 rounded-full bg-yellow-400"></div>
                    <div class="w-3 h-3 rounded-full bg-green-400"></div>
                    <div class="mx-auto text-[11px] font-bold text-slate-400 uppercase tracking-widest hidden sm:block">SuccessWorks Portal</div>
                </div>

                <div id="dash-shop" class="block w-full transition-opacity duration-500 bg-slate-800 flex justify-center">
                    <img src="images/shop%20dash.JPG" alt="Shop Dashboard UI" class="w-full h-auto block max-w-full object-contain rounded-b-xl" onerror="this.src='https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1200&q=80';">
                </div>
                
                <div id="dash-garage" class="hidden w-full transition-opacity duration-500 bg-slate-800 justify-center">
                    <img src="images/garage%20dash.JPG" alt="Garage Dashboard UI" class="w-full h-auto block max-w-full object-contain rounded-b-xl" onerror="this.src='https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&w=1200&q=80';">
                </div>

            </div>
        </div>
    </section>

    <!-- ==================== COMPACT PRICING SECTION ==================== -->
    <section class="py-24 bg-white border-t border-gray-200">
        <div class="max-w-5xl mx-auto px-6">
            <div class="text-center mb-12">
                <h2 class="text-4xl font-black text-brand-dark mb-3">Pricing that works</h2>
                <p class="text-lg text-slate-500">Choose your perfect plan after your free trial ends.</p>
                
                <!-- Duration Toggle Tabs -->
                <div class="inline-flex bg-slate-100 p-1.5 rounded-full mt-8 border border-slate-200">
                    <button onclick="setPricingPlan('1')" id="btn-plan-1" class="px-6 py-2 rounded-full font-bold text-sm transition-all bg-blue-600 text-white shadow-sm">1 Year</button>
                    <button onclick="setPricingPlan('2')" id="btn-plan-2" class="px-6 py-2 rounded-full font-bold text-sm transition-all text-slate-600 hover:text-slate-900">2 Years</button>
                    <button onclick="setPricingPlan('3')" id="btn-plan-3" class="px-6 py-2 rounded-full font-bold text-sm transition-all text-slate-600 hover:text-slate-900">3 Years</button>
                </div>
            </div>

            <!-- Compact Pricing List / Banner Stack -->
            <div class="space-y-4 max-w-4xl mx-auto">
                
                <!-- Plan 1: Mobile Only -->
                <div class="pricing-row bg-slate-50 rounded-2xl border border-slate-200 p-6 flex flex-col md:flex-row items-center justify-between gap-6 shadow-sm">
                    <div class="flex items-center gap-4 w-full md:w-auto">
                        <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center text-blue-600 text-xl shrink-0">
                            <i class="fa-solid fa-mobile-screen"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-brand-dark">Mobile Only</h3>
                            <p class="text-slate-500 text-xs">For smartphone-only businesses.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-2xl font-black text-brand-dark" id="m1-price">₹ 1,499 <span class="text-xs font-normal text-slate-400 line-through" id="m1-strike">₹ 3,499</span></div>
                        <div class="text-xs text-slate-500" id="m1-desc">per year (plus GST) • <span class="text-green-600 font-bold" id="m1-save">Save ₹1</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-6 py-3 text-center border-2 border-blue-600 text-blue-600 font-bold rounded-xl hover:bg-blue-600 hover:text-white transition text-sm whitespace-nowrap">
                        Upgrade Now
                    </a>
                </div>

                <!-- Plan 2: Desktop + Mobile (Best Value) -->
                <div class="pricing-row bg-blue-50/60 rounded-2xl border-2 border-blue-600 p-6 flex flex-col md:flex-row items-center justify-between gap-6 shadow-md relative">
                    <div class="absolute -top-3 left-6 bg-blue-600 text-white text-[10px] font-bold px-3 py-0.5 rounded-full uppercase tracking-wider">
                        ⭐ Best Value
                    </div>
                    <div class="flex items-center gap-4 w-full md:w-auto mt-1 md:mt-0">
                        <div class="w-12 h-12 bg-blue-600 rounded-xl flex items-center justify-center text-white text-xl shrink-0 shadow-sm">
                            <i class="fa-solid fa-laptop"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-brand-dark">Desktop + Mobile</h3>
                            <p class="text-slate-500 text-xs">Full web access & advanced dashboard.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-2xl font-black text-brand-dark" id="m2-price">₹ 2,999 <span class="text-xs font-normal text-slate-400 line-through" id="m2-strike">₹ 5,999</span></div>
                        <div class="text-xs text-slate-500" id="m2-desc">per year (plus GST) • <span class="text-green-600 font-bold" id="m2-save">Save 9%</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-6 py-3 text-center bg-blue-600 text-white font-bold rounded-xl hover:bg-blue-700 transition text-sm shadow-md whitespace-nowrap">
                        Upgrade Now
                    </a>
                </div>

                <!-- Plan 3: Platinum -->
                <div class="pricing-row bg-amber-50/40 rounded-2xl border border-amber-300 p-6 flex flex-col md:flex-row items-center justify-between gap-6 shadow-sm relative">
                    <div class="absolute -top-3 left-6 bg-amber-500 text-white text-[10px] font-bold px-3 py-0.5 rounded-full uppercase tracking-wider">
                        👑 Premium
                    </div>
                    <div class="flex items-center gap-4 w-full md:w-auto mt-1 md:mt-0">
                        <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center text-amber-600 text-xl shrink-0">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-brand-dark">Platinum</h3>
                            <p class="text-slate-500 text-xs">E-invoicing, E-bills & GST Auto-Fill.</p>
                        </div>
                    </div>
                    <div class="text-center md:text-right w-full md:w-auto">
                        <div class="text-2xl font-black text-brand-dark" id="m3-price">₹ 5,382 <span class="text-xs font-normal text-slate-400 line-through" id="m3-strike">₹ 10,999</span></div>
                        <div class="text-xs text-slate-500" id="m3-desc">per year (plus GST) • <span class="text-green-600 font-bold" id="m3-save">Save 10%</span></div>
                    </div>
                    <a href="select_business_type.php" class="w-full md:w-auto px-6 py-3 text-center bg-amber-500 text-white font-bold rounded-xl hover:bg-amber-600 transition text-sm shadow-md whitespace-nowrap">
                        Upgrade Now
                    </a>
                </div>

            </div>
        </div>
    </section>

    <!-- ==================== COHESIVE CONTACT SECTION ==================== -->
    <section id="contact" class="py-20 bg-white border-t border-gray-200">
        <div class="max-w-5xl mx-auto px-6 text-center">
            <h2 class="text-4xl font-black text-brand-dark mb-4">Ready to Upgrade?</h2>
            <p class="text-lg text-slate-500 mb-10 max-w-2xl mx-auto">Get in touch with our team today to schedule a personalized demo.</p>
            
            <div class="flex flex-col sm:flex-row justify-center items-center gap-6 bg-slate-50 p-6 rounded-2xl border border-gray-200 inline-flex mx-auto shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="bg-white text-brand-dark p-3 rounded-full shadow-sm border"><i class="fa-solid fa-phone text-xl"></i></div>
                    <div class="text-left">
                        <p class="text-xs text-slate-500 uppercase font-bold tracking-wider">Call Us</p>
                        <p class="text-xl font-bold text-brand-dark"><a href="tel:+91<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($contact['phone']); ?></a></p>
                    </div>
                </div>
                <div class="hidden sm:block w-px h-12 bg-gray-300"></div>
                <div class="flex items-center gap-3">
                    <div class="bg-white text-green-600 p-3 rounded-full shadow-sm border"><i class="fa-brands fa-whatsapp text-xl"></i></div>
                    <div class="text-left">
                        <p class="text-xs text-slate-500 uppercase font-bold tracking-wider">WhatsApp Connect</p>
                        <p class="text-xl font-bold text-brand-dark"><a href="https://wa.me/91<?php echo htmlspecialchars($contact['phone'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">Chat with us</a></p>
                    </div>
                </div>
                <!-- FIXED DIRECT GMAIL WEB TAB OPEN -->
                <a href="https://mail.google.com/mail/?view=cm&fs=1&to=<?php echo htmlspecialchars(urlencode($contact['email']), ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="mt-4 sm:mt-0 bg-blue-600 text-white font-bold px-8 py-4 rounded-xl shadow-md hover:bg-blue-700 transition inline-block text-center">
                    Email Support <i class="fa-solid fa-paper-plane ml-2"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- ==================== UNIFIED FOOTER ==================== -->
    <footer class="bg-brand-dark text-slate-400 py-16">
        <div class="max-w-7xl mx-auto px-6">
            
            <div class="grid md:grid-cols-12 gap-10 mb-12">
                <!-- Col 1: Brand & Badges (Takes up half the row to fit neatly) -->
                <div class="md:col-span-12 lg:col-span-6">
                    <div class="text-2xl uppercase flex items-center mb-4">
                        <span class="text-white font-black tracking-widest">SUCCESS WORKS</span>
                    </div>
                    <p class="text-[14px] mb-8 leading-relaxed text-slate-400 max-w-md">The unified dashboard integrating all your core operations. Automate billing, track inventory, and manage your workforce effortlessly.</p>

                    <!-- Trust Panel: Neatly aligned inside a sleek, dark container -->
                    <div class="inline-flex flex-wrap items-center justify-center sm:justify-start gap-4 bg-slate-800/80 px-5 py-4 rounded-2xl border border-slate-700/50 shadow-sm w-full sm:w-auto">
                        <img src="images/badges/make-in-india.jpg" alt="Make in India" class="h-10 sm:h-12 w-auto object-contain rounded drop-shadow-md">
                        <div class="w-px h-8 bg-slate-600 hidden sm:block"></div>
                        <img src="images/badges/secure-payment.jpg" alt="100% Secure Payment" class="h-10 sm:h-12 w-auto object-contain rounded drop-shadow-md">
                        <div class="w-px h-8 bg-slate-600 hidden sm:block"></div>
                        <img src="images/badges/database-shield.jpg" alt="Database Safe in India" class="h-10 sm:h-12 w-auto object-contain rounded drop-shadow-md">
                    </div>
                </div>

                <!-- Col 2: Solutions -->
                <div class="md:col-span-6 lg:col-span-3">
                    <h4 class="text-white font-bold mb-5 uppercase text-[13px] tracking-wider">Solutions</h4>
                    <ul class="space-y-3 text-[14px]">
                        <li><a href="#" class="hover:text-blue-400 transition flex items-center gap-2"><i class="fa-solid fa-store text-slate-500 text-xs"></i> Retail Shop Module</a></li>
                        <li><a href="#" class="hover:text-blue-400 transition flex items-center gap-2"><i class="fa-solid fa-industry text-slate-500 text-xs"></i> Manufacturing Hub</a></li>
                        <li><a href="#" class="hover:text-blue-400 transition flex items-center gap-2"><i class="fa-solid fa-wrench text-slate-500 text-xs"></i> Auto Garage App</a></li>
                    </ul>
                </div>
                
                <!-- Col 3: Legal -->
                <div class="md:col-span-6 lg:col-span-3">
                    <h4 class="text-white font-bold mb-5 uppercase text-[13px] tracking-wider">Legal</h4>
                    <ul class="space-y-3 text-[14px] mb-6">
                        <li><a href="#" class="hover:text-blue-400 transition">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-blue-400 transition">Terms of Service</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-800 pt-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <div class="text-sm">
                    &copy; <?php echo date('Y'); ?> Successworks. All rights reserved. Located in India.
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-[11px] font-semibold uppercase text-slate-500">Secured payments by</span>
                    <img src="https://upload.wikimedia.org/wikipedia/commons/8/89/Razorpay_logo.svg" alt="Razorpay" class="h-4 filter invert opacity-70">
                </div>
            </div>
        </div>
    </footer>

    <!-- ==================== POPUPS (MODALS) ==================== -->
    <div id="shop-modal" class="modal-overlay fixed inset-0 bg-brand-dark/70 z-[100] items-center justify-center p-4">
        <div class="modal-content bg-white rounded-2xl w-full max-w-[400px] shadow-2xl overflow-hidden relative">
            <button onclick="closeModals()" class="absolute top-5 right-5 bg-slate-100 text-slate-400 hover:bg-slate-200 hover:text-slate-600 w-7 h-7 rounded-full flex items-center justify-center text-xs z-10 transition"><i class="fa-solid fa-xmark"></i></button>
            
            <div class="p-6 pb-3 border-b-0">
                <h3 class="text-[1.1rem] font-bold text-brand-dark flex items-center gap-3">
                    <i class="fa-solid fa-store text-blue-600 text-lg"></i> Shop & Mfg Data
                </h3>
            </div>
            
            <div class="p-6 pt-0 space-y-3">
                <div class="flex items-start bg-white p-4 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <i class="fa-solid fa-file-invoice text-blue-600 mt-0.5 mr-4 text-[1.1rem]"></i>
                    <div>
                        <strong class="block text-brand-dark text-[14px] font-bold mb-0.5">GST Auto-Fill</strong>
                        <span class="text-[13px] text-slate-500 leading-snug block">Get complete business info instantly via GSTIN.</span>
                    </div>
                </div>
                <div class="flex items-start bg-white p-4 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <i class="fa-solid fa-receipt text-blue-600 mt-0.5 mr-4 text-[1.1rem]"></i>
                    <div>
                        <strong class="block text-brand-dark text-[14px] font-bold mb-0.5">E-Invoice & E-Way Bill</strong>
                        <span class="text-[13px] text-slate-500 leading-snug block">Generate compliant electronic invoices automatically.</span>
                    </div>
                </div>
                <div class="flex items-start bg-white p-4 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <i class="fa-solid fa-users-gear text-blue-600 mt-0.5 mr-4 text-[1.1rem]"></i>
                    <div>
                        <strong class="block text-brand-dark text-[14px] font-bold mb-0.5">Staff and Salary</strong>
                        <span class="text-[13px] text-slate-500 leading-snug block">Track attendance, payroll, and manage advances.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="garage-modal" class="modal-overlay fixed inset-0 bg-brand-dark/70 z-[100] items-center justify-center p-4">
        <div class="modal-content bg-white rounded-2xl w-full max-w-[380px] shadow-2xl overflow-hidden relative">
            <button onclick="closeModals()" class="absolute top-5 right-5 bg-slate-100 text-slate-400 hover:bg-slate-200 hover:text-slate-600 w-7 h-7 rounded-full flex items-center justify-center text-xs z-10 transition"><i class="fa-solid fa-xmark"></i></button>
            
            <div class="p-6 pb-4 border-b border-gray-100">
                <h3 class="text-[1.1rem] font-bold text-brand-dark flex items-center gap-3">
                    <i class="fa-solid fa-wrench text-orange-500 text-lg"></i> Garage Dashboard Menu
                </h3>
            </div>
            
            <div class="p-5 pt-4 space-y-2.5 max-h-[60vh] overflow-y-auto">
                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-blue-50 transition">
                         <i class="fa-solid fa-users text-slate-500 group-hover:text-blue-600"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">Customer Data</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>

                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-green-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-green-50 transition">
                         <i class="fa-brands fa-whatsapp text-green-500"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">WhatsApp Connect</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>

                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-orange-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-orange-50 transition">
                         <i class="fa-regular fa-calendar-check text-slate-500 group-hover:text-orange-500"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">Appointments</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>

                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-blue-50 transition">
                         <i class="fa-solid fa-clipboard-list text-slate-500 group-hover:text-blue-600"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">Job Card</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>

                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-red-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-red-50 transition">
                         <i class="fa-solid fa-car text-slate-500 group-hover:text-red-500"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">Vehicle</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>

                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-blue-50 transition">
                         <i class="fa-solid fa-chart-area text-blue-500 group-hover:text-blue-600"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">Workshop Floor</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>
                
                <div class="flex items-center gap-3 bg-white p-3 rounded-xl border border-gray-200 shadow-sm transition hover:border-blue-300 hover:shadow-md cursor-pointer group">
                    <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center group-hover:bg-blue-50 transition">
                         <i class="fa-solid fa-box-open text-slate-500 group-hover:text-blue-600"></i>
                    </div>
                    <span class="text-brand-dark text-[14px] font-bold flex-grow">Parts & Inventory</span>
                    <i class="fa-solid fa-chevron-right text-slate-300 text-[10px]"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- UI Logic Scripts -->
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
                    btn.className = "px-6 py-2 rounded-full font-bold text-sm transition-all bg-blue-600 text-white shadow-sm";
                } else {
                    btn.className = "px-6 py-2 rounded-full font-bold text-sm transition-all text-slate-600 hover:text-slate-900";
                }
            });

            document.getElementById('m1-price').innerHTML = `${pricingData[years].m1.price} <span class="text-xs font-normal text-slate-400 line-through">${pricingData[years].m1.strike}</span>`;
            document.getElementById('m1-desc').innerHTML = `${pricingData[years].m1.desc} • <span class="text-green-600 font-bold">${pricingData[years].m1.save}</span>`;

            document.getElementById('m2-price').innerHTML = `${pricingData[years].m2.price} <span class="text-xs font-normal text-slate-400 line-through">${pricingData[years].m2.strike}</span>`;
            document.getElementById('m2-desc').innerHTML = `${pricingData[years].m2.desc} • <span class="text-green-600 font-bold">${pricingData[years].m2.save}</span>`;

            document.getElementById('m3-price').innerHTML = `${pricingData[years].m3.price} <span class="text-xs font-normal text-slate-400 line-through">${pricingData[years].m3.strike}</span>`;
            document.getElementById('m3-desc').innerHTML = `${pricingData[years].m3.desc} • <span class="text-green-600 font-bold">${pricingData[years].m3.save}</span>`;
        }

        // Intersection Observer for Scroll Animations
        document.addEventListener("DOMContentLoaded", function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.animationPlayState = 'running';
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('.animate-entrance').forEach((el) => {
                el.style.animationPlayState = 'paused';
                observer.observe(el);
            });
        });

        // Modal Logic
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
            document.body.style.overflow = 'hidden'; 
        }
        function closeModals() {
            document.querySelectorAll('.modal-overlay').forEach(el => el.classList.remove('active'));
            document.body.style.overflow = 'auto';
        }
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) closeModals();
            });
        });

        // Dashboard Toggle Logic
        const toggle = document.getElementById('dashToggle');
        const shopDash = document.getElementById('dash-shop');
        const garageDash = document.getElementById('dash-garage');
        const labelShop = document.getElementById('label-shop');
        const labelGarage = document.getElementById('label-garage');

        toggle.addEventListener('change', function() {
            if(this.checked) {
                shopDash.classList.add('hidden');
                shopDash.classList.remove('flex');
                
                garageDash.classList.remove('hidden');
                garageDash.classList.add('flex');
                
                labelGarage.classList.remove('text-slate-400');
                labelGarage.classList.add('text-blue-600');
                labelShop.classList.remove('text-blue-600');
                labelShop.classList.add('text-slate-400');
            } else {
                garageDash.classList.add('hidden');
                garageDash.classList.remove('flex');
                
                shopDash.classList.remove('hidden');
                shopDash.classList.add('flex');
                
                labelShop.classList.remove('text-slate-400');
                labelShop.classList.add('text-blue-600');
                labelGarage.classList.remove('text-blue-600');
                labelGarage.classList.add('text-slate-400');
            }
        });
    </script>

    <!-- PWA INSTALL SCRIPT -->
    <script>
    let deferredPrompt;
    const installBtn = document.getElementById('installAppBtn');

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('service-worker.js').catch(err => {
                console.log('ServiceWorker registration failed: ', err);
            });
        });
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (installBtn && window.innerWidth <= 768) {
            installBtn.classList.remove('hidden');
            installBtn.classList.add('flex');
        }
    });

    async function triggerAppInstall() {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            const { outcome } = await deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                installBtn.classList.add('hidden');
                installBtn.classList.remove('flex');
            }
            deferredPrompt = null;
        } else {
            alert("To install the app cleanly, tap the 3 dots (⋮) in the top right of Chrome and select 'Install App' or 'Add to Home screen'.");
        }
    }

    window.addEventListener('appinstalled', () => {
        if (installBtn) {
            installBtn.classList.add('hidden');
            installBtn.classList.remove('flex');
        }
    });
    </script>
</body>
</html>