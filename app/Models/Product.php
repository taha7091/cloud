<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand_id',
        'group_id',
        'category_id',
        'division_id',
        'name',
        'description',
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
        'sku',
        'barcode',
        'stock_quantity',
        'min_stock_level',
        'is_active',
        'image_url',
        'color',
        'sort_order'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'price_1' => 'decimal:2',
        'price_2' => 'decimal:2',
        'price_3' => 'decimal:2',
        'price_4' => 'decimal:2',
        'sp1' => 'decimal:2',
        'sp2' => 'decimal:2',
        'sp3' => 'decimal:2',
        'sp4' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'min_stock_level' => 'integer',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get price for a specific price mode (1-4)
     */
    public function getPriceForMode(int $mode = 1): float
    {
        $priceField = 'price_' . min(max($mode, 1), 4);
        $price = $this->{$priceField};

        // Fall back to default price if mode price is not set
        if ($price === null || $price <= 0) {
            return (float) ($this->price ?? 0);
        }

        return (float) $price;
    }

    /**
     * Get all prices as an array
     */
    public function getAllPrices(): array
    {
        return [
            'price' => $this->price,
            'price_1' => $this->price_1 ?? $this->price,
            'price_2' => $this->price_2,
            'price_3' => $this->price_3,
            'price_4' => $this->price_4,
            'sp1' => $this->sp1,
            'sp2' => $this->sp2,
            'sp3' => $this->sp3,
            'sp4' => $this->sp4,
        ];
    }

    public function getSecondaryPriceForMode(int $mode = 1): float
    {
        $priceField = 'sp' . min(max($mode, 1), 4);
        $price = $this->{$priceField};

        return (float) ($price ?? 0);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function branchStocks()
    {
        return $this->hasMany(BranchProductStock::class);
    }

    /**
     * Check if product is low on stock
     */
    public function isLowStock()
    {
        if (!$this->min_stock_level) {
            return false;
        }

        return ($this->stock_quantity ?? 0) <= $this->min_stock_level;
    }

    /**
     * Check if product is out of stock
     */
    public function isOutOfStock()
    {
        return ($this->stock_quantity ?? 0) <= 0;
    }

    /**
     * Get profit margin
     */
    public function getProfitMargin()
    {
        if (!$this->cost_price || $this->cost_price <= 0) {
            return null;
        }

        return (($this->price - $this->cost_price) / $this->cost_price) * 100;
    }

    /**
     * Scope for active products
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for low stock products
     */
    public function scopeLowStock($query)
    {
        return $query->whereColumn('stock_quantity', '<=', 'min_stock_level')
                    ->whereNotNull('min_stock_level');
    }

    /**
     * Scope for out of stock products
     */
    public function scopeOutOfStock($query)
    {
        return $query->where('stock_quantity', '<=', 0);
    }

    /**
     * Scope for products of a specific brand
     */
    public function scopeForBrand($query, $brandId)
    {
        return $query->where('brand_id', $brandId);
    }

    /**
     * Scope for products accessible to current user based on selected brand
     */
    public function scopeForCurrentUserBrand($query)
    {
        $user = auth()->user();
        if (!$user) {
            return $query;
        }

        // Check both user field and session for selected brand
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');

        // If user has a selected brand (from user field or session), filter by that brand
        if ($selectedBrandId) {
            return $query->where('brand_id', $selectedBrandId);
        }

        // If no selected brand, don't show any products (force brand selection)
        return $query->whereRaw('1 = 0');
    }

    // Recipe relationship (sales item -> inventory items)
    public function recipeItems()
    {
        return $this->hasMany(RecipeItem::class);
    }

    /**
     * Get cost price calculated from sales recipe items
     */
    public function getCostFromRecipeAttribute()
    {
        return $this->recipeItems->reduce(function ($carry, $item) {
            $costPerUnit = $item->inventoryItem->cost_price ?? 0;
            return $carry + ($item->usage_quantity * $costPerUnit);
        }, 0);
    }

    /**
     * Override the cost_price attribute to use recipe cost if exists, else actual cost_price
     */
    public function getCostPriceAttribute($value)
    {
        $recipeCost = $this->cost_from_recipe;
        if ($recipeCost > 0) {
            return round($recipeCost, 2);
        }
        return $value;
    }
}
