<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Company;
use App\Models\CompanyChangeRequest;

class CompanyInfoController extends Controller
{
    public function index()
    {
        $company = Auth::user()->company;
        $brands = $company->brands;
        $branches = $company->branches;
        return view('admin.company-info.index', compact('company', 'brands', 'branches'));
    }

    public function update(Request $request)
    {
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

    public function requestChange(Request $request)
    {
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
            $branch = $company->branches()->find($request->entity_id);
            if (!$branch) {
                return redirect()->back()->with('error', 'Branch not found.');
            }
            $currentValue = $branch->name;
            $entityId = $request->entity_id;
        } elseif ($request->field === 'branch_opening_hours') {
            $branch = $company->branches()->find($request->entity_id);
            if (!$branch) {
                return redirect()->back()->with('error', 'Branch not found.');
            }
            $currentValue = $branch->opening_hours;
            $entityId = $request->entity_id;
        }

        CompanyChangeRequest::create([
            'company_id' => $company->id,
            'entity_id' => $entityId,
            'requested_by' => Auth::id(),
            'field_type' => $request->field,
            'current_value' => $currentValue,
            'requested_value' => $request->value,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Change request submitted successfully.');
    }

    public function requestDataReset(Request $request)
    {
        $request->validate([
            'reset_type' => 'required|in:sales,inventory,all',
        ]);

        $company = Auth::user()->company;

        try {
            // Create a special type of change request for data resets
            CompanyChangeRequest::create([
                'company_id' => $company->id,
                'entity_id' => null,
                'requested_by' => Auth::id(),
                'field_type' => 'data_reset_' . $request->reset_type,
                'current_value' => 'N/A',
                'requested_value' => 'Data reset requested for: ' . ucfirst($request->reset_type),
                'status' => 'pending',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data reset request submitted successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit data reset request. Please try again.'
            ], 500);
        }
    }
}
