<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Brand;

class BranchController extends Controller
{
    /**
     * Display a listing of branches (Master Admin only)
     */
    public function index(Request $request)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can manage branches.');
        }

        $query = Branch::with(['company', 'brand', 'posDevices', 'users', 'sales']);

        // Filter by company
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }

        // Filter by brand
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        // Search by name
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where('name', 'like', '%' . $searchTerm . '%');
        }

        $branches = $query->paginate(15);

        // Get companies and brands for filters
        $companies = Company::all();
        $brands = Brand::all();

        return view('admin.branches.index', compact('branches', 'companies', 'brands'));
    }

    /**
     * Show the form for creating a new branch (Master Admin only)
     */
    public function create(Request $request)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can create branches.');
        }

        $companies = Company::with('brands')->get();
        $selectedCompany = $request->get('company_id');

        return view('admin.branches.create', compact('companies', 'selectedCompany'));
    }

    /**
     * Store a newly created branch (Master Admin only)
     */
    public function store(Request $request)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can create branches.');
        }

        $companyId = $request->company_id;
        $company = Company::find($companyId);
        $brandRequired = $company && $company->brands->count() > 0 ? 'required' : 'nullable';

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => 'required|exists:companies,id',
            'brand_id' => $brandRequired . '|exists:brands,id',
            'pos_limit' => 'required|integer|min:1',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'receipt_line_1' => 'nullable|string|max:255',
            'receipt_line_2' => 'nullable|string|max:255',
            'receipt_line_3' => 'nullable|string|max:255',
            'receipt_line_4' => 'nullable|string|max:255',
            'manager_name' => 'nullable|string|max:255',
            'opening_hours' => 'nullable|string',
            'notes' => 'nullable|string'
        ]);

        // Ensure brand belongs to the selected company if provided
        if ($validated['brand_id']) {
            $brand = Brand::find($validated['brand_id']);
            if ($brand->company_id != $validated['company_id']) {
                return back()->withErrors(['brand_id' => 'Selected brand does not belong to the selected company.'])
                            ->withInput();
            }
        }

        $branch = Branch::create($validated);

        return redirect()->route('admin.branches.show', $branch)
                        ->with('success', 'Branch created successfully!');
    }

    /**
     * Display the specified branch (Master Admin only)
     */
    public function show(Branch $branch)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can view branch details.');
        }

        $branch->load(['company', 'brand', 'posDevices', 'users.branch', 'sales' => function($query) {
            $query->latest()->take(10);
        }]);

        // Get statistics
        $stats = [
            'total_users' => $branch->users->count(),
            'total_pos_devices' => $branch->posDevices->count(),
            'total_sales' => $branch->sales->count(),
            'total_sales_amount' => $branch->sales->sum('total_amount'),
            'active_pos_devices' => $branch->posDevices->where('is_active', true)->count(),
        ];

        return view('admin.branches.show', compact('branch', 'stats'));
    }

    /**
     * Show the form for editing the specified branch (Master Admin only)
     */
    public function edit(Branch $branch)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can edit branches.');
        }

        $companies = Company::with('brands')->get();

        return view('admin.branches.edit', compact('branch', 'companies'));
    }

    /**
     * Update the specified branch (Master Admin only)
     */
    public function update(Request $request, Branch $branch)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can update branches.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_id' => 'required|exists:companies,id',
            'brand_id' => 'required|exists:brands,id',
            'pos_limit' => 'required|integer|min:1',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email',
            'receipt_line_1' => 'nullable|string|max:255',
            'receipt_line_2' => 'nullable|string|max:255',
            'receipt_line_3' => 'nullable|string|max:255',
            'receipt_line_4' => 'nullable|string|max:255',
            'manager_name' => 'nullable|string|max:255',
            'opening_hours' => 'nullable|string',
            'notes' => 'nullable|string'
        ]);

        // Ensure brand belongs to the selected company if provided
        if ($validated['brand_id']) {
            $brand = Brand::find($validated['brand_id']);
            if ($brand->company_id != $validated['company_id']) {
                return back()->withErrors(['brand_id' => 'Selected brand does not belong to the selected company.'])
                            ->withInput();
            }
        }

        $branch->update($validated);

        return redirect()->route('admin.branches.show', $branch)
                        ->with('success', 'Branch updated successfully!');
    }

    /**
     * Remove the specified branch (Master Admin only)
     */
    public function destroy(Branch $branch)
    {
        // Only master admin can access this
        if (!Auth::user()->isMasterAdmin()) {
            abort(403, 'Access denied. Only master administrators can delete branches.');
        }

        // Check if branch has any data
        if ($branch->users()->count() > 0 || $branch->posDevices()->count() > 0 || $branch->sales()->count() > 0) {
            return redirect()->route('admin.branches.index')
                           ->with('error', 'Cannot delete branch with existing users, POS devices, or sales data.');
        }

        $branchName = $branch->name;
        $branch->delete();

        return redirect()->route('admin.branches.index')
                        ->with('success', "Branch '{$branchName}' deleted successfully!");
    }
}
