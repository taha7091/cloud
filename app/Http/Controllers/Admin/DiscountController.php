<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DiscountController extends Controller
{
    /**
     * Display a listing of discounts.
     */
    public function index()
    {
        $discounts = $this->discountQuery(request()->user())
            ->orderBy('name')
            ->get();

        return view('admin.discounts.index', compact('discounts'));
    }

    /**
     * Show the form for creating a new discount.
     */
    public function create()
    {
        return view('admin.discounts.create');
    }

    /**
     * Store a newly created discount in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_type' => 'required|in:amount,percentage,item',
            'is_fixed' => 'required|boolean',
            'value' => 'nullable|numeric|min:0',
        ]);

        if (Schema::hasColumn('discounts', 'brand_id')) {
            $validated['brand_id'] = $request->user()->selected_brand_id ?: session('selected_brand_id');
        }

        Discount::create($validated);

        return redirect()->route('admin.discounts.index')
            ->with('success', 'Discount created successfully.');
    }

    /**
     * Show the form for editing the specified discount.
     */
    public function edit($id)
    {
        $discount = $this->discountQuery(request()->user())->findOrFail($id);

        return view('admin.discounts.edit', compact('discount'));
    }

    /**
     * Update the specified discount in storage.
     */
    public function update(Request $request, $id)
    {
        $discount = $this->discountQuery($request->user())->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'discount_type' => 'required|in:amount,percentage,item',
            'is_fixed' => 'required|boolean',
            'value' => 'nullable|numeric|min:0',
        ]);

        if (Schema::hasColumn('discounts', 'brand_id')) {
            $validated['brand_id'] = $request->user()->selected_brand_id ?: session('selected_brand_id');
        }

        $discount->update($validated);

        return redirect()->route('admin.discounts.index')
            ->with('success', 'Discount updated successfully.');
    }

    /**
     * Remove the specified discount from storage.
     */
    public function destroy($id)
    {
        $discount = $this->discountQuery(request()->user())->findOrFail($id);
        $discount->delete();

        return redirect()->route('admin.discounts.index')
            ->with('success', 'Discount deleted successfully.');
    }

    private function discountQuery($user)
    {
        $query = Discount::query();

        if (!$user?->isMasterAdmin() && Schema::hasColumn('discounts', 'brand_id')) {
            $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');

            if ($selectedBrandId) {
                $query->where(function ($q) use ($selectedBrandId) {
                    $q->where('brand_id', $selectedBrandId)
                        ->orWhereNull('brand_id');
                });
            } else {
                $query->whereNull('brand_id');
            }
        }

        return $query;
    }
}
