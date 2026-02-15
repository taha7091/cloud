<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'inv_division_id', 'name', 'description', 'color', 'icon', 'sort_order', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function division()
    {
        return $this->belongsTo(InvDivision::class, 'inv_division_id');
    }

    public function category()
    {
        return $this->hasOneThrough(InvCategory::class, InvDivision::class, 'id', 'id', 'inv_division_id', 'inv_category_id');
    }

    public function items()
    {
        return $this->hasMany(InventoryItem::class, 'inv_group_id');
    }

    /**
     * Scope for inventory groups accessible to current user based on selected brand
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
            return $query->whereHas('division.category', function($q) use ($selectedBrandId) {
                $q->where('brand_id', $selectedBrandId);
            });
        }

        // If no selected brand, don't show any groups (force brand selection)
        return $query->whereRaw('1 = 0');
    }
}

