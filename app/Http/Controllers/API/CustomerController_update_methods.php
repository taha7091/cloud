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
            'company_id' => 'sometimes|integer|exists:companies,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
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
        
        // Verify access and prevent deletion if has recent sales
        if (!$user->isMasterAdmin() && $customer->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to customer',
            ], 403);
        }

        // Soft delete or check dependencies
        if ($customer->sales()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete customer with sales history',
            ], 422);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully',
        ]);
    }
