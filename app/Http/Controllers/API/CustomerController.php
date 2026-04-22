<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    /**
     * Search customers for POS credit selection
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $user = Auth::user();
        $search = $request->get('q', '');

        $query = Customer::where('company_id', $user->company_id)
            ->where('is_active', true);

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $customers = $query->select('id', 'name', 'phone', 'email', 'balance')
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $customers
        ]);
    }

    /**
     * Get customers for POS app
    
     */
    public function getForPOS(Request $request): JsonResponse
    {
        $request->validate([
            'company_id' => 'nullable|integer|exists:companies,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'search' => 'nullable|string|max:255',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $user = Auth::user();
        $companyId = $request->company_id ?: $user?->company_id;
        $branchId = $request->branch_id;

        if (!$companyId) {
            return response()->json([
                'success' => false,
                'message' => 'Company is required to load customers.',
            ], 422);
        }

        $query = Customer::where('company_id', $companyId)
            ->where('is_active', true)
            ->with('group');

        // Branch filtering is disabled because the customers table does not have a branch_id column.

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 50);
        $customers = $query->orderBy('name')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $customers,
        ]);
    }

    /**
     * Quick create customer from POS
     */
    public function quickCreate(Request $request): JsonResponse
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
        ]);

        $customer = Customer::create([
            'company_id' => $user->company_id,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'is_active' => true,
            'balance' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => $customer,
        ], 201);
    }

    /**
     * Get customer by ID
     */
    public function show(Customer $customer): JsonResponse
    {
        $user = Auth::user();
        
        // Verify access
        if (!$user->isMasterAdmin() && $customer->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $customer->load('group'),
        ]);
    }

    /**
     * Get customer groups for dropdown
     */
    public function getGroups(Request $request): JsonResponse
    {
        $request->validate([
            'company_id' => 'required|integer|exists:companies,id',
        ]);

        $groups = CustomerGroup::where('company_id', $request->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    /**
     * Update customer for POS management
     */
    public function update(Request $request, Customer $customer): JsonResponse
    {
        $user = Auth::user();
        
        // Verify access
        if (!$user->isMasterAdmin() && $customer->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to customer',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'balance' => 'nullable|numeric|min:0',
            'code' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $customer->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => $customer->fresh()->load('group'),
        ]);
    }

    /**
     * Delete customer for POS management
     */
    public function destroy(Customer $customer): JsonResponse
    {
        $user = Auth::user();
        
        // Verify access
        if (!$user->isMasterAdmin() && $customer->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to customer',
            ], 403);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully',
        ]);
    }
}

