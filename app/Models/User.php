<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'company_id',
        'branch_id',
        'selected_brand_id',
        'role',
        'company_role_id',
        'support_permissions',
        'name',
        'email',
        'phone',
        'password',
        'pin',
        'theme_preference',
        'notifications_enabled',
        'email_notifications',
        'timezone',
        'date_format',
        'time_format',
        'language_preference',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'support_permissions' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function brandAccess()
    {
        return $this->hasMany(UserBrandAccess::class);
    }

    public function branchAccess()
    {
        return $this->hasMany(UserBranchAccess::class);
    }

    /**
     * Get user's currently selected brand
     */
    public function selectedBrand()
    {
        return $this->belongsTo(Brand::class, 'selected_brand_id');
    }

    /**
     * Set user's selected brand
     */
    public function setSelectedBrand($brandId)
    {
        $this->update(['selected_brand_id' => $brandId]);
    }

    public function companyRole()
    {
        return $this->belongsTo(CompanyRole::class);
    }

    /**
     * Get brands through company relationship
     */
    public function brands()
    {
        if ($this->isMasterAdmin()) {
            return Brand::query();
        }

        return $this->company ? $this->company->brands() : Brand::whereRaw('1 = 0');
    }

    /**
     * Check if user is a master admin.
     */
    public function isMasterAdmin()
    {
        return $this->role === 'master_admin';
    }

    /**
     * Check if user has admin role
     */
    public function isAdmin()
    {
        return in_array($this->role, ['admin', 'master_admin']);
    }

    /**
     * Check if user can manage companies (only master admin)
     */
    public function canManageCompanies()
    {
        return $this->isMasterAdmin();
    }

    /**
     * Check if user can manage brands for their company
     */
    public function canManageBrands()
    {
        return $this->isMasterAdmin() || $this->isAdmin();
    }

    /**
     * Check if user can manage branches for their company
     */
    public function canManageBranches()
    {
        return $this->isMasterAdmin() || $this->isAdmin();
    }

    /**
     * Check if user can manage products (admin, manager)
     */
    public function canManageProducts()
    {
        return in_array($this->role, ['admin', 'manager', 'master_admin']);
    }

    /**
     * Check if user can create/edit products (admin, manager)
     */
    public function canEditProducts()
    {
        return in_array($this->role, ['admin', 'manager', 'master_admin']);
    }

    /**
     * Check if user can view products (all roles)
     */
    public function canViewProducts()
    {
        return true; // All authenticated users can view products
    }

    /**
     * Check if user can manage POS layouts (admin, manager)
     */
    public function canManagePosLayouts()
    {
        return in_array($this->role, ['admin', 'manager', 'master_admin']);
    }

    /**
     * Check if user can access POS terminal (pos_user, admin, manager)
     */
    public function canAccessPOS()
    {
        return in_array($this->role, ['pos_user', 'admin', 'manager', 'master_admin']);
    }

    /**
     * Check if user is a company manager
     */
    public function isManager()
    {
        return $this->role === 'manager';
    }

    /**
     * Check if user is customer support.
     */
    public function isCustomerSupport()
    {
        return $this->role === 'customer_support';
    }

    /**
     * Default page permissions for customer support users.
     */
    public function getDefaultSupportPermissions(): array
    {
        return [
            'customer_calls' => true,
            'support_dashboard' => true,
            'companies' => false,
            'brands' => false,
            'branches' => false,
            'mac_management' => false,
            'change_requests' => false,
            'settings' => false,
        ];
    }

    /**
     * Return merged support permissions (defaults + stored values).
     */
    public function getEffectiveSupportPermissions(): array
    {
        $stored = is_array($this->support_permissions) ? $this->support_permissions : [];
        return array_merge($this->getDefaultSupportPermissions(), $stored);
    }

    /**
     * Check one customer support page permission.
     */
    public function hasSupportPermission(string $permission): bool
    {
        if ($this->isMasterAdmin()) {
            return true;
        }

        if (!$this->isCustomerSupport()) {
            return false;
        }

        $permissions = $this->getEffectiveSupportPermissions();
        return (bool) ($permissions[$permission] ?? false);
    }

    /**
     * Check if user is a regular employee
     */
    public function isEmployee()
    {
        return in_array($this->role, ['user', 'pos_user']);
    }

    /**
     * Get user's accessible companies (master admin sees all, others see only their own)
     */
    public function getAccessibleCompanies()
    {
        if ($this->isMasterAdmin()) {
            return Company::all();
        }

        return Company::where('id', $this->company_id)->get();
    }

    /**
     * Get user's accessible brands
     */
    public function getAccessibleBrands()
    {
        if ($this->isMasterAdmin()) {
            return Brand::all();
        }

        $query = Brand::where('company_id', $this->company_id);

        $explicitBrandIds = collect();
        $explicitBranchIds = collect();

        if (Schema::hasTable('user_brand_access')) {
            $explicitBrandIds = $this->brandAccess()->pluck('brand_id');
        }

        if (Schema::hasTable('user_branch_access')) {
            $explicitBranchIds = $this->branchAccess()->pluck('branch_id');
        }

        $allowedBrandIds = collect();

        if ($this->branch_id) {
            $assignedBranch = Branch::select('id', 'brand_id')->find($this->branch_id);
            if ($assignedBranch?->brand_id) {
                $allowedBrandIds->push((int) $assignedBranch->brand_id);
            }
        }

        if ($explicitBrandIds->isNotEmpty()) {
            $allowedBrandIds = $allowedBrandIds->merge($explicitBrandIds->map(fn ($id) => (int) $id));
        }

        if ($explicitBranchIds->isNotEmpty()) {
            $branchBrandIds = Branch::whereIn('id', $explicitBranchIds)
                ->whereNotNull('brand_id')
                ->pluck('brand_id');

            $allowedBrandIds = $allowedBrandIds->merge($branchBrandIds->map(fn ($id) => (int) $id));
        }

        $allowedBrandIds = $allowedBrandIds->filter()->unique()->values();

        if ($allowedBrandIds->isNotEmpty()) {
            return $query->whereIn('id', $allowedBrandIds)->get();
        }

        if ($this->isAdmin() || $this->isManager()) {
            return $query->get();
        }

        return $query->whereRaw('1 = 0')->get();
    }

    /**
     * Get user's accessible branches
     */
    public function getAccessibleBranches()
    {
        if ($this->isMasterAdmin()) {
            return Branch::all();
        }

        $query = Branch::where('company_id', $this->company_id);

        $explicitBrandIds = collect();
        $explicitBranchIds = collect();

        if (Schema::hasTable('user_brand_access')) {
            $explicitBrandIds = $this->brandAccess()->pluck('brand_id');
        }

        if (Schema::hasTable('user_branch_access')) {
            $explicitBranchIds = $this->branchAccess()->pluck('branch_id');
        }

        $allowedBranchIds = collect();

        if ($this->branch_id) {
            $allowedBranchIds->push((int) $this->branch_id);
        }

        if ($explicitBranchIds->isNotEmpty()) {
            $allowedBranchIds = $allowedBranchIds->merge($explicitBranchIds->map(fn ($id) => (int) $id));
        }

        $allowedBranchIds = $allowedBranchIds->filter()->unique()->values();

        if ($allowedBranchIds->isNotEmpty()) {
            return $query->whereIn('id', $allowedBranchIds)->get();
        }

        if ($explicitBrandIds->isNotEmpty()) {
            return $query->whereIn('brand_id', $explicitBrandIds)->get();
        }

        if ($this->isAdmin() || $this->isManager()) {
            return $query->get();
        }

        return $query->whereRaw('1 = 0')->get();
    }

    /**
     * Cashier privileges (when user is a cashier)
     */
    public function cashierPrivileges()
    {
        return $this->hasOne(CashierPrivilege::class, 'cashier_id');
    }

    /**
     * Managed cashiers (when user is a manager)
     */
    public function managedCashiers()
    {
        return $this->hasMany(CashierPrivilege::class, 'managed_by');
    }

    /**
     * Check if user has a specific privilege (for cashiers)
     */
    public function hasPrivilege($privilege)
    {
        // Master admin and admin have all privileges
        if ($this->isMasterAdmin() || $this->isAdmin()) {
            return true;
        }

        // Check company role privileges first
        if ($this->companyRole && $this->companyRole->privileges) {
            return $this->companyRole->privileges->hasPrivilege($privilege);
        }

        // Fallback to cashier privileges for backward compatibility
        if ($this->role === 'cashier') {
            $privileges = $this->cashierPrivileges;
            if (!$privileges) {
                return false; // No privileges set, deny access
            }
            return $privileges->$privilege ?? false;
        }

        // Default: deny access if no privileges defined
        return false;
    }

    /**
     * Check if user can access customer calls page.
     */
    public function canAccessCustomerCalls()
    {
        return $this->isMasterAdmin()
            || $this->isAdmin()
            || $this->hasSupportPermission('customer_calls')
            || $this->hasPrivilege('can_manage_customer_calls');
    }

    /**
     * Check if user can access customer calls dashboard.
     */
    public function canAccessCustomerCallDashboard()
    {
        return $this->isMasterAdmin()
            || $this->isAdmin()
            || $this->hasSupportPermission('support_dashboard')
            || $this->hasPrivilege('can_view_customer_call_dashboard')
            || $this->hasPrivilege('can_manage_customer_calls');
    }
}
