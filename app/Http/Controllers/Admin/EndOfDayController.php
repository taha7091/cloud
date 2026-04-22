<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use App\Traits\HasCompanyCurrencies;

class EndOfDayController extends Controller
{
    use HasCompanyCurrencies;
    /**
     * Display historical sales page for web interface
     */
    public function historicalSales(Request $request)
    {
        $user = auth()->user();

        // Get filter parameters
        $days = $request->get('days', 30);
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        // Build query for historical sales
        $query = \DB::table('cloud_sales')
            ->selectRaw('
                DATE(sale_date) as date,
                COUNT(*) as total_sales,
                SUM(total_amount) as total_amount,
                SUM((SELECT COALESCE(SUM(quantity), 0) FROM cloud_sale_items WHERE cloud_sale_items.cloud_sale_id = cloud_sales.id)) as total_items_sold,
                AVG(total_amount) as average_sale
            ')
            ->where('branch_id', $user->branch_id);

        // Apply branch filter if user has branch restriction
        if ($user->branch_id) {
            $query->where('branch_id', $user->branch_id);
        }

        // Apply date filters
        if ($startDate && $endDate) {
            $query->whereBetween('sale_date', [$startDate, $endDate]);
        } elseif ($days && $days !== 'all') {
            $query->where('sale_date', '>=', now()->subDays((int) $days));
        }

        $salesData = $query
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        // Get payment methods for each day
        $historicalSales = $salesData->map(function ($day) use ($user) {
            $paymentMethods = \DB::table('cloud_sales')
                ->selectRaw('payment_method, SUM(total_amount) as amount')
                ->where('branch_id', $user->branch_id)
                ->whereDate('sale_date', $day->date)
                ->groupBy('payment_method')
                ->pluck('amount', 'payment_method')
                ->toArray();

            return [
                'date' => $day->date,
                'total_sales' => (int) $day->total_sales,
                'total_amount' => (float) $day->total_amount,
                'total_items_sold' => (int) $day->total_items_sold,
                'average_sale' => (float) $day->average_sale,
                'payment_methods' => $paymentMethods,
            ];
        });

        $reportCurrency = $this->resolveReportCurrencyContext($user->company_id ?? null, $user->branch_id);
        $baseSymbol = $reportCurrency['base']->symbol ?? $reportCurrency['base']->code ?? '$';

        return view('admin.reports.end-of-day', compact(
            'historicalSales',
            'days',
            'startDate',
            'endDate',
            'reportCurrency',
            'baseSymbol'
        ));
    }
}
