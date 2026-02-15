<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RestaurantTable extends Model
{
    use HasFactory;

    protected $table = 'restaurant_tables';

    protected $fillable = [
        'branch_id',
        'table_number',
        'name',
        'capacity',
        'location',
        'status',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Status constants
     */
    const STATUS_AVAILABLE = 'available';
    const STATUS_OCCUPIED = 'occupied';
    const STATUS_RESERVED = 'reserved';
    const STATUS_MAINTENANCE = 'maintenance';

    /**
     * Get the branch that owns this table.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Get sales for this table.
     */
    public function sales()
    {
        return $this->hasMany(Sale::class, 'table_id');
    }

    /**
     * Get the display name.
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: 'Table ' . $this->table_number;
    }

    /**
     * Scope to get only active tables.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get available tables.
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    /**
     * Scope to order by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('table_number', 'asc');
    }

    /**
     * Mark table as occupied.
     */
    public function markOccupied()
    {
        $this->update(['status' => self::STATUS_OCCUPIED]);
    }

    /**
     * Mark table as available.
     */
    public function markAvailable()
    {
        $this->update(['status' => self::STATUS_AVAILABLE]);
    }

    /**
     * Check if table is available.
     */
    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }
}

