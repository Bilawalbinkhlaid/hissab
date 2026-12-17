<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In — Hissab Accounting & Inventory System</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/hissab-icon.png') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans & Caveat -->
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --font-main: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            --font-hand: 'Caveat', cursive;
            --color-primary: #013463;
            --color-primary-hover: #012547;
            --color-teal-accent: #e71e25;
            --color-dark-bg: #011f3b;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
            font-family: var(--font-main);
            background-color: #f0f6f8;
        }

        .login-wrapper {
            display: flex;
            width: 100vw;
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
        }

        /* ---------------- Left Hero Section ---------------- */
        .hero-section {
            flex: 1;
            background: linear-gradient(145deg, #01162b 0%, #012b52 50%, #011f3b 100%);
            color: #ffffff;
            padding: 28px 44px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -80px;
            right: -80px;
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(231, 30, 37, 0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-header {
            z-index: 2;
        }

        /* Theme-Matched Logo Component (Left Panel) */
        .brand-logo-theme-left {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo-icon-left {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #013463 0%, #e71e25 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.35rem;
            box-shadow: 0 6px 16px rgba(1, 52, 99, 0.35);
        }

        .brand-logo-text-left {
            display: flex;
            flex-direction: column;
        }

        .brand-logo-title-left {
            font-size: 1.6rem;
            font-weight: 800;
            color: #ffffff;
            letter-spacing: 1px;
            line-height: 1;
        }

        .brand-logo-tagline-left {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--color-teal-accent);
            letter-spacing: 0.3px;
            margin-top: 2px;
        }

        .hero-subtitle-tag {
            color: rgba(255, 255, 255, 0.65);
            font-size: 0.8125rem;
            font-weight: 500;
            margin-top: 6px;
        }

        .hero-content {
            z-index: 2;
            margin-top: auto;
            margin-bottom: auto;
            padding: 10px 0;
            max-width: 500px;
        }

        .hero-title {
            font-size: 2.15rem;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -0.6px;
            margin-bottom: 12px;
        }

        .hero-title .highlight {
            color: var(--color-teal-accent);
        }

        .hero-description {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        /* Feature List Grid */
        .features-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 14px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .feature-icon-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .feature-text h6 {
            font-size: 0.875rem;
            font-weight: 700;
            margin-bottom: 1px;
            color: #ffffff;
        }

        .feature-text p {
            font-size: 0.775rem;
            color: rgba(255, 255, 255, 0.6);
            margin: 0;
        }

        .hero-footer {
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .grow-business-handwriting {
            font-family: var(--font-hand);
            font-size: 1.85rem;
            color: #ffffff;
            line-height: 1;
            position: relative;
            display: inline-block;
        }

        .grow-business-handwriting::after {
            content: '';
            position: absolute;
            bottom: -4px;
            left: 0;
            width: 100%;
            height: 2px;
            background: var(--color-teal-accent);
            border-radius: 2px;
        }

        /* ---------------- Right Form Section ---------------- */
        .form-section {
            flex: 1.1;
            background-color: #f3f8fa;
            background-image: 
                radial-gradient(circle at 100% 0%, rgba(0, 194, 157, 0.06) 0%, transparent 45%),
                radial-gradient(circle at 0% 100%, rgba(0, 122, 120, 0.06) 0%, transparent 45%);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px 36px;
            position: relative;
            height: 100vh;
            max-height: 100vh;
            overflow: hidden;
        }

        .form-top-bar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
        }

        .date-badge {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #475569;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .form-card-container {
            max-width: 440px;
            width: 100%;
            margin: 0 auto;
        }

        .login-card {
            background: #ffffff;
            border-radius: 20px;
            padding: 28px 30px;
            box-shadow: 
                0 15px 35px -10px rgba(3, 56, 66, 0.08),
                0 0 1px 1px rgba(0, 0, 0, 0.03);
            border: 1px solid #ffffff;
        }

        /* Theme-Matched Logo Component (Right Card) */
        .card-header-logo {
            text-align: center;
            margin-bottom: 16px;
            display: flex;
            justify-content: center;
        }

        .brand-logo-theme-right {
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }

        .brand-logo-icon-right {
            width: 44px;
            height: 44px;
            background: linear-gradient(135deg, #007a78 0%, #005655 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 1.35rem;
            box-shadow: 0 6px 16px rgba(0, 122, 120, 0.25);
        }

        .brand-logo-text-right {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .brand-logo-title-right {
            font-size: 1.6rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 1px;
            line-height: 1;
        }

        .brand-logo-tagline-right {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--color-primary);
            letter-spacing: 0.3px;
            margin-top: 2px;
        }

        .welcome-heading {
            font-size: 1.5rem;
            font-weight: 800;
            color: #0f172a;
            text-align: center;
            letter-spacing: -0.4px;
            margin-bottom: 4px;
        }

        .welcome-subheading {
            font-size: 0.8125rem;
            color: #64748b;
            text-align: center;
            margin-bottom: 20px;
        }

        .field-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }

        .custom-input-group {
            position: relative;
            display: flex;
            align-items: center;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            background: #ffffff;
            transition: all 0.2s ease;
            margin-bottom: 14px;
        }

        .custom-input-group:focus-within {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(0, 122, 120, 0.12);
        }

        .input-icon-left {
            position: absolute;
            left: 12px;
            color: #94a3b8;
            font-size: 0.9rem;
            pointer-events: none;
        }

        .custom-input-group input {
            width: 100%;
            border: none;
            background: transparent;
            padding: 10px 36px 10px 38px;
            font-size: 0.875rem;
            color: #0f172a;
            border-radius: 10px;
            outline: none;
        }

        .custom-input-group input::placeholder {
            color: #94a3b8;
        }

        .btn-eye-toggle {
            position: absolute;
            right: 10px;
            background: transparent;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
            font-size: 0.9rem;
            transition: color 0.2s;
        }

        .btn-eye-toggle:hover {
            color: var(--color-primary);
        }

        .remember-forgot-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
            font-size: 0.8rem;
        }

        .remember-checkbox {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #475569;
            font-weight: 500;
            cursor: pointer;
        }

        .remember-checkbox input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: var(--color-primary);
            border-radius: 3px;
            cursor: pointer;
        }

        .forgot-link {
            color: var(--color-primary);
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }

        .forgot-link:hover {
            color: var(--color-primary-hover);
            text-decoration: underline;
        }

        .btn-signin-primary {
            width: 100%;
            background: var(--color-primary);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            padding: 11px;
            font-size: 0.9rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 6px 16px rgba(1, 52, 99, 0.28);
            transition: all 0.25s ease;
            cursor: pointer;
        }

        .btn-signin-primary:hover {
            background: var(--color-primary-hover);
            box-shadow: 0 10px 20px rgba(1, 52, 99, 0.4);
            transform: translateY(-1px);
            color: #ffffff;
        }

        .divider-or {
            display: flex;
            align-items: center;
            text-align: center;
            color: #94a3b8;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin: 14px 0;
        }

        .divider-or::before,
        .divider-or::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e2e8f0;
        }

        .divider-or span {
            padding: 0 10px;
        }

        /* Demo Quick Login Box */
        .demo-quick-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px;
        }

        .demo-quick-title {
            font-size: 0.7rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .demo-chip-btn {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 0.775rem;
            font-weight: 600;
            color: #334155;
            width: 100%;
            text-align: left;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .demo-chip-btn:last-child {
            margin-bottom: 0;
        }

        .demo-chip-btn:hover {
            border-color: var(--color-primary);
            background: #f0f7f7;
            color: var(--color-primary);
        }

        /* Footer Links & Copyright */
        .form-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.775rem;
            color: #64748b;
            flex-wrap: wrap;
            gap: 8px;
        }

        .footer-copyright {
            color: #64748b;
        }

        .footer-links {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .footer-links a {
            color: #64748b;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-links a:hover {
            color: var(--color-primary);
            text-decoration: underline;
        }

        /* Responsive Breakpoints */
        @media (max-width: 991.98px) {
            html, body, .login-wrapper, .form-section {
                height: auto;
                max-height: none;
                overflow: auto;
            }
            .hero-section {
                display: none;
            }
            .form-section {
                padding: 20px 16px;
                min-height: 100vh;
            }
            .login-card {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- Left Hero Section -->
    <div class="hero-section">
        <div class="hero-header">
            <div class="brand-logo-theme-left">
                <div class="bg-white rounded-3 px-3 py-2 shadow-sm d-inline-flex align-items-center">
                    <img src="{{ asset('images/hissab-logo.png') }}" alt="HISSAB — Inventory & Accounts" style="height: 44px; width: auto; object-fit: contain;">
                </div>
            </div>
            <p class="hero-subtitle-tag">Accounting & Inventory Management System</p>
        </div>

        <div class="hero-content">
            <h1 class="hero-title">Simple Accounting<br>for a <span class="highlight">Smarter Business</span></h1>
            <p class="hero-description">Manage your sales, purchases, inventory, customers, suppliers and accounts all in one place.</p>

            <div class="features-grid">
                <div class="feature-item">
                    <div class="feature-icon-badge">
                        <i class="fa-solid fa-cart-shopping"></i>
                    </div>
                    <div class="feature-text">
                        <h6>Sales & Purchases</h6>
                        <p>Complete invoicing and return management</p>
                    </div>
                </div>

                <div class="feature-item">
                    <div class="feature-icon-badge">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div class="feature-text">
                        <h6>Inventory Management</h6>
                        <p>Real-time stock and item tracking</p>
                    </div>
                </div>

                <div class="feature-item">
                    <div class="feature-icon-badge">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="feature-text">
                        <h6>Customers & Suppliers</h6>
                        <p>Maintain complete business records</p>
                    </div>
                </div>

                <div class="feature-item">
                    <div class="feature-icon-badge">
                        <i class="fa-solid fa-file-invoice-dollar"></i>
                    </div>
                    <div class="feature-text">
                        <h6>Financial Reports</h6>
                        <p>Detailed reports for better decisions</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="hero-footer">
            <div class="grow-business-handwriting">
                Grow Your Business
            </div>
        </div>
    </div>

    <!-- Right Login Section -->
    <div class="form-section">
        <div class="form-top-bar">
            <div class="date-badge" id="liveDateBadge">
                <i class="fa-regular fa-calendar text-primary"></i>
                <span id="currentDateStr">{{ date('l, d M Y | h:i A') }}</span>
            </div>
        </div>

        <div class="form-card-container">
            <div class="login-card">
                <div class="card-header-logo text-center mb-3">
                    <img src="{{ asset('images/hissab-logo.png') }}" alt="HISSAB — Inventory & Accounts" style="height: 52px; width: auto; object-fit: contain;">
                </div>

                <h2 class="welcome-heading">Welcome Back</h2>
                <p class="welcome-subheading">Sign in to access your HISSAB account</p>

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show small py-2 px-3 mb-3" role="alert">
                        <i class="fa-solid fa-circle-check me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('status'))
                    <div class="alert alert-info alert-dismissible fade show small py-2 px-3 mb-3" role="alert">
                        <i class="fa-solid fa-circle-info me-1"></i> {{ session('status') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show small py-2 px-3 mb-3" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show small py-2 px-3 mb-3" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> {{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label for="email" class="field-label">Username or Email</label>
                        <div class="custom-input-group">
                            <i class="fa-regular fa-user input-icon-left"></i>
                            <input type="email" name="email" id="email" placeholder="Enter your username or email" value="{{ old('email', 'owner@abctraders.com') }}" required autofocus>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label for="password" class="field-label">Password</label>
                        <div class="custom-input-group">
                            <i class="fa-solid fa-lock input-icon-left"></i>
                            <input type="password" name="password" id="password" placeholder="Enter your password" value="password" required>
                            <button type="button" class="btn-eye-toggle" id="togglePasswordBtn" title="Toggle password visibility">
                                <i class="fa-regular fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="remember-forgot-row">
                        <label class="remember-checkbox">
                            <input type="checkbox" name="remember" checked>
                            <span>Remember me</span>
                        </label>
                        <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn-signin-primary">
                        <i class="fa-solid fa-arrow-right me-1"></i> Sign In
                    </button>
                </form>

                <div class="divider-or">
                    <span>OR</span>
                </div>

                <div class="demo-quick-box">
                    <div class="demo-quick-title">
                        <i class="fa-solid fa-bolt text-warning"></i> 1-Click Demo Sign In:
                    </div>
                    <button type="button" class="demo-chip-btn" onclick="fillCreds('owner@abctraders.com', 'password')">
                        <span><i class="fa-solid fa-user-tie text-success me-2"></i> Tenant Owner</span>
                        <i class="fa-solid fa-chevron-right small text-muted"></i>
                    </button>
                    <button type="button" class="demo-chip-btn" onclick="fillCreds('superadmin@hissab.com', 'password')">
                        <span><i class="fa-solid fa-user-shield text-danger me-2"></i> Super Admin</span>
                        <i class="fa-solid fa-chevron-right small text-muted"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <div class="footer-copyright">
                © {{ date('Y') }} Tech Track. All rights reserved.
            </div>
            <div class="footer-links">
                <a href="#">Privacy Policy</a>
                <span>|</span>
                <a href="#">Terms of Service</a>
                <span>|</span>
                <a href="#">Help</a>
            </div>
        </div>
    </div>

</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function fillCreds(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }

    document.getElementById('togglePasswordBtn').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        const icon = document.getElementById('toggleIcon');
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });

    function updateLiveClock() {
        const now = new Date();
        const options = { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: true };
        document.getElementById('currentDateStr').innerText = now.toLocaleDateString('en-GB', options).replace(',', '');
    }
    setInterval(updateLiveClock, 60000);
</script>
</body>
</html>
