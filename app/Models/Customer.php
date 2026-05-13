<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

protected $fillable = [
        'company_id',
        'brand_id',
        'customer_group_id',
        'code',
        'title',
        'first_name',
        'last_name',
        'name',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'balance',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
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

    public function group()
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    /**
     * Scope for customers accessible to current user based on selected brand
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

        // If no selected brand, don't show any customers (force brand selection)
        return $query->whereRaw('1 = 0');
    }
}

