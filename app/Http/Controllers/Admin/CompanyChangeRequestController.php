<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Company;
use App\Models\CompanyChangeRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompanyChangeRequestController extends Controller
{
    public function __construct(private NotificationService $notificationService)
    {
    }

    private function canReviewRequests(): bool
    {
        $user = Auth::user();
        $hasChangeRequestPermission = (bool) data_get($user?->support_permissions, 'change_requests', false);

        return (bool) (
            $user
            && (
                $user->isMasterAdmin()
                || $user->hasSupportPermission('change_requests')
                || $hasChangeRequestPermission
            )
        );
    }

    public function index()
    {
        if (!$this->canReviewRequests()) {
            abort(403, 'Access denied.');
        }

        $changeRequests = CompanyChangeRequest::with(['company', 'requester', 'reviewer'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.company-change-requests.index', compact('changeRequests'));
    }

    public function approve(Request $request, CompanyChangeRequest $changeRequest)
    {
        if (!$this->canReviewRequests()) {
            abort(403, 'Access denied.');
        }

        $request->validate([
            'review_notes' => 'nullable|string|max:500'
        ]);

        DB::transaction(function () use ($changeRequest, $request) {
            // Update the change request
            $changeRequest->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'review_notes' => $request->review_notes
            ]);

            // Update the company with the new value
            $company = $changeRequest->company;
            if ($changeRequest->field_type === 'name') {
                $company->update(['name' => $changeRequest->requested_value]);
            } elseif ($changeRequest->field_type === 'email') {
                $company->update(['contact_email' => $changeRequest->requested_value]);
            } elseif ($changeRequest->field_type === 'phone') {
                $company->update(['contact_phone' => $changeRequest->requested_value]);
            } elseif ($changeRequest->field_type === 'brand_name') {
                $brand = $company->brands()->find($changeRequest->entity_id);
                if ($brand) {
                    $brand->update(['name' => $changeRequest->requested_value]);
                }
            } elseif ($changeRequest->field_type === 'branch_name') {
                $branch = $company->branches()->find($changeRequest->entity_id);
                if ($branch) {
                    $branch->update(['name' => $changeRequest->requested_value]);
                }
            } elseif ($changeRequest->field_type === 'add_brand_default_data') {
                $brand = null;
                if ($changeRequest->entity_id) {
                    $brand = $company->brands()->find($changeRequest->entity_id);
                }

                if (!$brand) {
                    $brand = Brand::firstOrCreate(
                        ['company_id' => $company->id, 'name' => $company->name . ' Brand'],
                        ['description' => 'Default brand for ' . $company->name]
                    );
                }

                $this->runDefaultSeeders($brand);
            }
        });

        $this->notifyRequester($changeRequest->fresh(['requester']), 'approved');

        return redirect()->back()->with('success', 'Change request approved successfully.');
    }

    public function reject(Request $request, CompanyChangeRequest $changeRequest)
    {
        if (!$this->canReviewRequests()) {
            abort(403, 'Access denied.');
        }

        $request->validate([
            'review_notes' => 'required|string|max:500'
        ]);

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_notes' => $request->review_notes
        ]);

        $this->notifyRequester($changeRequest->fresh(['requester']), 'rejected');

        return redirect()->back()->with('success', 'Change request rejected.');
    }

    private function notifyRequester(CompanyChangeRequest $changeRequest, string $decision): void
    {
        if (!$changeRequest->requester) {
            return;
        }

        $reviewer = Auth::user();
        $statusLabel = $decision === 'approved' ? 'approved' : 'rejected';

        $this->notificationService->createForUser($changeRequest->requester, [
            'created_by' => $reviewer?->id,
            'type' => 'company_change_request_reviewed',
            'title' => 'Your request was ' . $statusLabel,
            'message' => sprintf(
                '%s %s your %s request for %s.',
                $reviewer?->name ?? 'An administrator',
                $statusLabel,
                str_replace('_', ' ', $changeRequest->field_type),
                $changeRequest->company?->name ?? 'your company'
            ),
            'action_url' => route('admin.company-info.index'),
            'data' => [
                'change_request_id' => $changeRequest->id,
                'company_id' => $changeRequest->company_id,
                'field_type' => $changeRequest->field_type,
                'status' => $changeRequest->status,
                'review_notes' => $changeRequest->review_notes,
            ],
        ]);
    }

    private function runDefaultSeeders(Brand $brand): void
    {
        (new \Database\Seeders\InvCategorySeeder())
            ->setBrandId($brand->id)
            ->run();

        (new \Database\Seeders\InvDivisionSeeder())
            ->setBrandId($brand->id)
            ->run();

        (new \Database\Seeders\InvGroupSeeder())
            ->setBrandId($brand->id)
            ->run();

        (new \Database\Seeders\DiscountSeeder())->run();
        (new \Database\Seeders\DepartmentSeeder())->run();

        $this->createDefaultPOSUsers($brand);
    }

    private function createDefaultPOSUsers(Brand $brand): void
    {
        $emailCompany = strtolower(str_replace(' ', '', $brand->company->name));

        User::updateOrCreate(
            [
                'company_id' => $brand->company_id,
                'email' => 'manager@' . $emailCompany . '.com',
            ],
            [
                'name' => 'Manager',
                'password' => '',
                'role' => 'manager',
                'pin' => '1111',
            ]
        );

        User::updateOrCreate(
            [
                'company_id' => $brand->company_id,
                'email' => 'cashier@' . $emailCompany . '.com',
            ],
            [
                'name' => 'Cashier',
                'password' => '',
                'role' => 'cashier',
                'pin' => '3333',
            ]
        );
    }
}
