<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerCall extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'company_id',
        'brand_id',
        'branch_id',
        'support_user_id',
        'question',
        'answer',
        'remarks',
        'status',
    ];

    public function customer()
    {
        return $this->belongsTo(Company::class, 'customer_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function supportUser()
    {
        return $this->belongsTo(User::class, 'support_user_id');
    }
}

