<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Company;
use App\Models\Branch;
use App\Models\CompanyChangeRequest;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Schema;
use App\Traits\HasCompanyCurrencies;

class CompanyInfoController extends Controller
{
    use HasCompanyCurrencies;

    public function __construct(private NotificationService $notificationService)
    {
    }

    public function index()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'admin', 403, 'Access denied. Company admin privileges required.');

        $company = $user->company;
        abort_unless($company, 403, 'No company found. Please ensure your account is associated with a company.');

        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');

        $brands = $company->brands()
            ->when($selectedBrandId, fn ($q) => $q->where('id', $selectedBrandId))
            ->get();

        $branches = $company->branches()
            ->withCount('sales')
            ->when($selectedBrandId, fn ($q) => $q->where('brand_id', $selectedBrandId))
            ->get();

        $currencies = \App\Models\Currency::where('company_id', $company->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $baseCurrency = $currencies->firstWhere('is_base', true);

        return view('admin.company-info.index', compact('company', 'brands', 'branches', 'currencies', 'baseCurrency'));
    }

    public function update(Request $request)
    {
        abort_unless(Auth::user() && Auth::user()->role === 'admin', 403, 'Access denied. Company admin privileges required.');

        $request->validate([
            'address' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        $company = Auth::user()->company;
        $company->update([
            'address' => $request->address,
            'contact_email' => $request->email,
        ]);

        return redirect()->back()->with('success', 'Company information updated successfully.');
    }

    public function updateBranchInfo(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'admin', 403, 'Access denied. Company admin privileges required.');
        $company = $user->company;
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');

        $validated = $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'phone' => 'nullable|string|max:20',
            'registration_number' => 'nullable|string|max:255',
            'secondary_currency' => 'nullable|string|max:10',
            'receipt_line_1' => 'nullable|string|max:255',
            'receipt_line_2' => 'nullable|string|max:255',
            'receipt_line_3' => 'nullable|string|max:255',
            'receipt_line_4' => 'nullable|string|max:255',
        ]);

        $branchQuery = Branch::where('company_id', $company->id);
        if ($selectedBrandId) {
            $branchQuery->where('brand_id', $selectedBrandId);
        }

        $branch = $branchQuery->findOrFail($validated['branch_id']);

        if (!empty($validated['secondary_currency'])) {
            $secondaryCurrencyExists = \App\Models\Currency::query()
                ->where('company_id', $company->id)
                ->where('is_active', true)
                ->where('code', strtoupper($validated['secondary_currency']))
                ->exists();

            if (!$secondaryCurrencyExists) {
                return redirect()->back()->with('error', 'Selected secondary currency is invalid.');
            }
        }

        $requestedSecondaryCurrency = !empty($validated['secondary_currency'])
            ? strtoupper($validated['secondary_currency'])
            : null;
        $currentSecondaryCurrency = $branch->secondary_currency ? strtoupper($branch->secondary_currency) : null;
        $branchHasSales = $branch->sales()->exists();

        if ($branchHasSales && $requestedSecondaryCurrency !== $currentSecondaryCurrency) {
            return redirect()->back()->with('error', 'Secondary currency cannot be changed after sales transactions exist for this branch.');
        }

        $candidateFields = [
            'phone' => $validated['phone'] ?? null,
            'registration_number' => $validated['registration_number'] ?? null,
            'secondary_currency' => $requestedSecondaryCurrency,
            'receipt_line_1' => $validated['receipt_line_1'] ?? null,
            'receipt_line_2' => $validated['receipt_line_2'] ?? null,
            'receipt_line_3' => $validated['receipt_line_3'] ?? null,
            'receipt_line_4' => $validated['receipt_line_4'] ?? null,
        ];

        $updateData = [];
        foreach ($candidateFields as $field => $value) {
            if (Schema::hasColumn('branches', $field)) {
                $updateData[$field] = $value;
            }
        }

        if (!empty($updateData)) {
            $branch->update($updateData);
        }

        return redirect()->back()->with('success', 'Branch info updated successfully.');
    }

    public function requestChange(Request $request)
    {
        abort_unless(Auth::user() && Auth::user()->role === 'admin', 403, 'Access denied. Company admin privileges required.');

        $request->validate([
            'field' => 'required|in:name,phone,brand_name,branch_name,branch_opening_hours',
            'value' => 'required|string|max:255',
            'entity_id' => 'nullable|integer',
        ]);

        $company = Auth::user()->company;
        $currentValue = '';
        $entityId = null;

        if ($request->field === 'name') {
            $currentValue = $company->name;
        } elseif ($request->field === 'phone') {
            $currentValue = $company->contact_phone;
        } elseif ($request->field === 'brand_name') {
            $brand = $company->brands()->find($request->entity_id);
            if (!$brand) {
                return redirect()->back()->with('error', 'Brand not found.');
            }
            $currentValue = $brand->name;
            $entityId = $request->entity_id;
        } elseif ($request->field === 'branch_name') {
            if (!$request->filled('entity_id')) {
                return redirect()->back()->with('error', 'Please select a branch first.');
            }
            $branch = $company->branches()->find($request->entity_id);
            if (!$branch) {
                return redirect()->back()->with('error', 'Branch not found.');
            }
            $currentValue = $branch->name;
            $entityId = $request->entity_id;
        } elseif ($request->field === 'branch_opening_hours') {
            if (!$request->filled('entity_id')) {
                return redirect()->back()->with('error', 'Please select a branch first.');
            }
            $branch = $company->branches()->find($request->entity_id);
            if (!$branch) {
                return redirect()->back()->with('error', 'Branch not found.');
            }
            $currentValue = $branch->opening_hours;
            $entityId = $request->entity_id;
        }

        $changeRequest = CompanyChangeRequest::create([
            'company_id' => $company->id,
            'entity_id' => $entityId,
            'requested_by' => Auth::id(),
            'field_type' => $request->field,
            'current_value' => $currentValue,
            'requested_value' => $request->value,
            'status' => 'pending',
        ]);

        $requester = Auth::user();
        $this->notificationService->notifyMasterAdmins([
            'created_by' => $requester?->id,
            'type' => 'company_change_request_submitted',
            'title' => 'Company change request pending approval',
            'message' => sprintf(
                '%s submitted a %s request for %s.',
                $requester?->name ?? 'A company admin',
                str_replace('_', ' ', $request->field),
                $company->name
            ),
            'action_url' => route('admin.company-change-requests.index'),
            'data' => [
                'change_request_id' => $changeRequest->id,
                'company_id' => $company->id,
                'field_type' => $changeRequest->field_type,
                'status' => $changeRequest->status,
            ],
        ]);

        return redirect()->back()->with('success', 'Change request submitted successfully.');
    }

    public function requestDataReset(Request $request)
    {
        $request->validate([
            'reset_type' => 'required|in:sales,inventory,all',
            'branch_id' => 'required|integer|exists:branches,id',
            'reason' => 'required|string|max:1000',
            'id_photo' => 'required|file|mimes:jpg,jpeg,png|max:5120',
            'reset_proof' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ]);

        $company = Auth::user()->company;

        try {
            $branch = Branch::with('brand')
                ->where('company_id', $company->id)
                ->find($request->branch_id);

            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Selected branch does not belong to your company.',
                ], 422);
            }

            $idPhotoPath = $request->file('id_photo')->store('company-change-requests/id-photos', 'public');
            $resetProofPath = $request->file('reset_proof')->store('company-change-requests/reset-proofs', 'public');

            $resetType = $request->reset_type;
            $brandName = $branch->brand?->name;
            $targetScope = $brandName
                ? "Branch: {$branch->name} | Brand: {$brandName}"
                : "Branch: {$branch->name}";

            $changeRequest = CompanyChangeRequest::create([
                'company_id' => $company->id,
                'entity_id' => $branch->id,
                'requested_by' => Auth::id(),
                'field_type' => 'data_reset_' . $resetType,
                'current_value' => $targetScope,
                'requested_value' => 'Reset ' . strtoupper($resetType) . " data (branch-based) for '{$branch->name}'",
                'request_reason' => $request->reason,
                'id_photo_path' => $idPhotoPath,
                'reset_proof_path' => $resetProofPath,
                'status' => 'pending',
            ]);

            $requester = Auth::user();
            $this->notificationService->notifyMasterAdmins([
                'created_by' => $requester?->id,
                'type' => 'company_data_reset_request_submitted',
                'title' => 'Data reset request pending approval',
                'message' => sprintf(
                    '%s requested a %s reset for %s.',
                    $requester?->name ?? 'A company admin',
                    strtoupper($resetType),
                    $branch->name
                ),
                'action_url' => route('admin.company-change-requests.index'),
                'data' => [
                    'change_request_id' => $changeRequest->id,
                    'company_id' => $company->id,
                    'branch_id' => $branch->id,
                    'field_type' => $changeRequest->field_type,
                    'status' => $changeRequest->status,
                ],
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data reset request submitted successfully.'
            ]);
        } catch (\Exception $e) {
            report($e);
            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? ('Failed to submit data reset request: ' . $e->getMessage())
                    : 'Failed to submit data reset request. Please try again.'
            ], 500);
        }
    }
}
