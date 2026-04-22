<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\InvCategory;
use App\Models\InvDivision;
use App\Models\InvGroup;
use App\Models\InventoryAdjustment;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\Sale;
use App\Models\Wastage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id;
        $now = now();
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBrand = $user->selectedBrand;

        $branches = Branch::where('company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'currency']);

        $selectedBranchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $selectedBranchId = $branches->contains('id', $selectedBranchId) ? $selectedBranchId : null;

        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = (int) $request->input('month', $now->month);
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = $now->month;
        }

        $periodStart = now()->setDate($selectedYear, $selectedMonth, 1)->startOfMonth();
        $periodEnd = (clone $periodStart)->endOfMonth();
        $periodLabel = $periodStart->format('F Y');

        $availableCurrencies = $branches->pluck('currency')->filter()->unique()->values();
        if ($availableCurrencies->isEmpty()) {
            $availableCurrencies = collect(['USD']);
        }
        $selectedCurrency = $request->input('currency', $availableCurrencies->first());
        if (!$availableCurrencies->contains($selectedCurrency)) {
            $selectedCurrency = $availableCurrencies->first();
        }
        $selectedCurrencySymbol = $selectedCurrency === 'USD' ? '$' : ($selectedCurrency . ' ');

        $yearOptions = range((int) $now->year - 2, (int) $now->year + 1);
        $monthOptions = collect(range(1, 12))->mapWithKeys(function ($month) {
            return [$month => now()->copy()->month($month)->format('F')];
        })->toArray();

        $itemsQuery = InventoryItem::where('company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            });
        if ($selectedBranchId) {
            $itemsQuery->where('branch_id', $selectedBranchId);
        }

        $totalItems = (clone $itemsQuery)->count();
        $activeItems = (clone $itemsQuery)->where('is_active', true)->count();
        $lowStockItems = (clone $itemsQuery)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->where('current_stock', '>', 0)
            ->count();
        $outOfStockItems = (clone $itemsQuery)->where('current_stock', '<=', 0)->count();
        $totalInventoryValue = (clone $itemsQuery)
            ->selectRaw('SUM(current_stock * (cost_price / NULLIF(buy_to_stock_factor, 0))) as total_value')
            ->value('total_value') ?? 0;
        $expiryWarningCount = $lowStockItems + $outOfStockItems;

        $salesAmount = Sale::whereHas('branch', function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('id', $selectedBranchId);
                }
            })
            ->whereBetween('created_at', [$periodStart, $periodEnd])
            ->sum('total_amount');

        $purchaseAmount = DB::table('inventory_purchases as ip')
            ->join('inventory_purchase_items as ipi', 'ipi.inventory_purchase_id', '=', 'ip.id')
            ->join('inventory_items as ii', 'ii.id', '=', 'ipi.inventory_item_id')
            ->where('ip.company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('ii.brand_id', $selectedBrandId);
            })
            ->whereBetween('ip.invoice_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('ii.branch_id', $selectedBranchId);
            })
            ->sum('ipi.line_total');

        $wastageAmount = Wastage::query()
            ->join('inventory_items as ii', 'ii.id', '=', 'wastages.inventory_item_id')
            ->where('wastages.company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('ii.brand_id', $selectedBrandId);
            })
            ->whereBetween('wastages.wastage_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('ii.branch_id', $selectedBranchId);
            })
            ->sum('wastages.total_cost');

        $varianceAmount = InventoryAdjustment::query()
            ->join('inventory_items as ii', 'ii.id', '=', 'inventory_adjustments.inventory_item_id')
            ->where('inventory_adjustments.company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('ii.brand_id', $selectedBrandId);
            })
            ->whereBetween('inventory_adjustments.created_at', [$periodStart, $periodEnd])
            ->where(function ($query) {
                $query->whereNull('inventory_adjustments.reason')
                    ->orWhere('inventory_adjustments.reason', '!=', 'sale_deduction');
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('ii.branch_id', $selectedBranchId);
            })
            ->selectRaw('SUM(ABS(inventory_adjustments.adjustment_amount) * (ii.cost_price / NULLIF(ii.buy_to_stock_factor, 0))) as variance_value')
            ->value('variance_value') ?? 0;

        $stockByCategory = InvCategory::when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->whereHas('items', function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            })
            ->withCount(['items' => function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            }])
            ->get()
            ->map(function ($category) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                        $query->where('brand_id', $selectedBrandId);
                    })
                    ->where('inv_category_id', $category->id)
                    ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                        $query->where('branch_id', $selectedBranchId);
                    })
                    ->selectRaw('SUM(current_stock * (cost_price / NULLIF(buy_to_stock_factor, 0))) as total_value')
                    ->value('total_value') ?? 0;

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'items_count' => $category->items_count,
                    'total_value' => (float) $value,
                    'color' => $category->color ?? '#667eea',
                ];
            })->values();

        $stockByDivision = InvDivision::whereHas('items', function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            })
            ->withCount(['items' => function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            }])
            ->get()
            ->map(function ($division) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                        $query->where('brand_id', $selectedBrandId);
                    })
                    ->where('inv_division_id', $division->id)
                    ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                        $query->where('branch_id', $selectedBranchId);
                    })
                    ->selectRaw('SUM(current_stock * (cost_price / NULLIF(buy_to_stock_factor, 0))) as total_value')
                    ->value('total_value') ?? 0;

                return [
                    'name' => $division->name,
                    'items_count' => $division->items_count,
                    'total_value' => (float) $value,
                    'color' => $division->color ?? '#93c5fd',
                ];
            })->values();

        $stockByGroup = InvGroup::whereHas('items', function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            })
            ->withCount(['items' => function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            }])
            ->get()
            ->map(function ($group) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                        $query->where('brand_id', $selectedBrandId);
                    })
                    ->where('inv_group_id', $group->id)
                    ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                        $query->where('branch_id', $selectedBranchId);
                    })
                    ->selectRaw('SUM(current_stock * (cost_price / NULLIF(buy_to_stock_factor, 0))) as total_value')
                    ->value('total_value') ?? 0;

                return [
                    'name' => $group->name,
                    'items_count' => $group->items_count,
                    'total_value' => (float) $value,
                    'color' => $group->color ?? '#c7efc7',
                ];
            })->values();

        $stockByLocation = InventoryLocation::where('company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('branch_id', $selectedBranchId);
            })
            ->withCount(['items' => function ($query) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $query->where('company_id', $companyId);
                if ($selectedBrandId) {
                    $query->where('brand_id', $selectedBrandId);
                }
                if ($selectedBranchId) {
                    $query->where('branch_id', $selectedBranchId);
                }
            }])
            ->get()
            ->map(function ($location) use ($companyId, $selectedBrandId, $selectedBranchId) {
                $value = InventoryItem::where('company_id', $companyId)
                    ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                        $query->where('brand_id', $selectedBrandId);
                    })
                    ->where('location_id', $location->id)
                    ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                        $query->where('branch_id', $selectedBranchId);
                    })
                    ->selectRaw('SUM(current_stock * (cost_price / NULLIF(buy_to_stock_factor, 0))) as total_value')
                    ->value('total_value') ?? 0;

                return [
                    'name' => $location->name,
                    'items_count' => $location->items_count,
                    'total_value' => (float) $value,
                ];
            })->values();

        $recentAdjustments = InventoryAdjustment::where('company_id', $companyId)
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->where('created_at', '>=', now()->subDays(30))
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->whereHas('inventoryItem', function ($itemQuery) use ($selectedBranchId) {
                    $itemQuery->where('branch_id', $selectedBranchId);
                });
            })
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, SUM(ABS(adjustment_amount)) as total_adjusted')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $topItemsByValue = InventoryItem::where('company_id', $companyId)
            ->with(['stockUnit:id,name'])
            ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                $query->where('brand_id', $selectedBrandId);
            })
            ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                $query->where('branch_id', $selectedBranchId);
            })
            ->selectRaw('id, name, current_stock, cost_price, buy_to_stock_factor, stock_unit_id, location_id, (current_stock * (cost_price / NULLIF(buy_to_stock_factor, 0))) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        $lowStockList = (clone $itemsQuery)
            ->whereColumn('current_stock', '<=', 'minimum_stock')
            ->where('current_stock', '>', 0)
            ->orderBy('current_stock')
            ->limit(10)
            ->get(['id', 'name', 'current_stock', 'minimum_stock']);

        $outOfStockList = (clone $itemsQuery)
            ->with(['location:id,name'])
            ->where('current_stock', '<=', 0)
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'location_id', 'current_stock']);

        $categoryPerformance = $stockByCategory->map(function ($category) use ($companyId, $selectedBrandId, $selectedBranchId, $periodStart, $periodEnd) {
            $sales = DB::table('inventory_adjustments as ia')
                ->join('inventory_items as ii', 'ii.id', '=', 'ia.inventory_item_id')
                ->where('ia.company_id', $companyId)
                ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                    $query->where('ii.brand_id', $selectedBrandId);
                })
                ->where('ii.inv_category_id', $category['id'])
                ->whereBetween('ia.created_at', [$periodStart, $periodEnd])
                ->where('ia.reason', 'sale_deduction')
                ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                    $query->where('ii.branch_id', $selectedBranchId);
                })
                ->selectRaw('SUM(ABS(ia.adjustment_amount) * (ii.cost_price / NULLIF(ii.buy_to_stock_factor, 0))) as total_value')
                ->value('total_value') ?? 0;

            $purchase = DB::table('inventory_purchases as ip')
                ->join('inventory_purchase_items as ipi', 'ipi.inventory_purchase_id', '=', 'ip.id')
                ->join('inventory_items as ii', 'ii.id', '=', 'ipi.inventory_item_id')
                ->where('ip.company_id', $companyId)
                ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                    $query->where('ii.brand_id', $selectedBrandId);
                })
                ->where('ii.inv_category_id', $category['id'])
                ->whereBetween('ip.invoice_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                    $query->where('ii.branch_id', $selectedBranchId);
                })
                ->sum('ipi.line_total');

            $wastage = DB::table('wastages as w')
                ->join('inventory_items as ii', 'ii.id', '=', 'w.inventory_item_id')
                ->where('w.company_id', $companyId)
                ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                    $query->where('ii.brand_id', $selectedBrandId);
                })
                ->where('ii.inv_category_id', $category['id'])
                ->whereBetween('w.wastage_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                    $query->where('ii.branch_id', $selectedBranchId);
                })
                ->sum('w.total_cost');

            $variance = DB::table('inventory_adjustments as ia')
                ->join('inventory_items as ii', 'ii.id', '=', 'ia.inventory_item_id')
                ->where('ia.company_id', $companyId)
                ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                    $query->where('ii.brand_id', $selectedBrandId);
                })
                ->where('ii.inv_category_id', $category['id'])
                ->whereBetween('ia.created_at', [$periodStart, $periodEnd])
                ->where(function ($query) {
                    $query->whereNull('ia.reason')
                        ->orWhere('ia.reason', '!=', 'sale_deduction');
                })
                ->when($selectedBranchId, function ($query) use ($selectedBranchId) {
                    $query->where('ii.branch_id', $selectedBranchId);
                })
                ->selectRaw('SUM(ABS(ia.adjustment_amount) * (ii.cost_price / NULLIF(ii.buy_to_stock_factor, 0))) as total_value')
                ->value('total_value') ?? 0;

            return [
                'id' => $category['id'],
                'name' => $category['name'],
                'sales' => (float) $sales,
                'purchase' => (float) $purchase,
                'wastage' => (float) $wastage,
                'variance' => (float) $variance,
            ];
        })->values();

        $categoryChartLabels = $categoryPerformance->pluck('name')->all();
        $categorySalesValues = $categoryPerformance->pluck('sales')->all();
        $categoryPurchaseValues = $categoryPerformance->pluck('purchase')->all();
        $categoryWastageValues = $categoryPerformance->pluck('wastage')->all();

        $topPurchaseCategories = $categoryPerformance->sortByDesc('purchase')->take(3)->values();
        $branchScope = $selectedBranchId
            ? $branches->where('id', $selectedBranchId)->values()
            : $branches->values();

        $branchPurchaseMatrix = [];
        foreach ($branchScope as $branch) {
            $branchPurchaseMatrix[$branch->name] = [];
            foreach ($topPurchaseCategories as $category) {
                $branchPurchaseMatrix[$branch->name][$category['name']] = (float) DB::table('inventory_purchases as ip')
                    ->join('inventory_purchase_items as ipi', 'ipi.inventory_purchase_id', '=', 'ip.id')
                    ->join('inventory_items as ii', 'ii.id', '=', 'ipi.inventory_item_id')
                    ->where('ip.company_id', $companyId)
                    ->when($selectedBrandId, function ($query) use ($selectedBrandId) {
                        $query->where('ii.brand_id', $selectedBrandId);
                    })
                    ->where('ii.branch_id', $branch->id)
                    ->where('ii.inv_category_id', $category['id'])
                    ->whereBetween('ip.invoice_date', [$periodStart->toDateString(), $periodEnd->toDateString()])
                    ->sum('ipi.line_total');
            }
        }

        $purchasePalette = ['#c7efc7', '#9bd1f5', '#ffd49a', '#f79a8e'];
        $purchaseChartDatasets = $topPurchaseCategories->values()->map(function ($category, $index) use ($branchPurchaseMatrix, $purchasePalette) {
            return [
                'label' => $category['name'],
                'data' => collect($branchPurchaseMatrix)->map(function ($values) use ($category) {
                    return $values[$category['name']] ?? 0;
                })->values()->all(),
                'borderColor' => $purchasePalette[$index % count($purchasePalette)],
                'backgroundColor' => 'rgba(0, 0, 0, 0)',
                'tension' => 0.25,
            ];
        })->all();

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
            'salesAmount',
            'purchaseAmount',
            'wastageAmount',
            'varianceAmount',
            'branches',
            'selectedBranchId',
            'selectedYear',
            'selectedMonth',
            'selectedCurrency',
            'selectedCurrencySymbol',
            'selectedBrand',
            'availableCurrencies',
            'yearOptions',
            'monthOptions',
            'periodLabel',
            'expiryWarningCount',
            'stockByCategory',
            'stockByDivision',
            'stockByGroup',
            'stockByLocation',
            'topItemsByValue',
            'divisionLabels',
            'divisionValues',
            'groupLabels',
            'groupValues',
            'locationLabels',
            'locationValues',
            'adjustmentDates',
            'adjustmentValues',
            'lowStockList',
            'outOfStockList',
            'categoryPerformance',
            'categoryChartLabels',
            'categorySalesValues',
            'categoryPurchaseValues',
            'categoryWastageValues',
            'topPurchaseCategories',
            'branchPurchaseMatrix',
            'purchaseChartDatasets'
        ));
    }
}
