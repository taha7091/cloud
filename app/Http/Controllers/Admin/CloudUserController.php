<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Company;
use App\Models\User;
use App\Models\UserBrandAccess;

class CloudUserController extends Controller
{
    /**
     * Display a listing of cloud users
     */
    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $query = User::with(['company', 'branch', 'companyRole'])
                    ->where('id', '!=', 1) // Exclude master admin
                    ->whereIn('role', ['admin', 'manager', 'user']); // Only cloud user roles

        // Role-based filtering
        if ($currentUser->isMasterAdmin()) {
            // Master admin can see all cloud users
            $query->when($request->filled('company_id'), fn ($userQuery) => $userQuery->where('company_id', $request->input('company_id')));
        } elseif ($currentUser->isAdmin()) {
            // Company admin can see all cloud users in their company
            $query->where('company_id', $currentUser->company_id);
        } else {
            // Other users can't access cloud user management
            abort(403, 'Unauthorized access to cloud user management.');
        }

        $query->when($request->filled('role'), fn ($userQuery) => $userQuery->where('role', $request->input('role')))
            ->when($request->filled('search'), function ($userQuery) use ($request) {
                $search = trim((string) $request->input('search'));

                $userQuery->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest();

        $users = $query->paginate(15);
        $companies = $currentUser->isMasterAdmin() ? Company::all() : collect([$currentUser->company]);

        return view('admin.cloud-users.index', compact('users', 'companies'));
    }

    /**
     * Show the form for creating a new cloud user
     */
    public function create(Request $request)
    {
        $currentUser = Auth::user();

        // Role-based access control - Cloud users are for web/cloud access
        if ($currentUser->isMasterAdmin()) {
            $companies = Company::with('branches')->get();
            $allowedRoles = ['admin', 'manager', 'user'];
        } elseif ($currentUser->isAdmin()) {
            $companies = collect([$currentUser->company->load('branches')]);
            $allowedRoles = ['manager', 'user'];
        } else {
            abort(403, 'Unauthorized access to cloud user creation.');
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

        return view('admin.cloud-users.create', compact('companies', 'selectedCompany', 'allowedRoles', 'companyRoles'));
    }

    /**
     * Store a newly created cloud user
     */
    public function store(Request $request)
    {
        $currentUser = Auth::user();

        // Define allowed roles based on current user's role
        $allowedRoles = [];
        if ($currentUser->isMasterAdmin()) {
            $allowedRoles = ['admin', 'manager', 'user'];
        } elseif ($currentUser->isAdmin()) {
            $allowedRoles = ['manager', 'user'];
        } else {
            abort(403, 'Unauthorized access to cloud user creation.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30|unique:users,phone',
            'password' => 'required|string|min:6|confirmed',
            'company_id' => 'required|exists:companies,id',
            'role' => 'required|in:' . implode(',', $allowedRoles),
            'company_role_id' => 'nullable|exists:company_roles,id',
            'brand_access' => 'nullable|array',
            'brand_access.*' => 'exists:brands,id'
        ]);

        // Additional validation: ensure company_id matches current user's company (except for master admin)
        if (!$currentUser->isMasterAdmin() && $validated['company_id'] != $currentUser->company_id) {
            abort(403, 'You can only create cloud users for your own company.');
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

        return redirect()->route('admin.cloud-users.show', $user)
                        ->with('success', 'Cloud user created successfully!');
    }

    /**
     * Display the specified cloud user
     */
    public function show(User $user)
    {
        // Ensure user is a cloud user
        if (!in_array($user->role, ['admin', 'manager', 'user'])) {
            abort(404, 'Cloud user not found.');
        }

        $currentUser = Auth::user();

        // Check permissions
        if (!$currentUser->isMasterAdmin() && $user->company_id != $currentUser->company_id) {
            abort(403, 'You can only view cloud users from your own company.');
        }

        $user->load(['company', 'branch.brand', 'companyRole', 'brandAccess.brand']);

        return view('admin.cloud-users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified cloud user
     */
    public function edit(User $user)
    {
        // Ensure user is a cloud user
        if (!in_array($user->role, ['admin', 'manager', 'user'])) {
            abort(404, 'Cloud user not found.');
        }

        $currentUser = Auth::user();

        // Role-based access control
        if ($currentUser->isMasterAdmin()) {
            $companies = Company::with('branches')->get();
            $allowedRoles = ['admin', 'manager', 'user'];
        } elseif ($currentUser->isAdmin()) {
            // Company admin can only edit cloud users in their company
            if ($user->company_id != $currentUser->company_id) {
                abort(403, 'You can only edit cloud users from your own company.');
            }
            $companies = collect([$currentUser->company->load('branches')]);
            $allowedRoles = ['manager', 'user'];
        } else {
            abort(403, 'Unauthorized access to cloud user editing.');
        }

        // Get custom company roles for the user's company
        $companyRoles = \App\Models\CompanyRole::where('company_id', $user->company_id)
                                              ->where('is_active', true)
                                              ->with('privileges')
                                              ->get();

        return view('admin.cloud-users.edit', compact('user', 'companies', 'allowedRoles', 'companyRoles'));
    }

    /**
     * Update the specified cloud user
     */
    public function update(Request $request, User $user)
    {
        // Ensure user is a cloud user
        if (!in_array($user->role, ['admin', 'manager', 'user'])) {
            abort(404, 'Cloud user not found.');
        }

        $currentUser = Auth::user();

        // Define allowed roles based on current user's role
        $allowedRoles = [];
        if ($currentUser->isMasterAdmin()) {
            $allowedRoles = ['admin', 'manager', 'user'];
        } elseif ($currentUser->isAdmin()) {
            // Company admin can only edit cloud users in their company
            if ($user->company_id != $currentUser->company_id) {
                abort(403, 'You can only edit cloud users from your own company.');
            }
            $allowedRoles = ['manager', 'user'];
        } else {
            abort(403, 'Unauthorized access to cloud user editing.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30|unique:users,phone,' . $user->id,
            'password' => 'nullable|string|min:6|confirmed',
            'company_id' => 'required|exists:companies,id',
            'role' => 'required|in:' . implode(',', $allowedRoles),
            'company_role_id' => 'nullable|exists:company_roles,id',
            'brand_access' => 'nullable|array',
            'brand_access.*' => 'exists:brands,id'
        ]);

        // Additional validation: ensure company_id matches current user's company (except for master admin)
        if (!$currentUser->isMasterAdmin() && $validated['company_id'] != $currentUser->company_id) {
            abort(403, 'You can only edit cloud users for your own company.');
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

        return redirect()->route('admin.cloud-users.show', $user)
                        ->with('success', 'Cloud user updated successfully!');
    }

    /**
     * Remove the specified cloud user
     */
    public function destroy(User $user)
    {
        // Ensure user is a cloud user
        if (!in_array($user->role, ['admin', 'manager', 'user'])) {
            abort(404, 'Cloud user not found.');
        }

        // Prevent deleting master admin
        if ($user->id === 1) {
            return redirect()->route('admin.cloud-users.index')
                           ->with('error', 'Cannot delete master admin user.');
        }

        $currentUser = Auth::user();

        // Check permissions
        if (!$currentUser->isMasterAdmin() && $user->company_id != $currentUser->company_id) {
            abort(403, 'You can only delete cloud users from your own company.');
        }

        $userName = $user->name;
        $user->delete();

        return redirect()->route('admin.cloud-users.index')
                        ->with('success', "Cloud user '{$userName}' deleted successfully!");
    }
}
