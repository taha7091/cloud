<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CloudSaleItem extends Model
{
    protected $fillable = [
        'cloud_sale_id',
        'product_id',
        'quantity',
        'unit_price',
        'discount_amount',
        'total_amount'
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2'
    ];

    public function cloudSale(): BelongsTo
    {
        return $this->belongsTo(CloudSale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
