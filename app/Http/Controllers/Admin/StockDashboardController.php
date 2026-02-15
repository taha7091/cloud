<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvCategory;
use App\Models\InvDivision;
use App\Models\InvGroup;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryAdjustment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id;

        // Base query for inventory items
        $itemsQuery = InventoryItem::where('company_id', $companyId);

        // Summary Statistics
        $totalItems = (clone $itemsQuery)->count();
        $activeItems = (clone $itemsQuery)->where('is_active', true)->count();
        $lowStockItems = (clone $itemsQuery)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->where('current_stock', '>', 0)
            ->count();
        $outOfStockItems = (clone $itemsQuery)->where('current_stock', '<=', 0)->count();
        $totalInventoryValue = (clone $itemsQuery)
            ->selectRaw('SUM(current_stock * (cost_price / buy_to_stock_factor)) as total_value')
            ->first()->total_value ?? 0;

        // Stock by Category
        $stockByCategory = InvCategory::whereHas('items', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->withCount(['items' => function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            }])
            ->get()
            ->map(function($category) use ($companyId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->where('inv_category_id', $category->id)
                    ->selectRaw('SUM(current_stock * (cost_price / buy_to_stock_factor)) as total_value')
                    ->first()->total_value ?? 0;

                return [
                    'name' => $category->name,
                    'items_count' => $category->items_count,
                    'total_value' => $value,
                    'color' => $category->color ?? '#667eea',
                ];
            });

        // Stock by Division
        $stockByDivision = InvDivision::whereHas('items', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->withCount(['items' => function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            }])
            ->get()
            ->map(function($division) use ($companyId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->where('inv_division_id', $division->id)
                    ->selectRaw('SUM(current_stock * (cost_price / buy_to_stock_factor)) as total_value')
                    ->first()->total_value ?? 0;

                return [
                    'name' => $division->name,
                    'items_count' => $division->items_count,
                    'total_value' => $value,
                    'color' => $division->color ?? '#f093fb',
                ];
            });

        // Stock by Group
        $stockByGroup = InvGroup::whereHas('items', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->withCount(['items' => function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            }])
            ->get()
            ->map(function($group) use ($companyId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->where('inv_group_id', $group->id)
                    ->selectRaw('SUM(current_stock * (cost_price / buy_to_stock_factor)) as total_value')
                    ->first()->total_value ?? 0;

                return [
                    'name' => $group->name,
                    'items_count' => $group->items_count,
                    'total_value' => $value,
                    'color' => $group->color ?? '#43e97b',
                ];
            });

        // Stock by Location
        $stockByLocation = InventoryLocation::where('company_id', $companyId)
            ->withCount(['items' => function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            }])
            ->get()
            ->map(function($location) use ($companyId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->where('location_id', $location->id)
                    ->selectRaw('SUM(current_stock * (cost_price / buy_to_stock_factor)) as total_value')
                    ->first()->total_value ?? 0;

                return [
                    'name' => $location->name,
                    'items_count' => $location->items_count,
                    'total_value' => $value,
                ];
            });

        // Recent Adjustments (Last 30 days)
        $recentAdjustments = InventoryAdjustment::where('company_id', $companyId)
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(ABS(adjustment_amount)) as total_adjusted')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->limit(30)
            ->get();

        // Top Items by Value
        $topItemsByValue = InventoryItem::where('company_id', $companyId)
            ->with(['stockUnit:id,name'])
            ->selectRaw('id, name, current_stock, cost_price, buy_to_stock_factor, stock_unit_id, (current_stock * (cost_price / buy_to_stock_factor)) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        // Prepare data for charts
        $categoryLabels = $stockByCategory->pluck('name')->toArray();
        $categoryValues = $stockByCategory->pluck('total_value')->toArray();

        $divisionLabels = $stockByDivision->pluck('name')->toArray();
        $divisionValues = $stockByDivision->pluck('total_value')->toArray();

        $groupLabels = $stockByGroup->pluck('name')->toArray();
        $groupValues = $stockByGroup->pluck('items_count')->toArray();

        $locationLabels = $stockByLocation->pluck('name')->toArray();
        $locationValues = $stockByLocation->pluck('total_value')->toArray();

        $adjustmentDates = $recentAdjustments->pluck('date')->toArray();
        $adjustmentValues = $recentAdjustments->pluck('count')->toArray();

        return view('admin.inventory.dashboard', compact(
            'totalItems',
            'activeItems',
            'lowStockItems',
            'outOfStockItems',
            'totalInventoryValue',
            'stockByCategory',
            'stockByDivision',
            'stockByGroup',
            'stockByLocation',
            'recentAdjustments',
            'topItemsByValue',
            'categoryLabels',
            'categoryValues',
            'divisionLabels',
            'divisionValues',
            'groupLabels',
            'groupValues',
            'locationLabels',
            'locationValues',
            'adjustmentDates',
            'adjustmentValues'
        ));
    }
}

