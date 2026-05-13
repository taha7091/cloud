<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EndOfDayReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'user_id',
        'report_date',
        'total_sales',
        'total_amount',
        'total_items_sold',
        'average_sale',
        'payment_methods',
        'hourly_breakdown',
        'top_products',
        'cashier_performance',
        'sales_snapshot',
        'generated_at',
        'generated_by',
    ];

    protected $casts = [
        'report_date' => 'date',
        'total_sales' => 'integer',
        'total_amount' => 'decimal:2',
        'total_items_sold' => 'integer',
        'average_sale' => 'decimal:2',
        'payment_methods' => 'array',
        'hourly_breakdown' => 'array',
        'top_products' => 'array',
        'cashier_performance' => 'array',
        'sales_snapshot' => 'array',
        'generated_at' => 'datetime',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
