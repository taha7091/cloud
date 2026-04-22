<?php

namespace App\Http\Controllers;

use App\Models\PaymentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentTypeController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->isMasterAdmin()
            ? (int) ($request->query('company_id') ?: $user->company_id)
            : (int) $user->company_id;

        $types = PaymentType::query()
            ->where('company_id', $companyId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $types,
        ]);
    }

    public function indexForPOS(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->isMasterAdmin()
            ? (int) ($request->query('company_id') ?: $user->company_id)
            : (int) $user->company_id;

        $types = PaymentType::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'flow_type', 'is_active', 'sort_order']);

        return response()->json([
            'success' => true,
            'data' => $types,
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $companyId = $user->isMasterAdmin()
            ? (int) ($request->input('company_id') ?: $user->company_id)
            : (int) $user->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:100',
            'flow_type' => 'required|in:cash,credit',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['company_id'] = $companyId;
        $validated['code'] = strtolower(trim($validated['code']));
        $validated['flow_type'] = strtolower(trim($validated['flow_type']));
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $exists = PaymentType::where('company_id', $companyId)
            ->where('code', $validated['code'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Payment type code already exists for this company.',
            ], 422);
        }

        $created = PaymentType::create($validated);

        return response()->json([
            'success' => true,
            'data' => $created,
            'message' => 'Payment type created successfully.',
        ], 201);
    }

    public function update(Request $request, PaymentType $paymentType)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && (int) $paymentType->company_id !== (int) $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('payment_types', 'code')
                    ->where('company_id', $paymentType->company_id)
                    ->ignore($paymentType->id),
            ],
            'flow_type' => 'required|in:cash,credit',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['code'] = strtolower(trim($validated['code']));
        $validated['flow_type'] = strtolower(trim($validated['flow_type']));
        $validated['is_active'] = $validated['is_active'] ?? $paymentType->is_active;
        $validated['sort_order'] = $validated['sort_order'] ?? $paymentType->sort_order;

        $paymentType->update($validated);

        return response()->json([
            'success' => true,
            'data' => $paymentType->fresh(),
            'message' => 'Payment type updated successfully.',
        ]);
    }

    public function destroy(PaymentType $paymentType)
    {
        $user = Auth::user();
        if (!$user->isMasterAdmin() && (int) $paymentType->company_id !== (int) $user->company_id) {
            return response()->json(['success' => false, 'message' => 'Access denied.'], 403);
        }

        $paymentType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payment type deleted successfully.',
        ]);
    }
}
