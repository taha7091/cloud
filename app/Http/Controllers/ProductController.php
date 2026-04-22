<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Group;
use App\Models\Branch;
use App\Models\BranchProductStock;
use App\Models\Currency;
use App\Traits\HasCompanyCurrencies;

class ProductController extends Controller
{
    use HasCompanyCurrencies;
    /**
     * Get products with access control
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Master admin sees all products
        if ($user->isMasterAdmin()) {
            $query = Product::with(['group.division.category.brand.company']);
        } else {
            // Regular users see only their company's products
            $query = Product::whereHas('group.division.category.brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            })->with(['group.division.category.brand']);
        }

        // Apply filters
        if ($request->has('group_id')) {
            $query->where('group_id', $request->group_id);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products
        ]);
    }

    /**
     * Create new product
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'group_id' => 'required|exists:groups,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'sku' => 'nullable|string|max:255|unique:products,sku',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'image_url' => 'nullable|url'
        ]);

        $user = Auth::user();

        // Check if user can create products for this group
        if (!$user->isMasterAdmin()) {
            $group = Group::find($validated['group_id']);
            if ($group->division->category->brand->company_id !== $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only create products for your company groups.'
                ], 403);
            }
        }

        $validated['is_active'] = $validated['is_active'] ?? true;
        $product = Product::create($validated);

        return response()->json([
            'success' => true,
            'data' => $product->load('group.division.category.brand'),
            'message' => 'Product created successfully.'
        ], 201);
    }

    /**
     * Show specific product
     */
    public function show(Product $product)
    {
        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $product->load(['group.division.category.brand.company'])
        ]);
    }

    /**
     * Update product
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'group_id' => 'sometimes|required|exists:groups,id',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'sku' => 'nullable|string|max:255|unique:products,sku,' . $product->id,
            'barcode' => 'nullable|string|max:255|unique:products,barcode,' . $product->id,
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
            'image_url' => 'nullable|url'
        ]);

        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);
        }

        $product->update($validated);

        return response()->json([
            'success' => true,
            'data' => $product->load('group.division.category.brand'),
            'message' => 'Product updated successfully.'
        ]);
    }

    /**
     * Delete product
     */
    public function destroy(Product $product)
    {
        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.'
        ]);
    }

    /**
     * Update stock quantity
     */
    public function updateStock(Request $request, Product $product)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer',
            'type' => 'required|in:add,subtract,set',
            'reason' => 'nullable|string'
        ]);

        $user = Auth::user();

        // Check access
        if (!$user->isMasterAdmin() && $product->group->division->category->brand->company_id !== $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.'
            ], 403);
        }

        $oldQuantity = $product->stock_quantity ?? 0;

        switch ($validated['type']) {
            case 'add':
                $newQuantity = $oldQuantity + $validated['quantity'];
                break;
            case 'subtract':
                $newQuantity = max(0, $oldQuantity - $validated['quantity']);
                break;
            case 'set':
                $newQuantity = max(0, $validated['quantity']);
                break;
        }

        $product->update(['stock_quantity' => $newQuantity]);

        return response()->json([
            'success' => true,
            'data' => [
                'product' => $product,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $newQuantity
            ],
            'message' => 'Stock updated successfully.'
        ]);
    }

    /**
     * Get inventory for POS app sync
     */
    public function getInventory(Request $request)
    {
        $user = Auth::user();
        $priceMode = $request->input('price_mode', 1);
        $branchId = $request->input('branch_id');
        $branchContext = $branchId ? Branch::find($branchId) : null;
        $hasSecondaryCurrency = !empty($branchContext?->secondary_currency);

        // Build query with relationships
        $query = Product::with(['group.division.category.brand'])
            ->where('is_active', true);

        // Optional branch scoping for POS stock sync.
        if ($branchId) {
            $branch = Branch::find($branchId);
            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            if ($user && !$user->isMasterAdmin() && (int) $branch->company_id !== (int) $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied for branch inventory.'
                ], 403);
            }

            if (!empty($branch->brand_id)) {
                $query->whereHas('group.division.category', function ($q) use ($branch) {
                    $q->where('brand_id', $branch->brand_id);
                });
            } else {
                $query->whereHas('group.division.category.brand', function($q) use ($branch) {
                    $q->where('company_id', $branch->company_id);
                });
            }
        } elseif ($user && !$user->isMasterAdmin()) {
            // Filter by user access if not master admin (only if user is authenticated)
            $query->whereHas('group.division.category.brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }

        // Get products with essential fields for POS, including all price modes
        $products = $query->select([
            'id',
            'name',
            'sku',
            'price',
            'price_1',
            'price_2',
            'price_3',
            'price_4',
            'sp1',
            'sp2',
            'sp3',
            'sp4',
            'cost_price',
            'stock_quantity',
            'min_stock_level',
            'barcode',
            'color',
            'group_id'
        ])->get()->map(function($product) use ($priceMode, $branchId, $hasSecondaryCurrency) {
            $stockQuantity = $product->stock_quantity ?? 0;
            $minStockLevel = $product->min_stock_level;
            if ($branchId) {
                $branchStock = BranchProductStock::where('branch_id', $branchId)
                    ->where('product_id', $product->id)
                    ->first();
                if ($branchStock) {
                    $stockQuantity = $branchStock->stock_quantity;
                    $minStockLevel = $branchStock->min_stock_level ?? $minStockLevel;
                }
            }

            $data = $product->toArray();
            $data['stock_quantity'] = $stockQuantity;
            $data['min_stock_level'] = $minStockLevel;
            // Add active_price based on requested price_mode
            $data['active_price'] = $product->getPriceForMode($priceMode);
            $data['active_secondary_price'] = $hasSecondaryCurrency && method_exists($product, 'getSecondaryPriceForMode')
                ? $product->getSecondaryPriceForMode($priceMode)
                : 0;
            return $data;
        });

        return response()->json([
            'success' => true,
            'data' => $products,
            'count' => $products->count(),
            'price_mode' => $priceMode
        ]);
    }

    /**
     * Sync products for POS app
     * Returns products with full details for offline POS operation
     */
    public function syncProducts(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Authentication required'
            ], 401);
        }

        $priceMode = $request->input('price_mode', 1);
        $branchId = $request->input('branch_id');
        $branchContext = $branchId ? Branch::find($branchId) : null;
        $hasSecondaryCurrency = !empty($branchContext?->secondary_currency);
        $companyId = (int) ($branchContext?->company_id ?: $user->company_id);

        $baseCurrency = Currency::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->where('is_base', true)
            ->first();

        $secondaryCurrency = null;
        if (!empty($branchContext?->secondary_currency)) {
            $secondaryCurrency = Currency::query()
                ->where('company_id', $companyId)
                ->where('is_active', true)
                ->where('code', strtoupper($branchContext->secondary_currency))
                ->first();
        }

        $secondaryRate = ($baseCurrency && $secondaryCurrency)
            ? $this->getCurrencyRate($companyId, $secondaryCurrency->id)
            : null;

        // Build query with relationships
        $query = Product::with(['group.division.category.brand'])
            ->where('is_active', true);

        // Branch-aware filtering when branch_id is provided.
        if ($branchId) {
            $branch = Branch::find($branchId);
            if (!$branch) {
                return response()->json([
                    'success' => false,
                    'message' => 'Branch not found'
                ], 404);
            }

            if (!$user->isMasterAdmin() && (int) $branch->company_id !== (int) $user->company_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied for branch products.'
                ], 403);
            }

            if (!empty($branch->brand_id)) {
                $query->whereHas('group.division.category', function ($q) use ($branch) {
                    $q->where('brand_id', $branch->brand_id);
                });
            } else {
                $query->whereHas('group.division.category.brand', function($q) use ($branch) {
                    $q->where('company_id', $branch->company_id);
                });
            }
        } elseif (!$user->isMasterAdmin()) {
            // Filter by user's company if not master admin
            $query->whereHas('group.division.category.brand', function($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }

        // Get all active products for the user's company
        $products = $query->get()->map(function($product) use ($priceMode, $branchId, $hasSecondaryCurrency) {
            $stockQuantity = $product->stock_quantity ?? 0;
            $minStockLevel = $product->min_stock_level;
            if ($branchId) {
                $branchStock = BranchProductStock::where('branch_id', $branchId)
                    ->where('product_id', $product->id)
                    ->first();
                if ($branchStock) {
                    $stockQuantity = $branchStock->stock_quantity;
                    $minStockLevel = $branchStock->min_stock_level ?? $minStockLevel;
                }
            }

            return [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => $product->price,
                'price_1' => $product->price_1 ?? $product->price,
                'price_2' => $product->price_2,
                'price_3' => $product->price_3,
                'price_4' => $product->price_4,
                'sp1' => $product->sp1,
                'sp2' => $product->sp2,
                'sp3' => $product->sp3,
                'sp4' => $product->sp4,
                'active_price' => $product->getPriceForMode($priceMode),
                'active_secondary_price' => $hasSecondaryCurrency && method_exists($product, 'getSecondaryPriceForMode')
                    ? $product->getSecondaryPriceForMode($priceMode)
                    : 0,
                'cost_price' => $product->cost_price,
                'stock_quantity' => $stockQuantity,
                'min_stock_level' => $minStockLevel,
                'barcode' => $product->barcode,
                'color' => $product->color,
                'description' => $product->description,
                'image_url' => $product->image_url,
                'group_id' => $product->group_id,
                'group' => $product->group ? [
                    'id' => $product->group->id,
                    'name' => $product->group->name,
                    'taxable' => (bool) $product->group->taxable,
                    'tax_rate' => (float) ($product->group->tax_rate ?? 0),
                ] : null,
                'category' => $product->group?->division?->category?->name ?? 'Uncategorized',
                'is_active' => $product->is_active,
                'lastUpdated' => $product->updated_at?->toISOString()
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $products,
                'count' => $products->count(),
                'synced_at' => now()->toISOString(),
                'price_mode' => $priceMode,
                'currency' => [
                    'base' => $baseCurrency ? [
                        'id' => $baseCurrency->id,
                        'code' => $baseCurrency->code,
                        'symbol' => $baseCurrency->symbol,
                        'name' => $baseCurrency->name,
                    ] : null,
                    'secondary' => $secondaryCurrency ? [
                        'id' => $secondaryCurrency->id,
                        'code' => $secondaryCurrency->code,
                        'symbol' => $secondaryCurrency->symbol,
                        'name' => $secondaryCurrency->name,
                    ] : null,
                    'rate' => $secondaryRate,
                    'branch_id' => $branchContext?->id,
                ],
            ],
            'message' => 'Products synced successfully'
        ]);
    }

    /**
     * Regenerate stock values for a branch context.
     * This normalizes invalid stock values and re-emits branch-scoped stock payload.
     */
    public function regenerateBranchStock(Request $request, $branchId)
    {
        $user = Auth::user();
        $branch = Branch::find($branchId);

        if (!$branch) {
            return response()->json([
                'success' => false,
                'message' => 'Branch not found'
            ], 404);
        }

        if (!$user->isMasterAdmin() && (int) $branch->company_id !== (int) $user->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied for this branch.'
            ], 403);
        }

        $query = Product::query()->where('is_active', true);
        if (!empty($branch->brand_id)) {
            $query->whereHas('group.division.category', function ($q) use ($branch) {
                $q->where('brand_id', $branch->brand_id);
            });
        } else {
            $query->whereHas('group.division.category.brand', function($q) use ($branch) {
                $q->where('company_id', $branch->company_id);
            });
        }

        $products = $query->get(['id', 'stock_quantity']);
        $updated = 0;

        foreach ($products as $product) {
            $branchStock = BranchProductStock::firstOrCreate(
                [
                    'branch_id' => $branch->id,
                    'product_id' => $product->id,
                ],
                [
                    'stock_quantity' => max(0, (int) ($product->stock_quantity ?? 0)),
                    'min_stock_level' => $product->min_stock_level,
                ]
            );

            $normalized = max(0, (int) ($branchStock->stock_quantity ?? 0));
            if ((int) ($branchStock->stock_quantity ?? 0) !== $normalized) {
                $branchStock->stock_quantity = $normalized;
                $branchStock->save();
                $updated++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Branch stock regenerated successfully.',
            'data' => [
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'products_scanned' => $products->count(),
                'products_updated' => $updated,
                'regenerated_at' => now()->toISOString()
            ]
        ]);
    }
}
