<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Department;
use App\Models\Branch;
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

        $validated = $request->validate([
            'branch_id' => 'nullable|integer|exists:branches,id',
        ]);

        // Build query for active departments
        $query = Department::where('is_active', true);
        $resolvedBranch = null;

        // Resolve branch context (request branch_id first, then user branch_id)
        $branchId = $validated['branch_id'] ?? $user->branch_id;
        if ($branchId) {
            $resolvedBranch = Branch::find($branchId);
        }

        // Filter by company using branch context when available
        if ($resolvedBranch) {
            $query->where('company_id', $resolvedBranch->company_id);
        } elseif (!$user->isMasterAdmin()) {
            $query->where('company_id', $user->company_id);
        }

        // Branch-driven filtering:
        // Departments are selected by the active branch context.
        // When departments are brand-scoped, we restrict to branch brand.
        if ($resolvedBranch && !empty($resolvedBranch->brand_id)) {
            $query->where(function ($q) use ($resolvedBranch) {
                $q->whereNull('brand_id')
                  ->orWhere('brand_id', $resolvedBranch->brand_id);
            });
        }

        // If user is not master admin, enforce company boundary
        if (!$user->isMasterAdmin() && !$resolvedBranch) {
            $query->where('company_id', $user->company_id);
        }

        $departments = $query->ordered()->get()->map(function($department) {
            return [
                'id' => $department->id,
                'company_id' => $department->company_id,
                'brand_id' => $department->brand_id,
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
                'branch_id' => $resolvedBranch?->id,
                'synced_at' => now()->toISOString()
            ],
            'message' => 'Departments synced successfully'
        ]);
    }
}
