<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Wastage;
use App\Models\WastageReason;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WastageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBranchId = $this->resolveSelectedBranchId($user, $selectedBrandId);

        $query = Wastage::with(['inventoryItem', 'location', 'wastageReason', 'user'])
            ->forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->whereHas('location', function ($locationQuery) use ($selectedBrandId) {
                    $locationQuery->where('brand_id', $selectedBrandId);
                });
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->whereHas('location', function ($locationQuery) use ($selectedBranchId) {
                    $locationQuery->where('branch_id', $selectedBranchId);
                });
            });

        // Apply filters
        if ($request->filled('item')) {
            $query->whereHas('inventoryItem', function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->item . '%')
                  ->orWhere('code', 'like', '%' . $request->item . '%');
            });
        }

        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        if ($request->filled('date_from')) {
            $query->where('wastage_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('wastage_date', '<=', $request->date_to);
        }

        $wastages = $query->orderBy('wastage_date', 'desc')
                          ->orderBy('id', 'desc')
                          ->paginate(15);

        $locations = InventoryLocation::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->active()
            ->get();

        return view('admin.wastage.index', compact('wastages', 'locations'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();
        $companyId = $user->company_id;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBranchId = $this->resolveSelectedBranchId($user, $selectedBrandId);

        $inventoryItems = InventoryItem::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $locations = InventoryLocation::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->active()
            ->get();
        $wastageReasons = WastageReason::forCompany($companyId)->active()->get();

        return view('admin.wastage.create', compact('inventoryItems', 'locations', 'wastageReasons'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'location_id' => 'required|exists:inventory_locations,id',
            'wastage_reason_id' => 'required|exists:wastage_reasons,id',
            'quantity' => 'required|numeric|min:0.0001',
            'wastage_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $companyId = $user->company_id;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBranchId = $this->resolveSelectedBranchId($user, $selectedBrandId);

        // Verify the inventory item belongs to the company
        $inventoryItem = InventoryItem::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->findOrFail($request->inventory_item_id);

        // Verify the location belongs to the company
        $location = InventoryLocation::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->findOrFail($request->location_id);

        // Verify the wastage reason belongs to the company
        $wastageReason = WastageReason::forCompany($companyId)
            ->findOrFail($request->wastage_reason_id);

        DB::transaction(function () use ($request, $companyId, $inventoryItem, $location, $selectedBrandId) {
            // Calculate cost per stock unit (convert from buying unit cost)
            // Example: Buy 1kg for $10, stock in grams, so 1kg = 1000g, cost per gram = 10/1000 = $0.01
            $buyingCost = $inventoryItem->cost_price ?? 0;
            $buyToStockFactor = $inventoryItem->buy_to_stock_factor ?? 1;
            $unitCost = $buyToStockFactor > 0 ? $buyingCost / $buyToStockFactor : 0;
            $totalCost = $request->quantity * $unitCost;

            Wastage::create([
                'company_id' => $companyId,
                'brand_id' => $location->brand_id ?: $inventoryItem->brand_id ?: $selectedBrandId,
                'user_id' => Auth::id(),
                'inventory_item_id' => $request->inventory_item_id,
                'location_id' => $request->location_id,
                'wastage_reason_id' => $request->wastage_reason_id,
                'quantity' => $request->quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'notes' => $request->notes,
                'wastage_date' => $request->wastage_date,
            ]);

            // Update inventory stock (reduce stock)
            $inventoryItem->decrement('current_stock', $request->quantity);
        });

        return redirect()->route('admin.wastage.index')
            ->with('success', 'Wastage record created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Wastage $wastage)
    {
        // Ensure the wastage belongs to the user's company
        if ($wastage->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $wastage->load(['inventoryItem', 'location', 'wastageReason', 'user']);

        return view('admin.wastage.show', compact('wastage'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Wastage $wastage)
    {
        // Ensure the wastage belongs to the user's company
        if ($wastage->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $user = Auth::user();
        $companyId = $user->company_id;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBranchId = $this->resolveSelectedBranchId($user, $selectedBrandId);

        $inventoryItems = InventoryItem::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $locations = InventoryLocation::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->active()
            ->get();
        $wastageReasons = WastageReason::forCompany($companyId)->active()->get();

        return view('admin.wastage.edit', compact('wastage', 'inventoryItems', 'locations', 'wastageReasons'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Wastage $wastage)
    {
        // Ensure the wastage belongs to the user's company
        if ($wastage->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'location_id' => 'required|exists:inventory_locations,id',
            'wastage_reason_id' => 'required|exists:wastage_reasons,id',
            'quantity' => 'required|numeric|min:0.0001',
            'wastage_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
        ]);

        $user = Auth::user();
        $companyId = $user->company_id;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBranchId = $this->resolveSelectedBranchId($user, $selectedBrandId);

        // Verify the inventory item belongs to the company
        $inventoryItem = InventoryItem::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->findOrFail($request->inventory_item_id);

        // Verify the location belongs to the company
        $location = InventoryLocation::forCompany($companyId)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($q) use ($selectedBranchId) {
                $q->where('branch_id', $selectedBranchId);
            })
            ->findOrFail($request->location_id);

        // Verify the wastage reason belongs to the company
        $wastageReason = WastageReason::forCompany($companyId)
            ->findOrFail($request->wastage_reason_id);

        DB::transaction(function () use ($request, $wastage, $inventoryItem, $location, $selectedBrandId) {
            $oldQuantity = $wastage->quantity;
            $newQuantity = $request->quantity;
            $quantityDifference = $newQuantity - $oldQuantity;

            // Calculate cost per stock unit (convert from buying unit cost)
            // Example: Buy 1kg for $10, stock in grams, so 1kg = 1000g, cost per gram = 10/1000 = $0.01
            $buyingCost = $inventoryItem->cost_price ?? 0;
            $buyToStockFactor = $inventoryItem->buy_to_stock_factor ?? 1;
            $unitCost = $buyToStockFactor > 0 ? $buyingCost / $buyToStockFactor : 0;
            $totalCost = $newQuantity * $unitCost;

            $wastage->update([
                'brand_id' => $location->brand_id ?: $inventoryItem->brand_id ?: $selectedBrandId,
                'inventory_item_id' => $request->inventory_item_id,
                'location_id' => $request->location_id,
                'wastage_reason_id' => $request->wastage_reason_id,
                'quantity' => $newQuantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'notes' => $request->notes,
                'wastage_date' => $request->wastage_date,
            ]);

            // Adjust inventory stock
            if ($quantityDifference > 0) {
                // Additional wastage - reduce stock more
                $inventoryItem->decrement('current_stock', $quantityDifference);
            } elseif ($quantityDifference < 0) {
                // Reduced wastage - increase stock back
                $inventoryItem->increment('current_stock', abs($quantityDifference));
            }
        });

        return redirect()->route('admin.wastage.index')
            ->with('success', 'Wastage record updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Wastage $wastage)
    {
        // Ensure the wastage belongs to the user's company
        if ($wastage->company_id !== Auth::user()->company_id) {
            abort(403);
        }

        DB::transaction(function () use ($wastage) {
            // Restore the stock
            $wastage->inventoryItem->increment('current_stock', $wastage->quantity);

            $wastage->delete();
        });

        return redirect()->route('admin.wastage.index')
            ->with('success', 'Wastage record deleted successfully.');
    }

    private function resolveSelectedBranchId($user, ?int $selectedBrandId): ?int
    {
        if (!$user->branch_id) {
            return null;
        }

        return Branch::query()
            ->where('id', $user->branch_id)
            ->where('company_id', $user->company_id)
            ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            })
            ->value('id');
    }
}
