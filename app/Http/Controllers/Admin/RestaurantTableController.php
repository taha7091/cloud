<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RestaurantTableController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = RestaurantTable::with('branch.brand');
        
        if (!$user->isMasterAdmin()) {
            $query->whereHas('branch.brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }

        if ($request->has('branch_id') && $request->branch_id !== '') {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $tables = $query->ordered()->paginate(20);
        
        // Get branches for filter
        $branchQuery = Branch::with('brand');
        if (!$user->isMasterAdmin()) {
            $branchQuery->whereHas('brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }
        $branches = $branchQuery->get();

        return view('admin.restaurant-tables.index', compact('tables', 'branches'));
    }

    public function create()
    {
        $user = Auth::user();
        $branchQuery = Branch::with('brand');
        if (!$user->isMasterAdmin()) {
            $branchQuery->whereHas('brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }
        $branches = $branchQuery->get();

        return view('admin.restaurant-tables.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'table_number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
            'capacity' => 'required|integer|min:1',
            'location' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['status'] = 'available';
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        RestaurantTable::create($validated);

        return redirect()->route('admin.restaurant-tables.index')
            ->with('success', 'Table created successfully.');
    }

    public function edit(RestaurantTable $restaurantTable)
    {
        $user = Auth::user();
        $branchQuery = Branch::with('brand');
        if (!$user->isMasterAdmin()) {
            $branchQuery->whereHas('brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }
        $branches = $branchQuery->get();

        return view('admin.restaurant-tables.edit', compact('restaurantTable', 'branches'));
    }

    public function update(Request $request, RestaurantTable $restaurantTable)
    {
        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'table_number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
            'capacity' => 'required|integer|min:1',
            'location' => 'nullable|string|max:255',
            'status' => 'required|in:available,occupied,reserved,maintenance',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $restaurantTable->update($validated);

        return redirect()->route('admin.restaurant-tables.index')
            ->with('success', 'Table updated successfully.');
    }

    public function destroy(RestaurantTable $restaurantTable)
    {
        $restaurantTable->delete();

        return redirect()->route('admin.restaurant-tables.index')
            ->with('success', 'Table deleted successfully.');
    }
}

