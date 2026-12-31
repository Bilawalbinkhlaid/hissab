<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hissab — Enterprise Cloud Accounting, POS, Inventory &amp; HR Payroll</title>
    <link rel="icon" type="image/png" href="{{ asset('images/hissab-logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <style>
        :root {
            --navy: #013463;
            --navy-deep: #070d1b;
            --red: #e71e25;
            --accent: #0284c7;
            --slate-muted: #475569;
            --border-soft: #e2e8f0;
        }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            background-color: #ffffff;
            overflow-x: hidden;
        }

        /* Navbar with scroll transition */
        .navbar-hissab {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--border-soft);
            padding: 14px 0;
            transition: padding 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
        }
        .navbar-hissab.scrolled {
            padding: 9px 0;
            background: rgba(255, 255, 255, 0.98);
            box-shadow: 0 10px 30px -12px rgba(15, 23, 42, 0.14);
        }
        .navbar-hissab .nav-link {
            color: #334155;
            transition: color 0.15s ease;
        }
        .navbar-hissab .nav-link:hover {
            color: var(--navy);
        }

        /* Hero Section with subtle technical mesh */
        .hero-section {
            background-color: var(--navy-deep);
            background-image:
                radial-gradient(circle at 80% 15%, rgba(231, 30, 37, 0.18) 0%, transparent 45%),
                radial-gradient(circle at 15% 85%, rgba(56, 189, 248, 0.16) 0%, transparent 48%),
                linear-gradient(135deg, #060c1a 0%, #01274d 58%, #091d42 100%);
            color: #ffffff;
            padding: 68px 0 92px;
            position: relative;
        }
        .hero-section::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255, 255, 255, 0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.03) 1px, transparent 1px);
            background-size: 44px 44px;
            pointer-events: none;
        }
        .hero-section > .container {
            position: relative;
            z-index: 1;
        }
        .hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.16);
            padding: 6px 15px 6px 8px;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            margin-bottom: 22px;
        }
        .hero-title {
            font-weight: 800;
            font-size: clamp(2.15rem, 4vw, 3.25rem);
            line-height: 1.12;
            letter-spacing: -0.025em;
        }
        .hero-title span {
            background: linear-gradient(90deg, #38bdf8 0%, #60a5fa 45%, #f87171 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .btn-cta-red {
            background: linear-gradient(135deg, #e71e25 0%, #b91c1c 100%);
            color: #ffffff;
            border: none;
            font-weight: 700;
            padding: 13px 26px;
            border-radius: 12px;
            box-shadow: 0 12px 26px rgba(231, 30, 37, 0.36);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .btn-cta-red:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 32px rgba(231, 30, 37, 0.48);
            color: #ffffff;
        }

        /* Crisp Desktop & Mobile Mockup Frames */
        .hero-stage {
            position: relative;
            padding: 6px 46px 32px 0;
        }
        .laptop-frame {
            background: #0f172a;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 34px 70px -16px rgba(0, 0, 0, 0.72);
            overflow: hidden;
        }
        @media (prefers-reduced-motion: no-preference) {
            .laptop-frame { animation: floatLaptop 7s ease-in-out infinite; }
            .phone-bezel { animation: floatPhone 5.5s ease-in-out infinite; }
        }
        .browser-topbar {
            background: #1e293b;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            gap: 6px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
        .dot-r { background: #ef4444; }
        .dot-y { background: #f59e0b; }
        .dot-g { background: #22c55e; }
        .browser-url {
            margin-left: 10px;
            background: rgba(15, 23, 42, 0.75);
            color: #cbd5e1;
            font-size: 0.72rem;
            padding: 2px 12px;
            border-radius: 6px;
        }
        .laptop-frame img, .carousel-frame img, .spotlight-shot img, .hr-shot img {
            width: 100%;
            height: auto;
            display: block;
        }
        .phone-bezel {
            position: absolute;
            right: 0;
            bottom: -10px;
            width: 176px;
            background: #0f172a;
            border-radius: 28px;
            padding: 7px;
            border: 3px solid #334155;
            box-shadow: 0 28px 54px rgba(0, 0, 0, 0.72);
        }
        .phone-bezel-showcase {
            background: #0f172a;
            border-radius: 30px;
            padding: 9px;
            border: 3px solid #334155;
            box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.42);
            max-width: 248px;
            margin: 0 auto;
            transition: transform 0.25s ease;
        }
        .phone-bezel-showcase:hover {
            transform: translateY(-6px);
        }
        .phone-notch {
            width: 50px;
            height: 7px;
            background: #0f172a;
            border-radius: 0 0 8px 8px;
            margin: 0 auto 4px;
        }
        .phone-screen {
            border-radius: 19px;
            overflow: hidden;
            background: #ffffff;
        }
        .phone-screen img {
            width: 100%;
            height: auto;
            display: block;
        }
        @keyframes floatLaptop {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-7px); }
        }
        @keyframes floatPhone {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-11px); }
        }

        /* Off-screen rendering optimization */
        .defer-section {
            content-visibility: auto;
            contain-intrinsic-size: auto 720px;
        }

        /* Trust Bar */
        .metrics-bar {
            background: #ffffff;
            border-bottom: 1px solid var(--border-soft);
            padding: 26px 0;
        }
        .metric-item {
            text-align: center;
            padding: 6px 10px;
        }
        .metric-val {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--navy);
        }
        .metric-lbl {
            font-size: 0.78rem;
            color: #64748b;
            font-weight: 600;
        }

        /* Interactive Carousel */
        .showcase-pill {
            border-radius: 10px;
            padding: 9px 15px;
            font-weight: 700;
            font-size: 0.84rem;
            color: #334155;
            background: #f8fafc;
            border: 1px solid var(--border-soft);
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }
        .showcase-pill.active {
            background: var(--navy);
            color: #ffffff;
            border-color: var(--navy);
            box-shadow: 0 10px 22px rgba(1, 52, 99, 0.22);
        }
        .carousel-frame {
            border-radius: 16px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 28px 60px -16px rgba(15, 23, 42, 0.16);
            overflow: hidden;
            background: #ffffff;
        }

        /* Zoomable real screenshot card */
        .zoomable-shot {
            position: relative;
            cursor: zoom-in;
            overflow: hidden;
        }
        .zoom-hint {
            position: absolute;
            right: 12px;
            bottom: 12px;
            background: rgba(7, 13, 27, 0.84);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 5px 11px;
            border-radius: 999px;
            opacity: 0;
            transition: opacity 0.2s ease;
            pointer-events: none;
        }
        .zoomable-shot:hover .zoom-hint {
            opacity: 1;
        }

        /* Cards & Spotlights */
        .spotlight-card, .hr-card {
            background: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 16px 36px -14px rgba(15, 23, 42, 0.08);
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .spotlight-card:hover, .hr-card:hover {
            transform: translateY(-5px);
            border-color: rgba(1, 52, 99, 0.3);
            box-shadow: 0 24px 48px -14px rgba(1, 52, 99, 0.15);
        }
        .spotlight-shot, .hr-shot {
            border-bottom: 1px solid var(--border-soft);
            background: #f8fafc;
        }
        .feature-card {
            background: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 28px;
            height: 100%;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            border-color: rgba(1, 52, 99, 0.28);
            box-shadow: 0 22px 42px -14px rgba(15, 23, 42, 0.12);
        }
        .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 18px;
        }
        .industry-card {
            background: #f8fafc;
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            padding: 22px;
            height: 100%;
            transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
        }
        .industry-card:hover {
            background: #ffffff;
            border-color: var(--navy);
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -12px rgba(1, 52, 99, 0.14);
        }
        .step-badge {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--navy), #0284c7);
            color: #ffffff;
            font-weight: 800;
            font-size: 1.15rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }
        .cta-banner {
            background: linear-gradient(135deg, #013463 0%, #0f172a 100%);
            border-radius: 24px;
            padding: 56px 36px;
            color: #ffffff;
            box-shadow: 0 24px 52px -16px rgba(1, 52, 99, 0.4);
        }
        footer {
            background: #070d1b;
            color: #cbd5e1;
            padding: 54px 0 28px;
        }
    </style>
</head>
<body>

<!-- Clean Sticky Navbar -->
<nav class="navbar navbar-expand-lg navbar-hissab sticky-top" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ route('website.home') }}">
            <img src="{{ asset('images/hissab-logo.png') }}" alt="Hissab" height="38" width="128" style="width: auto; height: 38px;">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3 fw-semibold small">
                <li class="nav-item"><a class="nav-link" href="#screens">Live Screens</a></li>
                <li class="nav-item"><a class="nav-link" href="#hr-payroll">HR &amp; Payroll</a></li>
                <li class="nav-item"><a class="nav-link" href="#treasury">Receivables &amp; Bank</a></li>
                <li class="nav-item"><a class="nav-link" href="#mobile-app">Mobile App</a></li>
                <li class="nav-item"><a class="nav-link" href="#modules">Modules</a></li>
                <li class="nav-item"><a class="nav-link" href="#reports">Reports</a></li>
                <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>
            </ul>
            <div class="d-flex gap-2">
                @auth
                    <a href="{{ auth()->user()->is_super_admin ? route('super-admin.dashboard') : route('tenant.dashboard') }}" class="btn btn-primary fw-semibold px-3 rounded-3">
                        <i class="fa-solid fa-gauge me-1"></i> Open Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-primary fw-semibold px-3 rounded-3">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-cta-red py-2 px-3 rounded-3">
                        <i class="fa-solid fa-rocket me-1"></i> Register Business
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<!-- Hero Banner -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-5" data-aos="fade-right" data-aos-duration="700">
                <div class="hero-pill">
                    <span class="badge bg-success rounded-pill px-2 py-1">All-in-One ERP</span>
                    <span>Accounting &bull; Stock &bull; HR &amp; Payroll</span>
                </div>
                <h1 class="hero-title mb-3">
                    Hissab — Complete Business <span>ERP System.</span>
                </h1>
                <p class="text-white-50 mb-4" style="font-size: 1.03rem; line-height: 1.72;">
                    Automate POS billing, supplier bills, receivables &amp; payables, multi-branch inventory transfers, Cash &amp; Bank vouchers, and complete HR Payroll — synced live between web and mobile.
                </p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="{{ route('register') }}" class="btn btn-cta-red">
                        <i class="fa-solid fa-building-circle-check me-2"></i> Register Your Business
                    </a>
                    <a href="#screens" class="btn btn-outline-light px-4 py-2 fw-semibold rounded-3 d-inline-flex align-items-center">
                        <i class="fa-solid fa-display me-2"></i> Explore Live Screens
                    </a>
                </div>
                <div class="row g-2 pt-3 border-top border-white border-opacity-10 small text-white-50">
                    <div class="col-auto me-3"><i class="fa-solid fa-check text-success me-1"></i> Double-Entry Accounting</div>
                    <div class="col-auto me-3"><i class="fa-solid fa-check text-success me-1"></i> Auto Payroll &amp; Salary Slips</div>
                    <div class="col-auto"><i class="fa-solid fa-check text-success me-1"></i> Web + Mobile Cloud Sync</div>
                </div>
            </div>

            <div class="col-lg-7" data-aos="fade-left" data-aos-duration="800">
                <div class="hero-stage">
                    <div class="laptop-frame zoomable-shot" data-title="Hissab Executive Dashboard">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span>
                            <span class="dot dot-y"></span>
                            <span class="dot dot-g"></span>
                            <span class="browser-url">hissab.pk/app/dashboard</span>
                        </div>
                        <img src="{{ asset('images/website/real-dashboard.png') }}?v=4" alt="Hissab Executive Dashboard" width="1500" height="900" fetchpriority="high" loading="eager">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                    </div>

                    <div class="phone-bezel d-none d-sm-block" title="Hissab Mobile App Dashboard">
                        <div class="phone-notch"></div>
                        <div class="phone-screen">
                            <img src="{{ asset('images/website/mobile-app-home.jpg') }}" alt="Hissab Mobile Dashboard" width="460" height="1024" loading="eager">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Capabilities Trust Strip -->
<section class="metrics-bar">
    <div class="container">
        <div class="row g-3 align-items-center">
            <div class="col-6 col-md-4 col-lg" data-aos="fade-up">
                <div class="metric-item">
                    <div class="metric-val">100%</div>
                    <div class="metric-lbl">Double-Entry Accuracy</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg" data-aos="fade-up" data-aos-delay="60">
                <div class="metric-item">
                    <div class="metric-val">HR &amp; Payroll</div>
                    <div class="metric-lbl">Auto Cash &amp; Bank Deduction</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg" data-aos="fade-up" data-aos-delay="120">
                <div class="metric-item">
                    <div class="metric-val">Receivables &amp; Payables</div>
                    <div class="metric-lbl">Real-Time Party Aging</div>
                </div>
            </div>
            <div class="col-6 col-md-6 col-lg" data-aos="fade-up" data-aos-delay="180">
                <div class="metric-item">
                    <div class="metric-val">Multi-Branch</div>
                    <div class="metric-lbl">Stock Transfers &amp; Ledgers</div>
                </div>
            </div>
            <div class="col-12 col-md-6 col-lg" data-aos="fade-up" data-aos-delay="240">
                <div class="metric-item">
                    <div class="metric-val">21+ Reports</div>
                    <div class="metric-lbl">Print-Ready Statements</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Crisp 2x Retina Interactive Desktop Screen Showcase -->
<section id="screens" class="py-5">
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4" data-aos="fade-up">
            <div>
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold mb-2">REAL FULL-SCREEN PRODUCT TOUR</span>
                <h2 class="fw-bold m-0">Crystal-Clear Views of Hissab in Action</h2>
                <p class="text-muted m-0 mt-1">Click any tab below or click the screen to inspect full resolution.</p>
            </div>
            <button type="button" id="carouselPauseBtn" class="btn btn-outline-secondary btn-sm fw-semibold rounded-pill px-3">
                <i class="fa-solid fa-pause me-1"></i> Pause Auto-Play
            </button>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4" data-aos="fade-up" data-aos-delay="60">
            <button type="button" class="btn showcase-pill active" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="0">
                <i class="fa-solid fa-gauge-high me-1"></i> Dashboard
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="1">
                <i class="fa-solid fa-cart-shopping me-1"></i> Sales &amp; POS
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="2">
                <i class="fa-solid fa-users-rectangle me-1"></i> HR Payroll Sheet
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="3">
                <i class="fa-solid fa-receipt me-1"></i> Employee Salary Slip
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="4">
                <i class="fa-solid fa-hand-holding-dollar me-1"></i> Receivables
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="5">
                <i class="fa-solid fa-file-invoice-dollar me-1"></i> Payables
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="6">
                <i class="fa-solid fa-building-columns me-1"></i> Bank Transfers
            </button>
            <button type="button" class="btn showcase-pill" data-bs-target="#hissabScreenCarousel" data-bs-slide-to="7">
                <i class="fa-solid fa-scale-balanced me-1"></i> Profit &amp; Loss
            </button>
        </div>

        <div id="hissabScreenCarousel" class="carousel slide carousel-fade carousel-frame" data-bs-ride="carousel" data-bs-interval="5500" data-aos="fade-up" data-aos-delay="120">
            <div class="browser-topbar">
                <span class="dot dot-r"></span>
                <span class="dot dot-y"></span>
                <span class="dot dot-g"></span>
                <span class="browser-url" id="carouselUrlLabel">hissab.pk/app/dashboard</span>
            </div>
            <div class="carousel-inner">
                <div class="carousel-item active zoomable-shot" data-title="Executive Dashboard" data-url="hissab.pk/app/dashboard" data-caption="Executive Dashboard — Live Monthly Sales, Total Receivables, Total Payables, Cash/Bank Balances, and Revenue vs Expense trend charts.">
                    <img src="{{ asset('images/website/real-dashboard.png') }}?v=4" alt="Hissab Executive Dashboard" width="1500" height="900" loading="eager">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Sales Invoice &amp; POS" data-url="hissab.pk/app/sales/create" data-caption="Sales Invoice Engine — Category-first product selector, automatic Pcs/Pack unit pricing, row % discounts, and split Cash/Bank/Credit collection.">
                    <img src="{{ asset('images/website/real-sales.png') }}?v=4" alt="Hissab Sales Invoice Screen" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Monthly Payroll Sheet" data-url="hissab.pk/app/hr/payroll" data-caption="Monthly HR Payroll Sheet — Basic Salary, Allowances, Deductions, Net Payable, Transfer Mode (Cash or Bank), and 1-click Pay or Reverse.">
                    <img src="{{ asset('images/website/real-hr-payroll-sheet.png') }}?v=1" alt="Hissab HR Payroll Sheet" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Employee Salary Slip" data-url="hissab.pk/app/hr/payroll/slip" data-caption="Branded Printable Salary Slip — Itemized Earnings &amp; Deductions, Bank/Cash Transfer Reference, and authorized signature blocks.">
                    <img src="{{ asset('images/website/real-hr-salary-slip.png') }}?v=1" alt="Hissab Employee Salary Slip" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Total Receivables Report" data-url="hissab.pk/app/reports/receivables" data-caption="Total Receivables Report — Live customer dues and vendor advances with 1-click full party ledger drill-down.">
                    <img src="{{ asset('images/website/real-receivables.png') }}?v=4" alt="Hissab Receivables Summary Report" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Total Payables Report" data-url="hissab.pk/app/reports/payables" data-caption="Total Payables Report — Track supplier liabilities and customer credit advances in real time.">
                    <img src="{{ asset('images/website/real-payables.png') }}?v=4" alt="Hissab Payables Summary Report" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Bank Payment &amp; Transfer Voucher" data-url="hissab.pk/app/bank-payments/create" data-caption="Bank Payment &amp; Transfer Voucher (BPV) — Pay suppliers or transfer funds with Cheque/IBFT reference tracking and automatic Bank Book posting.">
                    <img src="{{ asset('images/website/real-bank-payments.png') }}?v=4" alt="Hissab Bank Payment Voucher" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
                <div class="carousel-item zoomable-shot" data-title="Profit &amp; Loss Statement" data-url="hissab.pk/app/reports/profit-loss" data-caption="Profit &amp; Loss Statement — Live gross sales revenue, COGS, operating expenses (including paid HR payroll), and net profit by branch.">
                    <img src="{{ asset('images/website/real-profit-loss.png') }}?v=4" alt="Hissab Profit and Loss Statement" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#hissabScreenCarousel" data-bs-slide="prev" aria-label="Previous Screen">
                <span class="carousel-control-prev-icon bg-dark rounded-circle p-3" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#hissabScreenCarousel" data-bs-slide="next" aria-label="Next Screen">
                <span class="carousel-control-next-icon bg-dark rounded-circle p-3" aria-hidden="true"></span>
            </button>
        </div>
        <div class="text-center mt-3 small text-muted fw-semibold" id="carouselCaption">
            Executive Dashboard — Live Monthly Sales, Total Receivables, Total Payables, Cash/Bank Balances, and Revenue vs Expense trend charts.
        </div>
    </div>
</section>

<!-- DEDICATED HR & PAYROLL SUITE WITH 4 CRISP 3000x1800 SCREENSHOTS -->
<section id="hr-payroll" class="py-5 bg-light defer-section">
    <div class="container py-4">
        <div class="row align-items-end mb-5 g-3" data-aos="fade-up">
            <div class="col-lg-8">
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold mb-2">NEW: COMPLETE HR &amp; PAYROLL MODULE</span>
                <h2 class="fw-bold mb-2">Employee Onboarding to Cash &amp; Bank Salary Disbursement</h2>
                <p class="text-muted mb-0">
                    Register staff, customize fixed or percentage-based Allowances &amp; Deductions, generate monthly Payroll Sheets, print Salary Slips, and deduct salaries directly from <strong>Cash In Hand</strong> or any <strong>Selected Bank Account</strong>.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="{{ route('register') }}" class="btn btn-primary fw-semibold rounded-3 px-4 py-2">
                    <i class="fa-solid fa-user-plus me-1"></i> Start Using HR &amp; Payroll
                </a>
            </div>
        </div>

        <!-- 4 Highlight Pillars -->
        <div class="row g-3 mb-5" data-aos="fade-up" data-aos-delay="50">
            <div class="col-md-6 col-lg-3">
                <div class="bg-white border rounded-4 p-3 h-100">
                    <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-id-card-clip text-primary me-2"></i>Employee Registration</div>
                    <div class="small text-muted">Auto <code>EMP-00001</code> codes, CNIC, department, designation, branch assignment &amp; bank IBAN.</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="bg-white border rounded-4 p-3 h-100">
                    <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-sliders text-success me-2"></i>Allowances &amp; Deductions</div>
                    <div class="small text-muted">Configure House Rent, Medical, Fuel, Bonus, Income Tax, EOBI, or Loans (Fixed or % of Basic).</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="bg-white border rounded-4 p-3 h-100">
                    <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-money-bill-transfer text-warning me-2"></i>Cash / Bank Transfer Mode</div>
                    <div class="small text-muted">Paying via <strong>Cash</strong> reduces Cash In Hand; paying via <strong>Bank</strong> deducts that exact Bank Account automatically.</div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="bg-white border rounded-4 p-3 h-100">
                    <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-file-invoice-dollar text-danger me-2"></i>Payroll Sheet &amp; Salary Slip</div>
                    <div class="small text-muted">Print monthly consolidated Payroll Sheets &amp; itemized employee Salary Slips in one click.</div>
                </div>
            </div>
        </div>

        <!-- 2x2 Crisp HR Screens Grid -->
        <div class="row g-4">
            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="50">
                <div class="hr-card">
                    <div class="hr-shot zoomable-shot" data-title="HR Employees Directory">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/app/hr/employees</span>
                        </div>
                        <img src="{{ asset('images/website/real-hr-employees.png') }}?v=1" alt="Hissab HR Employees Directory" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-info bg-opacity-10 text-info mb-2">1. Staff Registry</span>
                        <h5 class="fw-bold">Employees Directory &amp; Package Overview</h5>
                        <p class="text-muted small mb-0">
                            View basic salary, allowances, deductions, net monthly package, branch assignment, and Cash/Bank mode for every staff member at a glance.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="120">
                <div class="hr-card">
                    <div class="hr-shot zoomable-shot" data-title="Employee Payroll Setup &amp; Live Net Salary Calculator">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/app/hr/employees/setup</span>
                        </div>
                        <img src="{{ asset('images/website/real-hr-setup.png') }}?v=1" alt="Hissab Employee Payroll Setup" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-success bg-opacity-10 text-success mb-2">2. Package Configurator</span>
                        <h5 class="fw-bold">Payroll Setup with Allowances &amp; Deductions</h5>
                        <p class="text-muted small mb-0">
                            Assign Fixed PKR or % of Basic Salary allowances &amp; deductions, select default Cash In Hand or Bank Account, and verify live Net Payable instantly.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="160">
                <div class="hr-card">
                    <div class="hr-shot zoomable-shot" data-title="Monthly Payroll Sheet &amp; Cash/Bank Disbursement">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/app/hr/payroll</span>
                        </div>
                        <img src="{{ asset('images/website/real-hr-payroll-sheet.png') }}?v=1" alt="Hissab Monthly Payroll Sheet" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-primary bg-opacity-10 text-primary mb-2">3. Payroll Sheet &amp; Disbursement</span>
                        <h5 class="fw-bold">Monthly Payroll Sheet &amp; 1-Click Payment</h5>
                        <p class="text-muted small mb-0">
                            Pay individual employees or click <strong>Pay All Pending</strong>. Cash transfers deduct Cash In Hand; Bank transfers deduct the selected Bank Account and update P&amp;L.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-6" data-aos="fade-up" data-aos-delay="220">
                <div class="hr-card">
                    <div class="hr-shot zoomable-shot" data-title="Printable Employee Salary Slip">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/app/hr/payroll/slip</span>
                        </div>
                        <img src="{{ asset('images/website/real-hr-salary-slip.png') }}?v=1" alt="Hissab Printable Salary Slip" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-warning bg-opacity-10 text-warning mb-2">4. Salary Slip</span>
                        <h5 class="fw-bold">Branded Printable Employee Salary Slip</h5>
                        <p class="text-muted small mb-0">
                            Generate clean print-ready payslips displaying company header, itemized Earnings vs Deductions, Bank IBFT / Cash reference, and signature blocks.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Receivables, Payables & Bank Transfers Spotlight -->
<section id="treasury" class="py-5 defer-section">
    <div class="container py-4">
        <div class="text-center mb-5" data-aos="fade-up">
            <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill fw-bold mb-2">TREASURY &amp; PARTY BALANCES</span>
            <h2 class="fw-bold">Receivables, Payables &amp; Bank Transfers at a Glance</h2>
            <p class="text-muted mx-auto" style="max-width: 680px;">
                Know exactly who owes you, what you owe suppliers, and how money flows across Cash Vault and Bank accounts with instant ledger drill-down.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="50">
                <div class="spotlight-card">
                    <div class="spotlight-shot zoomable-shot" data-title="Total Receivables Summary Report">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/reports/receivables</span>
                        </div>
                        <img src="{{ asset('images/website/real-receivables.png') }}?v=4" alt="Customer Receivables Summary Report" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-primary bg-opacity-10 text-primary mb-2">Customer Collections</span>
                        <h5 class="fw-bold">Receivables Tracking</h5>
                        <p class="text-muted small mb-0">
                            View grand total customer dues and vendor advances in one place. Click <strong>View Full Ledger</strong> on any party to audit every invoice, receipt, and return.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="120">
                <div class="spotlight-card">
                    <div class="spotlight-shot zoomable-shot" data-title="Total Payables Summary Report">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/reports/payables</span>
                        </div>
                        <img src="{{ asset('images/website/real-payables.png') }}?v=4" alt="Vendor Payables Summary Report" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-danger bg-opacity-10 text-danger mb-2">Supplier Obligations</span>
                        <h5 class="fw-bold">Payables Management</h5>
                        <p class="text-muted small mb-0">
                            Stay ahead of unpaid purchase bills and customer advances with automated payable calculations updated live on every bill or payment voucher.
                        </p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4" data-aos="fade-up" data-aos-delay="190">
                <div class="spotlight-card">
                    <div class="spotlight-shot zoomable-shot" data-title="Bank Payment &amp; Transfer Voucher (BPV)">
                        <div class="browser-topbar">
                            <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                            <span class="browser-url">/bank-payments/create</span>
                        </div>
                        <img src="{{ asset('images/website/real-bank-payments.png') }}?v=4" alt="Bank Payment and Transfer Voucher" width="1500" height="900" loading="lazy" decoding="async">
                        <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Enlarge</span>
                    </div>
                    <div class="p-4">
                        <span class="badge bg-info bg-opacity-10 text-info mb-2">Banking &amp; Transfers</span>
                        <h5 class="fw-bold">Bank Vouchers &amp; Transfers</h5>
                        <p class="text-muted small mb-0">
                            Issue Bank Payment (BPV) and Bank Receipt (BRV) vouchers across multiple bank accounts with Cheque / IBFT Ref # tracking and full Bank Book history.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Mobile Companion Showcase -->
<section id="mobile-app" class="py-5" style="background: linear-gradient(135deg, #071730 0%, #013463 100%); color: #ffffff;">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-5" data-aos="fade-right">
                <span class="badge bg-success rounded-pill px-3 py-2 fw-bold mb-3">LIVE MOBILE COMPANION</span>
                <h2 class="fw-bold mb-3">Manage Sales, Parties &amp; Cash On the Go</h2>
                <p class="text-white-50 mb-4" style="line-height: 1.75;">
                    The Hissab mobile app syncs in real time with your cloud web workspace — empowering owners, branch managers, and field teams with live balances and instant transactions.
                </p>
                <div class="d-grid gap-3 small">
                    <div class="d-flex gap-3 align-items-start">
                        <div class="rounded-3 bg-white bg-opacity-10 p-2 text-info"><i class="fa-solid fa-bolt fa-fw"></i></div>
                        <div>
                            <strong class="d-block">Live Revenue, Cash In Hand &amp; Bank Balances</strong>
                            <span class="text-white-50">Monitor Today's Sales, Net Profit, and Operating Capital directly from the mobile dashboard.</span>
                        </div>
                    </div>
                    <div class="d-flex gap-3 align-items-start">
                        <div class="rounded-3 bg-white bg-opacity-10 p-2 text-success"><i class="fa-solid fa-layer-group fa-fw"></i></div>
                        <div>
                            <strong class="d-block">Role-Controlled Mobile Modules</strong>
                            <span class="text-white-50">Permission flags sync dynamically from backend roles so staff only see authorized screens.</span>
                        </div>
                    </div>
                    <div class="d-flex gap-3 align-items-start">
                        <div class="rounded-3 bg-white bg-opacity-10 p-2 text-warning"><i class="fa-solid fa-user-plus fa-fw"></i></div>
                        <div>
                            <strong class="d-block">Instant Customer Onboarding</strong>
                            <span class="text-white-50">Register Retail or Wholesale customers with Tax NTN, phone, city, and billing address from anywhere.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7" data-aos="fade-left">
                <div class="row g-4 justify-content-center align-items-center">
                    <div class="col-sm-6 text-center">
                        <div class="phone-bezel-showcase">
                            <div class="phone-notch"></div>
                            <div class="phone-screen">
                                <img src="{{ asset('images/website/mobile-app-modules.jpg') }}" alt="Hissab Mobile App Modules Screen" width="460" height="1024" loading="lazy" decoding="async">
                            </div>
                        </div>
                        <div class="mt-3 fw-semibold small text-white">All Modules &amp; Directory</div>
                        <div class="text-white-50" style="font-size: 0.78rem;">Sales, Purchases &amp; Party Shortcuts</div>
                    </div>
                    <div class="col-sm-6 text-center">
                        <div class="phone-bezel-showcase">
                            <div class="phone-notch"></div>
                            <div class="phone-screen">
                                <img src="{{ asset('images/website/mobile-app-customer.jpg') }}" alt="Hissab Mobile Register New Customer Screen" width="460" height="1024" loading="lazy" decoding="async">
                            </div>
                        </div>
                        <div class="mt-3 fw-semibold small text-white">Register New Customer</div>
                        <div class="text-white-50" style="font-size: 0.78rem;">Retail / Wholesale &amp; Tax NTN Sync</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Complete ERP Suite -->
<section id="modules" class="py-5 bg-light">
    <div class="container py-4">
        <div class="text-center mb-5" data-aos="fade-up">
            <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-2 rounded-pill fw-bold mb-2">COMPLETE ERP SUITE</span>
            <h2 class="fw-bold">Every Business Module Unified</h2>
            <p class="text-muted mx-auto" style="max-width: 660px;">
                Built to eliminate manual spreadsheets and disconnected software across billing, inventory, cash/bank accounts, payroll, and reporting.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="50">
                <div class="feature-card">
                    <div class="feature-icon bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-cash-register"></i></div>
                    <h5 class="fw-bold">Sales Engine &amp; Returns</h5>
                    <p class="text-muted small mb-0">
                        Category &rarr; Product workflow with automatic pack units (<code>Pcs/Pack</code>), per-row % discounts, split Cash/Bank/Credit payments, and Sale Return reversals.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-card">
                    <div class="feature-icon bg-success bg-opacity-10 text-success"><i class="fa-solid fa-truck-ramp-box"></i></div>
                    <h5 class="fw-bold">Purchases &amp; Supplier Ledgers</h5>
                    <p class="text-muted small mb-0">
                        Record vendor bills, replenish branch stock instantly, monitor Payables aging, settle partial or full invoices, and handle Purchase Returns cleanly.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="150">
                <div class="feature-card">
                    <div class="feature-icon bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-right-left"></i></div>
                    <h5 class="fw-bold">Multi-Branch Stock Control</h5>
                    <p class="text-muted small mb-0">
                        Dispatch branch-to-branch Stock Transfers (<code>In-Transit</code> &rarr; <code>Received</code>), log adjustments &amp; damages, and inspect live Cost &amp; Retail Valuation.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                <div class="feature-card">
                    <div class="feature-icon bg-info bg-opacity-10 text-info"><i class="fa-solid fa-money-bill-transfer"></i></div>
                    <h5 class="fw-bold">Cash, Bank &amp; Expense Vouchers</h5>
                    <p class="text-muted small mb-0">
                        Operate Cash Vault and unlimited Bank Accounts via CRV, CPV, BRV, and BPV bank transfer vouchers, Operating Expenses, and Direct Income.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="250">
                <div class="feature-card">
                    <div class="feature-icon bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-users-gear"></i></div>
                    <h5 class="fw-bold">HR &amp; Automated Payroll</h5>
                    <p class="text-muted small mb-0">
                        Employee registration, Allowance/Deduction rules, monthly Payroll Sheet generation, Salary Slips, and automatic Cash In Hand or Bank deductions.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-card">
                    <div class="feature-icon bg-dark bg-opacity-10 text-dark"><i class="fa-solid fa-user-shield"></i></div>
                    <h5 class="fw-bold">Roles, Permissions &amp; Audit</h5>
                    <p class="text-muted small mb-0">
                        Control staff permissions across Web and Mobile modules, restrict users to assigned branches, and audit every create, edit, and delete action.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Reports Highlight -->
<section id="reports" class="py-5 defer-section">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            <div class="col-lg-5" data-aos="fade-right">
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fw-bold mb-2">21+ PRINT-READY REPORTS</span>
                <h2 class="fw-bold mb-3">Complete Financial &amp; Inventory Visibility</h2>
                <p class="text-muted mb-4">
                    Filter any report by branch, date range, party, product, or account head — structured cleanly for executive reviews, audits, and clean printouts.
                </p>
                <div class="d-grid gap-2 small fw-semibold">
                    <div><i class="fa-solid fa-circle-check text-success me-2"></i> Profit &amp; Loss Statement (Revenue, COGS, Expenses, Payroll, Net Profit)</div>
                    <div><i class="fa-solid fa-circle-check text-success me-2"></i> Receivables Summary, Payables Summary &amp; Full Party Ledgers</div>
                    <div><i class="fa-solid fa-circle-check text-success me-2"></i> Cash Book, Bank Book, Expense &amp; Direct Income Reports</div>
                    <div><i class="fa-solid fa-circle-check text-success me-2"></i> Stock Valuation &amp; Product-Wise Stock Ledger Movements</div>
                </div>
            </div>
            <div class="col-lg-7" data-aos="fade-left">
                <div class="carousel-frame zoomable-shot" data-title="Reports &amp; Analytics Directory">
                    <div class="browser-topbar">
                        <span class="dot dot-r"></span><span class="dot dot-y"></span><span class="dot dot-g"></span>
                        <span class="browser-url">hissab.pk/app/reports</span>
                    </div>
                    <img src="{{ asset('images/website/real-reports.png') }}?v=4" alt="Hissab Reports Directory" width="1500" height="900" loading="lazy" decoding="async">
                    <span class="zoom-hint"><i class="fa-solid fa-magnifying-glass-plus me-1"></i> Click to enlarge</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Industries + Onboarding + FAQ -->
<section id="how-it-works" class="py-5 bg-light">
    <div class="container py-4">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="fw-bold mb-2">Launch in Three Straightforward Steps</h2>
            <p class="text-muted">Multi-tenant isolation ensures your data stays strictly private and secure.</p>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="50">
                <div class="feature-card text-center">
                    <div class="step-badge">1</div>
                    <h5 class="fw-bold">Register Your Business</h5>
                    <p class="text-muted small mb-0">Submit your organization name, currency, contact info, and owner account credentials online.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="120">
                <div class="feature-card text-center">
                    <div class="step-badge">2</div>
                    <h5 class="fw-bold">Super Admin Approval</h5>
                    <p class="text-muted small mb-0">Our Super Admin verifies your request, activates your organization, and sets your subscription validity.</p>
                </div>
            </div>
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="190">
                <div class="feature-card text-center">
                    <div class="step-badge">3</div>
                    <h5 class="fw-bold">Sign In &amp; Operate</h5>
                    <p class="text-muted small mb-0">Log in across Web &amp; Mobile App with branches, ledgers, accounts, HR payroll, and roles ready to go.</p>
                </div>
            </div>
        </div>

        <div id="faq" class="row justify-content-center pt-3" data-aos="fade-up">
            <div class="col-lg-9">
                <h3 class="fw-bold text-center mb-4">Frequently Asked Questions</h3>
                <div class="accordion shadow-sm rounded-4 overflow-hidden" id="hissabFaq">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                How does HR Payroll deduct Cash In Hand vs Bank Accounts?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#hissabFaq">
                            <div class="accordion-body small text-muted">
                                Every employee salary slip lets you select Cash or Bank Transfer mode and the exact source account. Paying via Cash reduces your Cash In Hand balance immediately; paying via Bank deducts the chosen Bank Account and automatically logs entries into your Cash Book, Bank Book, and Profit &amp; Loss statement.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                Can I manage multiple branches under one company account?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#hissabFaq">
                            <div class="accordion-body small text-muted">
                                Yes. You can create multiple branches, isolate stock per branch, transfer inventory safely between branches, assign staff per branch, and view branch-level or consolidated reports.
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                How do Receivables, Payables &amp; Mobile Sync stay accurate?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#hissabFaq">
                            <div class="accordion-body small text-muted">
                                Every invoice, return, cash/bank voucher, and payroll payout runs inside atomic database transactions using double-entry ledgers, keeping both the web portal and mobile app 100% synchronized in real time.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Bottom CTA -->
<section class="py-5">
    <div class="container" data-aos="zoom-in">
        <div class="cta-banner text-center">
            <h2 class="fw-bold mb-3">Ready to Upgrade Your Business Operations?</h2>
            <p class="text-white-50 mx-auto mb-4" style="max-width: 620px;">
                Register your business in under 2 minutes and manage accounting, multi-branch inventory, banking, HR payroll, and mobile sync in one place.
            </p>
            <div class="d-flex justify-content-center flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn btn-cta-red">
                    <i class="fa-solid fa-building-circle-check me-2"></i> Register Your Business Now
                </a>
                <a href="{{ route('login') }}" class="btn btn-outline-light px-4 py-2 fw-semibold rounded-3 d-inline-flex align-items-center">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In
                </a>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="text-white fw-bold mb-1">Hissab</h5>
                <div class="small text-white-50">Multi-Tenant Business Management, Accounting &amp; HR Payroll System</div>
            </div>
            <div class="d-flex gap-4 small">
                <a href="{{ route('login') }}" class="text-decoration-none text-white-50">Sign In</a>
                <a href="{{ route('register') }}" class="text-decoration-none text-white-50">Register Business</a>
                <a href="mailto:support@hissab.pk" class="text-decoration-none text-white-50">support@hissab.pk</a>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="text-center small text-white-50">
            &copy; {{ date('Y') }} Hissab (Tech Track). All rights reserved.
        </div>
    </div>
</footer>

<!-- Fullscreen Screenshot Inspector Modal -->
<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary rounded-4 overflow-hidden">
            <div class="modal-header border-secondary py-2 px-4">
                <h6 class="modal-title fw-bold m-0" id="previewModalTitle">Screen Preview</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-black text-center">
                <img src="" id="previewModalImg" alt="Fullscreen Preview" class="img-fluid w-100">
            </div>
        </div>
    </div>
</div>

<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script defer src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof AOS !== 'undefined') {
            AOS.init({ once: true, offset: 50, disable: () => window.matchMedia('(prefers-reduced-motion: reduce)').matches });
        }

        // Shrinking/elevated navbar on scroll
        const nav = document.getElementById('mainNavbar');
        window.addEventListener('scroll', function() {
            if (window.scrollY > 24) nav.classList.add('scrolled');
            else nav.classList.remove('scrolled');
        }, { passive: true });

        // Carousel sync & WCAG pause/play control
        const carouselEl = document.getElementById('hissabScreenCarousel');
        const pills = document.querySelectorAll('.showcase-pill');
        const urlLabel = document.getElementById('carouselUrlLabel');
        const captionEl = document.getElementById('carouselCaption');
        const pauseBtn = document.getElementById('carouselPauseBtn');
        let isPaused = false;

        carouselEl.addEventListener('slid.bs.carousel', function (e) {
            const idx = e.to;
            pills.forEach((p, i) => p.classList.toggle('active', i === idx));
            const activeSlide = e.relatedTarget;
            if (activeSlide) {
                urlLabel.textContent = activeSlide.dataset.url || '';
                captionEl.textContent = activeSlide.dataset.caption || '';
            }
        });

        pauseBtn.addEventListener('click', function() {
            const instance = bootstrap.Carousel.getOrCreateInstance(carouselEl);
            if (!isPaused) {
                instance.pause();
                isPaused = true;
                pauseBtn.innerHTML = '<i class="fa-solid fa-play me-1"></i> Resume Auto-Play';
            } else {
                instance.cycle();
                isPaused = false;
                pauseBtn.innerHTML = '<i class="fa-solid fa-pause me-1"></i> Pause Auto-Play';
            }
        });

        // Click any crisp screenshot to view in fullscreen inspector
        const previewModalEl = document.getElementById('imagePreviewModal');
        const previewImg = document.getElementById('previewModalImg');
        const previewTitle = document.getElementById('previewModalTitle');

        document.querySelectorAll('.zoomable-shot').forEach(function(box) {
            box.addEventListener('click', function(e) {
                if (e.target.closest('button')) return;
                const img = box.querySelector('img');
                if (!img) return;
                previewImg.src = img.src;
                previewTitle.innerHTML = box.dataset.title || img.alt || 'Screen Preview';
                bootstrap.Modal.getOrCreateInstance(previewModalEl).show();
            });
        });
    });
</script>
</body>
</html>
