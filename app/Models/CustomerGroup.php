<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'brand_id',
        'name',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * Filter groups by the current user's selected brand (fallback to session).
     */
    public function scopeForCurrentUserBrand($query)
    {
        $user = auth()->user();
        if (!$user) {
            return $query;
        }

        $selectedBrandId = $user->selected_brand_id ?: session('selected_brand_id');

        if ($selectedBrandId) {
            return $query->where('brand_id', $selectedBrandId);
        }

        return $query->whereRaw('1 = 0');
    }
}
