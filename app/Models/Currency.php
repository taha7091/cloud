<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'code',
        'symbol',
        'decimal_places',
        'is_base',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'decimal_places' => 'integer',
        'is_base' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function baseRates()
    {
        return $this->hasMany(CurrencyRate::class, 'from_currency_id');
    }

    public function quoteRates()
    {
        return $this->hasMany(CurrencyRate::class, 'to_currency_id');
    }
}
