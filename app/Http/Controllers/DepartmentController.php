<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use Illuminate\Support\Facades\Auth;

class DepartmentController extends Controller
{
    /**
     * Sync departments for POS app
     * Returns departments with full details for offline POS operation
     */
    public function syncDepartments(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required'
            ], 401);
        }

        // Build query with relationships
        $query = Department::where('is_active', true);

        // Filter by user's company if not master admin
        if (!$user->isMasterAdmin()) {
            $query->where('company_id', $user->company_id);
        }

        // Get all active departments for the user's company
        $departments = $query->ordered()->get()->map(function($department) {
            return [
                'id' => $department->id,
                'name' => $department->name,
                'description' => $department->description,
                'price_mode' => $department->price_mode,
                'pos_order_type_enabled' => $department->pos_order_type_enabled,
                'icon' => $department->icon,
                'color' => $department->color,
                'is_active' => $department->is_active,
                'order_type_slug' => $department->order_type_slug,
                'sort_order' => $department->sort_order,
                'lastUpdated' => $department->updated_at?->toISOString()
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'departments' => $departments,
                'count' => $departments->count(),
                'synced_at' => now()->toISOString()
            ],
            'message' => 'Departments synced successfully'
        ]);
    }
}
