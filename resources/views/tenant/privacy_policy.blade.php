@extends('layouts.app')

@section('title', 'Privacy Policy — Hissab')

@section('content')
<div class="container-fluid py-4">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h4 class="fw-bold mb-0"><i class="fa-solid fa-user-shield text-primary me-2"></i>Privacy Policy</h4>
        </div>
        <div class="card-body p-4" style="line-height: 1.8; color: #334155;">
            <p class="text-muted small mb-4">Last updated: {{ date('F d, Y') }}</p>

            <h5 class="fw-bold text-dark mt-3">1. Information We Collect</h5>
            <p>
                Hissab collects only the information necessary to provide multi-tenant accounting, inventory, invoicing, and reporting services for your business. This includes organization profile details, user account credentials, branch information, customer and vendor records, and financial transaction logs.
            </p>

            <h5 class="fw-bold text-dark mt-4">2. How We Use Your Information</h5>
            <p>
                Your data is used strictly to operate and maintain your accounting workspace, generate financial reports, synchronize mobile and web sessions, and maintain an immutable audit trail for security and compliance.
            </p>

            <h5 class="fw-bold text-dark mt-4">3. Data Isolation &amp; Security</h5>
            <p>
                All tenant data is strictly isolated per organization. Passwords are encrypted using industry-standard hashing, and API communications are secured via Bearer token authentication.
            </p>

            <h5 class="fw-bold text-dark mt-4">4. Data Retention &amp; Contact</h5>
            <p>
                We retain your business records for as long as your account remains active. If you have any questions regarding this Privacy Policy, please contact your system administrator or support team at <strong>support@hissab.pk</strong>.
            </p>
        </div>
    </div>
</div>
@endsection
