<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'brand_id',
        'name',
        'description',
        'price_mode',
        'pos_order_type_enabled',
        'order_type_slug',
        'is_active',
        'icon',
        'color',
        'sort_order',
    ];

    protected $casts = [
        'price_mode' => 'integer',
        'pos_order_type_enabled' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get the company that owns the department.
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get sales for this department.
     */
    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * Scope to get only active departments.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('name', 'asc');
    }

    /**
     * Get the price field name based on price mode.
     */
    public function getPriceField(): string
    {
        return 'price_' . $this->price_mode;
    }
}

