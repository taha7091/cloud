<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'pos_device_id',
        'branch_id',
        'user_id',
        'customer_id',
        'department_id',
        'order_type',
        'table_id',
        'price_mode',
        'delivery_address',
        'delivery_phone',
        'sale_number',
        'pos_receipt_number',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total_amount',
        'payment_status',
        'payment_method',
        'is_credit_sale',
        'sale_date',
        'business_date',
        'notes'
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'sale_date' => 'datetime',
        'business_date' => 'date',
        'is_credit_sale' => 'boolean',
        'price_mode' => 'integer',
        'pos_receipt_number' => 'string',
    ];

    /**
     * Order type constants
     */
    const ORDER_TYPE_DINE_IN = 'dine-in';
    const ORDER_TYPE_TAKEAWAY = 'takeaway';
    const ORDER_TYPE_DELIVERY = 'delivery';

    public function posDevice()
    {
        return $this->belongsTo(PosDevice::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function table()
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    /**
     * Calculate total from sale items
     */
    public function calculateTotal()
    {
        $subtotal = $this->saleItems->sum('total_price');
        $this->subtotal = $subtotal;
        $this->total_amount = $subtotal + $this->tax_amount - $this->discount_amount;
        return $this->total_amount;
    }

    /**
     * Check if sale is fully paid
     */
    public function isFullyPaid()
    {
        return $this->payments->sum('amount') >= $this->total_amount;
    }

    /**
     * Get remaining balance
     */
    public function getRemainingBalance()
    {
        return $this->total_amount - $this->payments->sum('amount');
    }

    /**
     * Scope for today's sales
     */
    public function scopeToday($query)
    {
        return $query->whereDate('sale_date', today());
    }

    /**
     * Scope for sales by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('sale_date', [$startDate, $endDate]);
    }

    /**
     * Scope for credit sales
     */
    public function scopeCreditSales($query)
    {
        return $query->where('is_credit_sale', true);
    }

    /**
     * Check if sale can be made on credit for customer
     */
    public function canSellOnCredit($customer, $saleAmount)
    {
        if (!$customer) return false;

        // Check if customer has sufficient credit limit
        // For now, allow credit if balance is not negative beyond a reasonable limit
        // This can be enhanced with proper credit limit fields
        return ($customer->balance + $saleAmount) >= -1000; // Allow up to $1000 negative balance
    }

    /**
     * Process credit sale payment
     */
    public function processCreditPayment($customer)
    {
        if (!$customer || !$this->is_credit_sale) return false;

        // Update customer balance
        $customer->balance -= $this->total_amount;
        $customer->save();

        // Mark sale as completed
        $this->payment_status = 'completed';
        $this->save();

        return true;
    }
}
