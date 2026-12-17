<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password — Hissab</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f0f4f8; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: #334155;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f0f4f8; padding: 40px 15px;">
        <tr>
            <td align="center">
                <!-- Main Container -->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 580px; background-color: #ffffff; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(1, 52, 99, 0.08); border: 1px solid #e2e8f0;">
                    
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #01162b 0%, #013463 100%); padding: 36px 32px; text-align: center;">
                            <div style="display: inline-block;">
                                <div style="font-size: 28px; font-weight: 800; color: #ffffff; letter-spacing: 2px; text-transform: uppercase;">
                                    HISSAB
                                </div>
                                <div style="font-size: 11px; font-weight: 600; color: #e71e25; letter-spacing: 1.5px; text-transform: uppercase; margin-top: 4px;">
                                    Business Management &amp; Accounting
                                </div>
                            </div>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 36px 36px 28px 36px;">
                            <h2 style="margin: 0 0 16px 0; font-size: 20px; font-weight: 700; color: #0f172a; line-height: 1.3;">
                                Password Reset Request
                            </h2>
                            <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #475569;">
                                Hello <strong style="color: #0f172a;">{{ $user->name ?? 'User' }}</strong>,
                            </p>
                            <p style="margin: 0 0 24px 0; font-size: 15px; line-height: 1.6; color: #475569;">
                                We received a request to reset the password for your Hissab account. Click the button below to create a new password:
                            </p>

                            <!-- CTA Button -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 28px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ $resetUrl }}" target="_blank" style="display: inline-block; background-color: #013463; color: #ffffff; font-size: 15px; font-weight: 700; text-decoration: none; padding: 14px 34px; border-radius: 10px; box-shadow: 0 4px 14px rgba(1, 52, 99, 0.35); text-align: center;">
                                            Reset Password
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Expiry Notice Box -->
                            <div style="background-color: #f8fafc; border-left: 4px solid #013463; border-radius: 6px; padding: 14px 16px; margin: 24px 0;">
                                <p style="margin: 0; font-size: 13px; line-height: 1.5; color: #64748b;">
                                    <strong style="color: #334155;">Important:</strong> This password reset link will expire in <strong>{{ $expireMinutes ?? 60 }} minutes</strong>. If you did not request a password reset, you can safely ignore this email and your password will remain unchanged.
                                </p>
                            </div>

                            <p style="margin: 24px 0 8px 0; font-size: 13px; line-height: 1.5; color: #64748b;">
                                If you are having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:
                            </p>
                            <p style="margin: 0; font-size: 12px; line-height: 1.5; word-break: break-all;">
                                <a href="{{ $resetUrl }}" style="color: #013463; text-decoration: underline;">{{ $resetUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 24px 36px; background-color: #f8fafc; border-top: 1px solid #edf2f7; text-align: center;">
                            <p style="margin: 0 0 6px 0; font-size: 12px; color: #94a3b8;">
                                Sent automatically by <strong style="color: #64748b;">Hissab System</strong>. Please do not reply directly to this email.
                            </p>
                            <p style="margin: 0; font-size: 11px; color: #cbd5e1;">
                                &copy; {{ date('Y') }} Hissab — Multi-Tenant Business Management &amp; Accounting. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
