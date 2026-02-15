<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLocation;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryLocationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $locations = InventoryLocation::with('branch')
            ->when(!$user->isMasterAdmin(), function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            })
            ->when(!$user->isMasterAdmin() && $selectedBrandId, function($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->orderBy('name')
            ->paginate(20);
        return view('admin.inventory.locations.index', compact('locations'));
    }

    public function create()
    {
        $user = Auth::user();
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $branches = $user->isMasterAdmin()
            ? Branch::with('brand')->orderBy('name')->get()
            : Branch::where('company_id', $user->company_id)
                ->when($selectedBrandId, function($q) use ($selectedBrandId) {
                    $q->where('brand_id', $selectedBrandId);
                })
                ->with('brand')
                ->orderBy('name')
                ->get();

        return view('admin.inventory.locations.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);
        $branch = Branch::findOrFail($request->branch_id);
        $user = Auth::user();
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        if (!$user->isMasterAdmin() && $branch->company_id !== $user->company_id) {
            abort(403);
        }
        if (!$user->isMasterAdmin() && $selectedBrandId && (int)$branch->brand_id !== (int)$selectedBrandId) {
            abort(403);
        }

        $data = $request->only(['name','type','description','is_active']);
        $data['company_id'] = $branch->company_id;
        $data['brand_id'] = $branch->brand_id;
        $data['branch_id'] = $branch->id;
        InventoryLocation::create($data);
        return redirect()->route('admin.inventory-locations.index')->with('success','Location created');
    }

    public function edit(InventoryLocation $inventory_location)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && $inventory_location->company_id !== $user->company_id) {
            abort(403);
        }

        $location = $inventory_location;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $branches = $user->isMasterAdmin()
            ? Branch::with('brand')->orderBy('name')->get()
            : Branch::where('company_id', $user->company_id)
                ->when($selectedBrandId, function($q) use ($selectedBrandId) {
                    $q->where('brand_id', $selectedBrandId);
                })
                ->with('brand')
                ->orderBy('name')
                ->get();

        return view('admin.inventory.locations.create', compact('location', 'branches'));
    }

    public function update(Request $request, InventoryLocation $inventory_location)
    {
        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);
        $branch = Branch::findOrFail($request->branch_id);
        $user = Auth::user();
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        if (
            (!$user->isMasterAdmin() && $branch->company_id !== $user->company_id) ||
            (!$user->isMasterAdmin() && $inventory_location->company_id !== $user->company_id)
        ) {
            abort(403);
        }
        if (!$user->isMasterAdmin() && $selectedBrandId && (int)$branch->brand_id !== (int)$selectedBrandId) {
            abort(403);
        }

        $data = $request->only(['name','type','description','is_active']);
        $data['company_id'] = $branch->company_id;
        $data['brand_id'] = $branch->brand_id;
        $data['branch_id'] = $branch->id;
        $inventory_location->update($data);
        return redirect()->route('admin.inventory-locations.index')->with('success','Location updated');
    }

    public function destroy(InventoryLocation $inventory_location)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && $inventory_location->company_id !== $user->company_id) {
            abort(403);
        }

        $inventory_location->delete();
        return redirect()->route('admin.inventory-locations.index')->with('success','Location deleted');
    }
}
