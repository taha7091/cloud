<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyChangeRequest;
use App\Models\CustomerCall;
use App\Models\PosDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CustomerCallController extends Controller
{
    public function index(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser || !$authUser->canAccessCustomerCalls()) {
            abort(403, 'Access denied. Customer support privileges required.');
        }

        $branchSearchId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
        $selectedBranch = null;
        $invalidCustomerId = false;
        $company = null;

        if ($branchSearchId) {
            $branchQuery = Branch::with(['brand', 'company'])
                ->where('id', $branchSearchId);

            if (!$authUser->isMasterAdmin() && $authUser->company_id) {
                $branchQuery->where('company_id', $authUser->company_id);
            }

            $selectedBranch = $branchQuery->first();
            $company = $selectedBranch?->company;
            $invalidCustomerId = !$selectedBranch;
        }
        $branches = collect();
        $brands = collect();
        $systemDownCount = 0;
        $partner = null;
        $lastOperator = null;

        if ($company) {
            $branches = Branch::with('brand')
                ->where('company_id', $company->id)
                ->orderBy('name')
                ->get();

            $brands = $company->brands()->orderBy('name')->get();
            $partner = $selectedBranch?->brand ?: $brands->first();

            $threshold = now()->subMinutes(10);
            $activeDevices = PosDevice::where('is_activated', true)
                ->whereHas('branch', function ($q) use ($company) {
                    $q->where('company_id', $company->id);
                });

            $totalActive = (clone $activeDevices)->count();
            $online = (clone $activeDevices)->where('last_seen', '>=', $threshold)->count();
            $systemDownCount = max(0, $totalActive - $online);

            $lastOperator = User::where('company_id', $company->id)
                ->orderByDesc('updated_at')
                ->first();
        }

        $recentCalls = CustomerCall::with(['customer', 'supportUser'])
            ->when(!$authUser->isMasterAdmin() && $authUser->company_id, function ($q) use ($authUser) {
                $q->where('company_id', $authUser->company_id);
            })
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.customer-calls.index', [
            'company' => $company,
            'branches' => $branches,
            'brands' => $brands,
            'systemDownCount' => $systemDownCount,
            'partner' => $partner,
            'lastOperator' => $lastOperator,
            'customerId' => $branchSearchId,
            'selectedBranch' => $selectedBranch,
            'invalidCustomerId' => $invalidCustomerId,
            'recentCalls' => $recentCalls,
            'quickQuestions' => [
                'POS Disabled',
                'License Renewal',
                'License Days',
                'Questions',
                'Report Issue',
                'Printer Problem',
                'General Support',
            ],
        ]);
    }

    public function store(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser || !$authUser->canAccessCustomerCalls()) {
            abort(403, 'Access denied. Customer support privileges required.');
        }

        $validated = $request->validate([
            'customer_id' => 'required|integer|exists:companies,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'question' => 'required|string|max:255',
            'answer' => 'nullable|string',
            'remarks' => 'nullable|string',
            'status' => 'required|in:open,in_progress,resolved,closed',
        ]);

        $company = Company::findOrFail($validated['customer_id']);
        if (!$authUser->isMasterAdmin() && $authUser->company_id && (int) $company->id !== (int) $authUser->company_id) {
            abort(403, 'You can only create calls for your own company.');
        }

        $selectedBrandId = $authUser->selected_brand_id ?: session('selected_brand_id');
        $branch = null;

        if (!empty($validated['branch_id'])) {
            $branch = Branch::where('id', $validated['branch_id'])
                ->where('company_id', $company->id)
                ->first();
        }

        if (!$branch) {
            $branch = Branch::where('company_id', $company->id)
                ->when($selectedBrandId, function ($q) use ($selectedBrandId) {
                    $q->where('brand_id', $selectedBrandId);
                })
                ->orderBy('id')
                ->first();
        }

        CustomerCall::create([
            'customer_id' => $company->id,
            'company_id' => $company->id,
            'brand_id' => $branch?->brand_id ?: $selectedBrandId,
            'branch_id' => $branch?->id,
            'support_user_id' => $authUser->id,
            'question' => $validated['question'],
            'answer' => $validated['answer'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.customer-calls.index', ['customer_id' => $branch?->id ?: $company->id])
            ->with('success', 'Customer call saved successfully.')
            ->with('refresh_after_save', true);
    }

    public function dashboard(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser || !$authUser->canAccessCustomerCallDashboard()) {
            abort(403, 'Access denied. Customer support dashboard privileges required.');
        }

        $query = CustomerCall::with(['customer', 'supportUser', 'brand', 'branch'])
            ->when(!$authUser->isMasterAdmin() && $authUser->company_id, function ($q) use ($authUser) {
                $q->where('company_id', $authUser->company_id);
            });

        if ($request->filled('customer_id')) {
            $query->where('customer_id', (int) $request->input('customer_id'));
        }
        if ($request->filled('support_user_id')) {
            $query->where('support_user_id', (int) $request->input('support_user_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        $calls = $query->latest()->paginate(20)->withQueryString();

        $statsBase = CustomerCall::query()
            ->when(!$authUser->isMasterAdmin() && $authUser->company_id, function ($q) use ($authUser) {
                $q->where('company_id', $authUser->company_id);
            });

        $statusStats = (clone $statsBase)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $supportStats = (clone $statsBase)
            ->join('users', 'users.id', '=', 'customer_calls.support_user_id')
            ->select('users.name', DB::raw('COUNT(*) as total'))
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $customers = Company::query()
            ->when(!$authUser->isMasterAdmin() && $authUser->company_id, function ($q) use ($authUser) {
                $q->where('id', $authUser->company_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        $supportUsers = User::query()
            ->when(!$authUser->isMasterAdmin() && $authUser->company_id, function ($q) use ($authUser) {
                $q->where('company_id', $authUser->company_id);
            })
            ->where(function ($q) {
                $q->where('role', 'customer_support')
                    ->orWhereHas('companyRole.privileges', function ($qq) {
                        $qq->where('can_manage_customer_calls', true);
                    });
            })
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.customer-calls.dashboard', [
            'calls' => $calls,
            'statusStats' => $statusStats,
            'supportStats' => $supportStats,
            'customers' => $customers,
            'supportUsers' => $supportUsers,
        ]);
    }

    public function submitChangeRequest(Request $request)
    {
        $authUser = Auth::user();
        if (!$authUser || !$authUser->canAccessCustomerCalls()) {
            abort(403, 'Access denied. Customer support privileges required.');
        }

        $validated = $request->validate([
            'customer_id' => 'required|integer|exists:companies,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'field_type' => 'required|in:name,email,phone,add_brand_default_data',
            'requested_value' => 'nullable|string|max:255',
            'brand_id' => 'nullable|integer|exists:brands,id',
        ]);

        $company = Company::findOrFail($validated['customer_id']);
        if (!$authUser->isMasterAdmin() && $authUser->company_id && (int) $company->id !== (int) $authUser->company_id) {
            abort(403, 'You can only create requests for your own company.');
        }

        if ($validated['field_type'] !== 'add_brand_default_data' && blank($validated['requested_value'] ?? null)) {
            return redirect()
                ->route('admin.customer-calls.index', ['customer_id' => $validated['branch_id'] ?? $company->id])
                ->with('error', 'Requested value is required for this request type.');
        }

        $brandId = null;
        $currentValue = '';
        $requestedValue = (string) ($validated['requested_value'] ?? '');

        if ($validated['field_type'] === 'name') {
            $currentValue = (string) ($company->name ?? '');
        } elseif ($validated['field_type'] === 'email') {
            $currentValue = (string) ($company->contact_email ?? '');
        } elseif ($validated['field_type'] === 'phone') {
            $currentValue = (string) ($company->contact_phone ?? '');
        } elseif ($validated['field_type'] === 'add_brand_default_data') {
            $currentValue = 'N/A';
            $brandId = $validated['brand_id'] ?? null;

            if ($brandId) {
                $brand = $company->brands()->find($brandId);
                if (!$brand) {
                    return redirect()
                        ->route('admin.customer-calls.index', ['customer_id' => $validated['branch_id'] ?? $company->id])
                        ->with('error', 'Selected brand does not belong to this customer.');
                }
                $requestedValue = 'Add default data to brand: ' . $brand->name;
            } else {
                $requestedValue = 'Add default data to default/new brand';
            }
        }

        CompanyChangeRequest::create([
            'company_id' => $company->id,
            'entity_id' => $brandId,
            'requested_by' => $authUser->id,
            'field_type' => $validated['field_type'],
            'current_value' => $currentValue,
            'requested_value' => $requestedValue,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('admin.customer-calls.index', ['customer_id' => $validated['branch_id'] ?? $company->id])
            ->with('success', 'Change request sent for master admin approval.');
    }
}
