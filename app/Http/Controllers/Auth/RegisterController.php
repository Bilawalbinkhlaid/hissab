<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\TenantService;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        if (Auth::check()) {
            return Auth::user()->is_super_admin
                ? redirect()->route('super-admin.dashboard')
                : redirect()->route('tenant.dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'tenant_name' => 'required|string|max:150',
            'legal_name' => 'nullable|string|max:150',
            'tenant_email' => 'required|email|max:150',
            'tenant_phone' => 'required|string|max:50',
            'currency' => 'required|string|max:10',
            'tax_number' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'owner_name' => 'required|string|max:150',
            'owner_email' => 'required|email|unique:users,email',
            'owner_phone' => 'nullable|string|max:50',
            'owner_password' => 'required|string|min:6|confirmed',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        $logoPath = 'images/logo.png';
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/logos'), $filename);
            $logoPath = 'images/logos/' . $filename;
        }

        $tenantData = [
            'name' => $request->tenant_name,
            'legal_name' => $request->legal_name,
            'email' => $request->tenant_email,
            'phone' => $request->tenant_phone,
            'address' => $request->address,
            'tax_number' => $request->tax_number,
            'logo' => $logoPath,
            'currency' => $request->currency,
            'date_format' => 'Y-m-d',
            'status' => 'pending', // Must be approved by Super Admin before login
            'subscription_expires_at' => null,
        ];

        $ownerData = [
            'name' => $request->owner_name,
            'email' => $request->owner_email,
            'phone' => $request->owner_phone ?: $request->tenant_phone,
            'password' => $request->owner_password,
        ];

        TenantService::createTenant($tenantData, $ownerData);

        return redirect()->route('login')->with('success', 'Your business registration request has been submitted successfully! Your account is currently pending Super Admin approval. You will be able to sign in once approved.');
    }
}
