<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
    public function branchesIndex()
    {
        $branches = Branch::with(['company', 'brand', 'posDevices', 'users'])
                         ->paginate(15);

        $companies = Company::all();

        return view('admin.branches.index', compact('branches', 'companies'));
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
        ]);

        Branch::create($request->all());

        return redirect()->route('admin.branches.index')
                        ->with('success', 'Branch created successfully.');
    }

    public function branchesShow(Branch $branch)
    {
        $branch->load(['company', 'brand', 'posDevices', 'users']);
        return view('admin.branches.show', compact('branch'));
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
            'confirmation' => 'required|string|in:REMOVE_INVENTORY'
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
    public function usersIndex()
    {
        $users = User::with(['company', 'branch', 'companyRole'])
                    ->paginate(15);

        $companies = Company::all();

        return view('admin.users.index', compact('users', 'companies'));
    }

    public function usersCreate()
    {
        $companies = Company::all();
        $branches = Branch::all();
        $companyRoles = \App\Models\CompanyRole::where('is_active', true)->get();
        $allowedRoles = ['master_admin', 'admin', 'manager', 'user', 'pos_user', 'cashier'];

        return view('admin.users.create', compact('companies', 'branches', 'companyRoles', 'allowedRoles'));
    }

    public function usersStore(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'branch_id' => 'nullable|exists:branches,id',
            'company_role_id' => 'nullable|exists:company_roles,id',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'pin' => 'nullable|string|max:10',
            'role' => 'required|in:master_admin,admin,manager,user,pos_user,cashier',
        ]);

        User::create($request->all());

        return redirect()->route('admin.users.index')
                        ->with('success', 'User created successfully.');
    }

    public function usersShow(User $user)
    {
        $user->load(['company', 'branch', 'companyRole', 'cashierPrivileges']);
        return view('admin.users.show', compact('user'));
    }

    public function usersEdit(User $user)
    {
        $companies = Company::all();
        $branches = Branch::all();
        $companyRoles = \App\Models\CompanyRole::where('is_active', true)->get();
        $allowedRoles = ['master_admin', 'admin', 'manager', 'user', 'pos_user', 'cashier'];

        return view('admin.users.edit', compact('user', 'companies', 'branches', 'companyRoles', 'allowedRoles'));
    }

    public function usersUpdate(Request $request, User $user)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'branch_id' => 'nullable|exists:branches,id',
            'company_role_id' => 'nullable|exists:company_roles,id',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'pin' => 'nullable|string|max:10',
            'role' => 'required|in:master_admin,admin,manager,user,pos_user,cashier',
        ]);

        $user->update($request->all());

        return redirect()->route('admin.users.index')
                        ->with('success', 'User updated successfully.');
    }

    public function usersDestroy(User $user)
    {
        $user->delete();

        return redirect()->route('admin.users.index')
                        ->with('success', 'User deleted successfully.');
    }
}
?>