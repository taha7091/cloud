<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'division_id',
        'name',
        'description',
        'is_active',
        'taxable',
        'tax_rate',
        'color',
        'icon',
        'sort_order',
        'pos_x',
        'pos_y',
        'width',
        'height'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'taxable' => 'boolean',
        'tax_rate' => 'decimal:2',
        'pos_x' => 'integer',
        'pos_y' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
    ];

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function category()
    {
        return $this->hasOneThrough(Category::class, Division::class, 'id', 'id', 'division_id', 'category_id');
    }

    public function screens()
    {
        return $this->hasMany(Screen::class);
    }

    public function brand()
    {
        return $this->hasOneThrough(Brand::class, Division::class, 'id', 'category_id', 'division_id', 'id')
                    ->join('categories', 'categories.id', '=', 'divisions.category_id');
    }

    /**
     * Scope for groups accessible to current user based on selected brand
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
            return $query->whereHas('division.category.brand', function ($q) use ($selectedBrandId) {
                $q->where('id', $selectedBrandId);
            });
        }

        // If no selected brand, don't show any groups (force brand selection)
        return $query->whereRaw('1 = 0');
    }
}
