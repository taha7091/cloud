<?php

namespace App\Http\Controllers;

use App\Models\RestaurantTable;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class RestaurantTableController extends Controller
{
    /**
     * Get tables for POS app (active tables for a branch)
     */
    public function getForPOS(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => 'nullable|integer|exists:branches,id',
        ]);

        $user = auth()->user();
        $branchId = $request->branch_id ?: $user?->branch_id;

        if (!$branchId) {
            return response()->json([
                'success' => false,
                'message' => 'Branch is required to load tables.',
            ], 422);
        }

        $tables = RestaurantTable::where('branch_id', $branchId)
            ->active()
            ->ordered()
            ->get()
            ->map(function ($table) {
                return [
                    'id' => $table->id,
                    'table_number' => $table->table_number,
                    'name' => $table->display_name,
                    'capacity' => $table->capacity,
                    'location' => $table->location,
                    'status' => $table->status,
                    'is_available' => $table->isAvailable(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $tables,
        ]);
    }

    /**
     * Display a listing of tables for admin.
     */
    public function index(Request $request): JsonResponse
    {
        $query = RestaurantTable::query();

        if ($request->has('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $tables = $query->ordered()->with('branch')->get();

        return response()->json([
            'success' => true,
            'data' => $tables,
        ]);
    }

    /**
     * Store a newly created table.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'table_number' => 'required|string|max:50',
            'name' => 'nullable|string|max:255',
            'capacity' => 'integer|min:1',
            'location' => 'nullable|string|max:255',
            'status' => 'in:available,occupied,reserved,maintenance',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $table = RestaurantTable::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Table created successfully',
            'data' => $table,
        ], 201);
    }

    /**
     * Display the specified table.
     */
    public function show(RestaurantTable $restaurantTable): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $restaurantTable->load('branch'),
        ]);
    }

    /**
     * Update the specified table.
     */
    public function update(Request $request, RestaurantTable $restaurantTable): JsonResponse
    {
        $validated = $request->validate([
            'table_number' => 'sometimes|string|max:50',
            'name' => 'nullable|string|max:255',
            'capacity' => 'integer|min:1',
            'location' => 'nullable|string|max:255',
            'status' => 'in:available,occupied,reserved,maintenance',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $restaurantTable->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Table updated successfully',
            'data' => $restaurantTable,
        ]);
    }

    /**
     * Update table status.
     */
    public function updateStatus(Request $request, RestaurantTable $restaurantTable): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:available,occupied,reserved,maintenance',
        ]);

        $restaurantTable->update(['status' => $validated['status']]);

        return response()->json([
            'success' => true,
            'message' => 'Table status updated',
            'data' => $restaurantTable,
        ]);
    }

    /**
     * Remove the specified table.
     */
    public function destroy(RestaurantTable $restaurantTable): JsonResponse
    {
        $restaurantTable->delete();

        return response()->json([
            'success' => true,
            'message' => 'Table deleted successfully',
        ]);
    }
}
