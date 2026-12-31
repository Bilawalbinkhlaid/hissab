<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Your Business — Hissab</title>
    <link rel="icon" type="image/png" href="{{ asset('images/hissab-logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #013463 100%);
            min-height: 100vh;
            padding: 36px 16px;
        }
        .register-card {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
            overflow: hidden;
        }
        .register-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 24px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .brand-logo {
            height: 44px;
            width: auto;
        }
        .section-heading {
            font-size: 0.95rem;
            font-weight: 700;
            color: #013463;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .btn-register {
            background: linear-gradient(135deg, #e71e25 0%, #b91c1c 100%);
            border: none;
            color: #ffffff;
            font-weight: 700;
            padding: 12px 28px;
            border-radius: 10px;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%);
            color: #ffffff;
        }
    </style>
</head>
<body>

<div class="register-card">
    <div class="register-header">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('website.home') }}">
                <img src="{{ asset('images/hissab-logo.png') }}" alt="Hissab Logo" class="brand-logo">
            </a>
            <div>
                <h4 class="fw-bold m-0 text-dark">Register Your Business</h4>
                <p class="text-muted small m-0">Create your organization workspace on Hissab Cloud</p>
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('website.home') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-house me-1"></i> Home
            </a>
            <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
            </a>
        </div>
    </div>

    <div class="p-4 p-md-5">
        <div class="alert alert-info border-0 shadow-sm mb-4 small">
            <i class="fa-solid fa-circle-info me-2"></i>
            <strong>Approval Notice:</strong> Once you submit this form, your account request will be reviewed by the Super Administrator. You will be able to sign in immediately after approval.
        </div>

        @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="m-0 ps-3 small">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="section-heading"><i class="fa-solid fa-building me-2 text-danger"></i> 1. Organization Details</div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Business / Organization Name <span class="text-danger">*</span></label>
                    <input type="text" name="tenant_name" class="form-control" placeholder="e.g. ABC Traders" value="{{ old('tenant_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Legal Name</label>
                    <input type="text" name="legal_name" class="form-control" placeholder="e.g. ABC Traders Pvt Ltd" value="{{ old('legal_name') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Business Contact Email <span class="text-danger">*</span></label>
                    <input type="email" name="tenant_email" class="form-control" placeholder="info@business.com" value="{{ old('tenant_email') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Business Contact Phone <span class="text-danger">*</span></label>
                    <input type="text" name="tenant_phone" class="form-control" placeholder="+92 300 0000000" value="{{ old('tenant_phone') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Base Currency <span class="text-danger">*</span></label>
                    <select name="currency" class="form-select" required>
                        <option value="PKR" {{ old('currency', 'PKR') == 'PKR' ? 'selected' : '' }}>PKR — Pakistani Rupee</option>
                        <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD — US Dollar</option>
                        <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>EUR — Euro</option>
                        <option value="AED" {{ old('currency') == 'AED' ? 'selected' : '' }}>AED — UAE Dirham</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">STRN / NTN Tax Reg #</label>
                    <input type="text" name="tax_number" class="form-control" placeholder="e.g. 1234567-8" value="{{ old('tax_number') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Organization Logo</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <div class="form-text text-muted">PNG, JPG, or SVG (Max 2MB).</div>
                </div>
                <div class="col-md-12">
                    <label class="form-label fw-semibold">Business Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Shop/Office number, market, city">{{ old('address') }}</textarea>
                </div>
            </div>

            <div class="section-heading"><i class="fa-solid fa-user-tie me-2 text-danger"></i> 2. Owner Account Credentials</div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Owner Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="owner_name" class="form-control" placeholder="e.g. Muhammad Ali" value="{{ old('owner_name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Owner Login Email <span class="text-danger">*</span></label>
                    <input type="email" name="owner_email" class="form-control" placeholder="owner@business.com" value="{{ old('owner_email') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Owner Phone</label>
                    <input type="text" name="owner_phone" class="form-control" placeholder="+92 300 1111111" value="{{ old('owner_phone') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                    <input type="password" name="owner_password" class="form-control" placeholder="Minimum 6 characters" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                    <input type="password" name="owner_password_confirmation" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top">
                <div class="small text-muted">
                    Already registered? <a href="{{ route('login') }}" class="fw-bold text-decoration-none">Sign in here</a>
                </div>
                <button type="submit" class="btn btn-register">
                    <i class="fa-solid fa-paper-plane me-2"></i> Submit Registration
                </button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
