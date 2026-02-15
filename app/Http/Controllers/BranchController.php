<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Brand;
use App\Models\Branch;

class BranchController extends Controller
{
    public function index() { return Branch::all(); }
    public function store(Request $r) { return Branch::create($r->validate(['name'=>'required','company_id'=>'required|exists:companies,id','brand_id'=>'nullable|exists:brands,id'])); }

    /**
     * Get branch by ID
     * Public endpoint for POS activation
     */
    public function show($id)
    {
        try {
            $branch = Branch::with('company')->find($id);

            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            // Return a JSON response with 'success' and 'data' keys
            return response()->json([
                'success' => true,
                'data' => $branch
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching branch: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get branch device information including current usage
     */
    public function getDeviceInfo($id)
    {
        try {
            $branch = Branch::with('company')->find($id);

            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            $company = $branch->company;

            return response()->json([
                'success' => true,
                'data' => [
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'company_id' => $company->id ?? null,
                    'company_name' => $company->name ?? 'Unknown Company',
                    'device_limit' => $company->device_limit ?? 1,
                    'active_devices' => $company->active_device_count ?? 0,
                    'remaining_slots' => ($company->device_limit ?? 1) - ($company->active_device_count ?? 0),
                    'can_activate_more' => ($company->active_device_count ?? 0) < ($company->device_limit ?? 1),
                    'license_valid' => $company ? $company->hasValidLicense() : false,
                    'license_expiry' => $company->license_expiry ?? null,
                    'status' => $branch->status ?? 'active'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching branch device info: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $r, Branch $branch) { $branch->update($r->all()); return $branch; }
    public function destroy(Branch $branch) { $branch->delete(); return response()->noContent(); }
}
