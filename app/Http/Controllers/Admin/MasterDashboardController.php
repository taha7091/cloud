<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\Brand;
use App\Models\PosDevice;
use App\Models\Sale;
use App\Models\CustomerCall;
use Carbon\Carbon;

class MasterDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $thirtyDaysAgo = Carbon::now()->subDays(30);

        // Aggregate stats across all companies
        $totalCompanies = Company::count();
        $totalBrands = Brand::count();
        $activePosDevices = PosDevice::where('status', 'active')->where('is_activated', true)->count();
        $totalRevenue30Days = Sale::where('created_at', '>=', $thirtyDaysAgo)->sum('total_amount');
        $openSupportTickets = CustomerCall::where('status', 'open')->orWhere('status', 'pending')->count();
        $todaysRevenue = Sale::whereDate('created_at', $today)->sum('total_amount');
        $recentCompanies = Company::withCount(['brands', 'branches', 'posDevices'])->latest()->limit(10)->get();

        // Recent support calls
        $recentSupportCalls = CustomerCall::with('company')
            ->where('status', 'open')
            ->orWhere('status', 'pending')
            ->latest()
            ->limit(8)
            ->get();

// Top performing companies by revenue (last 30 days)
$topCompanies = collect();
$companyIds = Company::select('companies.id')
    ->join('brands', 'companies.id', '=', 'brands.company_id')
    ->join('branches', 'brands.id', '=', 'branches.brand_id')
    ->join('sales', 'branches.id', '=', 'sales.branch_id')
    ->where('sales.created_at', '>=', $thirtyDaysAgo)
    ->groupBy('companies.id')
    ->orderByRaw('SUM(sales.total_amount) DESC')
    ->limit(6)
    ->pluck('companies.id');
foreach ($companyIds as $id) {
    $company = Company::find($id);
    $revenue = Sale::join('branches', 'sales.branch_id', '=', 'branches.id')
        ->join('brands', 'brands.id', '=', 'branches.brand_id')
        ->where('brands.company_id', $id)
        ->where('sales.created_at', '>=', $thirtyDaysAgo)
        ->sum('sales.total_amount');
    $company->total_revenue = $revenue;
    $topCompanies->push($company);
}

        return view('admin.master-dashboard.index', compact(
            'totalCompanies',
            'totalBrands',
            'activePosDevices',
            'totalRevenue30Days',
            'openSupportTickets',
            'todaysRevenue',
            'recentCompanies',
            'recentSupportCalls',
            'topCompanies'
        ));
    }
}

