<?php

namespace App\Http\Controllers;

use App\Models\PosDevice;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PosActivationController extends Controller
{
    /**
     * Activate a POS device - IMPROVED VERSION with MAC address support
     */
    public function activate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'activation_key' => 'required_without:branch_id|string|size:19', // Format: XXXX-XXXX-XXXX-XXXX
            'branch_id' => 'required_without:activation_key|exists:branches,id',
            'workstation_name' => 'nullable|string|max:100',
            'device_fingerprint' => 'required|string|min:10|max:255',
            'mac_address' => 'required|string|max:17', // MAC address format validation
            'hardware_info' => 'array',
            'app_version' => 'string|max:20'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid activation data',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            // Branch-first activation path.
            if ($request->filled('branch_id')) {
                return $this->activateWithBranch($request);
            }

            // Validate device fingerprint format
            if (!PosDevice::validateDeviceFingerprint($request->device_fingerprint)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid device fingerprint format'
                ], 400);
            }

            // Validate MAC address format
            if (!PosDevice::validateMacAddress($request->mac_address)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid MAC address format. Expected format: XX:XX:XX:XX:XX:XX or XX-XX-XX-XX-XX-XX'
                ], 400);
            }

            // CRITICAL: Check if device fingerprint is already in use BEFORE finding the device
            if (PosDevice::isDeviceFingerprintInUse($request->device_fingerprint)) {
                $existingDevice = PosDevice::getByFingerprint($request->device_fingerprint);
                return response()->json([
                    'success' => false,
                    'message' => 'This physical device is already activated',
                    'conflict_info' => [
                        'existing_device_name' => $existingDevice->device_name,
                        'existing_company' => $existingDevice->company->name ?? 'Unknown Company',
                        'existing_branch' => $existingDevice->branch->name ?? 'Unknown Branch',
                        'activated_at' => $existingDevice->activated_at,
                        'message' => 'Each physical device can only be activated once across the entire system.'
                    ]
                ], 409);
            }

            // Check if MAC address is already in use
            if (PosDevice::isMacAddressInUse($request->mac_address)) {
                $existingDevice = PosDevice::getByMacAddress($request->mac_address);
                return response()->json([
                    'success' => false,
                    'message' => 'MAC address is already registered to another device',
                    'conflict_info' => [
                        'existing_device_name' => $existingDevice->device_name,
                        'existing_company' => $existingDevice->company->name ?? 'Unknown Company',
                        'existing_branch' => $existingDevice->branch->name ?? 'Unknown Branch',
                        'activated_at' => $existingDevice->activated_at,
                        'message' => 'Each MAC address can only be registered to one device.'
                    ]
                ], 409);
            }

            // Find device by activation key
            $device = PosDevice::where('activation_key', $request->activation_key)->first();
            
            if (!$device) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid activation key'
                ], 404);
            }

            // Check if device is already activated
            if ($device->is_activated) {
                return response()->json([
                    'success' => false,
                    'message' => 'This POS device registration is already activated',
                    'device_info' => [
                        'device_name' => $device->device_name,
                        'activated_at' => $device->activated_at,
                        'branch' => $device->branch->name ?? 'Unknown Branch',
                        'company' => $device->company->name ?? 'Unknown Company',
                        'current_fingerprint' => $device->device_fingerprint ? substr($device->device_fingerprint, 0, 10) . '...' : null,
                        'current_mac_address' => $device->mac_address
                    ]
                ], 409);
            }

            // Check company license
            $company = $device->company;
            if (!$company || !$company->hasValidLicense()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company license is invalid or expired'
                ], 403);
            }

            if ($request->filled('workstation_name')) {
                $device->device_name = trim($request->workstation_name);
                $device->save();
            }

            // Activate the device with MAC address
            $device->activateWithMacAddress(
                $request->device_fingerprint,
                $request->mac_address,
                $request->hardware_info ?? [],
                $request->ip(),
                $request->app_version
            );

            Log::info('POS Device activated successfully with MAC address', [
                'device_id' => $device->id,
                'device_name' => $device->device_name,
                'company' => $company->name,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'device_fingerprint_preview' => substr($request->device_fingerprint, 0, 10) . '...',
                'mac_address' => $request->mac_address
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device activated successfully',
                'device_info' => [
                    'device_id' => $device->id,
                    'device_name' => $device->device_name,
                    'branch_name' => $device->branch->name ?? 'Unknown Branch',
                    'company_name' => $company->name,
                    'activated_at' => $device->activated_at,
                    'mac_address' => $device->mac_address,
                    'status' => $device->getActivationStatus()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('POS Device activation failed', [
                'activation_key' => $request->activation_key,
                'device_fingerprint_preview' => isset($request->device_fingerprint) ? substr($request->device_fingerprint, 0, 10) . '...' : 'N/A',
                'mac_address' => $request->mac_address ?? 'N/A',
                'error' => $e->getMessage(),
                'ip_address' => $request->ip(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Deactivate a POS device
     */
    public function deactivate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_fingerprint' => 'required|string',
            'reason' => 'string|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid deactivation data',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $device = PosDevice::where('device_fingerprint', $request->device_fingerprint)
                              ->where('is_activated', true)
                              ->first();

            if (!$device) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device not found or not activated'
                ], 404);
            }

            $device->deactivate($request->reason);

            Log::info('POS Device deactivated', [
                'device_id' => $device->id,
                'device_name' => $device->device_name,
                'reason' => $request->reason,
                'ip_address' => $request->ip()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device deactivated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('POS Device deactivation failed', [
                'device_fingerprint' => substr($request->device_fingerprint, 0, 10) . '...',
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Check device status
     */
    public function status(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_fingerprint' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Device fingerprint required',
                'errors' => $validator->errors()
            ], 400);
        }

        $device = PosDevice::where('device_fingerprint', $request->device_fingerprint)->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Device not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'device_info' => [
                'device_id' => $device->id,
                'device_name' => $device->device_name,
                'branch_name' => $device->branch->name ?? 'Unknown Branch',
                'company_name' => $device->company->name ?? 'Unknown Company',
                'status' => $device->getActivationStatus(),
                'last_seen' => $device->last_seen,
                'app_version' => $device->app_version,
                'mac_address' => $device->mac_address
            ]
        ]);
    }

    /**
     * Check if MAC address is already registered
     */
    public function checkMac(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mac_address' => 'required|string|max:25' // MAC address format validation
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid MAC address data',
                'errors' => $validator->errors()
            ], 400);
        }

        $isInUse = PosDevice::isMacAddressInUse($request->mac_address);
        
        return response()->json([
            'success' => true,
            'mac_address' => $request->mac_address,
            'in_use' => $isInUse,
            'message' => $isInUse ? 'MAC address is already registered' : 'MAC address is available'
        ]);
    }

    /**
     * Admin reset MAC address binding
     */
    public function resetMacAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_fingerprint' => 'required|string',
            'admin_user_id' => 'required|exists:users,id',
            'reason' => 'string|max:255|nullable'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid reset data',
                'errors' => $validator->errors()
            ], 400);
        }

        $device = PosDevice::where('device_fingerprint', $request->device_fingerprint)->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Device not found'
            ], 404);
        }

        if (!auth()->user()->isMasterAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
        }

        try {
            $device->resetMacAddress($request->admin_user_id, $request->reason);
            return response()->json([
                'success' => true,
                'message' => 'MAC address reset successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Device heartbeat - update last seen
     */
    public function heartbeat(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_fingerprint' => 'required|string',
            'app_version' => 'string|max:20',
            'additional_info' => 'array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid heartbeat data',
                'errors' => $validator->errors()
            ], 400);
        }

        $device = PosDevice::where('device_fingerprint', $request->device_fingerprint)
                          ->where('is_activated', true)
                          ->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Device not found or not activated'
            ], 404);
        }

        try {
            $device->updateHeartbeat(
                $request->app_version,
                $request->additional_info ?? []
            );

            return response()->json([
                'success' => true,
                'message' => 'Heartbeat updated',
                'server_time' => now()->toISOString()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get device activation info by key
     */
    public function getDeviceInfo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'activation_key' => 'required|string|size:19'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid activation key format',
                'errors' => $validator->errors()
            ], 400);
        }

        $device = PosDevice::where('activation_key', $request->activation_key)->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid activation key'
            ], 404);
        }

        $company = $device->company;

        return response()->json([
            'success' => true,
            'device_info' => [
                'device_name' => $device->device_name,
                'device_serial' => $device->device_serial,
                'branch_name' => $device->branch->name ?? 'Unknown Branch',
                'company_name' => $company->name ?? 'Unknown Company',
                'is_activated' => $device->is_activated,
                'can_activate' => $device->canBeActivated(),
                'branch_device_usage' => PosDevice::where('branch_id', $device->branch_id)
                    ->where('is_activated', true)
                    ->count(),
                'license_valid' => $company ? $company->hasValidLicense() : false,
                'activation_status' => $device->getActivationStatus()
            ]
        ]);
    }

    /**
     * Check if device fingerprint is available for activation
     */
    public function checkFingerprint(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_fingerprint' => 'required|string|min:10'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid device fingerprint',
                'errors' => $validator->errors()
            ], 400);
        }

        $isInUse = PosDevice::isDeviceFingerprintInUse($request->device_fingerprint);
        
        if ($isInUse) {
            $existingDevice = PosDevice::getByFingerprint($request->device_fingerprint);
            return response()->json([
                'success' => false,
                'message' => 'Device fingerprint is already in use',
                'in_use' => true,
                'existing_device' => [
                    'device_name' => $existingDevice->device_name,
                    'company_name' => $existingDevice->company->name ?? 'Unknown Company',
                    'activated_at' => $existingDevice->activated_at
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Device fingerprint is available',
            'in_use' => false
        ]);
    }

    /**
     * Transfer device to another hardware (admin only)
     */
    public function transfer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device_id' => 'required|exists:pos_devices,id',
            'new_device_fingerprint' => 'required|string|min:10',
            'reason' => 'required|string|max:255',
            'hardware_info' => 'array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid transfer data',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $device = PosDevice::findOrFail($request->device_id);
            $company = $device->company;

            // Check if company allows device transfer
            if (!$company || !$company->allow_device_transfer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device transfer not allowed for this company'
                ], 403);
            }

            // Check if new fingerprint is already used
            if (PosDevice::isDeviceFingerprintInUse($request->new_device_fingerprint)) {
                return response()->json([
                    'success' => false,
                    'message' => 'New device fingerprint is already in use'
                ], 409);
            }

            // Update device fingerprint and hardware info
            $oldFingerprint = $device->device_fingerprint;
            $device->update([
                'device_fingerprint' => $request->new_device_fingerprint,
                'hardware_info' => array_merge($device->hardware_info ?? [], [
                    'transferred_at' => now()->toISOString(),
                    'transfer_reason' => $request->reason,
                    'previous_fingerprint' => $oldFingerprint,
                    'new_hardware_info' => $request->hardware_info ?? []
                ]),
                'ip_address' => $request->ip(),
                'last_seen' => now()
            ]);

            Log::info('POS Device transferred', [
                'device_id' => $device->id,
                'old_fingerprint' => substr($oldFingerprint, 0, 10) . '...',
                'new_fingerprint' => substr($request->new_device_fingerprint, 0, 10) . '...',
                'reason' => $request->reason,
                'admin_ip' => $request->ip()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device transferred successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('POS Device transfer failed', [
                'device_id' => $request->device_id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Activate device with branch ID instead of activation key
     */
    public function activateWithBranch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'workstation_name' => 'nullable|string|max:100',
            'device_fingerprint' => 'required|string|min:10|max:255',
            'mac_address' => 'required|string|max:25',
            'hardware_info' => 'array',
            'app_version' => 'string|max:20'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid activation data',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            // Validate device fingerprint format
            if (!PosDevice::validateDeviceFingerprint($request->device_fingerprint)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid device fingerprint format'
                ], 400);
            }

            // Validate MAC address format
            if (!PosDevice::validateMacAddress($request->mac_address)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid MAC address format. Expected format: XX:XX:XX:XX:XX:XX or XX-XX-XX-XX-XX-XX'
                ], 400);
            }

            // Check if device fingerprint is already in use
            if (PosDevice::isDeviceFingerprintInUse($request->device_fingerprint)) {
                $existingDevice = PosDevice::getByFingerprint($request->device_fingerprint);
                return response()->json([
                    'success' => false,
                    'message' => 'This physical device is already activated',
                    'conflict_info' => [
                        'existing_device_name' => $existingDevice->device_name,
                        'existing_company' => $existingDevice->company->name ?? 'Unknown Company',
                        'existing_branch' => $existingDevice->branch->name ?? 'Unknown Branch',
                        'activated_at' => $existingDevice->activated_at,
                        'message' => 'Each physical device can only be activated once across the entire system.'
                    ]
                ], 409);
            }

            // Check if MAC address is already in use
            if (PosDevice::isMacAddressInUse($request->mac_address)) {
                $existingDevice = PosDevice::getByMacAddress($request->mac_address);
                return response()->json([
                    'success' => false,
                    'message' => 'MAC address is already registered to another device',
                    'conflict_info' => [
                        'existing_device_name' => $existingDevice->device_name,
                        'existing_company' => $existingDevice->company->name ?? 'Unknown Company',
                        'existing_branch' => $existingDevice->branch->name ?? 'Unknown Branch',
                        'activated_at' => $existingDevice->activated_at,
                        'message' => 'Each MAC address can only be registered to one device.'
                    ]
                ], 409);
            }

            // Get branch with company
            $branch = \App\Models\Branch::with('company')->find($request->branch_id);
            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            $company = $branch->company;

            // Check company license
            if (!$company || !$company->hasValidLicense()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company license is invalid or expired'
                ], 403);
            }
            // Create new device for the branch
            $deviceSerial = $this->generateUniqueDeviceSerial($request->device_fingerprint);
            $workstationName = trim((string) $request->workstation_name);
            $device = PosDevice::create([
                'branch_id' => $branch->id,
                'device_name' => $workstationName !== '' ? $workstationName : 'POS Device ' . substr($request->device_fingerprint, 0, 8),
                'device_serial' => $deviceSerial,
                'activation_key' => PosDevice::generateActivationKey(),
                'is_activated' => false,
                'status' => 'pending'
            ]);

            // Activate the device with MAC address
            $device->activateWithMacAddress(
                $request->device_fingerprint,
                $request->mac_address,
                $request->hardware_info ?? [],
                $request->ip(),
                $request->app_version
            );

            Log::info('POS Device activated with branch ID', [
                'device_id' => $device->id,
                'device_name' => $device->device_name,
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'company_id' => $company->id,
                'company_name' => $company->name,
                'ip_address' => $request->ip(),
                'device_fingerprint_preview' => substr($request->device_fingerprint, 0, 10) . '...',
                'mac_address' => $request->mac_address
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device activated successfully with branch',
                'device_info' => [
                    'device_id' => $device->id,
                    'device_name' => $device->device_name,
                    'branch_name' => $branch->name,
                    'company_name' => $company->name,
                    'activated_at' => $device->activated_at,
                    'mac_address' => $device->mac_address,
                    'status' => $device->getActivationStatus(),
                    'activation_key' => $device->activation_key // Return activation key for future reference
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('POS Device activation with branch failed', [
                'branch_id' => $request->branch_id,
                'device_fingerprint_preview' => isset($request->device_fingerprint) ? substr($request->device_fingerprint, 0, 10) . '...': 'N/A',
                'mac_address' => $request->mac_address ?? 'N/A',
                'error' => $e->getMessage(),
                'ip_address' => $request->ip(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Activate device with company number instead of activation key
     */
    public function activateWithCompany(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Company-based activation is deprecated. Use branch-based activation with branch_id.',
            'required_endpoint' => '/api/pos/activate-with-branch'
        ], 422);
    }

    /**
     * Get devices for a company with MAC addresses
     */
    public function getCompanyDevices($companyId)
    {
        try {
            $company = Company::find($companyId);
            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found'
                ], 404);
            }

            $devices = PosDevice::with(['branch'])
                               ->whereHas('branch', function($q) use ($companyId) {
                                   $q->where('company_id', $companyId);
                               })
                               ->get()
                               ->map(function($device) {
                                   return [
                                       'id' => $device->id,
                                       'device_name' => $device->device_name,
                                       'mac_address' => $device->mac_address,
                                       'is_activated' => $device->is_activated,
                                       'activated_at' => $device->activated_at,
                                       'last_seen' => $device->last_seen,
                                       'branch_name' => $device->branch->name ?? 'Unknown',
                                       'status' => $device->status
                                   ];
                               });

            return response()->json([
                'success' => true,
                'data' => $devices
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching company devices: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get devices for a branch with MAC addresses
     */
    public function getBranchDevices($branchId)
    {
        try {
            $branch = Branch::with('company')->find($branchId);
            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            $devices = PosDevice::where('branch_id', $branchId)
                ->get()
                ->map(function ($device) {
                    return [
                        'id' => $device->id,
                        'device_name' => $device->device_name,
                        'mac_address' => $device->mac_address,
                        'is_activated' => $device->is_activated,
                        'activated_at' => $device->activated_at,
                        'last_seen' => $device->last_seen,
                        'branch_name' => $device->branch->name ?? 'Unknown',
                        'status' => $device->status
                    ];
                });

            return response()->json([
                'success' => true,
                'branch' => [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'company_name' => $branch->company->name ?? null
                ],
                'data' => $devices
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching branch devices: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a unique device serial from fingerprint.
     */
    private function generateUniqueDeviceSerial(string $fingerprint): string
    {
        $base = 'SERIAL-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $fingerprint), 0, 10));
        $serial = $base;

        // Retry with random suffix if the base serial already exists.
        while (PosDevice::where('device_serial', $serial)->exists()) {
            $serial = $base . '-' . strtoupper(Str::random(4));
        }

        return $serial;
    }
}


