<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentTypeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $companyId = (int) $user->company_id;

        $paymentTypes = PaymentType::query()
            ->where('company_id', $companyId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.payment-types.index', compact('paymentTypes'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $companyId = (int) $user->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('payment_types', 'code')->where('company_id', $companyId),
            ],
            'flow_type' => 'required|in:cash,credit',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        PaymentType::create([
            'company_id' => $companyId,
            'name' => trim($validated['name']),
            'code' => strtolower(trim($validated['code'])),
            'flow_type' => strtolower(trim($validated['flow_type'])),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.payment-types.index')->with('success', 'Payment type created successfully.');
    }

    public function update(Request $request, PaymentType $paymentType)
    {
        $user = Auth::user();
        if ((int) $paymentType->company_id !== (int) $user->company_id) {
            abort(403, 'Access denied.');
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

        $paymentType->update([
            'name' => trim($validated['name']),
            'code' => strtolower(trim($validated['code'])),
            'flow_type' => strtolower(trim($validated['flow_type'])),
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        return redirect()->route('admin.payment-types.index')->with('success', 'Payment type updated successfully.');
    }

    public function destroy(PaymentType $paymentType)
    {
        $user = Auth::user();
        if ((int) $paymentType->company_id !== (int) $user->company_id) {
            abort(403, 'Access denied.');
        }

        $paymentType->delete();

        return redirect()->route('admin.payment-types.index')->with('success', 'Payment type deleted successfully.');
    }
}
