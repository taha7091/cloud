<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand_id',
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

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function divisions()
    {
        return $this->hasMany(Division::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Scope for categories accessible to current user based on selected brand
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

        // If no selected brand, don't show any categories (force brand selection)
        return $query->whereRaw('1 = 0');
    }
}
