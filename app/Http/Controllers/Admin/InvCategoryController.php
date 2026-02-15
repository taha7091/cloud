<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvCategory;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvCategoryController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $query = InvCategory::with('brand');

        // Filter by user access - brand based.
        if (!$user->isMasterAdmin()) {
            $query->forCurrentUserBrand();
        }

        $categories = $query->paginate(20);

        if ($user->isMasterAdmin()) {
            $brands = Brand::all();
        } else {
            $brands = Brand::where('company_id', $user->company_id)->get();
        }

        return view('admin.inventory.inv-categories.index', compact('categories', 'brands'));
    }

    public function create()
    {
        $user = Auth::user();

        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $selectedBrand = $selectedBrandId ? Brand::find($selectedBrandId) : null;

        if ($user->isMasterAdmin()) {
            $brands = Brand::all();
        } else {
            if ($selectedBrandId) {
                $brands = Brand::where('id', $selectedBrandId)->get();
            } else {
                $brands = Brand::where('company_id', $user->company_id)->get();
            }
        }

        return view('admin.inventory.inv-categories.create', compact('brands', 'selectedBrand'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);
        $user = Auth::user();
        $brand = Brand::findOrFail($request->brand_id);
        if (!$user->isMasterAdmin()) {
            if ($brand->company_id !== $user->company_id) {
                abort(403);
            }
        }

        InvCategory::create([
            'brand_id' => $brand->id,
            'branch_id' => null, // taxonomy is brand-owned
            'name' => $request->name,
            'description' => $request->description,
            'color' => $request->color,
            'icon' => $request->icon,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $request->sort_order ?? 0,
        ]);
        return redirect()->route('admin.inv-categories.index')->with('success','Inv Category created');
    }

    public function edit(InvCategory $inv_category)
    {
        $user = Auth::user();
        if (
            !$user->isMasterAdmin() &&
            (!$inv_category->brand || $inv_category->brand->company_id !== $user->company_id)
        ) {
            abort(403);
        }
        $brands = $user->isMasterAdmin()
            ? Brand::all()
            : Brand::where('company_id', $user->company_id)->get();
        $category = $inv_category;
        return view('admin.inventory.inv-categories.create', compact('category', 'brands'));
    }

    public function update(Request $request, InvCategory $inv_category)
    {
        $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'color' => 'nullable|string|max:7',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);
        $user = Auth::user();
        $brand = Brand::findOrFail($request->brand_id);
        if (
            !$user->isMasterAdmin() &&
            ($brand->company_id !== $user->company_id || !$inv_category->brand || $inv_category->brand->company_id !== $user->company_id)
        ) {
            abort(403);
        }
        $inv_category->update([
            'brand_id' => $brand->id,
            'branch_id' => null,
            'name' => $request->name,
            'description' => $request->description,
            'color' => $request->color,
            'icon' => $request->icon,
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $request->sort_order ?? 0,
        ]);
        return redirect()->route('admin.inv-categories.index')->with('success','Inv Category updated');
    }

    public function destroy(InvCategory $inv_category)
    {
        $user = Auth::user();
        if (
            !$user->isMasterAdmin() &&
            (!$inv_category->brand || $inv_category->brand->company_id !== $user->company_id)
        ) {
            abort(403);
        }
        if ($inv_category->divisions()->count() > 0) {
            return back()->with('error','Cannot delete category with divisions');
        }
        $inv_category->delete();
        return redirect()->route('admin.inv-categories.index')->with('success','Inv Category deleted');
    }
}
