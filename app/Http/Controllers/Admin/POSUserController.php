<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Company;
use App\Models\User;
use App\Models\UserBranchAccess;
use App\Models\UserBrandAccess;

class POSUserController extends Controller
{
    /**
     * Display a listing of POS users
     */
    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $query = User::with(['company', 'branch', 'companyRole'])
                    ->where('id', '!=', 1) // Exclude master admin
                    ->whereIn('role', ['pos_user', 'cashier']); // Only POS user roles

        // Role-based filtering
        if ($currentUser->isMasterAdmin()) {
            // Master admin can see all POS users
            $query->when($request->filled('company_id'), fn ($userQuery) => $userQuery->where('company_id', $request->input('company_id')));
        } elseif ($currentUser->isAdmin()) {
            // Company admin can see all POS users in their company
            $query->where('company_id', $currentUser->company_id);
        } elseif ($currentUser->isManager()) {
            // Manager can only see cashiers in their company
            $query->where('company_id', $currentUser->company_id)
                  ->where('role', 'cashier');
        } else {
            // Other users can't access POS user management
            abort(403, 'Unauthorized access to POS user management.');
        }

        $query->when($request->filled('role'), fn ($userQuery) => $userQuery->where('role', $request->input('role')))
            ->when($request->filled('search'), function ($userQuery) use ($request) {
                $search = trim((string) $request->input('search'));

                $userQuery->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('pin', 'like', "%{$search}%");
                });
            })
            ->latest();

        $users = $query->paginate(15);
        $companies = $currentUser->isMasterAdmin() ? Company::all() : collect([$currentUser->company]);

        return view('admin.pos-users.index', compact('users', 'companies'));
    }

    /**
     * Show the form for creating a new POS user
     */
    public function create(Request $request)
    {
        $currentUser = Auth::user();

        // Role-based access control - POS users are for POS device access
        if ($currentUser->isMasterAdmin()) {
            $companies = Company::with('branches')->get();
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isAdmin()) {
            $companies = collect([$currentUser->company->load('branches')]);
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isManager()) {
            $companies = collect([$currentUser->company->load('branches')]);
            $allowedRoles = ['cashier']; // Managers can only create cashiers
        } else {
            abort(403, 'Unauthorized access to POS user creation.');
        }

        $selectedCompany = $request->get('company_id', $currentUser->company_id);

        // Get custom company roles for the selected company
        $companyRoles = collect();
        if ($selectedCompany) {
            $companyRoles = \App\Models\CompanyRole::where('company_id', $selectedCompany)
                                                  ->where('is_active', true)
                                                  ->with('privileges')
                                                  ->get();
        }

        return view('admin.pos-users.create', compact('companies', 'selectedCompany', 'allowedRoles', 'companyRoles'));
    }

    /**
     * Store a newly created POS user
     */
    public function store(Request $request)
    {
        $currentUser = Auth::user();

        // Define allowed roles based on current user's role
        $allowedRoles = [];
        if ($currentUser->isMasterAdmin()) {
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isAdmin()) {
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isManager()) {
            $allowedRoles = ['cashier']; // Managers can only create cashiers
        } else {
            abort(403, 'Unauthorized access to POS user creation.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30|unique:users,phone',
            'password' => 'required|string|min:6|confirmed',
            'company_id' => 'required|exists:companies,id',
            'branch_id' => 'required|exists:branches,id',
            'role' => 'required|in:' . implode(',', $allowedRoles),
            'company_role_id' => 'nullable|exists:company_roles,id',
            'pin' => 'required|string|max:10|regex:/^[0-9]+$/',
            'brand_access' => 'nullable|array',
            'brand_access.*' => 'exists:brands,id',
            'branch_access' => 'nullable|array',
            'branch_access.*' => 'exists:branches,id'
        ]);

        // Additional validation: ensure company_id matches current user's company (except for master admin)
        if (!$currentUser->isMasterAdmin() && $validated['company_id'] != $currentUser->company_id) {
            abort(403, 'You can only create POS users for your own company.');
        }

        $validated['password'] = bcrypt($validated['password']);

        $user = User::create($validated);

        // Save brand access relationships
        if (isset($validated['brand_access']) && is_array($validated['brand_access'])) {
            foreach ($validated['brand_access'] as $brandId) {
                UserBrandAccess::create([
                    'user_id' => $user->id,
                    'brand_id' => $brandId
                ]);
            }
        }

        // Save branch access relationships
        if (isset($validated['branch_access']) && is_array($validated['branch_access'])) {
            foreach ($validated['branch_access'] as $branchId) {
                UserBranchAccess::create([
                    'user_id' => $user->id,
                    'branch_id' => $branchId
                ]);
            }
        }

        return redirect()->route('admin.pos-users.show', $user)
                        ->with('success', 'POS user created successfully! PIN: ' . $validated['pin']);
    }

    /**
     * Display the specified POS user
     */
    public function show(User $user)
    {
        // Ensure user is a POS user
        if (!in_array($user->role, ['pos_user', 'cashier'])) {
            abort(404, 'POS user not found.');
        }

        $currentUser = Auth::user();

        // Check permissions
        if (!$currentUser->isMasterAdmin() && $user->company_id != $currentUser->company_id) {
            abort(403, 'You can only view POS users from your own company.');
        }

        $user->load(['company', 'branch.brand', 'companyRole', 'brandAccess.brand', 'branchAccess.branch']);

        return view('admin.pos-users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified POS user
     */
    public function edit(User $user)
    {
        // Ensure user is a POS user
        if (!in_array($user->role, ['pos_user', 'cashier'])) {
            abort(404, 'POS user not found.');
        }

        $currentUser = Auth::user();

        // Role-based access control
        if ($currentUser->isMasterAdmin()) {
            $companies = Company::with('branches')->get();
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isAdmin()) {
            // Company admin can only edit POS users in their company
            if ($user->company_id != $currentUser->company_id) {
                abort(403, 'You can only edit POS users from your own company.');
            }
            $companies = collect([$currentUser->company->load('branches')]);
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isManager()) {
            // Manager can only edit cashiers in their company
            if ($user->company_id != $currentUser->company_id || $user->role != 'cashier') {
                abort(403, 'You can only edit cashiers from your own company.');
            }
            $companies = collect([$currentUser->company->load('branches')]);
            $allowedRoles = ['cashier'];
        } else {
            abort(403, 'Unauthorized access to POS user editing.');
        }

        // Get custom company roles for the user's company
        $companyRoles = \App\Models\CompanyRole::where('company_id', $user->company_id)
                                              ->where('is_active', true)
                                              ->with('privileges')
                                              ->get();

        return view('admin.pos-users.edit', compact('user', 'companies', 'allowedRoles', 'companyRoles'));
    }

    /**
     * Update the specified POS user
     */
    public function update(Request $request, User $user)
    {
        // Ensure user is a POS user
        if (!in_array($user->role, ['pos_user', 'cashier'])) {
            abort(404, 'POS user not found.');
        }

        $currentUser = Auth::user();

        // Define allowed roles based on current user's role
        $allowedRoles = [];
        if ($currentUser->isMasterAdmin()) {
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isAdmin()) {
            // Company admin can only edit POS users in their company
            if ($user->company_id != $currentUser->company_id) {
                abort(403, 'You can only edit POS users from your own company.');
            }
            $allowedRoles = ['pos_user', 'cashier'];
        } elseif ($currentUser->isManager()) {
            // Manager can only edit cashiers in their company
            if ($user->company_id != $currentUser->company_id || $user->role != 'cashier') {
                abort(403, 'You can only edit cashiers from your own company.');
            }
            $allowedRoles = ['cashier'];
        } else {
            abort(403, 'Unauthorized access to POS user editing.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30|unique:users,phone,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'company_id' => 'required|exists:companies,id',
            'branch_id' => 'required|exists:branches,id',
            'role' => 'required|in:' . implode(',', $allowedRoles),
            'company_role_id' => 'nullable|exists:company_roles,id',
            'pin' => 'required|string|max:10|regex:/^[0-9]+$/',
            'brand_access' => 'nullable|array',
            'brand_access.*' => 'exists:brands,id',
            'branch_access' => 'nullable|array',
            'branch_access.*' => 'exists:branches,id'
        ]);

        // Additional validation: ensure company_id matches current user's company (except for master admin)
        if (!$currentUser->isMasterAdmin() && $validated['company_id'] != $currentUser->company_id) {
            abort(403, 'You can only edit POS users for your own company.');
        }

        // Check PIN uniqueness within the same company (excluding current user)
        $existingPin = User::where('pin', $validated['pin'])
                          ->where('company_id', $validated['company_id'])
                          ->where('id', '!=', $user->id)
                          ->first();

        if ($existingPin) {
            return back()->withErrors(['pin' => 'This PIN is already in use by another user in this company.'])
                        ->withInput();
        }

        if (!empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        // Update brand access relationships
        UserBrandAccess::where('user_id', $user->id)->delete(); // Remove existing
        if (isset($validated['brand_access']) && is_array($validated['brand_access'])) {
            foreach ($validated['brand_access'] as $brandId) {
                UserBrandAccess::create([
                    'user_id' => $user->id,
                    'brand_id' => $brandId
                ]);
            }
        }

        // Update branch access relationships
        UserBranchAccess::where('user_id', $user->id)->delete(); // Remove existing
        if (isset($validated['branch_access']) && is_array($validated['branch_access'])) {
            foreach ($validated['branch_access'] as $branchId) {
                UserBranchAccess::create([
                    'user_id' => $user->id,
                    'branch_id' => $branchId
                ]);
            }
        }

        return redirect()->route('admin.pos-users.show', $user)
                        ->with('success', 'POS user updated successfully! PIN: ' . $validated['pin']);
    }

    /**
     * Remove the specified POS user
     */
    public function destroy(User $user)
    {
        // Ensure user is a POS user
        if (!in_array($user->role, ['pos_user', 'cashier'])) {
            abort(404, 'POS user not found.');
        }

        // Prevent deleting master admin
        if ($user->id === 1) {
            return redirect()->route('admin.pos-users.index')
                           ->with('error', 'Cannot delete master admin user.');
        }

        $currentUser = Auth::user();

        // Check permissions
        if (!$currentUser->isMasterAdmin() && $user->company_id != $currentUser->company_id) {
            abort(403, 'You can only delete POS users from your own company.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.pos-users.index')
                        ->with('success', "POS user '{$userName}' deleted successfully!");
    }
}
