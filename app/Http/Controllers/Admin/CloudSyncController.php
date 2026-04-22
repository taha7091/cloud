<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BranchCloudSyncService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CloudSyncController extends Controller
{
    public function __construct(private readonly BranchCloudSyncService $syncService)
    {
    }

    public function syncAll(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'price_mode' => 'nullable|integer|min:1|max:4',
        ]);

        $user = Auth::user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required',
            ], 401);
        }

        try {
            $payload = $this->syncService->buildPayload(
                $user,
                (int) $validated['branch_id'],
                (int) ($validated['price_mode'] ?? 1)
            );
        } catch (AuthorizationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Full cloud sync completed by branch.',
            'data' => $payload,
        ]);
    }
}

