<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'brand_id',
        'name',
        'pos_limit',
        'address',
        'phone',
        'email',
        'manager_name',
        'opening_hours',
        'status',
        'notes',
        'is_active',
        'receipt_line_1',
        'receipt_line_2',
        'receipt_line_3',
        'receipt_line_4',
        'registration_number',
        'currency',
        'secondary_currency',
        'messages',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Branch belongs directly to a company.
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function posDevices()
    {
        return $this->hasMany(PosDevice::class);
    }

    public function activePosDevices()
    {
        return $this->posDevices()->where('is_activated', true);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function productStocks()
    {
        return $this->hasMany(BranchProductStock::class);
    }

    public function getDeviceLimitAttribute()
    {
        return max(1, (int) ($this->pos_limit ?: ($this->company->max_devices ?? $this->company->pos_limit ?? 1)));
    }

    public function getActiveDeviceCountAttribute()
    {
        return $this->activePosDevices()->count();
    }

    public function getRemainingDeviceSlotsAttribute()
    {
        return max(0, $this->device_limit - $this->active_device_count);
    }

    public function canActivateMoreDevices()
    {
        return $this->active_device_count < $this->device_limit;
    }
}
