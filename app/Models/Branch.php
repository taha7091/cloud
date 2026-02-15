<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'brand_id', 'name', 'address', 'phone', 'email', 'registration_number', 'currency', 'secondary_currency', 'messages'];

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
}
