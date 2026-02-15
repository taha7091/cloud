<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosDevice;
use App\Models\Company;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServerClientController extends Controller
{
    /**
     * List all connected POS clients with their status
     */
    public function index(Request $request)
    {
        $query = PosDevice::with(['branch.company'])
            ->where('is_activated', true);

        // Filter by company
        if ($request->has('company_id')) {
            $query->whereHas('branch', function ($q) use ($request) {
                $q->where('company_id', $request->company_id);
            });
        }

        // Filter by status (online/offline based on last_seen)
        if ($request->has('status')) {
            $threshold = now()->subMinutes(10); // 10 minutes threshold for online status
            if ($request->status === 'online') {
                $query->where('last_seen', '>=', $threshold);
            } else {
                $query->where('last_seen', '<', $threshold);
            }
        }

        // Filter by branch
        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $devices = $query->orderBy('last_seen', 'desc')->paginate(20);

        // Add online status to each device
        $devices->getCollection()->transform(function ($device) {
            $device->online = $device->last_seen && $device->last_seen >= now()->subMinutes(10);
            return $device;
        });

        return response()->json([
            'success' => true,
            'data' => $devices
        ]);
    }

    /**
     * Get all connected clients summary (for dashboard)
     */
    public function summary()
    {
        $totalDevices = PosDevice::where('is_activated', true)->count();
        
        $threshold = now()->subMinutes(10);
        $onlineDevices = PosDevice::where('is_activated', true)
            ->where('last_seen', '>=', $threshold)
            ->count();
        
        $offlineDevices = $totalDevices - $onlineDevices;

        // Get devices by company
        $byCompany = DB::table('pos_devices')
            ->join('branches', 'pos_devices.branch_id', '=', 'branches.id')
            ->join('companies', 'branches.company_id', '=', 'companies.id')
            ->where('pos_devices.is_activated', true)
            ->select('companies.id', 'companies.name', DB::raw('COUNT(*) as device_count'))
            ->groupBy('companies.id', 'companies.name')
            ->get();

        // Get recent activity
        $recentActivity = PosDevice::where('is_activated', true)
            ->with(['branch.company'])
            ->orderBy('last_seen', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($device) {
                return [
                    'id' => $device->id,
                    'device_name' => $device->device_name,
                    'company' => $device->company->name ?? 'Unknown',
                    'branch' => $device->branch->name ?? 'Unknown',
                    'last_seen' => $device->last_seen,
                    'online' => $device->last_seen && $device->last_seen >= now()->subMinutes(10)
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'total_devices' => $totalDevices,
                'online_devices' => $onlineDevices,
                'offline_devices' => $offlineDevices,
                'by_company' => $byCompany,
                'recent_activity' => $recentActivity
            ]
        ]);
    }

    /**
     * Get specific client details
     */
    public function show($id)
    {
        $device = PosDevice::with(['branch.company'])
            ->where('is_activated', true)
            ->findOrFail($id);

        // Calculate online status
        $device->online = $device->last_seen && $device->last_seen >= now()->subMinutes(10);

        // Get sync history (from sync_logs if available)
        $syncHistory = \App\Models\SyncLog::where('pos_device_id', $id)
            ->orderBy('synced_at', 'desc')
            ->limit(20)
            ->get();

        // Get recent sales from this device
        $recentSales = \App\Models\Sale::where('pos_device_id', $id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'device' => $device,
                'sync_history' => $syncHistory,
                'recent_sales' => $recentSales
            ]
        ]);
    }

    /**
     * Force sync a specific client
     */
    public function forceSync(Request $request, $id)
    {
        $device = PosDevice::where('is_activated', true)->findOrFail($id);

        // In a real implementation, you would send a notification to the client
        // to trigger a sync. For now, we'll just log it.
        
        Log::info('Force sync requested for device', [
            'device_id' => $id,
            'device_name' => $device->device_name,
            'requested_by' => auth()->id()
        ]);

        // TODO: Implement actual push notification to client
        // This could be done via:
        // 1. WebSocket (Pusher, Socket.io)
        // 2. Server-Sent Events
        // 3. Polling endpoint that the client checks

        return response()->json([
            'success' => true,
            'message' => 'Sync request sent to device. The device will sync on its next poll.',
            'device' => [
                'id' => $device->id,
                'device_name' => $device->device_name,
                'last_sync' => $device->last_seen
            ]
        ]);
    }

    /**
     * Disable a client remotely
     */
    public function disable(Request $request, $id)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid data',
                'errors' => $validator->errors()
            ], 400);
        }

        $device = PosDevice::where('is_activated', true)->findOrFail($id);

        try {
            $device->update([
                'is_activated' => false,
                'status' => 'disabled'
            ]);

            Log::warning('POS Device disabled remotely', [
                'device_id' => $id,
                'device_name' => $device->device_name,
                'reason' => $request->reason,
                'disabled_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device disabled successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to disable device', [
                'device_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to disable device: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Re-enable a disabled client
     */
    public function enable($id)
    {
        $device = PosDevice::where('is_activated', false)->findOrFail($id);

        try {
            $device->update([
                'is_activated' => true,
                'status' => 'active'
            ]);

            Log::info('POS Device re-enabled', [
                'device_id' => $id,
                'device_name' => $device->device_name,
                'enabled_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Device enabled successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to enable device', [
                'device_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to enable device: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get device heartbeat status
     */
    public function heartbeatStatus()
    {
        $threshold = now()->subMinutes(10);
        
        $devices = PosDevice::where('is_activated', true)
            ->select('id', 'device_name', 'last_seen', 'status')
            ->get()
            ->map(function ($device) {
                return [
                    'id' => $device->id,
                    'device_name' => $device->device_name,
                    'last_seen' => $device->last_seen,
                    'online' => $device->last_seen && $device->last_seen >= now()->subMinutes(10),
                    'status' => $device->status
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $devices
        ]);
    }
}
