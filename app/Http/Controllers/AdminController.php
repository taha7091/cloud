<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\Company;
use App\Models\Brand;
use App\Models\User;
use App\Models\UserBranchAccess;
use App\Models\Branch;

class AdminController extends Controller
{
    public function __construct()
    {
        // Middleware is applied in routes/web.php
    }

    // Company Management
    public function companiesIndex()
    {
        $companies = Company::with(['brands', 'branches.posDevices', 'users'])
                           ->paginate(15);

        return view('admin.companies.index', compact('companies'));
    }

    public function companiesCreate()
    {
        return view('admin.companies.create');
    }

    public function companiesStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'license_key' => 'required|string|unique:companies',
            'license_expiry' => 'required|date',
            'pos_limit' => 'required|integer|min:1',
        ]);

        Company::create($request->all());

        return redirect()->route('admin.companies.index')
                        ->with('success', 'Company created successfully.');
    }

    public function companiesShow(Company $company)
    {
        $company->load(['brands', 'branches.posDevices', 'users']);
        return view('admin.companies.show', compact('company'));
    }

    public function companiesEdit(Company $company)
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function companiesUpdate(Request $request, Company $company)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'license_key' => 'required|string|unique:companies,license_key,' . $company->id,
            'license_expiry' => 'required|date',
            'pos_limit' => 'required|integer|min:1',
        ]);

        $company->update($request->all());

        return redirect()->route('admin.companies.index')
                        ->with('success', 'Company updated successfully.');
    }

    public function companiesDestroy(Company $company)
    {
        $company->delete();

        return redirect()->route('admin.companies.index')
                        ->with('success', 'Company deleted successfully.');
    }

    // Brand Management
    public function brandsIndex()
    {
        $brands = Brand::with(['company', 'branches', 'users'])
                      ->paginate(15);

        $companies = Company::all();

        return view('admin.brands.index', compact('brands', 'companies'));
    }

    public function brandsCreate()
    {
        if (!Auth::user()->canManageBrands()) {
            abort(403, 'Access denied. You do not have permission to manage brands.');
        }

        $companies = Company::all();
        return view('admin.brands.create', compact('companies'));
    }

    public function brandsStore(Request $request)
    {
        if (!Auth::user()->canManageBrands()) {
            abort(403, 'Access denied. You do not have permission to manage brands.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => 'required|exists:companies,id',
        ]);

        Brand::create($request->all());

        return redirect()->route('admin.brands.index')
                        ->with('success', 'Brand created successfully.');
    }

    public function brandsShow(Brand $brand)
    {
        $brand->load(['company', 'branches.posDevices', 'users', 'categories', 'products']);
        return view('admin.brands.show', compact('brand'));
    }

    public function brandsEdit(Brand $brand)
    {
        $companies = Company::all();
        return view('admin.brands.edit', compact('brand', 'companies'));
    }

    public function brandsUpdate(Request $request, Brand $brand)
    {
        if (!Auth::user()->canManageBrands()) {
            abort(403, 'Access denied. You do not have permission to manage brands.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => 'required|exists:companies,id',
        ]);

        $brand->update($request->all());

        return redirect()->route('admin.brands.index')
                        ->with('success', 'Brand updated successfully.');
    }

    public function brandsDestroy(Brand $brand)
    {
        $brand->delete();

        return redirect()->route('admin.brands.index')
                        ->with('success', 'Brand deleted successfully.');
    }

    // Branch Management
    public function branchesIndex(Request $request)
    {
        $branches = Branch::with(['company', 'brand', 'posDevices', 'users'])
                         ->when($request->filled('search'), function ($query) use ($request) {
                             $search = trim((string) $request->input('search'));

                             $query->where(function ($branchQuery) use ($search) {
                                 $branchQuery->where('name', 'like', "%{$search}%")
                                     ->orWhere('manager_name', 'like', "%{$search}%")
                                     ->orWhere('address', 'like', "%{$search}%")
                                     ->orWhere('phone', 'like', "%{$search}%")
                                     ->orWhere('email', 'like', "%{$search}%");
                             });
                         })
                         ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->input('company_id')))
                         ->when($request->filled('brand_id'), fn ($query) => $query->where('brand_id', $request->input('brand_id')))
                         ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
                         ->orderBy('name')
                         ->paginate(15);

        $companies = Company::all();

        $brands = $request->filled('company_id')
            ? Brand::where('company_id', $request->input('company_id'))->orderBy('name')->get()
            : collect();

        return view('admin.branches.index', compact('branches', 'companies', 'brands'));
    }

    public function branchesCreate()
    {
        $companies = Company::all();
        $brands = Brand::all();
        $selectedCompany = null;
        return view('admin.branches.create', compact('companies', 'brands', 'selectedCompany'));
    }

    public function branchesStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => 'required|exists:companies,id',
            'brand_id' => 'required|exists:brands,id',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'receipt_line_1' => 'nullable|string|max:255',
            'receipt_line_2' => 'nullable|string|max:255',
            'receipt_line_3' => 'nullable|string|max:255',
            'receipt_line_4' => 'nullable|string|max:255',
        ]);

        Branch::create($request->all());

        return redirect()->route('admin.branches.index')
                        ->with('success', 'Branch created successfully.');
    }

    public function branchesShow(Branch $branch)
    {
        $branch->load(['company', 'brand', 'posDevices', 'users', 'sales']);

        $stats = [
            'total_users' => $branch->users->count(),
            'total_pos_devices' => $branch->posDevices->count(),
            'active_pos_devices' => $branch->posDevices->where('is_active', true)->count(),
            'total_sales' => $branch->sales->count(),
        ];

        return view('admin.branches.show', compact('branch', 'stats'));
    }

    public function branchesEdit(Branch $branch)
    {
        $companies = Company::all();
        $brands = Brand::all();
        return view('admin.branches.edit', compact('branch', 'companies', 'brands'));
    }

    public function branchesUpdate(Request $request, Branch $branch)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => 'required|exists:companies,id',
            'brand_id' => 'required|exists:brands,id',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'receipt_line_1' => 'nullable|string|max:255',
            'receipt_line_2' => 'nullable|string|max:255',
            'receipt_line_3' => 'nullable|string|max:255',
            'receipt_line_4' => 'nullable|string|max:255',
        ]);

        $branch->update($request->all());

        return redirect()->route('admin.branches.index')
                        ->with('success', 'Branch updated successfully.');
    }

    public function branchesDestroy(Branch $branch)
    {
        $branch->delete();

        return redirect()->route('admin.branches.index')
                        ->with('success', 'Branch deleted successfully.');
    }

    public function resetCompanySales(Request $request, $companyId)
    {
        $request->validate([
            'confirmation' => 'required|string|in:DELETE',
            'branch_id' => 'nullable|exists:branches,id'
        ]);

        $company = Company::findOrFail($companyId);

        // If branch_id is provided, reset only for that branch
        if ($request->branch_id) {
            $branch = $company->branches()->findOrFail($request->branch_id);
            $branchIds = [$branch->id];
            $targetName = "branch \"{$branch->name}\"";
        } else {
            $branchIds = $company->branches->pluck('id');
            $targetName = "company \"{$company->name}\"";
        }

        // Delete all sales and related data
        $deletedSales = \App\Models\Sale::whereIn('branch_id', $branchIds)->count();
        $deletedSaleItems = \App\Models\SaleItem::whereHas('sale', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->count();
        $deletedPayments = \App\Models\Payment::whereHas('sale', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->count();

        \App\Models\Sale::whereIn('branch_id', $branchIds)->delete();
        \App\Models\SaleItem::whereHas('sale', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->delete();
        \App\Models\Payment::whereHas('sale', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->delete();

        return response()->json([
            'success' => true,
            'message' => "All sales data for {$targetName} has been permanently deleted.",
            'data' => [
                'deleted_sales' => $deletedSales,
                'deleted_sale_items' => $deletedSaleItems,
                'deleted_payments' => $deletedPayments
            ]
        ]);
    }

    public function removeInventoryTransactions(Request $request, $companyId)
    {
        $request->validate([
            'confirmation' => 'required|string|in:REMOVE_INVENTORY,REMOVE_INVENTORY_TRANSACTIONS'
        ]);

        $company = Company::findOrFail($companyId);

        // Delete inventory transactions
        $deletedPurchases = \App\Models\InventoryPurchase::where('company_id', $companyId)->count();
        $deletedAdjustments = \App\Models\InventoryAdjustment::where('company_id', $companyId)->count();
        $deletedWastages = \App\Models\Wastage::where('company_id', $companyId)->count();

        \App\Models\InventoryPurchase::where('company_id', $companyId)->delete();
        \App\Models\InventoryAdjustment::where('company_id', $companyId)->delete();
        \App\Models\Wastage::where('company_id', $companyId)->delete();

        return response()->json([
            'success' => true,
            'message' => 'All inventory transactions have been permanently deleted.',
            'data' => [
                'deleted_purchases' => $deletedPurchases,
                'deleted_adjustments' => $deletedAdjustments,
                'deleted_wastages' => $deletedWastages
            ]
        ]);
    }

    public function removeAllCompanyData(Request $request, $companyId)
    {
        $request->validate([
            'confirmation' => 'required|string|in:REMOVE_ALL_DATA'
        ]);

        $company = Company::findOrFail($companyId);
        $branchIds = $company->branches->pluck('id');

        // Count deletions
        $stats = [
            'sales' => \App\Models\Sale::whereIn('branch_id', $branchIds)->count(),
            'sale_items' => \App\Models\SaleItem::whereHas('sale', function($q) use ($branchIds) {
                $q->whereIn('branch_id', $branchIds);
            })->count(),
            'payments' => \App\Models\Payment::whereHas('sale', function($q) use ($branchIds) {
                $q->whereIn('branch_id', $branchIds);
            })->count(),
            'products' => \App\Models\Product::whereHas('brand', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })->count(),
            'users' => \App\Models\User::where('company_id', $companyId)->count(),
            'brands' => \App\Models\Brand::where('company_id', $companyId)->count(),
            'categories' => \App\Models\Category::whereHas('brand', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })->count(),
            'groups' => \App\Models\Group::whereHas('division.category.brand', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })->count(),
            'divisions' => \App\Models\Division::whereHas('category.brand', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })->count(),
            'branches' => \App\Models\Branch::where('company_id', $companyId)->count(),
            'pos_devices' => \App\Models\PosDevice::whereHas('branch', function($q) use ($branchIds) {
                $q->whereIn('branch_id', $branchIds);
            })->count(),
        ];

        // Delete in proper order (children first)
        \App\Models\SaleItem::whereHas('sale', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->delete();
        \App\Models\Payment::whereHas('sale', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->delete();
        \App\Models\Sale::whereIn('branch_id', $branchIds)->delete();

        \App\Models\PosDevice::whereHas('branch', function($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds);
        })->delete();
        \App\Models\Branch::where('company_id', $companyId)->delete();
        \App\Models\Brand::where('company_id', $companyId)->delete();
        \App\Models\Product::whereHas('brand', function($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->delete();
        \App\Models\User::where('company_id', $companyId)->delete();
        \App\Models\Category::whereHas('brand', function($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->delete();
        \App\Models\Group::whereHas('division.category.brand', function($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->delete();
        \App\Models\Division::whereHas('category.brand', function($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->delete();
        return response()->json([
            'success' => true,
            'message' => 'All company data has been permanently deleted.',
            'data' => [
                'deleted' => $stats
            ]
        ]);
    }

    /**
     * Add default data for a brand
     */
    public function addBrandDefaultData(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
        ]);

        $company = Company::findOrFail($request->company_id);

        // Create a default brand for the company if it doesn't exist
        $brand = Brand::where('company_id', $company->id)->first();

        if (!$brand) {
            $brand = Brand::create([
                'company_id' => $company->id,
                'name' => $company->name . ' Brand',
                'description' => 'Default brand for ' . $company->name,
            ]);
        }

        // Run default seeders for the brand
        $this->runDefaultSeeders($brand);

        return redirect()->route('admin.brands.index')
                        ->with('success', 'Default data has been added to the brand successfully.');
    }

    /**
     * Run default seeders
     */
    private function runDefaultSeeders(Brand $brand)
    {
        (new \Database\Seeders\InvCategorySeeder())
            ->setBrandId($brand->id)
            ->run();

        (new \Database\Seeders\InvDivisionSeeder())
            ->setBrandId($brand->id)
            ->run();

        (new \Database\Seeders\InvGroupSeeder())
            ->setBrandId($brand->id)
            ->run();

        (new \Database\Seeders\DiscountSeeder())->run();
        (new \Database\Seeders\DepartmentSeeder())->run();

        $this->createDefaultPOSUsers($brand);
    }

    /**
     * Create default POS users
     */
    private function createDefaultPOSUsers(Brand $brand)
    {
        User::updateOrCreate(
            [
                'company_id' => $brand->company_id,
                'email' => 'manager@' . strtolower(str_replace(' ', '', $brand->company->name)) . '.com'
            ],
            [
                'name' => 'Manager',
                'password' => '',
                'role' => 'manager',
                'pin' => '1111',
            ]
        );

        User::updateOrCreate(
            [
                'company_id' => $brand->company_id,
                'email' => 'cashier@' . strtolower(str_replace(' ', '', $brand->company->name)) . '.com'
            ],
            [
                'name' => 'Cashier',
                'password' => '',
                'role' => 'cashier',
                'pin' => '3333',
            ]
        );
    }

    // User Management
    public function usersIndex(Request $request)
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);

        $usersQuery = User::with(['company', 'branch', 'companyRole']);
        $companiesQuery = Company::query();

        if (!$authUser->isMasterAdmin()) {
            $usersQuery->where('company_id', $authUser->company_id)
                ->where('role', '!=', 'master_admin');
            $companiesQuery->where('id', $authUser->company_id);
        }

        if ($authUser->isManager()) {
            $usersQuery->whereNotIn('role', ['admin', 'master_admin', 'customer_support']);
        }

        $usersQuery
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->input('company_id')))
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->input('role')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));

                $query->where(function ($userQuery) use ($search) {
                    $userQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('pin', 'like', "%{$search}%");
                });
            })
            ->latest();

        $users = $usersQuery->paginate(15);
        $companies = $companiesQuery->get();

        return view('admin.users.index', compact('users', 'companies'));
    }

    public function usersCreate()
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);

        $companies = $authUser->isMasterAdmin()
            ? Company::all()
            : Company::where('id', $authUser->company_id)->get();

        $branches = $authUser->isMasterAdmin()
            ? Branch::all()
            : Branch::where('company_id', $authUser->company_id)->get();

        $companyRoles = \App\Models\CompanyRole::where('is_active', true)
            ->when(!$authUser->isMasterAdmin(), fn ($q) => $q->where('company_id', $authUser->company_id))
            ->get();

        $allowedRoles = $this->allowedManagedRoles($authUser);

        return view('admin.users.create', compact('companies', 'branches', 'companyRoles', 'allowedRoles'));
    }

    public function usersStore(Request $request)
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);

        $request->validate([
            'company_id' => [
                Rule::requiredIf(fn () => $request->input('role') !== 'customer_support'),
                'nullable',
                'exists:companies,id',
            ],
            'branch_id' => 'nullable|exists:branches,id',
            'company_role_id' => 'nullable|exists:company_roles,id',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'pin' => 'nullable|string|max:10',
            'role' => 'required|in:master_admin,admin,manager,customer_support,user,pos_user,cashier',
        ]);

        $data = $request->all();
        $this->assertRoleCanBeManaged($authUser, $data['role'] ?? null);

        if (!$authUser->isMasterAdmin()) {
            $data['company_id'] = $authUser->company_id;
            if (!empty($data['branch_id'])) {
                $branch = Branch::find($data['branch_id']);
                abort_unless($branch && $branch->company_id === $authUser->company_id, 403, 'Unauthorized branch assignment.');
            }
            if (!empty($data['company_role_id'])) {
                $companyRole = \App\Models\CompanyRole::find($data['company_role_id']);
                abort_unless($companyRole && $companyRole->company_id === $authUser->company_id, 403, 'Unauthorized company role assignment.');
            }
        }

        if (($data['role'] ?? null) === 'customer_support') {
            abort_unless($authUser->isMasterAdmin(), 403, 'Only the master admin can create customer support users.');
            $data['company_id'] = null;
            $data['branch_id'] = null;
            $data['company_role_id'] = null;
        }

        User::create($data);

        return redirect()->route('admin.users.index')
                        ->with('success', 'User created successfully.');
    }

    public function usersShow(User $user)
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);
        $this->authorizeManagedUserTarget($authUser, $user);

        $user->load(['company', 'branch', 'companyRole', 'cashierPrivileges']);
        return view('admin.users.show', compact('user'));
    }

    public function usersEdit(User $user)
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);
        $this->authorizeManagedUserTarget($authUser, $user);

        $companies = $authUser->isMasterAdmin()
            ? Company::all()
            : Company::where('id', $authUser->company_id)->get();

        $branches = $authUser->isMasterAdmin()
            ? Branch::all()
            : Branch::where('company_id', $authUser->company_id)->get();

        $companyRoles = \App\Models\CompanyRole::where('is_active', true)
            ->when(!$authUser->isMasterAdmin(), fn ($q) => $q->where('company_id', $authUser->company_id))
            ->get();

        $allowedRoles = $this->allowedManagedRoles($authUser);

        return view('admin.users.edit', compact('user', 'companies', 'branches', 'companyRoles', 'allowedRoles'));
    }

    public function usersUpdate(Request $request, User $user)
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);
        $this->authorizeManagedUserTarget($authUser, $user);

        $request->validate([
            'company_id' => [
                Rule::requiredIf(fn () => $request->input('role') !== 'customer_support'),
                'nullable',
                'exists:companies,id',
            ],
            'branch_id' => 'nullable|exists:branches,id',
            'company_role_id' => 'nullable|exists:company_roles,id',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'pin' => 'nullable|string|max:10',
            'role' => 'required|in:master_admin,admin,manager,customer_support,user,pos_user,cashier',
        ]);

        $data = $request->all();
        $this->assertRoleCanBeManaged($authUser, $data['role'] ?? null);

        if (($data['role'] ?? null) === 'customer_support') {
            abort_unless($authUser->isMasterAdmin(), 403, 'Only the master admin can assign the customer support role.');
            $data['company_id'] = null;
            $data['branch_id'] = null;
            $data['company_role_id'] = null;
        } else {
            if (!$authUser->isMasterAdmin()) {
                $data['company_id'] = $authUser->company_id;
            }

            if (!empty($data['branch_id'])) {
                $branch = Branch::find($data['branch_id']);
                abort_unless($branch && ($authUser->isMasterAdmin() || $branch->company_id === $authUser->company_id), 403, 'Unauthorized branch assignment.');
            }

            if (!empty($data['company_role_id'])) {
                $companyRole = \App\Models\CompanyRole::find($data['company_role_id']);
                abort_unless($companyRole && ($authUser->isMasterAdmin() || $companyRole->company_id === $authUser->company_id), 403, 'Unauthorized company role assignment.');
            }
        }

        $user->update($data);

        return redirect()->route('admin.users.index')
                        ->with('success', 'User updated successfully.');
    }

    public function usersDestroy(User $user)
    {
        $authUser = Auth::user();
        $this->authorizeUserManagementAccess($authUser);
        $this->authorizeManagedUserTarget($authUser, $user);

        $user->delete();

        return redirect()->route('admin.users.index')
                        ->with('success', 'User deleted successfully.');
    }

    private function authorizeUserManagementAccess(User $authUser): void
    {
        abort_unless(
            $authUser->isMasterAdmin() || $authUser->isAdmin() || $authUser->isManager(),
            403,
            'Access denied. User management privileges required.'
        );
    }

    private function authorizeManagedUserTarget(User $authUser, User $targetUser): void
    {
        if ($authUser->isMasterAdmin()) {
            return;
        }

        abort_if($targetUser->role === 'master_admin', 403, 'You cannot manage the master admin account.');
        abort_if($targetUser->company_id !== $authUser->company_id, 403, 'You can only manage users from your own company.');

        if ($authUser->isManager()) {
            abort_if(in_array($targetUser->role, ['admin', 'master_admin', 'customer_support'], true), 403, 'Managers cannot manage admin or support accounts.');
        }
    }

    private function allowedManagedRoles(User $authUser): array
    {
        if ($authUser->isMasterAdmin()) {
            return ['master_admin', 'admin', 'manager', 'customer_support', 'user', 'pos_user', 'cashier'];
        }

        if ($authUser->isAdmin()) {
            return ['manager', 'user', 'pos_user', 'cashier'];
        }

        return ['user', 'pos_user', 'cashier'];
    }

    private function assertRoleCanBeManaged(User $authUser, ?string $role): void
    {
        abort_unless(in_array($role, $this->allowedManagedRoles($authUser), true), 403, 'You are not allowed to assign that role.');
    }
}
?>
