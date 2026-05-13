<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $fillable = [
        'brand_id',
        'name',
        'discount_type',
        'is_fixed',
        'value',
    ];

    protected $casts = [
        'is_fixed' => 'boolean',
        'value' => 'decimal:2',
    ];
}
