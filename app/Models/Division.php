<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Division extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'is_active',
        'color',
        'icon',
        'sort_order'
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function brand()
    {
        return $this->hasOneThrough(Brand::class, Category::class, 'id', 'id', 'category_id', 'brand_id');
    }

    /**
     * Scope for divisions accessible to current user based on selected brand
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
            return $query->whereHas('category.brand', function ($q) use ($selectedBrandId) {
                $q->where('id', $selectedBrandId);
            });
        }

        // If no selected brand, don't show any divisions (force brand selection)
        return $query->whereRaw('1 = 0');
    }
}
