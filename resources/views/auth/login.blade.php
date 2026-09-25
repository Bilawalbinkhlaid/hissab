<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hissab — Multi-Tenant Business Management & Accounting System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }
        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            width: 100%;
            max-width: 440px;
        }
        .brand-header {
            background: #2563eb;
            color: #ffffff;
            padding: 32px 24px;
            text-align: center;
        }
        .brand-header h2 {
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .brand-header p {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-top: 4px;
        }
        .card-body {
            padding: 32px;
        }
        .btn-primary {
            background: #2563eb;
            border: none;
            padding: 12px;
            font-weight: 600;
            border-radius: 8px;
        }
        .btn-primary:hover {
            background: #1d4ed8;
        }
        .demo-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 12px;
            margin-top: 20px;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="brand-header">
        <i class="fa-solid fa-calculator fa-3x mb-2"></i>
        <h2>HISSAB</h2>
        <p>Multi-Tenant Business Management & Accounting</p>
    </div>
    <div class="card-body">
        @if(session('error'))
            <div class="alert alert-danger py-2 small mb-3">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger py-2 small mb-3">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label font-weight-bold">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-envelope text-muted"></i></span>
                    <input type="email" name="email" id="email" class="form-control" placeholder="user@domain.com" value="{{ old('email', 'owner@abctraders.com') }}" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label font-weight-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" value="password" required>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                    <label class="form-check-label small" for="remember">Remember me</label>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Sign In to Hissab
            </button>
        </form>

        <div class="demo-box">
            <strong class="d-block mb-1 text-secondary"><i class="fa-solid fa-vial me-1"></i> Demo Quick Login Credentials:</strong>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-sm btn-outline-dark text-start" onclick="fillCreds('owner@abctraders.com', 'password')">
                    <i class="fa-solid fa-user me-1 text-primary"></i> <strong>Tenant Owner:</strong> owner@abctraders.com
                </button>
                <button type="button" class="btn btn-sm btn-outline-dark text-start" onclick="fillCreds('superadmin@hissab.com', 'password')">
                    <i class="fa-solid fa-user-shield me-1 text-danger"></i> <strong>Super Admin:</strong> superadmin@hissab.com
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    function fillCreds(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }
</script>
</body>
</html>
