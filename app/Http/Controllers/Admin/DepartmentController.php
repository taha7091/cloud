<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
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
            $branches = Branch::with(['brand', 'company'])
                ->orderBy('name')
                ->get();
        } else {
            $branchesQuery = Branch::with(['brand', 'company'])
                ->where('company_id', $user->company_id);

            if ($user->branch_id) {
                $branchesQuery->where('id', $user->branch_id);
            } elseif ($user->selected_brand_id) {
                $branchesQuery->where('brand_id', $user->selected_brand_id);
            }

            $branches = $branchesQuery
                ->orderBy('name')
                ->get();
        }

        $selectedBranch = $user->branch_id
            ? $branches->firstWhere('id', $user->branch_id)
            : null;

        return view('admin.departments.create', compact('branches', 'selectedBranch'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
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

        $branch = Branch::with('brand')->findOrFail($validated['branch_id']);

        // Check if user has access to this branch
        if (!$user->isMasterAdmin()) {
            if ((int) $branch->company_id !== (int) $user->company_id) {
                return redirect()->back()->with('error', 'You do not have access to this branch.');
            }

            if ($user->branch_id && (int) $validated['branch_id'] !== (int) $user->branch_id) {
                return redirect()->back()->with('error', 'You can only create departments for your assigned branch.');
            }

            if ($user->selected_brand_id && (int) $branch->brand_id !== (int) $user->selected_brand_id) {
                return redirect()->back()->with('error', 'You can only create departments for branches in your selected brand.');
            }
        }

        $validated['company_id'] = $branch->company_id;
        $validated['brand_id'] = $branch->brand_id;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['pos_order_type_enabled'] = $validated['pos_order_type_enabled'] ?? true;
        $validated['color'] = $validated['color'] ?? '#3b82f6';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['order_type_slug'] = $validated['order_type_slug'] ?? 'quick-service';
        unset($validated['branch_id']);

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
