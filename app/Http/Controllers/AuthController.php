<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Branch;
use App\Models\User;
use App\Models\Company;
use RuntimeException;

class AuthController extends Controller
{
    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route($this->getPostLoginRoute(Auth::user()));
        }
        
        return view('auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'company_id' => 'nullable|exists:companies,id'
        ]);

        // Convert empty string to null for company_id
        $companyId = $request->company_id ?: null;

        // Check if this is global login (no company_id needed): master admin or customer support
        if (!$companyId) {
            $globalUser = User::where('email', $request->email)
                ->whereNull('company_id')
                ->whereIn('role', ['master_admin', 'customer_support'])
                ->first();

            if ($globalUser && $this->verifyAndUpgradePassword($globalUser, $request->password)) {
                Auth::login($globalUser, $request->filled('remember'));
                return redirect()->intended(route($this->getPostLoginRoute($globalUser)));
            }

            // If no global user found with this email, show error
            return back()->withErrors([
                'login' => 'Invalid credentials.'
            ])->withInput($request->except('password'));
        }

        // For regular users, company_id is required and provided

        // Find user with matching email and company_id
        $user = User::where('email', $request->email)
                   ->where('company_id', $companyId)
                   ->first();

        if ($user && $this->verifyAndUpgradePassword($user, $request->password)) {
            // Check if company license is valid
            $company = Company::find($companyId);
            if ($company->license_expiry < now()) {
                return back()->withErrors([
                    'login' => 'Company license has expired. Please contact administrator.'
                ]);
            }

            Auth::login($user, $request->filled('remember'));

            // Branch-bound users should inherit the branch brand automatically
            // and skip the brand picker entirely.
            if ($user->branch_id) {
                $assignedBranch = Branch::select('id', 'brand_id')
                    ->where('company_id', $user->company_id)
                    ->find($user->branch_id);

                if ($assignedBranch?->brand_id) {
                    $user->setSelectedBrand($assignedBranch->brand_id);
                    session(['selected_brand_id' => $assignedBranch->brand_id]);

                    \Log::info('Auto-selected branch brand on login', [
                        'user_id' => $user->id,
                        'branch_id' => $assignedBranch->id,
                        'brand_id' => $assignedBranch->brand_id,
                    ]);

                    return redirect()->intended(route($this->getPostLoginRoute($user)));
                }
            }

            // Check if user has access to multiple brands
            $accessibleBrands = $user->getAccessibleBrands();

            // Debug logging
            \Log::info('Login Brand Check', [
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'accessible_brands_count' => $accessibleBrands->count(),
                'accessible_brand_ids' => $accessibleBrands->pluck('id')->toArray(),
                'is_master_admin' => $user->isMasterAdmin(),
                'current_selected_brand_id' => $user->selected_brand_id
            ]);

            // If user already has a selected brand and it's still accessible, keep it
            if ($user->selected_brand_id && $accessibleBrands->contains('id', $user->selected_brand_id)) {
                session(['selected_brand_id' => $user->selected_brand_id]);

                \Log::info('Kept existing brand selection', [
                    'user_id' => $user->id,
                    'brand_id' => $user->selected_brand_id,
                    'brand_name' => $user->selectedBrand->name ?? 'Unknown'
                ]);

                return redirect()->intended(route($this->getPostLoginRoute($user)));
            }

            if ($accessibleBrands->count() > 1) {
                // User has access to multiple brands, redirect to brand selection
                return redirect()->route('brand.selection');
            } elseif ($accessibleBrands->count() === 1) {
                // User has access to only one brand, automatically select it
                $brand = $accessibleBrands->first();
                $user->setSelectedBrand($brand->id);
                session(['selected_brand_id' => $brand->id]);

                \Log::info('Auto-selected brand', [
                    'user_id' => $user->id,
                    'brand_id' => $brand->id,
                    'brand_name' => $brand->name
                ]);

                return redirect()->intended(route($this->getPostLoginRoute($user)));
            }

            return redirect()->intended(route($this->getPostLoginRoute($user)));
        }

        return back()->withErrors([
            'login' => 'Invalid credentials or company access denied.'
        ])->withInput($request->except('password'));
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Show brand selection screen for users with multiple brand access
     */
    public function showBrandSelection()
    {
        $user = Auth::user();

        if ($user->branch_id) {
            $assignedBranch = Branch::select('id', 'brand_id')
                ->where('company_id', $user->company_id)
                ->find($user->branch_id);

            if ($assignedBranch?->brand_id) {
                $user->setSelectedBrand($assignedBranch->brand_id);
                session(['selected_brand_id' => $assignedBranch->brand_id]);
                return redirect()->route($this->getPostLoginRoute($user));
            }
        }

        // Get user's accessible brands
        $brands = $user->getAccessibleBrands()->load('company', 'branches');

        // If user only has access to one brand, automatically select it and redirect
        if ($brands->count() === 1) {
            $brand = $brands->first();
            $user->setSelectedBrand($brand->id);
            session(['selected_brand_id' => $brand->id]);
            return redirect()->route($this->getPostLoginRoute($user));
        }

        // If user has no brands, redirect to dashboard (shouldn't happen in normal flow)
        if ($brands->count() === 0) {
            return redirect()->route($this->getPostLoginRoute($user));
        }

        return view('auth.brand-selection', compact('brands'));
    }

    /**
     * Handle brand selection
     */
    public function selectBrand(Request $request)
    {
        $request->validate([
            'brand_id' => 'required|exists:brands,id'
        ]);

        $user = Auth::user();
        $brandId = $request->brand_id;

        // Verify user has access to this brand
        $accessibleBrands = $user->getAccessibleBrands();
        $hasAccess = $accessibleBrands->contains('id', $brandId);

        if (!$hasAccess) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this brand.'
                ], 403);
            }
            return back()->withErrors(['brand_id' => 'You do not have access to this brand.']);
        }

        // Set selected brand in session
        session(['selected_brand_id' => $brandId]);

        // Update user's selected brand
        $user->setSelectedBrand($brandId);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Brand selected successfully.'
            ]);
        }

        return redirect()->route($this->getPostLoginRoute($user));
    }

    /**
     * API Login endpoint
     */
    public function apiLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'company_id' => 'nullable|exists:companies,id'
        ]);

        // Check if this is global login (master admin or customer support)
        $globalUser = User::where('email', $request->email)
            ->whereNull('company_id')
            ->whereIn('role', ['master_admin', 'customer_support'])
            ->first();

        if ($globalUser && $this->verifyAndUpgradePassword($globalUser, $request->password)) {
            Auth::login($globalUser);
            return response()->json([
                'success' => true,
                'user' => $globalUser,
                'token' => $request->session()->token()
            ]);
        }

        // For regular users, company_id is required
        if (!$request->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Company ID is required for regular users.'
            ], 400);
        }

        // Find user with matching email and company_id
        $user = User::where('email', $request->email)
                   ->where('company_id', $request->company_id)
                   ->first();

        if ($user && $this->verifyAndUpgradePassword($user, $request->password)) {
            // Check if company license is valid
            $company = Company::find($request->company_id);
            if ($company->license_expiry < now()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company license has expired.'
                ], 403);
            }

            Auth::login($user);
            return response()->json([
                'success' => true,
                'user' => $user->load('company', 'branch'),
                'token' => $request->session()->token()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid credentials or company access denied.'
        ], 401);
    }

    /**
     * API Logout endpoint
     */
    public function apiLogout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['success' => true, 'message' => 'Logged out successfully']);
    }

    /**
     * Get current authenticated user
     */
    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => Auth::user()->load('company', 'branch')
        ]);
    }

    /**
     * POS Device Activation
     */
    public function activatePOS(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'device_name' => 'required|string',
            'device_info' => 'nullable|array'
        ]);

        $company = Company::find($request->company_id);

        // Check if company license is active
        if ($company->license_expiry < now()) {
            return response()->json([
                'success' => false,
                'message' => 'Company license has expired.'
            ], 403);
        }

        // Check POS device limit
        $deviceLimit = $company->max_devices ?? $company->pos_limit ?? 1;
        $currentPOSCount = $company->active_device_count; // Uses combined count (PosDevice + MAC addresses)

        if ($currentPOSCount >= $deviceLimit) {
            return response()->json([
                'success' => false,
                'message' => "❌ DEVICE LIMIT EXCEEDED!\n\nYou have exceeded the registered license limit.\n\nCompany: {$company->name}\nRegistered devices: {$currentPOSCount}/{$deviceLimit}\n\nContact support to upgrade your license or deactivate unused devices.",
                'error_type' => 'DEVICE_LIMIT_EXCEEDED',
                'limit_info' => [
                    'device_limit' => $deviceLimit,
                    'active_devices' => $currentPOSCount,
                    'remaining_slots' => 0,
                    'company_name' => $company->name
                ]
            ], 403);
        }

        // Create activation token
        $activationToken = bin2hex(random_bytes(32));

        return response()->json([
            'success' => true,
            'message' => 'POS device can be activated',
            'activation_token' => $activationToken,
            'company' => $company,
            'pos_limit' => $company->pos_limit,
            'current_pos_count' => $currentPOSCount
        ]);
    }

    /**
     * Verify password and auto-upgrade legacy plain text passwords to bcrypt.
     */
    private function verifyAndUpgradePassword(User $user, string $plainPassword): bool
    {
        try {
            return Hash::check($plainPassword, $user->password);
        } catch (RuntimeException $e) {
            // Legacy rows may still store plain text; accept once then upgrade hash.
            if ($user->password === $plainPassword) {
                $user->password = $plainPassword; // cast('hashed') will hash automatically.
                $user->save();
                return true;
            }

            return false;
        }
    }

    /**
     * Resolve the correct landing page for a user after authentication.
     */
    private function getPostLoginRoute(User $user): string
    {
        if ($user->isMasterAdmin()) {
            return 'admin.master-dashboard';
        }

        return 'layouts.admin';
    }
}
