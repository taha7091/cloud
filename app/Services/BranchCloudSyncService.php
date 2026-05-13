<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\BranchProductStock;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Discount;
use App\Models\Product;
use App\Models\RestaurantTable;
use App\Models\Screen;
use App\Models\User;
use App\Models\Currency;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Schema;

class BranchCloudSyncService
{
    /**
     * Build a full branch-scoped sync payload for POS clients.
     *
     * @throws AuthorizationException
     */
    public function buildPayload(User $user, int $branchId, int $priceMode = 1): array
    {
        $branch = Branch::with(['company', 'brand'])->findOrFail($branchId);

        if (!$user->isMasterAdmin() && (int) $branch->company_id !== (int) $user->company_id) {
            throw new AuthorizationException('Access denied for this branch.');
        }

        $companyId = (int) $branch->company_id;
        $brandId = $branch->brand_id ? (int) $branch->brand_id : null;

        $productQuery = Product::with(['group.division.category'])
            ->where('is_active', true);

        if ($brandId) {
            $productQuery->whereHas('group.division.category', function ($q) use ($brandId) {
                $q->where('brand_id', $brandId);
            });
        } else {
            $productQuery->whereHas('group.division.category.brand', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        }

        $products = $productQuery->get([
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
            'description',
            'image_url',
            'group_id',
            'updated_at',
        ]);

        $branchStocks = BranchProductStock::where('branch_id', $branch->id)
            ->get()
            ->keyBy('product_id');

        $productsPayload = $products->map(function ($product) use ($branchStocks, $priceMode) {
            $branchStock = $branchStocks->get($product->id);
            $stockQuantity = $branchStock ? (int) $branchStock->stock_quantity : (int) ($product->stock_quantity ?? 0);
            $minStockLevel = $branchStock ? (int) ($branchStock->min_stock_level ?? 0) : (int) ($product->min_stock_level ?? 0);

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
                'active_price' => method_exists($product, 'getPriceForMode')
                    ? $product->getPriceForMode($priceMode)
                    : ($product->price ?? 0),
                'active_secondary_price' => !empty($branch->secondary_currency) && method_exists($product, 'getSecondaryPriceForMode')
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
                ] : null,
                'division' => $product->group?->division ? [
                    'id' => $product->group->division->id,
                    'name' => $product->group->division->name,
                ] : null,
                'category' => $product->group?->division?->category ? [
                    'id' => $product->group->division->category->id,
                    'name' => $product->group->division->category->name,
                ] : null,
                'lastUpdated' => $product->updated_at?->toISOString(),
            ];
        })->values();

        $departmentsPayload = Department::where('company_id', $companyId)
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->map(function ($department) {
                return [
                    'id' => $department->id,
                    'name' => $department->name,
                    'description' => $department->description,
                    'price_mode' => $department->price_mode,
                    'order_type_slug' => $department->order_type_slug,
                    'pos_order_type_enabled' => (bool) $department->pos_order_type_enabled,
                    'icon' => $department->icon,
                    'color' => $department->color,
                    'sort_order' => (int) $department->sort_order,
                    'lastUpdated' => $department->updated_at?->toISOString(),
                ];
            })->values();

        $tablesPayload = RestaurantTable::where('branch_id', $branch->id)
            ->where('is_active', true)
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
                    'lastUpdated' => $table->updated_at?->toISOString(),
                ];
            })->values();

        $customersQuery = Customer::where('company_id', $companyId)
            ->where('is_active', true)
            ->with('group')
            ->orderBy('name');

        if ($brandId && Schema::hasColumn('customers', 'brand_id')) {
            $customersQuery->where(function ($q) use ($brandId) {
                $q->where('brand_id', $brandId)->orWhereNull('brand_id');
            });
        }

        $customersPayload = $customersQuery->get()->map(function ($customer) {
            return [
                'id' => $customer->id,
                'code' => $customer->code,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'address' => $customer->address,
                'city' => $customer->city,
                'balance' => $customer->balance,
                'group' => $customer->group ? [
                    'id' => $customer->group->id,
                    'name' => $customer->group->name,
                ] : null,
                'lastUpdated' => $customer->updated_at?->toISOString(),
            ];
        })->values();

        $screensPayload = Screen::where('company_id', $companyId)
            ->where('is_active', true)
            ->with(['activeScreenItems.product', 'activeScreenItems.screenGroup'])
            ->get()
            ->map(function ($screen) {
                return [
                    'id' => $screen->id,
                    'name' => $screen->name,
                    'description' => $screen->description,
                    'layout_config' => $screen->layout_config,
                    'grid_rows' => $screen->grid_rows,
                    'grid_columns' => $screen->grid_columns,
                    'background_color' => $screen->background_color,
                    'is_default' => (bool) $screen->is_default,
                    'items' => $screen->activeScreenItems->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'type' => $item->type,
                            'product_id' => $item->product_id,
                            'screen_group_id' => $item->screen_group_id,
                            'display_name' => $item->display_name,
                            'background_color' => $item->background_color,
                            'text_color' => $item->text_color,
                            'grid_x' => $item->grid_x,
                            'grid_y' => $item->grid_y,
                            'width' => $item->width,
                            'height' => $item->height,
                            'custom_properties' => $item->custom_properties,
                            'product_name' => $item->product?->name,
                            'group_name' => $item->screenGroup?->name,
                        ];
                    })->values(),
                    'lastUpdated' => $screen->updated_at?->toISOString(),
                ];
            })->values();

        $discountsQuery = Discount::query()->orderBy('name');

        if (Schema::hasColumn('discounts', 'brand_id')) {
            if ($brandId) {
                $discountsQuery->where(function ($q) use ($brandId) {
                    $q->where('brand_id', $brandId)
                        ->orWhereNull('brand_id');
                });
            } else {
                $discountsQuery->whereNull('brand_id');
            }
        }

        $discountsPayload = $discountsQuery->get()->map(function ($discount) {
            return [
                'id' => $discount->id,
                'name' => $discount->name,
                'discount_type' => $discount->discount_type,
                'is_fixed' => (bool) $discount->is_fixed,
                'value' => $discount->value,
                'brand_id' => $discount->brand_id ?? null,
                'lastUpdated' => $discount->updated_at?->toISOString(),
            ];
        })->values();

        return [
            'synced_at' => now()->toISOString(),
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
                'company_id' => $branch->company_id,
                'brand_id' => $branch->brand_id,
            ],
            'company' => [
                'id' => $branch->company->id,
                'name' => $branch->company->name,
            ],
            'brand' => $branch->brand ? [
                'id' => $branch->brand->id,
                'name' => $branch->brand->name,
            ] : null,
            'price_mode' => $priceMode,
            'currencies' => [
                'base' => Currency::query()
                    ->where('company_id', $companyId)
                    ->where('is_base', true)
                    ->where('is_active', true)
                    ->first(['id', 'code', 'name', 'symbol']),
                'secondary_code' => $branch->secondary_currency,
            ],
            'products' => $productsPayload,
            'departments' => $departmentsPayload,
            'tables' => $tablesPayload,
            'customers' => $customersPayload,
            'screens' => $screensPayload,
            'discounts' => $discountsPayload,
            'counts' => [
                'products' => $productsPayload->count(),
                'departments' => $departmentsPayload->count(),
                'tables' => $tablesPayload->count(),
                'customers' => $customersPayload->count(),
                'screens' => $screensPayload->count(),
                'discounts' => $discountsPayload->count(),
            ],
        ];
    }
}
