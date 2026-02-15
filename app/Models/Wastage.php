<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wastage extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'brand_id', 'user_id', 'inventory_item_id', 'location_id', 'wastage_reason_id',
        'quantity', 'unit_cost', 'total_cost', 'notes', 'wastage_date'
    ];

    protected $casts = [
        'quantity' => 'decimal:4',
        'unit_cost' => 'decimal:4',
        'total_cost' => 'decimal:4',
        'wastage_date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function location()
    {
        return $this->belongsTo(InventoryLocation::class, 'location_id');
    }

    public function wastageReason()
    {
        return $this->belongsTo(WastageReason::class);
    }

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    // Human-friendly wastage number like WST-000123
    public function getNumberAttribute(): string
    {
        return 'WST-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
