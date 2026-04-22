<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Group;
use App\Models\Branch;
use App\Models\Currency;
use App\Traits\HasCompanyCurrencies;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    use HasCompanyCurrencies;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Product::with(['group.division.category.brand.company']);

        // Filter by user access - use the forCurrentUserBrand scope
        // Apply to all users except master admin
        if (!$user->isMasterAdmin()) {
            $query->forCurrentUserBrand();
        }

        // Filter by group
        if ($request->filled('group')) {
            $query->where('group_id', $request->input('group'));
        }

        // Filter by status (active)
        if ($request->filled('status')) {
            $status = $request->input('status');
            $query->where('is_active', $status);
        }

        // Filter by stock status
        if ($request->filled('stock')) {
            $stock = $request->input('stock');
            if ($stock === 'low') {
                $query->whereColumn('stock_quantity', '<=', 'min_stock_level')->whereNotNull('min_stock_level');
            } elseif ($stock === 'out') {
                $query->where('stock_quantity', '<=', 0);
            }
        }

        // Filter by search keyword (on name and sku)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Order and paginate
        $products = $query->orderBy('name')->paginate(20);
        $products->appends($request->only(['group', 'status', 'stock', 'search']));

        // Get groups for filter
        $groupsQuery = Group::with(['division.category.brand']);
        if (!$user->isMasterAdmin()) {
            $groupsQuery->forCurrentUserBrand();
        }
        $groups = $groupsQuery->orderBy('name')->get();
        $pricingContext = $this->resolvePricingContext($user);

        return view('admin.products.index', compact('products', 'groups', 'pricingContext'))
            ->with($request->only(['group', 'status', 'stock', 'search']));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();

        $query = Group::with(['division.category.brand.company']);

        // Filter groups by user access
        if (!$user->isMasterAdmin()) {
            $query->whereHas('division.category.brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }

        $groups = $query->orderBy('name')->get();
        $pricingContext = $this->resolvePricingContext($user);

        return view('admin.products.create', compact('groups', 'pricingContext'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'group_id' => 'required|exists:groups,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_1' => 'required|numeric|min:0',
            'price_2' => 'nullable|numeric|min:0',
            'price_3' => 'nullable|numeric|min:0',
            'price_4' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'sku' => 'required|string|max:255|unique:products,sku',
            'barcode' => 'nullable|string|max:255',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'color' => 'nullable|string|max:7',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'boolean'
        ]);

        $user = Auth::user();

        // Check if user has access to the group
        $group = Group::findOrFail($validated['group_id']);
        if (!$user->isMasterAdmin() && $group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        // Set related IDs that actually exist on products table
        $validated['category_id'] = $group->division->category_id;
        $validated['brand_id'] = $group->division->category->brand_id;

        // Handle image upload
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
            $validated['image_url'] = Storage::url($imagePath);
        }

        $validated = $this->applyPricingPayload($validated, $group->division->category->brand->company_id);
        $validated['is_active'] = $validated['is_active'] ?? true;
        $product = Product::create($validated);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        $product->load(['group.division.category.brand.company']);
        $pricingContext = $this->resolvePricingContext($user, $product);

        return view('admin.products.show', compact('product', 'pricingContext'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product)
    {
        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        $query = Group::with(['division.category.brand.company']);

        // Filter groups by user access
        if (!$user->isMasterAdmin()) {
            $query->whereHas('division.category.brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }

        $groups = $query->orderBy('name')->get();
        $pricingContext = $this->resolvePricingContext($user, $product);

        return view('admin.products.edit', compact('product', 'groups', 'pricingContext'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'group_id' => 'required|exists:groups,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price_1' => 'nullable|numeric|min:0',
            'price_2' => 'nullable|numeric|min:0',
            'price_3' => 'nullable|numeric|min:0',
            'price_4' => 'nullable|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'sku' => 'required|string|max:255|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|max:255',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'color' => 'nullable|string|max:7',
            'sort_order' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'is_active' => 'boolean'
        ]);

        $user = Auth::user();

        // Check access to current product
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        // Check access to new group
        $group = Group::findOrFail($validated['group_id']);
        if (!$user->isMasterAdmin() && $group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        // Set related IDs that actually exist on products table
        $validated['category_id'] = $group->division->category_id;
        $validated['brand_id'] = $group->division->category->brand_id;

        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($product->image_url) {
                $oldImagePath = str_replace('/storage/', '', $product->image_url);
                Storage::disk('public')->delete($oldImagePath);
            }

            $imagePath = $request->file('image')->store('products', 'public');
            $validated['image_url'] = Storage::url($imagePath);
        }

        $validated = $this->applyPricingPayload($validated, $group->division->category->brand->company_id);
        $validated['is_active'] = $validated['is_active'] ?? false;
        $product->update($validated);

        return redirect()->route('admin.products.index')
            ->with('success', 'Product updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        // Delete image if exists
        if ($product->image_url) {
            $imagePath = str_replace('/storage/', '', $product->image_url);
            Storage::disk('public')->delete($imagePath);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Product deleted successfully.');
    }

    /**
     * Update product stock
     */
    public function updateStock(Request $request, Product $product)
    {
        $validated = $request->validate([
            'stock_adjustment' => 'required|integer',
            'adjustment_type' => 'required|in:add,subtract,set',
            'reason' => 'nullable|string|max:255'
        ]);

        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            abort(403, 'Access denied.');
        }

        $currentStock = $product->stock_quantity ?? 0;
        $adjustment = $validated['stock_adjustment'];

        switch ($validated['adjustment_type']) {
            case 'add':
                $newStock = $currentStock + $adjustment;
                break;
            case 'subtract':
                $newStock = max(0, $currentStock - $adjustment);
                break;
            case 'set':
                $newStock = max(0, $adjustment);
                break;
        }

        $product->update(['stock_quantity' => $newStock]);

        return redirect()->route('admin.products.show', $product)
            ->with('success', 'Stock updated successfully.');
    }

    private function applyPricingPayload(array $validated, int $companyId): array
    {
        $validated['price_1'] = isset($validated['price_1']) ? round((float) $validated['price_1'], 2) : null;
        $validated['price_2'] = array_key_exists('price_2', $validated) && $validated['price_2'] !== null && $validated['price_2'] !== ''
            ? round((float) $validated['price_2'], 2)
            : null;
        $validated['price_3'] = array_key_exists('price_3', $validated) && $validated['price_3'] !== null && $validated['price_3'] !== ''
            ? round((float) $validated['price_3'], 2)
            : null;
        $validated['price_4'] = array_key_exists('price_4', $validated) && $validated['price_4'] !== null && $validated['price_4'] !== ''
            ? round((float) $validated['price_4'], 2)
            : null;

        if (empty($validated['price_1'])) {
            abort(422, 'Price Mode 1 is required.');
        }

        // Keep legacy default price in sync with mode 1 until older code paths are removed.
        $validated['price'] = $validated['price_1'];

        $pricingContext = $this->resolvePricingContext(Auth::user(), null, $companyId);
        $secondaryCurrency = $pricingContext['secondary_currency'] ?? null;

        $secondaryRate = $secondaryCurrency ? $this->getCurrencyRate($companyId, $secondaryCurrency->id) : null;

        foreach ([1, 2, 3, 4] as $mode) {
            $baseField = 'price_' . $mode;
            $secondaryField = 'sp' . $mode;
            $baseValue = $validated[$baseField] ?? null;

            $validated[$secondaryField] = ($secondaryRate && $baseValue !== null)
                ? round(((float) $baseValue) * $secondaryRate, 2)
                : null;
        }

        return $validated;
    }

    private function resolvePricingContext($user, ?Product $product = null, ?int $forcedCompanyId = null): array
    {
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        $companyId = (int) ($forcedCompanyId ?: $user->company_id ?: $product?->group?->division?->category?->brand?->company_id);

        $branchQuery = Branch::query()->where('company_id', $companyId);

        if ($selectedBrandId) {
            $branchQuery->where('brand_id', $selectedBrandId);
        } elseif ($product?->brand_id) {
            $branchQuery->where('brand_id', $product->brand_id);
        }

        $branch = null;
        if ($user->branch_id) {
            $branch = (clone $branchQuery)->where('id', $user->branch_id)->first();
        }
        if (!$branch) {
            $branch = $branchQuery->orderBy('name')->first();
        }

        $baseCurrency = Currency::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_base', true)
            ->first();

        $secondaryCurrency = null;
        if ($branch?->secondary_currency) {
            $secondaryCurrency = Currency::query()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->where('code', strtoupper($branch->secondary_currency))
                ->first();
        }

        $rate = ($baseCurrency && $secondaryCurrency)
            ? $this->getCurrencyRate($companyId, $secondaryCurrency->id)
            : null;

        return [
            'branch' => $branch,
            'base_currency' => $baseCurrency,
            'secondary_currency' => $secondaryCurrency,
            'secondary_rate' => $rate,
        ];
    }
}
