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
                    'device_limit' => $branch->device_limit,
                    'active_devices' => $branch->active_device_count,
                    'remaining_slots' => $branch->remaining_device_slots,
                    'can_activate_more' => $branch->canActivateMoreDevices(),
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

    /**
     * Get branch receipt configuration for the POS app.
     */
    public function getReceiptConfig(Request $request, $id)
    {
        try {
            $user = $request->user();
            $branch = Branch::with('company')->find($id);

            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            if ($user && $user->company_id && $branch->company_id !== $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized to access this branch receipt configuration'
                ], 403);
            }

            $meta = [
                'name' => $branch->name ?: ($branch->company->name ?? 'Branch'),
                'address' => $branch->address ?: ($branch->company->address ?? ''),
                'registrationNumber' => $branch->registration_number ?? '',
                'phone' => $branch->phone ?: ($branch->company->contact_phone ?? ''),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'name' => $meta['name'],
                    'address' => $meta['address'],
                    'registration_number' => $branch->registration_number ?? '',
                    'phone' => $meta['phone'],
                    'lines' => [
                        $branch->receipt_line_1 ?? '',
                        $branch->receipt_line_2 ?? '',
                        $branch->receipt_line_3 ?? '',
                        $branch->receipt_line_4 ?? '',
                    ],
                    'meta' => $meta,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching branch receipt configuration: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $r, Branch $branch) { $branch->update($r->all()); return $branch; }
    public function destroy(Branch $branch) { $branch->delete(); return response()->noContent(); }
}
