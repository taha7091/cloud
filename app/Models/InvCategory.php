<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand_id', 'branch_id', 'name', 'description', 'color', 'icon', 'sort_order', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function divisions()
    {
        return $this->hasMany(InvDivision::class);
    }

    public function items()
    {
        return $this->hasMany(InventoryItem::class, 'inv_category_id');
    }

    /**
     * Scope for inventory categories accessible to current user based on selected brand
     */
    public function scopeForCurrentUserBrand($query)
    {
        $user = auth()->user();
        if (!$user) {
            return $query;
        }

        // Brand-based inventory taxonomy.
        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');
        if ($selectedBrandId) {
            return $query->where('brand_id', $selectedBrandId);
        }

        if ($user->company_id) {
            return $query->whereHas('brand', function ($q) use ($user) {
                $q->where('company_id', $user->company_id);
            });
        }

        // If no branch/company context, don't show any categories.
        return $query->whereRaw('1 = 0');
    }
}
