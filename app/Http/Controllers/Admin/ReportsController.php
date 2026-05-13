<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Division;
use App\Models\Group;
use App\Models\InventoryItem;
use App\Models\InventoryLocation;
use App\Models\InventoryPurchase;
use App\Models\InventoryPurchaseItem;
use App\Models\InventoryAdjustment;
use App\Models\InvCategory;
use App\Models\InvDivision;
use App\Models\InvGroup;
use App\Models\Supplier;
use App\Models\Wastage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator;

use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\InventoryExport;
use App\Traits\HasCompanyCurrencies;

class ReportsController extends Controller
{
    use HasCompanyCurrencies;

public function cloudReports(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id ?? null;
        $isMasterAdmin = method_exists($user, 'isMasterAdmin') ? $user->isMasterAdmin() : false;

        $report = $request->get('report', 'daily_sales');
        $branchId = $request->get('branch_id');
        $dateRange = $request->get('date_range', 'eod_date');
        
        // Handle date range selection
        if (in_array($dateRange, ['today', 'eod_date', 'yesterday', 'last_week', 'last_month', 'this_month', 
            '1st_quarter', '2nd_quarter', '3rd_quarter', '4th_quarter', 'this_year', 'last_year'])) {
            $dates = $this->getDateRange($dateRange, $request);
            $startDate = $dates['start'];
            $endDate = $dates['end'];
        } else {
            // Custom date range (or default)
            $startDate = $request->get('start_date')
                ? Carbon::parse($request->get('start_date'))->startOfDay()
                : Carbon::now()->startOfDay();
            $endDate = $request->get('end_date')
                ? Carbon::parse($request->get('end_date'))->endOfDay()
                : Carbon::now()->endOfDay();
        }

        $branches = Branch::query()
            ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $baseSales = Sale::query()
            ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
            ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
            ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
            ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate]);

        $tableData = collect();
        $summary = [];
        $saleDateExpr = 'COALESCE(sales.sale_date, sales.created_at)';
        $stockExpr = Schema::hasColumn('products', 'stock_quantity')
            ? 'COALESCE(products.stock_quantity, products.stock, 0)'
            : 'COALESCE(products.stock, 0)';

        switch ($report) {
            case 'weekly_sales':
                $tableData = $baseSales->clone()
                    ->select(
                        DB::raw('YEARWEEK('.$saleDateExpr.', 1) as week_key'),
                        DB::raw('MIN(DATE('.$saleDateExpr.')) as week_start'),
                        DB::raw('MAX(DATE('.$saleDateExpr.')) as week_end'),
                        DB::raw('COUNT(DISTINCT sales.id) as orders'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as revenue'),
                        DB::raw('COALESCE(SUM(sales.tax_amount), 0) as tax'),
                        DB::raw('COALESCE(SUM(sales.total_amount - sales.tax_amount), 0) as net_sales')
                    )
                    ->groupBy(DB::raw('YEARWEEK('.$saleDateExpr.', 1)'))
                    ->orderBy('week_key')
                    ->get();

                $weeklyItems = DB::table('sales')
                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw($saleDateExpr), [$startDate, $endDate])
                    ->select(
                        DB::raw('YEARWEEK('.$saleDateExpr.', 1) as week_key'),
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as items_sold')
                    )
                    ->groupBy(DB::raw('YEARWEEK('.$saleDateExpr.', 1)'))
                    ->pluck('items_sold', 'week_key');

                $tableData = $tableData->map(function ($row) use ($weeklyItems) {
                    $weekKey = (string) $row->week_key;
                    $row->week = $row->week_start.' - '.$row->week_end;
                    $row->items_sold = (float) ($weeklyItems[$weekKey] ?? 0);
                    unset($row->week_key, $row->week_start, $row->week_end);
                    return $row;
                })->values();
                break;

            case 'monthly_sales':
                $tableData = $baseSales->clone()
                    ->select(
                        DB::raw('DATE_FORMAT('.$saleDateExpr.', "%Y-%m") as month_key'),
                        DB::raw('DATE_FORMAT('.$saleDateExpr.', "%b %Y") as month'),
                        DB::raw('COUNT(DISTINCT sales.id) as orders'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as revenue'),
                        DB::raw('COALESCE(SUM(sales.tax_amount), 0) as tax'),
                        DB::raw('COALESCE(SUM(sales.discount_amount), 0) as discounts'),
                        DB::raw('COALESCE(SUM(sales.total_amount - sales.tax_amount - sales.discount_amount), 0) as net_revenue')
                    )
                    ->groupBy(DB::raw('DATE_FORMAT('.$saleDateExpr.', "%Y-%m")'), DB::raw('DATE_FORMAT('.$saleDateExpr.', "%b %Y")'))
                    ->orderBy('month_key')
                    ->get()
                    ->map(function ($row) {
                        unset($row->month_key);
                        return $row;
                    })
                    ->values();
                break;

            case 'sales_growth':
                $monthlyTotals = $baseSales->clone()
                    ->select(
                        DB::raw('DATE_FORMAT('.$saleDateExpr.', "%Y-%m") as month_key'),
                        DB::raw('DATE_FORMAT('.$saleDateExpr.', "%b %Y") as period'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as sales')
                    )
                    ->groupBy(DB::raw('DATE_FORMAT('.$saleDateExpr.', "%Y-%m")'), DB::raw('DATE_FORMAT('.$saleDateExpr.', "%b %Y")'))
                    ->orderBy('month_key')
                    ->get()
                    ->values();

                $tableData = $monthlyTotals->values()->map(function ($row, $index) use ($monthlyTotals) {
                    $previousSales = $index > 0 ? (float) $monthlyTotals[$index - 1]->sales : 0.0;
                    $currentSales = (float) $row->sales;
                    $growthPercent = $previousSales > 0
                        ? (($currentSales - $previousSales) / $previousSales) * 100
                        : ($currentSales > 0 ? 100 : 0);

                    return (object) [
                        'period' => $row->period,
                        'sales' => $currentSales,
                        'previous_sales' => $previousSales,
                        'growth_percent' => round($growthPercent, 2),
                    ];
                });
                break;

            case 'sales_by_item':
                $tableData = DB::table('sales')
                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->leftJoin('groups', 'products.group_id', '=', 'groups.id')
                    ->leftJoin('divisions', 'groups.division_id', '=', 'divisions.id')
                    ->leftJoin('categories', 'divisions.category_id', '=', 'categories.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate])
                    ->select(
                        'products.id as product_id',
                        'products.name as product_name',
                        DB::raw('COALESCE(categories.name, "Uncategorized") as category_name'),
                        DB::raw('SUM(sale_items.quantity) as quantity_sold'),
                        DB::raw('AVG(sale_items.unit_price) as unit_price'),
                        DB::raw('SUM(sale_items.total_price) as total_sales')
                    )
                    ->groupBy('products.id', 'products.name', 'category_name')
                    ->orderByDesc('total_sales')
                    ->get();
                break;

            case 'sales_by_category':
                $tableData = DB::table('sales')
                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->leftJoin('groups', 'products.group_id', '=', 'groups.id')
                    ->leftJoin('divisions', 'groups.division_id', '=', 'divisions.id')
                    ->leftJoin('categories', 'divisions.category_id', '=', 'categories.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate])
                    ->select(
                        DB::raw('COALESCE(categories.name, "Uncategorized") as category_name'),
                        DB::raw('SUM(sale_items.quantity) as items_sold'),
                        DB::raw('SUM(sale_items.total_price) as total_revenue')
                    )
                    ->groupBy('category_name')
                    ->orderByDesc('total_revenue')
                    ->get();
                break;

            case 'tax_summary':
                $tableData = $baseSales->clone()
                    ->select(
                        DB::raw('DATE(COALESCE(sales.sale_date, sales.created_at)) as report_date'),
                        DB::raw('COALESCE(sales.pos_receipt_number, sales.sale_number) as invoice_no'),
                        DB::raw('sales.pos_receipt_number as pos_receipt'),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.subtotal, 0)) ELSE COALESCE(sales.subtotal, 0) END as subtotal"),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.tax_amount, 0)) ELSE COALESCE(sales.tax_amount, 0) END as tax_amount"),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.total_amount, 0)) ELSE COALESCE(sales.total_amount, 0) END as total_amount")
                    )
                    ->orderBy('report_date')
                    ->get();

                $totalSales = $baseSales->clone()
                    ->selectRaw("COALESCE(SUM(CASE WHEN sales.payment_status = 'refunded' THEN -ABS(sales.total_amount) ELSE sales.total_amount END), 0) as total_sales")
                    ->value('total_sales');
                $totalTax = $baseSales->clone()
                    ->selectRaw("COALESCE(SUM(CASE WHEN sales.payment_status = 'refunded' THEN -ABS(sales.tax_amount) ELSE sales.tax_amount END), 0) as total_tax")
                    ->value('total_tax');
                $summary = [
                    'total_sales' => $totalSales,
                    'total_tax_collected' => $totalTax,
                    'net_revenue' => $totalSales - $totalTax,
                ];
                break;

            case 'sales_by_branch':
                $tableData = $baseSales->clone()
                    ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->select(
                        'branches.name as branch_name',
                        DB::raw('COUNT(DISTINCT sales.id) as total_orders'),
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as items_sold'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as revenue')
                    )
                    ->groupBy('branches.id', 'branches.name')
                    ->orderByDesc('revenue')
                    ->get();
                break;

            case 'cashier_sales':
                $tableData = $baseSales->clone()
                    ->leftJoin('users', 'sales.user_id', '=', 'users.id')
                    ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->select(
                        DB::raw('COALESCE(users.name, "Unknown") as cashier_name'),
                        DB::raw('COUNT(DISTINCT sales.id) as orders'),
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as items_sold'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as total_sales')
                    )
                    ->groupBy('users.id', 'users.name')
                    ->orderByDesc('total_sales')
                    ->get();
                break;

            case 'hourly_sales':
                $tableData = $baseSales->clone()
                    ->select(
                        DB::raw('HOUR(COALESCE(sales.sale_date, sales.created_at)) as sale_hour'),
                        DB::raw('COUNT(*) as orders'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as revenue')
                    )
                    ->groupBy('sale_hour')
                    ->orderBy('sale_hour')
                    ->get();
                break;

            case 'payment_method':
                $paymentMethodExpr = 'COALESCE(payments.method, COALESCE(sales.payment_method, "cash"))';
                $tableData = $baseSales->clone()
                    ->leftJoin('payments', 'sales.id', '=', 'payments.sale_id')
                    ->select(
                        DB::raw($paymentMethodExpr.' as payment_method'),
                        DB::raw('COUNT(DISTINCT sales.id) as transactions'),
                        DB::raw('COALESCE(SUM(payments.amount), SUM(sales.total_amount)) as total_amount')
                    )
                    ->groupBy(DB::raw($paymentMethodExpr))
                    ->orderByDesc('total_amount')
                    ->get();
                break;

            case 'top_products':
                $tableData = DB::table('sales')
                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate])
                    ->select(
                        'products.name as product_name',
                        DB::raw('SUM(sale_items.quantity) as quantity_sold'),
                        DB::raw('SUM(sale_items.total_price) as revenue')
                    )
                    ->groupBy('products.id', 'products.name')
                    ->orderByDesc('quantity_sold')
                    ->limit(20)
                    ->get()
                    ->values();
                break;

            case 'product_profit':
                $productProfitRows = DB::table('sales')
                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw($saleDateExpr), [$startDate, $endDate])
                    ->select(
                        'products.id as product_id',
                        'products.name as product',
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as qty_sold'),
                        DB::raw('COALESCE(AVG(sale_items.unit_price), 0) as price'),
                        DB::raw('COALESCE(SUM(sale_items.total_price), 0) as revenue')
                    )
                    ->groupBy('products.id', 'products.name')
                    ->get();

                $products = Product::with('recipeItems.inventoryItem')
                    ->whereIn('id', $productProfitRows->pluck('product_id'))
                    ->get()
                    ->keyBy('id');

                $tableData = $productProfitRows->map(function ($row) use ($products) {
                    $product = $products->get($row->product_id);
                    $qtySold = (float) $row->qty_sold;
                    $unitCost = (float) ($product?->cost_price ?? 0);
                    $totalCost = $qtySold * $unitCost;
                    $profit = (float) $row->revenue - ($qtySold * $unitCost);

                    return (object) [
                        'product' => $row->product,
                        'qty_sold' => $qtySold,
                        'unit_cost' => $unitCost,
                        'price' => (float) $row->price,
                        'total_cost' => $totalCost,
                        'profit' => $profit,
                    ];
                })
                    ->sortByDesc('profit')
                    ->values();
                break;

            case 'slow_moving_products':
                $soldRangeSub = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw($saleDateExpr), [$startDate, $endDate])
                    ->select('sale_items.product_id', DB::raw('SUM(sale_items.quantity) as qty_sold'))
                    ->groupBy('sale_items.product_id');

                $lastSoldSub = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->select('sale_items.product_id', DB::raw('MAX(DATE('.$saleDateExpr.')) as last_sold'))
                    ->groupBy('sale_items.product_id');

                $tableData = DB::table('products')
                    ->leftJoinSub($soldRangeSub, 'sold_range', fn($join) => $join->on('products.id', '=', 'sold_range.product_id'))
                    ->leftJoinSub($lastSoldSub, 'last_sold', fn($join) => $join->on('products.id', '=', 'last_sold.product_id'))
                    ->select(
                        'products.name as product',
                        DB::raw($stockExpr.' as stock'),
                        DB::raw('COALESCE(sold_range.qty_sold, 0) as qty_sold'),
                        DB::raw('COALESCE(last_sold.last_sold, "Never") as last_sold')
                    )
                    ->whereRaw('COALESCE(sold_range.qty_sold, 0) <= 10')
                    ->orderBy('qty_sold')
                    ->orderBy('products.name')
                    ->get();
                break;

            case 'unsold_products':
                $soldRangeSub = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw($saleDateExpr), [$startDate, $endDate])
                    ->select('sale_items.product_id', DB::raw('SUM(sale_items.quantity) as qty_sold'))
                    ->groupBy('sale_items.product_id');

                $lastSoldSub = DB::table('sale_items')
                    ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->select('sale_items.product_id', DB::raw('MAX(DATE('.$saleDateExpr.')) as last_sale'))
                    ->groupBy('sale_items.product_id');

                $tableData = DB::table('products')
                    ->leftJoin('groups', 'products.group_id', '=', 'groups.id')
                    ->leftJoin('divisions', 'groups.division_id', '=', 'divisions.id')
                    ->leftJoin('categories', 'divisions.category_id', '=', 'categories.id')
                    ->leftJoinSub($soldRangeSub, 'sold_range', fn($join) => $join->on('products.id', '=', 'sold_range.product_id'))
                    ->leftJoinSub($lastSoldSub, 'last_sold', fn($join) => $join->on('products.id', '=', 'last_sold.product_id'))
                    ->select(
                        'products.name as product',
                        DB::raw('COALESCE(categories.name, "Uncategorized") as category'),
                        DB::raw($stockExpr.' as stock'),
                        DB::raw('COALESCE(last_sold.last_sale, "Never") as last_sale')
                    )
                    ->whereRaw('COALESCE(sold_range.qty_sold, 0) = 0')
                    ->orderBy('products.name')
                    ->get();
                break;

case 'refunds':
                $tableData = $baseSales->clone()
                    ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
                    ->where('sales.payment_status', 'refunded')
                    ->select(
                        DB::raw('DATE(COALESCE(sales.sale_date, sales.created_at)) as report_date'),
                        DB::raw('COALESCE(sales.pos_receipt_number, sales.sale_number) as invoice_no'),
                        DB::raw('sales.pos_receipt_number as pos_receipt'),
                        DB::raw("'Refund Receipt' as receipt_type"),
                        DB::raw('COALESCE(products.name, "N/A") as product_name'),
                        DB::raw('-ABS(COALESCE(sale_items.quantity, 0)) as quantity'),
                        DB::raw('-ABS(COALESCE(sale_items.total_price, sales.total_amount)) as refund_amount'),
                        DB::raw("CASE WHEN sales.pos_device_id IS NOT NULL THEN 'POS App - Synced to Cloud' ELSE 'Cloud Web Direct' END as refund_source")
                    )
                    ->orderByDesc('report_date')
                    ->get();

                // Add summary for POS refunds
                $posRefundsCount = $baseSales->clone()
                    ->where('sales.payment_status', 'refunded')
                    ->whereNotNull('sales.pos_device_id')
                    ->count();
                $summary = [
                    'pos_refunds_synced' => $posRefundsCount,
                    'total_refunds' => $tableData->count(),
                    'total_refund_amount' => $tableData->sum('refund_amount')
                ];
                break;

            case 'sales_by_department':
                $tableData = \App\Models\Department::query()
                    ->leftJoin('sales', 'departments.id', '=', 'sales.department_id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->select(
                        'departments.id',
                        'departments.name as department_name',
                        'departments.icon',
                        DB::raw('COUNT(DISTINCT sales.id) as total_orders'),
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as total_items'),
                        DB::raw('COALESCE(SUM(sales.total_amount), 0) as total_revenue'),
                        DB::raw('COALESCE(SUM(sales.tax_amount), 0) as total_tax'),
                        DB::raw('COALESCE(SUM(sales.total_amount - sales.tax_amount), 0) as net_revenue')
                    )
                    ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('departments.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->whereBetween(DB::raw($saleDateExpr), [$startDate, $endDate])
                    ->whereNotNull('sales.id')
                    ->groupBy('departments.id', 'departments.name', 'departments.icon')
                    ->orderByDesc('total_revenue')
                    ->get();

// Summary
                $totalRevenue = $tableData->sum('total_revenue');
                $totalOrders = $tableData->sum('total_orders');
                $totalDepartments = $tableData->count();
                $summary = [
                    'total_sales' => $totalRevenue,
                    'total_orders' => $totalOrders,
'total_departments' => $totalDepartments,
                ];
                break;

case 'sales_item_list':
                // Sales Item List - Shows all sales data from database without date filter
                $salesItemRows = DB::table('sales')
                    ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->join('products', 'sale_items.product_id', '=', 'products.id')
                    ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                    ->when(!$isMasterAdmin && $companyId, fn($q) => $q->where('branches.company_id', $companyId))
                    ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
                    ->select(
                        'products.id as id',
                        'products.name as description',
                        'products.sku as other_description',
                        DB::raw('COALESCE(products.price_1, products.price) as plevel1'),
                        DB::raw('COALESCE(products.price_2, products.price) as plevel2'),
                        DB::raw('COALESCE(products.price_3, products.price) as plevel3'),
                        DB::raw('COALESCE(products.price_4, products.price) as plevel4'),
                        'products.cost_price as cost',
                        DB::raw('COALESCE(SUM(sale_items.quantity), 0) as total_quantity'),
                        DB::raw('COALESCE(SUM(sale_items.total_price), 0) as total_sales'),
                        DB::raw('COALESCE(SUM(sales.tax_amount), 0) as tax')
                    )
                    ->groupBy('products.id', 'products.name', 'products.sku', 'products.price', 'products.price_1', 'products.price_2', 'products.price_3', 'products.price_4', 'products.cost_price')
                    ->orderBy('products.name')
                    ->get();

                // Calculate profit for each price level
                $tableData = $salesItemRows->map(function ($row) {
                    $cost = (float) ($row->cost ?? 0);
                    $qty = (float) $row->total_quantity;
                    $totalCost = $qty * $cost;
                    
                    // PLevel1 Profit
                    $plevel1 = (float) ($row->plevel1 ?? 0);
                    $profit1 = $qty > 0 ? ($plevel1 * $qty) - $totalCost : 0;
                    $profit1Pct = $totalCost > 0 ? ($profit1 / $totalCost) * 100 : 0;
                    
                    // PLevel2 Profit
                    $plevel2 = (float) ($row->plevel2 ?? 0);
                    $profit2 = $qty > 0 ? ($plevel2 * $qty) - $totalCost : 0;
                    $profit2Pct = $totalCost > 0 ? ($profit2 / $totalCost) * 100 : 0;
                    
                    // PLevel3 Profit
                    $plevel3 = (float) ($row->plevel3 ?? 0);
                    $profit3 = $qty > 0 ? ($plevel3 * $qty) - $totalCost : 0;
                    $profit3Pct = $totalCost > 0 ? ($profit3 / $totalCost) * 100 : 0;
                    
                    // PLevel4 Profit
                    $plevel4 = (float) ($row->plevel4 ?? 0);
                    $profit4 = $qty > 0 ? ($plevel4 * $qty) - $totalCost : 0;
                    $profit4Pct = $totalCost > 0 ? ($profit4 / $totalCost) * 100 : 0;
                    
                    return (object) [
                        'id' => $row->id,
                        'description' => $row->description,
                        'other_description' => $row->other_description,
                        'plevel1' => $plevel1,
                        'profit_1' => $profit1,
                        'profit_1_pct' => round($profit1Pct, 2),
                        'plevel2' => $plevel2,
                        'profit_2' => $profit2,
                        'profit_2_pct' => round($profit2Pct, 2),
                        'plevel3' => $plevel3,
                        'profit_3' => $profit3,
                        'profit_3_pct' => round($profit3Pct, 2),
                        'plevel4' => $plevel4,
                        'profit_4' => $profit4,
                        'profit_4_pct' => round($profit4Pct, 2),
                        'cost' => $cost,
                        'tax' => (float) $row->tax,
                    ];
                });

                // Summary
                $totalSales = collect($tableData)->sum('total_sales');
                $totalTax = collect($tableData)->sum('tax');
$summary = [
                    'total_sales' => $totalSales,
                    'total_tax' => $totalTax,
                    'net_revenue' => $totalSales - $totalTax,
                ];
                break;

            case 'daily_sales':
            default:
                $tableData = $baseSales->clone()
                    ->leftJoin('pos_devices', 'sales.pos_device_id', '=', 'pos_devices.id')
                    ->leftJoin('users', 'sales.user_id', '=', 'users.id')
                    ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                    ->select(
                        DB::raw('DATE(COALESCE(sales.sale_date, sales.created_at)) as report_date'),
                        DB::raw('COALESCE(sales.pos_receipt_number, sales.sale_number) as invoice_no'),
                        'branches.name as branch_name',
                        'pos_devices.device_name as pos_device',
                        DB::raw('COALESCE(users.name, "Unknown") as cashier_name'),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(SUM(sale_items.quantity), 0)) ELSE COALESCE(SUM(sale_items.quantity), 0) END as items_sold"),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.subtotal, 0)) ELSE COALESCE(sales.subtotal, 0) END as subtotal"),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.tax_amount, 0)) ELSE COALESCE(sales.tax_amount, 0) END as tax_amount"),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.discount_amount, 0)) ELSE COALESCE(sales.discount_amount, 0) END as discount_amount"),
                        DB::raw("CASE WHEN sales.payment_status = 'refunded' THEN -ABS(COALESCE(sales.total_amount, 0)) ELSE COALESCE(sales.total_amount, 0) END as total_amount")
                    )
                    ->groupBy(
                        'sales.id',
                        'sales.payment_status',
                        'report_date',
                        'invoice_no',
                        'branch_name',
                        'pos_device',
                        'cashier_name',
                        'sales.subtotal',
                        'sales.tax_amount',
                        'sales.discount_amount',
                        'sales.total_amount'
                    )
                    ->orderByDesc('sales.id')
                    ->get();
                break;
        }

        $reportCurrency = $this->resolveReportCurrencyContext($companyId, $branchId);
        $baseSymbol = $reportCurrency['base']->symbol ?? $reportCurrency['base']->code ?? '$';

        $normalizedRows = collect($tableData)->map(function ($row) {
            if ($row instanceof \Illuminate\Database\Eloquent\Model) {
                return $row->toArray();
            }
            if ($row instanceof \JsonSerializable) {
                return (array) $row->jsonSerialize();
            }
            if (is_object($row)) {
                return get_object_vars($row);
            }
            return (array) $row;
        })->values();
        $columns = $normalizedRows->isNotEmpty() ? array_keys((array) $normalizedRows->first()) : [];

        $export = strtolower((string) $request->get('export', ''));
        if (in_array($export, ['csv', 'excel', 'pdf'], true)) {
            $baseFilename = sprintf(
                'cloud_%s_%s_%s',
                $report,
                $startDate->format('Ymd'),
                $endDate->format('Ymd')
            );

            if ($export === 'csv') {
                $filename = $baseFilename.'.csv';
                return new StreamedResponse(function () use ($columns, $normalizedRows) {
                    $handle = fopen('php://output', 'w');
                    fputcsv($handle, $columns);
                    foreach ($normalizedRows as $row) {
                        $line = [];
                        foreach ($columns as $col) {
                            $value = $row[$col] ?? '';
                            if (is_array($value) || is_object($value)) {
                                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                            }
                            $line[] = $value;
                        }
                        fputcsv($handle, $line);
                    }
                    fclose($handle);
                }, 200, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ]);
            }

            if ($export === 'excel') {
                $filename = $baseFilename.'.xls';
                return new StreamedResponse(function () use ($columns, $normalizedRows) {
                    $handle = fopen('php://output', 'w');
                    fwrite($handle, implode("\t", $columns)."\n");
                    foreach ($normalizedRows as $row) {
                        $line = [];
                        foreach ($columns as $col) {
                            $value = $row[$col] ?? '';
                            if (is_array($value) || is_object($value)) {
                                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                            }
                            $value = str_replace(["\t", "\r", "\n"], ' ', (string) $value);
                            $line[] = $value;
                        }
                        fwrite($handle, implode("\t", $line)."\n");
                    }
                    fclose($handle);
                }, 200, [
                    'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                ]);
            }

            $filename = $baseFilename.'.pdf';
            $pdf = Pdf::loadView('admin.reports.pdf.cloud', [
                'report' => $report,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'columns' => $columns,
                'rows' => $normalizedRows,
                'summary' => $summary,
                'baseSymbol' => $baseSymbol,
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return view('admin.reports.cloud', compact(
            'report',
            'branches',
            'branchId',
            'startDate',
            'endDate',
            'tableData',
            'summary',
            'reportCurrency',
            'baseSymbol'
        ));
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id ?? null;
        $isMasterAdmin = method_exists($user, 'isMasterAdmin') ? $user->isMasterAdmin() : false;

        $reportType = $request->get('report_type', 'transactions_by_date');
        $branchId = $request->get('branch_id');
        $currencyId = $request->get('currency_id');
        $search = trim((string) $request->get('search', ''));

        $startDate = $request->get('start_date')
            ? Carbon::parse($request->get('start_date'))->startOfDay()
            : Carbon::now()->startOfMonth();

        $endDate = $request->get('end_date')
            ? Carbon::parse($request->get('end_date'))->endOfDay()
            : Carbon::now()->endOfDay();

        $branches = Branch::query()
            ->when(!$isMasterAdmin && $companyId, function ($query) use ($companyId) {
                $query->where('company_id', $companyId);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $currencies = \App\Models\Currency::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

$selectedCurrency = null;
        $currencyRate = 1.0;
        $currencySymbol = '$';

        if ($currencyId && $companyId) {
            $selectedCurrency = \App\Models\Currency::where('company_id', $companyId)
                ->where('id', $currencyId)
                ->where('is_active', true)
                ->first();
            if ($selectedCurrency) {
                $baseCurrency = \App\Models\Currency::where('company_id', $companyId)
                    ->where('is_base', true)
                    ->first();
                if ($baseCurrency && $baseCurrency->id != $selectedCurrency->id) {
                    $latestRate = \App\Models\CurrencyRate::where('company_id', $companyId)
                        ->where('from_currency_id', $baseCurrency->id)
                        ->where('to_currency_id', $selectedCurrency->id)
                        ->where('is_active', true)
                        ->orderBy('effective_date', 'desc')
                        ->first();
                    $currencyRate = $latestRate ? (float) $latestRate->rate : 1.0;
                } else {
                    $currencyRate = 1.0;
                }
                $currencySymbol = $selectedCurrency->symbol ?: $selectedCurrency->code;
            }
        }
        \Log::info('Currency Debug', ['currencyId' => $currencyId, 'companyId' => $companyId, 'selectedCurrency' => $selectedCurrency?->code ?? 'none', 'rate' => $currencyRate]);

        $reportCurrency = $this->resolveReportCurrencyContext($companyId, $branchId);
        $secondarySymbolForTotals = null;
        $secondaryRateForTotals = null;
        if (!empty($reportCurrency['base']) && !empty($reportCurrency['secondary']) && !empty($reportCurrency['rate'])) {
            if (!$selectedCurrency || $selectedCurrency->id === $reportCurrency['base']->id) {
                $secondarySymbolForTotals = $reportCurrency['secondary']->symbol ?: $reportCurrency['secondary']->code;
                $secondaryRateForTotals = (float) $reportCurrency['rate'];
            } elseif ($selectedCurrency->id === $reportCurrency['secondary']->id) {
                $secondarySymbolForTotals = $reportCurrency['base']->symbol ?: $reportCurrency['base']->code;
                $secondaryRateForTotals = (float) ($reportCurrency['rate'] > 0 ? (1 / $reportCurrency['rate']) : 0);
            }
        }

        $transactionsByDate = collect();
        $salesByItem = collect();
        $transactionsPaginator = null;
        $itemsPaginator = null;

        $salesScope = DB::table('sales')
            ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
            ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate])
            ->when(!$isMasterAdmin && $companyId, function ($query) use ($companyId) {
                $query->where('branches.company_id', $companyId);
            })
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('sales.branch_id', $branchId);
            });

        $totalTransactions = (clone $salesScope)->count('sales.id');
        $totalSales = (clone $salesScope)->sum(DB::raw('sales.total_amount * ' . $currencyRate));
        $totalItemsSold = (clone $salesScope)
            ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->sum('sale_items.quantity');
        $avgTransactionValue = $totalTransactions > 0 ? ($totalSales / $totalTransactions) : 0;

        if ($reportType === 'sales_by_item') {
            $itemsQuery = DB::table('sales')
                ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                ->join('products', 'sale_items.product_id', '=', 'products.id')
                ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate])
                ->when(!$isMasterAdmin && $companyId, function ($query) use ($companyId) {
                    $query->where('branches.company_id', $companyId);
                })
                ->when($branchId, function ($query) use ($branchId) {
                    $query->where('sales.branch_id', $branchId);
                })
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where('products.name', 'like', "%{$search}%")
                            ->orWhere('products.sku', 'like', "%{$search}%");
                    });
                })
                ->select(
                    'products.id',
                    'products.name',
                    'products.sku',
                    DB::raw('SUM(sale_items.quantity) as total_quantity'),
                    DB::raw('SUM(sale_items.total_price * ' . $currencyRate . ') as total_sales'),
                    DB::raw('AVG(sale_items.unit_price) * ' . $currencyRate . ' as avg_price'),
                    DB::raw('COUNT(DISTINCT sales.id) as transaction_count')
                )
                ->groupBy('products.id', 'products.name', 'products.sku')
                ->orderByDesc('total_sales');

            $itemsPaginator = $itemsQuery->paginate(15)->withQueryString();
            $salesByItem = $itemsPaginator->getCollection();
        } else {
            $transactionsQuery = DB::table('sales')
                ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
                ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
                ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$startDate, $endDate])
                ->when(!$isMasterAdmin && $companyId, function ($query) use ($companyId) {
                    $query->where('branches.company_id', $companyId);
                })
                ->when($branchId, function ($query) use ($branchId) {
                    $query->where('sales.branch_id', $branchId);
                })
                ->select(
                    DB::raw('DATE(COALESCE(sales.sale_date, sales.created_at)) as report_date'),
                    DB::raw('COUNT(DISTINCT sales.id) as transaction_count'),
                    DB::raw('COALESCE(SUM(sale_items.quantity), 0) as items_sold'),
                    DB::raw('COALESCE(SUM(sale_items.total_price * ' . $currencyRate . '), 0) as total_sales')
                )
                ->groupBy('report_date')
                ->orderByDesc('report_date');

            $transactionsPaginator = $transactionsQuery->paginate(15)->withQueryString();
            $transactionsByDate = $transactionsPaginator->getCollection();
        }

        return view('admin.reports.index', compact(
            'branches',
            'currencies',
            'selectedCurrency',
            'currencySymbol',
            'currencyRate',
            'secondarySymbolForTotals',
            'secondaryRateForTotals',
            'reportType',
            'branchId',
            'currencyId',
            'search',
            'startDate',
            'endDate',
            'transactionsByDate',
            'salesByItem',
            'transactionsPaginator',
            'itemsPaginator',
            'totalTransactions',
            'totalSales',
            'totalItemsSold',
            'avgTransactionValue'
        ));
    }

    public function salesByItem(Request $request)
    {
        $dateRange = $request->get('date_range', 'last_month');
        $categoryId = $request->get('category_id');
        $sortBy = $request->get('sort_by', 'revenue_desc');

        // Get date range
        $dates = $this->getDateRange($dateRange, $request);

        // Build query for sales by item
        $query = DB::table('sales')
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('groups', 'products.group_id', '=', 'groups.id')
            ->leftJoin('divisions', 'groups.division_id', '=', 'divisions.id')
            ->leftJoin('categories', 'divisions.category_id', '=', 'categories.id')
            ->whereBetween('sales.created_at', [$dates['start'], $dates['end']])
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.price',
                'products.cost_price',
                'categories.name as category_name',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total_price) as total_revenue'),
                DB::raw('AVG(sale_items.unit_price) as avg_price'),
                DB::raw('SUM(sale_items.quantity * COALESCE(products.cost_price, 0)) as total_cost'),
                DB::raw('SUM(sale_items.total_price) - SUM(sale_items.quantity * COALESCE(products.cost_price, 0)) as profit')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.price', 'products.cost_price', 'categories.name');

        // Apply category filter
        if ($categoryId) {
            $query->where('categories.id', $categoryId);
        }

        // Apply sorting
        switch ($sortBy) {
            case 'revenue_desc':
                $query->orderBy('total_revenue', 'desc');
                break;
            case 'revenue_asc':
                $query->orderBy('total_revenue', 'asc');
                break;
            case 'quantity_desc':
                $query->orderBy('total_quantity', 'desc');
                break;
            case 'quantity_asc':
                $query->orderBy('total_quantity', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('products.name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('products.name', 'desc');
                break;
        }

        $salesData = $query->paginate(10);

        // Calculate summary stats
        $summaryQuery = DB::table('sales')
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.created_at', [$dates['start'], $dates['end']]);

        if ($categoryId) {
            $summaryQuery->join('products', 'sale_items.product_id', '=', 'products.id')
                        ->leftJoin('groups', 'products.group_id', '=', 'groups.id')
                        ->leftJoin('divisions', 'groups.division_id', '=', 'divisions.id')
                        ->leftJoin('categories', 'divisions.category_id', '=', 'categories.id')
                        ->where('categories.id', $categoryId);
        }

        $summary = $summaryQuery->selectRaw('
            SUM(sale_items.total_price) as total_revenue,
            SUM(sale_items.quantity) as total_quantity,
            COUNT(DISTINCT sale_items.product_id) as unique_products
        ')->first();

        $totalRevenue = $summary->total_revenue ?? 0;
        $totalQuantity = $summary->total_quantity ?? 0;
        $uniqueProducts = $summary->unique_products ?? 0;
        $avgOrderValue = $totalQuantity > 0 ? $totalRevenue / $totalQuantity : 0;
        $totalOrders = Sale::whereBetween('created_at', [$dates['start'], $dates['end']])->count();
        $reportCurrency = $this->resolveReportCurrencyContext($user->company_id ?? null, $user->branch_id);

        // Get categories for filter
        $categories = Category::all();

        return view('admin.reports.sales-by-item', compact(
            'salesData',
            'totalRevenue',
            'totalQuantity',
            'uniqueProducts',
            'avgOrderValue',
            'totalOrders',
            'categories',
            'dateRange',
            'categoryId',
            'sortBy',
            'reportCurrency'
        ));
    }

    public function salesByCategory(Request $request)
    {
        $user = Auth::user();
        $dateRange = $request->get('date_range', 'last_month');
        $brandId = $request->get('brand_id');
        $viewType = $request->get('view_type', 'category');

        // Get date range
        $dates = $this->getDateRange($dateRange, $request);

        // Build base query
        $baseQuery = DB::table('sales')
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('groups', 'products.group_id', '=', 'groups.id')
            ->join('divisions', 'groups.division_id', '=', 'divisions.id')
            ->join('categories', 'divisions.category_id', '=', 'categories.id')
            ->join('brands', 'categories.brand_id', '=', 'brands.id')
            ->whereBetween('sales.created_at', [$dates['start'], $dates['end']]);

        // Apply brand filter
        if ($brandId) {
            $baseQuery->where('brands.id', $brandId);
        }

        // Get category-wise data
        $categoryData = (clone $baseQuery)
            ->select(
                'categories.id',
                'categories.name',
                DB::raw("'#4facfe' as color"),
                'brands.name as brand_name',
                DB::raw('SUM(sale_items.quantity) as total_quantity'),
                DB::raw('SUM(sale_items.total_price) as total_revenue'),
                DB::raw('COUNT(DISTINCT sales.id) as total_orders'),
                DB::raw('SUM(sale_items.quantity * COALESCE(products.cost_price, 0)) as total_cost'),
                DB::raw('SUM(sale_items.total_price) - SUM(sale_items.quantity * COALESCE(products.cost_price, 0)) as profit')
            )
            ->groupBy('categories.id', 'categories.name', 'brands.name')
            ->orderBy('total_revenue', 'desc')
            ->get();

        // Calculate totals and percentages
        $totalRevenue = $categoryData->sum('total_revenue');
        $totalQuantity = $categoryData->sum('total_quantity');
        $totalOrders = Sale::whereBetween('created_at', [$dates['start'], $dates['end']])->count();
        $activeCategories = $categoryData->count();

        // Add percentage calculations
        $categoryData = $categoryData->map(function ($item) use ($totalRevenue) {
            $item->revenue_percentage = $totalRevenue > 0 ? ($item->total_revenue / $totalRevenue) * 100 : 0;
            $item->profit_margin = $item->total_revenue > 0 ? ($item->profit / $item->total_revenue) * 100 : 0;
            return $item;
        });

        // Get brands for filter
        $brands = Brand::all();

        $reportCurrency = $this->resolveReportCurrencyContext($user->company_id ?? null, $user->branch_id);
        $baseSymbol = $reportCurrency['base']->symbol ?? $reportCurrency['base']->code ?? '$';

        return view('admin.reports.sales-by-category', compact(
            'categoryData',
            'totalRevenue',
            'totalQuantity',
            'totalOrders',
            'activeCategories',
            'brands',
            'dateRange',
            'brandId',
            'viewType',
            'reportCurrency',
            'baseSymbol'
        ));
    }

    public function inventoryStatus(Request $request)
    {
        $user = Auth::user();
        $report = $request->get('report', 'stock_status');
        $categoryId = $request->get('category_id');
        $stockStatus = $request->get('stock_status');
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $brandId = $request->get('brand_id', $selectedBrandId);
        $branchId = $request->get('branch_id');
        $locationId = $request->get('location_id');
        $supplierId = $request->get('supplier_id');
        $sortBy = $request->get('sort_by', 'stock_asc');
        $companyId = $user->company_id ?? null;
        $startDate = $request->get('start_date')
            ? Carbon::parse($request->get('start_date'))->startOfDay()
            : now()->startOfMonth();
        $endDate = $request->get('end_date')
            ? Carbon::parse($request->get('end_date'))->endOfDay()
            : now()->endOfDay();
        $selectedBrand = $brandId
            ? Brand::query()
                ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->find($brandId)
            : null;
        $inventoryData = null;
        $tableData = collect();
        $summaryCards = [];

        if ($report === 'stock_status') {
            $query = $this->inventoryStatusBaseQuery($request)
                ->with(['brand', 'branch', 'category', 'division', 'group', 'stockUnit', 'location.branch']);

            switch ($sortBy) {
                case 'stock_asc':
                    $query->orderBy('current_stock', 'asc');
                    break;
                case 'stock_desc':
                    $query->orderBy('current_stock', 'desc');
                    break;
                case 'value_desc':
                    $query->orderByRaw('(current_stock * cost_price) desc');
                    break;
                case 'name_asc':
                    $query->orderBy('name', 'asc');
                    break;
            }

            $inventoryData = $query->paginate(10);
            $base = $this->inventoryStatusBaseQuery($request);

            $totalItems = (clone $base)->count();
            $lowStockItems = (clone $base)
                ->whereColumn('current_stock', '<=', DB::raw('COALESCE(minimum_stock, 0)'))
                ->where('current_stock', '>', 0)
                ->count();
            $outOfStockItems = (clone $base)->where('current_stock', '<=', 0)->count();
            $totalInventoryValue = (clone $base)
                ->selectRaw('SUM(current_stock * cost_price) as total_value')
                ->first()->total_value ?? 0;

            $summaryCards = [
                ['label' => 'Total Items', 'value' => number_format($totalItems)],
                ['label' => 'Low Stock Items', 'value' => number_format($lowStockItems)],
                ['label' => 'Out of Stock', 'value' => number_format($outOfStockItems)],
                ['label' => 'Inventory Value', 'value' => number_format((float) $totalInventoryValue, 2)],
            ];
        } else {
            [$tableData, $summaryCards] = $this->buildInventoryReportData($report, [
                'company_id' => $companyId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'location_id' => $locationId,
                'category_id' => $categoryId,
                'supplier_id' => $supplierId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);

            $totalItems = 0;
            $lowStockItems = 0;
            $outOfStockItems = 0;
            $totalInventoryValue = 0;
        }

        // Filter options
        $categories = InvCategory::query()
            ->when($companyId, fn ($q) => $q->whereHas('brand', fn ($brandQuery) => $brandQuery->where('company_id', $companyId)))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->orderBy('name')
            ->get();
        $locations = InventoryLocation::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();
        $branches = Branch::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->orderBy('name')
            ->get(['id', 'name']);
        $suppliers = Supplier::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.inv.reports.inventory-status', compact(
            'report',
            'inventoryData',
            'tableData',
            'summaryCards',
            'totalItems',
            'lowStockItems',
            'outOfStockItems',
            'totalInventoryValue',
            'categories',
            'branches',
            'locations',
            'suppliers',
            'categoryId',
            'stockStatus',
            'brandId',
            'branchId',
            'locationId',
            'supplierId',
            'sortBy',
            'selectedBrand',
            'startDate',
            'endDate'
        ));
    }

    public function profitAnalysis(Request $request)
    {
        $user = Auth::user();
        $dateRange = $request->get('date_range', 'last_month');
        $categoryId = $request->get('category_id');
        $marginFilter = $request->get('margin_filter');
        $sortBy = $request->get('sort_by', 'profit_desc');

        // Get date range
        $dates = $this->getDateRange($dateRange, $request);

        // Build query for sold quantities/revenue, then compute cost from Product models
        // so recipe-based product costs are respected.
        $query = DB::table('sales')
            ->join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('groups', 'products.group_id', '=', 'groups.id')
            ->leftJoin('divisions', 'groups.division_id', '=', 'divisions.id')
            ->leftJoin('categories', 'divisions.category_id', '=', 'categories.id')
            ->whereBetween('sales.created_at', [$dates['start'], $dates['end']])
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                'products.price',
                'categories.name as category_name',
                DB::raw('SUM(sale_items.quantity) as units_sold'),
                DB::raw('SUM(sale_items.total_price) as total_revenue')
            )
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.price', 'categories.name')
            ->having('total_revenue', '>', 0);

        // Apply category filter
        if ($categoryId) {
            $query->where('categories.id', $categoryId);
        }

        $soldProducts = $query->get();

        $products = Product::with('recipeItems.inventoryItem')
            ->whereIn('id', $soldProducts->pluck('id'))
            ->get()
            ->keyBy('id');

        $profitCollection = $soldProducts->map(function ($row) use ($products) {
            $product = $products->get($row->id);
            $unitsSold = (float) $row->units_sold;
            $totalRevenue = (float) $row->total_revenue;
            $unitCost = (float) ($product?->cost_price ?? 0);
            $totalCost = $unitsSold * $unitCost;
            $totalProfit = $totalRevenue - $totalCost;
            $margin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

            $row->cost_price = $unitCost;
            $row->total_cost = $totalCost;
            $row->total_profit = $totalProfit;
            $row->profit_margin_percentage = $margin;
            $row->avg_profit_per_unit = $unitsSold > 0 ? ($totalProfit / $unitsSold) : 0;

            return $row;
        });

        if ($marginFilter) {
            $profitCollection = $profitCollection->filter(function ($row) use ($marginFilter) {
                return match ($marginFilter) {
                    'high' => $row->profit_margin_percentage > 30,
                    'medium' => $row->profit_margin_percentage >= 10 && $row->profit_margin_percentage <= 30,
                    'low' => $row->profit_margin_percentage < 10,
                    default => true,
                };
            })->values();
        }

        $profitCollection = match ($sortBy) {
            'profit_asc' => $profitCollection->sortBy('total_profit')->values(),
            'margin_desc' => $profitCollection->sortByDesc('profit_margin_percentage')->values(),
            'revenue_desc' => $profitCollection->sortByDesc('total_revenue')->values(),
            default => $profitCollection->sortByDesc('total_profit')->values(),
        };

        $totalProfit = $profitCollection->sum('total_profit');
        $totalRevenue = $profitCollection->sum('total_revenue');
        $totalCost = $profitCollection->sum('total_cost');
        $avgMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        $categoryBreakdown = $profitCollection
            ->groupBy(fn ($row) => $row->category_name ?: 'Uncategorized')
            ->map(function ($rows, $name) {
                $revenue = $rows->sum('total_revenue');
                $cost = $rows->sum('total_cost');
                $profit = $rows->sum('total_profit');

                return (object) [
                    'name' => $name,
                    'revenue' => $revenue,
                    'cost' => $cost,
                    'profit' => $profit,
                    'margin_percentage' => $revenue > 0 ? ($profit / $revenue) * 100 : 0,
                ];
            })
            ->sortByDesc('profit')
            ->values();

        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pageItems = $profitCollection->forPage($currentPage, $perPage)->values();
        $profitData = new LengthAwarePaginator(
            $pageItems,
            $profitCollection->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Get categories for filter
        $categories = Category::all();

        $reportCurrency = $this->resolveReportCurrencyContext($user->company_id ?? null, $user->branch_id);
        $baseSymbol = $reportCurrency['base']->symbol ?? $reportCurrency['base']->code ?? '$';

        return view('admin.reports.profit-analysis', compact(
            'profitData',
            'totalProfit',
            'totalRevenue',
            'totalCost',
            'avgMargin',
            'categoryBreakdown',
            'categories',
            'dateRange',
            'categoryId',
            'marginFilter',
            'sortBy',
            'reportCurrency',
            'baseSymbol'
        ));
    }

private function getDateRange($dateRange, $request)
    {
        $now = Carbon::now();

        switch ($dateRange) {
            case 'today':
                return [
                    'start' => $now->copy()->startOfDay(),
                    'end' => $now->copy()->endOfDay()
                ];
            case 'yesterday':
                return [
                    'start' => $now->copy()->subDay()->startOfDay(),
                    'end' => $now->copy()->subDay()->endOfDay()
                ];
            case 'last_week':
                return [
                    'start' => $now->copy()->subWeek()->startOfWeek(),
                    'end' => $now->copy()->subWeek()->endOfWeek()
                ];
            case 'last_month':
                return [
                    'start' => $now->copy()->subMonth()->startOfMonth(),
                    'end' => $now->copy()->subMonth()->endOfMonth()
                ];
            case 'this_month':
                return [
                    'start' => $now->copy()->startOfMonth(),
                    'end' => $now->copy()->endOfMonth()
                ];
            case '1st_quarter':
                $year = $now->month <= 3 ? $now->copy()->subYear() : $now;
                return [
                    'start' => $year->copy()->month(1)->startOfMonth(),
                    'end' => $year->copy()->month(3)->endOfMonth()
                ];
            case '2nd_quarter':
                $year = $now->month <= 3 ? $now->copy()->subYear() : $now;
                return [
                    'start' => $year->copy()->month(4)->startOfMonth(),
                    'end' => $year->copy()->month(6)->endOfMonth()
                ];
            case '3rd_quarter':
                $year = $now->month <= 3 ? $now->copy()->subYear() : $now;
                return [
                    'start' => $year->copy()->month(7)->startOfMonth(),
                    'end' => $year->copy()->month(9)->endOfMonth()
                ];
            case '4th_quarter':
                $year = $now->month <= 3 ? $now->copy()->subYear() : $now;
                return [
                    'start' => $year->copy()->month(10)->startOfMonth(),
                    'end' => $year->copy()->month(12)->endOfMonth()
                ];
            case 'this_year':
                return [
                    'start' => $now->copy()->startOfYear(),
                    'end' => $now->copy()->endOfYear()
                ];
            case 'last_year':
                return [
                    'start' => $now->copy()->subYear()->startOfYear(),
                    'end' => $now->copy()->subYear()->endOfYear()
                ];
            case 'eod_date':
                return [
                    'start' => $now->copy()->startOfDay(),
                    'end' => $now->copy()->endOfDay()
                ];
            case 'custom':
                return [
                    'start' => $request->get('start_date') ? Carbon::parse($request->get('start_date'))->startOfDay() : $now->copy()->subMonth()->startOfMonth(),
                    'end' => $request->get('end_date') ? Carbon::parse($request->get('end_date'))->endOfDay() : $now->copy()->endOfMonth()
                ];
            default:
                return [
                    'start' => $now->copy()->startOfDay(),
                    'end' => $now->copy()->endOfDay()
                ];
        }
    }

    private function resolveReportCurrencyContext(?int $companyId, ?int $branchId = null): array
    {
        if (!$companyId) {
            return ['base' => null, 'secondary' => null, 'rate' => null, 'branch' => null];
        }

        $branch = null;
        if ($branchId) {
            $branch = Branch::where('id', $branchId)->first();
        }
        if (!$branch) {
            $branch = Branch::where('company_id', $companyId)->orderBy('name')->first();
        }

        $baseCurrency = Currency::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_base', true)
            ->first();

        $secondaryCurrency = null;
        if ($branch?->secondary_currency) {
            $secondaryCurrency = Currency::query()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->where('code', strtoupper($branch->secondary_currency))
                ->first();
        }

        $rate = ($baseCurrency && $secondaryCurrency)
            ? $this->getCurrencyRate($companyId, $secondaryCurrency->id)
            : null;

        return [
            'base' => $baseCurrency,
            'secondary' => $secondaryCurrency,
            'rate' => $rate,
            'branch' => $branch,
        ];
    }

    // Export methods (placeholder for future implementation)
    public function exportSalesByItem($format)
    {
        return response()->json(['message' => 'Export functionality coming soon']);
    }

    public function exportSalesByCategory($format)
    {
        return response()->json(['message' => 'Export functionality coming soon']);
    }

    public function exportInventoryStatus($format)
    {
        return response()->json(['message' => 'Export functionality coming soon']);
    }

public function exportProfitAnalysis($format)
    {
        return response()->json(['message' => 'Export functionality coming soon']);
    }

    public function customerList(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id ?? null;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $brandId = $request->get('brand_id', $selectedBrandId);
        $search = trim((string) $request->get('search', ''));
        $sortBy = $request->get('sort_by', 'name_asc');
        $status = $request->get('status');

        $query = Customer::query()
            ->with(['group', 'company'])
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn($q) => $q->where('brand_id', $brandId))
            ->when($search !== '', fn($q) => $q->where(function ($subQuery) use ($search) {
                $subQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when($status === 'active', fn($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn($q) => $q->where('is_active', false));

        // Apply sorting
        switch ($sortBy) {
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'created_asc':
                $query->orderBy('created_at', 'asc');
                break;
            case 'created_desc':
                $query->orderBy('created_at', 'desc');
                break;
            default:
                $query->orderBy('name', 'asc');
        }

        $customersData = $query->paginate(15);

        // Get customer groups for filter (tags)
        $customerGroups = CustomerGroup::query()
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn($q) => $q->where('brand_id', $brandId))
            ->orderBy('name')
            ->get();

        // Get brands for filter
        $brands = Brand::query()
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->orderBy('name')
            ->get(['id', 'name']);

        // Summary stats
        $totalCustomers = Customer::query()
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn($q) => $q->where('brand_id', $brandId))
            ->count();

        $activeCustomers = Customer::query()
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn($q) => $q->where('brand_id', $brandId))
            ->where('is_active', true)
            ->count();

        $summaryCards = [
            ['label' => 'Total Customers', 'value' => number_format($totalCustomers)],
            ['label' => 'Active Customers', 'value' => number_format($activeCustomers)],
            ['label' => 'Inactive Customers', 'value' => number_format($totalCustomers - $activeCustomers)],
        ];

        return view('admin.reports.customer-list', compact(
            'customersData',
            'customerGroups',
            'brands',
            'summaryCards',
            'search',
            'brandId',
            'sortBy',
            'status'
        ));
    }

    public function inventory(Request $request)
{
    $categoryId = $request->get('category_id');
    $brandId = $request->get('brand_id');
    $stockStatus = $request->get('stock_status');
    $sortBy = $request->get('sort_by', 'name_asc');

    $query = Product::query()
        ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
        ->leftJoin('brands', 'brands.id', '=', 'products.brand_id')
        ->select('products.*', 'categories.name as category_name', 'brands.name as brand_name');

    if ($categoryId) $query->where('products.category_id', $categoryId);
    if ($brandId) $query->where('products.brand_id', $brandId);

    if ($stockStatus == 'in_stock') $query->where('current_stock', '>', DB::raw('min_level'));
    elseif ($stockStatus == 'low_stock') $query->whereColumn('current_stock', '<=', 'min_level')->where('current_stock', '>', 0);
    elseif ($stockStatus == 'out_of_stock') $query->where('current_stock', '=', 0);

    switch ($sortBy) {
        case 'stock_asc': $query->orderBy('current_stock', 'asc'); break;
        case 'stock_desc': $query->orderBy('current_stock', 'desc'); break;
        case 'value_desc': $query->orderByRaw('(current_stock * unit_value) DESC'); break;
        case 'name_asc': $query->orderBy('products.name', 'asc'); break;
    }

    $inventoryData = $query->paginate(15);

    return view('reports.inventory', [
        'categories' => Category::all(),
        'brands' => Brand::all(),
        'categoryId' => $categoryId,
        'brandId' => $brandId,
        'stockStatus' => $stockStatus,
        'sortBy' => $sortBy,
        'inventoryData' => $inventoryData,
        'totalItems' => Product::count(),
        'lowStockCount' => Product::whereColumn('current_stock', '<=', 'min_level')->where('current_stock', '>', 0)->count(),
        'outOfStockCount' => Product::where('current_stock', 0)->count(),
        'totalInventoryValue' => Product::sum(DB::raw('current_stock * unit_value')),
    ]);
}


    public function exportInventoryExcel(Request $request)
    {
        $inventoryData = $this->inventoryStatusBaseQuery($request)
            ->select('code', 'name', 'current_stock', 'minimum_stock', 'cost_price')
            ->orderBy('name')
            ->get();

    $filename = 'inventory_items_' . now()->format('Y-m-d_H-i-s') . '.xlsx';

    return Excel::download(new \App\Exports\InventoryExport($inventoryData), $filename);
}

    public function exportInventoryPDF(Request $request)
    {
        $items = $this->inventoryStatusBaseQuery($request)
            ->with(['brand','branch','category','division','group','stockUnit','location.branch'])
            ->orderBy('name')
            ->get();

    $pdf = Pdf::loadView('admin.inv.reports.pdf.inventory-items-status', [
        'items' => $items,
        'generatedAt' => now(),
    ])->setPaper('a4', 'landscape');

      return $pdf->download('inventory_items_' . now()->format('Y-m-d_H-i-s') . '.pdf');
  }

    public function salesByDepartment(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id ?? null;
        $dateRange = $request->get('date_range', 'last_month');
        $branchId = $request->get('branch_id');
        $sortBy = $request->get('sort_by', 'revenue_desc');

        // Get date range
        $dates = $this->getDateRange($dateRange, $request);

        // Build query
        $query = \App\Models\Department::query()
            ->leftJoin('sales', 'departments.id', '=', 'sales.department_id')
            ->leftJoin('branches', 'sales.branch_id', '=', 'branches.id')
            ->select(
                'departments.id',
                'departments.name',
                'departments.icon',
                DB::raw('COUNT(DISTINCT sales.id) as total_orders'),
                DB::raw('COALESCE(SUM(sale_items.quantity), 0) as total_items'),
                DB::raw('COALESCE(SUM(sales.total_amount), 0) as total_revenue'),
                DB::raw('COALESCE(SUM(sales.tax_amount), 0) as total_tax'),
                DB::raw('COALESCE(SUM(sales.total_amount - sales.tax_amount), 0) as net_revenue')
            )
            ->leftJoin('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->when($companyId, fn($q) => $q->where('departments.company_id', $companyId))
            ->when($branchId, fn($q) => $q->where('sales.branch_id', $branchId))
            ->whereBetween(DB::raw('COALESCE(sales.sale_date, sales.created_at)'), [$dates['start'], $dates['end']])
            ->whereNotNull('sales.id')

            ->groupBy('departments.id', 'departments.name', 'departments.icon')
            ->orderByRaw($sortBy === 'revenue_desc' ? 'total_revenue desc' : 'total_orders desc');

        $departmentsData = $query->paginate(25);

        // Summary
        $summaryQuery = \App\Models\Department::query()
            ->whereHas('sales', fn($q) => $q->whereBetween('created_at', [$dates['start'], $dates['end']]))
            ->when($companyId, fn($q) => $q->where('company_id', $companyId));
        $totalDepartments = $summaryQuery->count();
        $totalRevenue = DB::table('sales')
            ->join('departments', 'sales.department_id', '=', 'departments.id')
            ->when($companyId, fn($q) => $q->where('departments.company_id', $companyId))
            ->whereBetween('sales.created_at', [$dates['start'], $dates['end']])
            ->sum('sales.total_amount');
        $totalOrders = DB::table('sales')
            ->join('departments', 'sales.department_id', '=', 'departments.id')
            ->when($companyId, fn($q) => $q->where('departments.company_id', $companyId))
            ->whereBetween('sales.created_at', [$dates['start'], $dates['end']])
            ->count('sales.id');

        $reportCurrency = $this->resolveReportCurrencyContext($companyId, $branchId);
        $baseSymbol = $reportCurrency['base']->symbol ?? '$';

        $branches = Branch::when($companyId, fn($q) => $q->where('company_id', $companyId))->get(['id', 'name']);

        return view('admin.reports.sales-by-department', compact(
            'departmentsData',
            'totalRevenue',
            'totalOrders',
            'totalDepartments',
            'branches',
            'branchId',
            'dateRange',
            'sortBy',
            'dates',
            'baseSymbol',
            'reportCurrency'
        ));
    }

    protected function inventoryStatusBaseQuery(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->company_id ?? null;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');

        $categoryId = $request->get('category_id');
        $stockStatus = $request->get('stock_status');
        $brandId = $request->get('brand_id', $selectedBrandId);
        $branchId = $request->get('branch_id');
        $locationId = $request->get('location_id');

        $query = InventoryItem::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->when($categoryId, fn ($q) => $q->where('inv_category_id', $categoryId))
            ->when($locationId, fn ($q) => $q->where('location_id', $locationId));

        if ($branchId) {
            $query->where(function ($branchQuery) use ($branchId) {
                $branchQuery->where('branch_id', $branchId)
                    ->orWhereHas('location', fn ($locationQuery) => $locationQuery->where('branch_id', $branchId));
            });
        }

        if ($stockStatus) {
            switch ($stockStatus) {
                case 'in_stock':
                    $query->whereColumn('current_stock', '>', DB::raw('COALESCE(minimum_stock, 0)'));
                    break;
                case 'low_stock':
                    $query->whereColumn('current_stock', '<=', DB::raw('COALESCE(minimum_stock, 0)'))
                        ->where('current_stock', '>', 0);
                    break;
                case 'out_of_stock':
                    $query->where('current_stock', '<=', 0);
                    break;
            }
        }

        return $query;
    }

    protected function buildInventoryReportData(string $report, array $filters): array
    {
        return match ($report) {
            'purchase_list' => $this->reportPurchaseList($filters),
            'purchase_details' => $this->reportPurchaseDetails($filters),
            'division_list' => $this->reportDivisionList($filters),
            'group_list' => $this->reportGroupList($filters),
            'item_list' => $this->reportItemList($filters),
            'supplier_list' => $this->reportSupplierList($filters),
            'sales_items_without_recipe' => $this->reportSalesItemsWithoutRecipe($filters),
            'inventory_history' => $this->reportInventoryHistory($filters),
            'inventory_worksheet' => $this->reportInventoryWorksheet($filters),
            'stock_movement_supplier' => $this->reportStockMovementBySupplier($filters),
            default => [collect(), []],
        };
    }

    protected function reportPurchaseList(array $filters): array
    {
        $rows = InventoryPurchase::with(['supplier', 'location.branch'])
            ->when($filters['company_id'], fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when($filters['brand_id'], fn ($q) => $q->where('brand_id', $filters['brand_id']))
            ->when($filters['supplier_id'], fn ($q) => $q->where('supplier_id', $filters['supplier_id']))
            ->when($filters['location_id'], fn ($q) => $q->where('location_id', $filters['location_id']))
            ->when($filters['branch_id'], fn ($q) => $q->whereHas('location', fn ($lq) => $lq->where('branch_id', $filters['branch_id'])))
            ->whereBetween('invoice_date', [$filters['start_date'], $filters['end_date']])
            ->orderByDesc('invoice_date')
            ->get()
            ->map(fn ($purchase) => [
                'invoice_date' => optional($purchase->invoice_date)->format('Y-m-d'),
                'invoice_number' => $purchase->invoice_number,
                'supplier' => $purchase->supplier?->name,
                'branch' => $purchase->location?->branch?->name,
                'location' => $purchase->location?->name,
                'status' => $purchase->status,
                'subtotal' => (float) $purchase->subtotal,
                'tax' => (float) $purchase->tax_amount,
                'total' => (float) $purchase->total_amount,
            ]);

        return [$rows, [
            ['label' => 'Purchases', 'value' => number_format($rows->count())],
            ['label' => 'Total Amount', 'value' => number_format((float) $rows->sum('total'), 2)],
        ]];
    }

    protected function reportPurchaseDetails(array $filters): array
    {
        $rows = InventoryPurchaseItem::with(['purchase.supplier', 'purchase.location.branch', 'inventoryItem.stockUnit'])
            ->whereHas('purchase', function ($q) use ($filters) {
                $q->when($filters['company_id'], fn ($sq) => $sq->where('company_id', $filters['company_id']))
                    ->when($filters['brand_id'], fn ($sq) => $sq->where('brand_id', $filters['brand_id']))
                    ->when($filters['supplier_id'], fn ($sq) => $sq->where('supplier_id', $filters['supplier_id']))
                    ->when($filters['location_id'], fn ($sq) => $sq->where('location_id', $filters['location_id']))
                    ->when($filters['branch_id'], fn ($sq) => $sq->whereHas('location', fn ($lq) => $lq->where('branch_id', $filters['branch_id'])))
                    ->whereBetween('invoice_date', [$filters['start_date'], $filters['end_date']]);
            })
            ->orderByDesc('id')
            ->get()
            ->map(fn ($item) => [
                'invoice_number' => $item->purchase?->invoice_number,
                'invoice_date' => optional($item->purchase?->invoice_date)->format('Y-m-d'),
                'supplier' => $item->purchase?->supplier?->name,
                'branch' => $item->purchase?->location?->branch?->name,
                'inventory_item' => $item->inventoryItem?->name,
                'quantity' => (float) $item->quantity_buying,
                'unit' => $item->inventoryItem?->stockUnit?->symbol,
                'unit_cost' => (float) $item->unit_cost,
                'line_total' => (float) $item->line_total,
            ]);

        return [$rows, [
            ['label' => 'Purchase Lines', 'value' => number_format($rows->count())],
            ['label' => 'Line Total', 'value' => number_format((float) $rows->sum('line_total'), 2)],
        ]];
    }

    protected function reportDivisionList(array $filters): array
    {
        $rows = InvDivision::with(['category'])
            ->when($filters['brand_id'], fn ($q) => $q->whereHas('category', fn ($cq) => $cq->where('brand_id', $filters['brand_id'])))
            ->orderBy('name')
            ->get()
            ->map(fn ($division) => [
                'division' => $division->name,
                'category' => $division->category?->name,
                'items_count' => $division->items()->count(),
                'status' => $division->is_active ? 'Active' : 'Inactive',
                'sort_order' => $division->sort_order,
            ]);

        return [$rows, [['label' => 'Divisions', 'value' => number_format($rows->count())]]];
    }

    protected function reportGroupList(array $filters): array
    {
        $rows = InvGroup::with(['division.category'])
            ->when($filters['brand_id'], fn ($q) => $q->whereHas('division.category', fn ($cq) => $cq->where('brand_id', $filters['brand_id'])))
            ->orderBy('name')
            ->get()
            ->map(fn ($group) => [
                'group' => $group->name,
                'division' => $group->division?->name,
                'category' => $group->division?->category?->name,
                'items_count' => $group->items()->count(),
                'status' => $group->is_active ? 'Active' : 'Inactive',
            ]);

        return [$rows, [['label' => 'Groups', 'value' => number_format($rows->count())]]];
    }

    protected function reportItemList(array $filters): array
    {
        $rows = $this->inventoryStatusBaseQuery(request())
            ->with(['branch', 'category', 'division', 'group', 'supplier', 'location'])
            ->orderBy('name')
            ->get()
            ->map(fn ($item) => [
                'code' => $item->code,
                'item' => $item->name,
                'branch' => $item->branch?->name ?? $item->location?->branch?->name,
                'category' => $item->category?->name,
                'division' => $item->division?->name,
                'group' => $item->group?->name,
                'supplier' => $item->supplier?->name,
                'location' => $item->location?->name,
                'cost_price' => (float) $item->cost_price,
                'current_stock' => (float) $item->current_stock,
            ]);

        return [$rows, [['label' => 'Inventory Items', 'value' => number_format($rows->count())]]];
    }

    protected function reportSupplierList(array $filters): array
    {
        $rows = Supplier::query()
            ->when($filters['company_id'], fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when($filters['brand_id'], fn ($q) => $q->where('brand_id', $filters['brand_id']))
            ->orderBy('name')
            ->get()
            ->map(fn ($supplier) => [
                'supplier' => $supplier->name,
                'contact_person' => $supplier->contact_person,
                'phone' => $supplier->phone,
                'email' => $supplier->email,
                'purchases' => $supplier->purchases()->count(),
                'status' => $supplier->is_active ? 'Active' : 'Inactive',
            ]);

        return [$rows, [['label' => 'Suppliers', 'value' => number_format($rows->count())]]];
    }

    protected function reportSalesItemsWithoutRecipe(array $filters): array
    {
        $rows = Product::query()
            ->with(['brand', 'category'])
            ->when($filters['brand_id'], fn ($q) => $q->where('brand_id', $filters['brand_id']))
            ->doesntHave('recipeItems')
            ->orderBy('name')
            ->get()
            ->map(fn ($product) => [
                'item' => $product->name,
                'sku' => $product->sku,
                'brand' => $product->brand?->name,
                'category' => $product->category?->name,
                'price' => (float) $product->price,
                'status' => $product->is_active ? 'Active' : 'Inactive',
            ]);

        return [$rows, [['label' => 'Items Without Recipe', 'value' => number_format($rows->count())]]];
    }

    protected function reportInventoryHistory(array $filters): array
    {
        $adjustments = InventoryAdjustment::with(['inventoryItem', 'location.branch', 'user'])
            ->when($filters['company_id'], fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when($filters['brand_id'], fn ($q) => $q->where('brand_id', $filters['brand_id']))
            ->when($filters['location_id'], fn ($q) => $q->where('location_id', $filters['location_id']))
            ->when($filters['branch_id'], fn ($q) => $q->whereHas('location', fn ($lq) => $lq->where('branch_id', $filters['branch_id'])))
            ->whereBetween('created_at', [$filters['start_date'], $filters['end_date']])
            ->get()
            ->map(fn ($row) => [
                'date' => optional($row->created_at)->format('Y-m-d H:i'),
                'source' => 'Adjustment',
                'item' => $row->inventoryItem?->name,
                'branch' => $row->location?->branch?->name,
                'location' => $row->location?->name,
                'movement' => (float) $row->adjustment_amount,
                'before_qty' => (float) $row->quantity_before,
                'after_qty' => (float) $row->quantity_after,
                'reason' => $row->reason,
                'reference' => $row->number,
                'user' => $row->user?->name,
            ]);

        $wastage = Wastage::with(['inventoryItem', 'location.branch', 'user'])
            ->when($filters['company_id'], fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when($filters['brand_id'], fn ($q) => $q->where('brand_id', $filters['brand_id']))
            ->when($filters['location_id'], fn ($q) => $q->where('location_id', $filters['location_id']))
            ->when($filters['branch_id'], fn ($q) => $q->whereHas('location', fn ($lq) => $lq->where('branch_id', $filters['branch_id'])))
            ->whereBetween('wastage_date', [$filters['start_date']->toDateString(), $filters['end_date']->toDateString()])
            ->get()
            ->map(fn ($row) => [
                'date' => optional($row->wastage_date)->format('Y-m-d'),
                'source' => 'Wastage',
                'item' => $row->inventoryItem?->name,
                'branch' => $row->location?->branch?->name,
                'location' => $row->location?->name,
                'movement' => -(float) $row->quantity,
                'before_qty' => null,
                'after_qty' => null,
                'reason' => $row->wastageReason?->name ?? 'Wastage',
                'reference' => $row->number,
                'user' => $row->user?->name,
            ]);

        $rows = $adjustments->concat($wastage)->sortByDesc('date')->values();

        return [$rows, [['label' => 'History Rows', 'value' => number_format($rows->count())]]];
    }

    protected function reportInventoryWorksheet(array $filters): array
    {
        $rows = $this->inventoryStatusBaseQuery(request())
            ->with(['branch', 'location', 'stockUnit'])
            ->orderBy('name')
            ->get()
            ->map(fn ($item) => [
                'item' => $item->name,
                'branch' => $item->branch?->name ?? $item->location?->branch?->name,
                'location' => $item->location?->name,
                'system_stock' => (float) $item->current_stock,
                'counted_stock' => '',
                'variance' => '',
                'unit' => $item->stockUnit?->symbol,
            ]);

        return [$rows, [['label' => 'Worksheet Lines', 'value' => number_format($rows->count())]]];
    }

    protected function reportStockMovementBySupplier(array $filters): array
    {
        $rows = InventoryPurchaseItem::with(['purchase.supplier', 'purchase.location.branch', 'inventoryItem'])
            ->whereHas('purchase', function ($q) use ($filters) {
                $q->when($filters['company_id'], fn ($sq) => $sq->where('company_id', $filters['company_id']))
                    ->when($filters['brand_id'], fn ($sq) => $sq->where('brand_id', $filters['brand_id']))
                    ->when($filters['supplier_id'], fn ($sq) => $sq->where('supplier_id', $filters['supplier_id']))
                    ->when($filters['branch_id'], fn ($sq) => $sq->whereHas('location', fn ($lq) => $lq->where('branch_id', $filters['branch_id'])))
                    ->whereBetween('invoice_date', [$filters['start_date'], $filters['end_date']]);
            })
            ->get()
            ->groupBy(fn ($item) => $item->purchase?->supplier?->name ?: 'Unknown Supplier')
            ->map(fn ($items, $supplier) => [
                'supplier' => $supplier,
                'branches' => $items->pluck('purchase.location.branch.name')->filter()->unique()->implode(', '),
                'purchase_lines' => $items->count(),
                'items_received' => round((float) $items->sum('quantity_buying'), 2),
                'total_cost' => round((float) $items->sum('line_total'), 2),
            ])
            ->values()
            ->sortByDesc('total_cost')
            ->values();

        return [$rows, [
            ['label' => 'Suppliers', 'value' => number_format($rows->count())],
            ['label' => 'Total Cost', 'value' => number_format((float) $rows->sum('total_cost'), 2)],
        ]];
    }


}
