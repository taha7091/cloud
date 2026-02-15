<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Department::with('company');

        if (!$user->isMasterAdmin()) {
            $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
            if ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            } else {
                $query->where('company_id', $user->company_id);
            }
        }

        if ($request->has('status') && $request->status !== '') {
            $query->where('is_active', $request->status);
        }

        $departments = $query->ordered()->paginate(20);

        return view('admin.departments.index', compact('departments'));
    }

    public function create()
    {
        $user = Auth::user();

        if ($user->isMasterAdmin()) {
            $brands = \App\Models\Brand::all();
        } else {
            $selectedBrandId = $user->selected_brand_id;
            if ($selectedBrandId) {
                $brands = \App\Models\Brand::where('id', $selectedBrandId)->get();
            } else {
                $brands = \App\Models\Brand::where('company_id', $user->company_id)->get();
            }
        }

        $selectedBrand = $user->selectedBrand;

        return view('admin.departments.create', compact('brands', 'selectedBrand'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_mode' => 'required|integer|min:1|max:4',
            'order_type_slug' => 'nullable|string|in:quick-service,table-management,delivery',
            'pos_order_type_enabled' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'icon' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:7',
            'sort_order' => 'nullable|integer',
        ]);

        // Check if user has access to this brand
        if (!$user->isMasterAdmin()) {
            $selectedBrandId = $user->selected_brand_id;
            if ($selectedBrandId && $validated['brand_id'] != $selectedBrandId) {
                return redirect()->back()->with('error', 'You can only create departments for your selected brand.');
            }
            $brand = \App\Models\Brand::find($validated['brand_id']);
            if (!$brand || $brand->company_id !== $user->company_id) {
                return redirect()->back()->with('error', 'You do not have access to this brand.');
            }
        }

        $validated['company_id'] = $user->company_id;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['pos_order_type_enabled'] = $validated['pos_order_type_enabled'] ?? true;
        $validated['color'] = $validated['color'] ?? '#3b82f6';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['order_type_slug'] = $validated['order_type_slug'] ?? 'quick-service';

        Department::create($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department created successfully.');
    }

    public function show(Department $department)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && $department->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        return view('admin.departments.show', compact('department'));
    }

    public function edit(Department $department)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin()) {
            $selectedBrandId = $user->selected_brand_id;
            if ($selectedBrandId && $department->brand_id != $selectedBrandId) {
                abort(403, 'You do not have access to this department.');
            }
            if ($department->company_id !== $user->company_id) {
                abort(403, 'Access denied.');
            }
        }

        return view('admin.departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && $department->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_mode' => 'required|integer|min:1|max:4',
            'pos_order_type_enabled' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'icon' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:7',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['pos_order_type_enabled'] = $request->has('pos_order_type_enabled');

        $department->update($validated);

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department updated successfully.');
    }

    public function destroy(Department $department)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin()) {
            $selectedBrandId = $user->selected_brand_id;
            if ($selectedBrandId && $department->brand_id != $selectedBrandId) {
                abort(403, 'You do not have access to this department.');
            }
            if ($department->company_id !== $user->company_id) {
                abort(403, 'Access denied.');
            }
        }

        $department->delete();

        return redirect()->route('admin.departments.index')
            ->with('success', 'Department deleted successfully.');
    }
}

