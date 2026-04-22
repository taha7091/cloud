<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Branch;
use App\Models\Company;
use App\Models\PosDevice;
use App\Models\User;
use Carbon\Carbon;

class MacActivationController extends Controller
{
    /**
     * Activate device with MAC address binding to company
     */
    public function activateDevice(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'activation_key' => 'required|string',
            'mac_address' => 'required|string|min:12', // Accept any string with minimum 12 characters
            'device_fingerprint' => 'required|string',
            'hardware_info' => 'required|array',
            'app_version' => 'required|string'
        ]);

        DB::beginTransaction();

        try {
            $company = Company::findOrFail($validated['company_id']);

            // Verify activation key matches company license key
            if ($company->license_key !== $validated['activation_key']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid activation key for this company'
                ], 400);
            }

            // Check if company is active and license is valid
            if ($company->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'Company license is not active'
                ], 400);
            }

            if ($company->license_expiry && $company->license_expiry < now()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company license has expired'
                ], 400);
            }

            // Normalize MAC address - remove separators and convert to uppercase
            $macAddress = strtoupper(str_replace([':', '-', ' '], '', $validated['mac_address']));
            $activatedMacs = $company->activated_mac_addresses ?? [];

            // Check if this MAC address is already activated for this company
            $existingActivation = collect($activatedMacs)->firstWhere('mac_address', $macAddress);
            
            if ($existingActivation) {
                // MAC already activated for this company - return success with existing info
                return response()->json([
                    'success' => true,
                    'message' => 'Device already activated for this company',
                    'device_info' => [
                        'company_id' => $company->id,
                        'company_name' => $company->name,
                        'mac_address' => $validated['mac_address'],
                        'activated_at' => $existingActivation['activated_at'],
                        'device_fingerprint' => $validated['device_fingerprint']
                    ]
                ]);
            }

            // Check device limit before adding new activation
            $deviceLimit = $company->max_devices ?? $company->pos_limit ?? 1;
            $currentActiveDevices = count($activatedMacs);

            if ($currentActiveDevices >= $deviceLimit) {
                return response()->json([
                    'success' => false,
                    'message' => "❌ DEVICE LIMIT EXCEEDED!\n\nYou have exceeded the registered license limit.\n\nCompany: {$company->name}\nRegistered devices: {$currentActiveDevices}/{$deviceLimit}\n\nContact support to upgrade your license or deactivate unused devices.",
                    'error_type' => 'DEVICE_LIMIT_EXCEEDED',
                    'limit_info' => [
                        'device_limit' => $deviceLimit,
                        'active_devices' => $currentActiveDevices,
                        'remaining_slots' => 0,
                        'company_name' => $company->name
                    ]
                ], 403);
            }

            // Add new MAC address activation
            $newActivation = [
                'mac_address' => $macAddress,
                'formatted_mac' => $validated['mac_address'],
                'device_fingerprint' => $validated['device_fingerprint'],
                'hardware_info' => $validated['hardware_info'],
                'app_version' => $validated['app_version'],
                'activated_at' => now()->toISOString(),
                'last_seen' => now()->toISOString()
            ];

            $activatedMacs[] = $newActivation;
            $company->activated_mac_addresses = $activatedMacs;
            $company->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Device activated successfully',
                'device_info' => [
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                    'mac_address' => $validated['mac_address'],
                    'activated_at' => $newActivation['activated_at'],
                    'device_fingerprint' => $validated['device_fingerprint']
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Activation failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if MAC address is activated for a company
     */
    public function checkMacActivation(Request $request)
    {
        $validated = $request->validate([
            'company_id' => 'required|exists:companies,id',
            'mac_address' => 'required|string'
        ]);

        $company = Company::findOrFail($validated['company_id']);
        $macAddress = strtoupper(str_replace([':', '-', ' '], '', $validated['mac_address']));
        $activatedMacs = $company->activated_mac_addresses ?? [];

        $activation = collect($activatedMacs)->firstWhere('mac_address', $macAddress);

        if ($activation) {
            // Update last seen timestamp
            $activatedMacs = collect($activatedMacs)->map(function ($mac) use ($macAddress) {
                if ($mac['mac_address'] === $macAddress) {
                    $mac['last_seen'] = now()->toISOString();
                }
                return $mac;
            })->toArray();

            $company->activated_mac_addresses = $activatedMacs;
            $company->save();

            return response()->json([
                'success' => true,
                'activated' => true,
                'device_info' => [
                    'company_id' => $company->id,
                    'company_name' => $company->name,
                    'mac_address' => $activation['formatted_mac'],
                    'activated_at' => $activation['activated_at'],
                    'last_seen' => $activation['last_seen']
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'activated' => false,
            'message' => 'MAC address not activated for this company'
        ]);
    }

    /**
     * Reset MAC address for a company (Master Admin only)
     */
    public function resetMacAddress(Request $request)
    {
        // Check if user is master admin
        $user = Auth::user();
        if (!$user || !$user->isMasterAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only master admin can reset MAC addresses.'
            ], 403);
        }

        $validated = $request->validate([
            'pos_device_id' => 'required_without:device_fingerprint|exists:pos_devices,id',
            'device_fingerprint' => 'nullable|string',
            'reason' => 'nullable|string|max:255'
        ]);

        $device = null;

        if (!empty($validated['device_fingerprint'])) {
            $device = PosDevice::where('device_fingerprint', $validated['device_fingerprint'])->first();
        } elseif (!empty($validated['pos_device_id'])) {
            $device = PosDevice::find($validated['pos_device_id']);
        }

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'POS device not found'
            ], 404);
        }

        try {
            $device->resetMacAddress($user->id, $validated['reason'] ?? 'Admin reset from MAC Management');
            return response()->json([
                'success' => true,
                'message' => 'POS device MAC address reset successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reset MAC address: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all activated MAC addresses for a company (Master Admin only)
     */
    public function getCompanyMacAddresses(Request $request, $companyId)
    {
        // Check if user is master admin
        $user = Auth::user();
        if (!$user || !$user->isMasterAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only master admin can view MAC addresses.'
            ], 403);
        }

        $company = Company::findOrFail($companyId);
        $activatedMacs = $company->activated_mac_addresses ?? [];

        return response()->json([
            'success' => true,
            'data' => [
                'company_id' => $company->id,
                'company_name' => $company->name,
                'activated_mac_addresses' => $activatedMacs,
                'total_activated' => count($activatedMacs)
            ]
        ]);
    }

    /**
     * Get all companies with their MAC addresses (Master Admin only)
     */
    public function getAllCompaniesWithMacs(Request $request)
    {
        // Check if user is master admin
        $user = Auth::user();
        if (!$user || !$user->isMasterAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Only master admin can view this information.'
            ], 403);
        }

        $branchId = $request->integer('branch_id');
        $search = trim((string) $request->input('search', ''));

        if (!$branchId && $search === '') {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        $branchIds = Branch::query()
            ->when($branchId, function ($query) use ($branchId) {
                $query->where('id', $branchId);
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', '%' . $search . '%');

                    if (ctype_digit($search)) {
                        $inner->orWhere('id', (int) $search);
                    }
                });
            })
            ->pluck('id');

        if ($branchIds->isEmpty()) {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        $companies = Company::select(['id', 'name', 'status', 'license_expiry', 'max_devices', 'pos_limit'])
            ->whereHas('activePosDevices', function ($query) {
                $query->whereNotNull('mac_address')
                    ->where('mac_address', '!=', '');
            })
            ->whereHas('branches', function ($query) use ($branchIds) {
                $query->whereIn('id', $branchIds);
            })
            ->orderBy('name')
            ->get()
            ->map(function ($company) use ($branchIds) {
                $posDevices = PosDevice::with('branch')
                    ->where('is_activated', true)
                    ->whereHas('branch', function ($query) use ($company, $branchIds) {
                        $query->where('company_id', $company->id)
                            ->whereIn('id', $branchIds);
                    })
                    ->whereNotNull('mac_address')
                    ->where('mac_address', '!=', '')
                    ->get()
                    ->map(function ($device) {
                        return [
                            'id' => $device->id,
                            'mac_address' => strtoupper(str_replace([':', '-', ' '], '', $device->mac_address)),
                            'formatted_mac' => $device->mac_address,
                            'device_fingerprint' => $device->device_fingerprint,
                            'hardware_info' => $device->hardware_info,
                            'app_version' => $device->app_version,
                            'activated_at' => optional($device->activated_at)->toISOString(),
                            'last_seen' => optional($device->last_seen)->toISOString(),
                            'device_name' => $device->device_name,
                            'branch_id' => $device->branch_id,
                            'branch_name' => $device->branch->name ?? 'Unknown',
                            'source' => 'pos_device'
                        ];
                    })
                    ->toArray();

                $deviceLimit = $company->max_devices ?? $company->pos_limit ?? 1;
                $activatedPosDeviceCount = count($posDevices);

                return [
                    'id' => $company->id,
                    'name' => $company->name,
                    'status' => $company->status,
                    'license_expiry' => $company->license_expiry,
                    'activated_pos_device_count' => $activatedPosDeviceCount,
                    'device_limit' => $deviceLimit,
                    'remaining_slots' => max(0, $deviceLimit - $activatedPosDeviceCount),
                    'can_activate_more' => $activatedPosDeviceCount < $deviceLimit,
                    'activated_mac_addresses' => $posDevices
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $companies
        ]);
    }
}
