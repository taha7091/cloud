<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyChangeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CompanyChangeRequestController extends Controller
{
    public function index()
    {
        $changeRequests = CompanyChangeRequest::with(['company', 'requester', 'reviewer'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.company-change-requests.index', compact('changeRequests'));
    }

    public function approve(Request $request, CompanyChangeRequest $changeRequest)
    {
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
            }
        });

        return redirect()->back()->with('success', 'Change request approved successfully.');
    }

    public function reject(Request $request, CompanyChangeRequest $changeRequest)
    {
        $request->validate([
            'review_notes' => 'required|string|max:500'
        ]);

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_notes' => $request->review_notes
        ]);

        return redirect()->back()->with('success', 'Change request rejected.');
    }
}
