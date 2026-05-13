<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserBrandAccess extends Model
{
    use HasFactory;

    protected $table = 'user_brand_access';

    protected $fillable = [
        'user_id',
        'brand_id',
    ];

    /**
     * Get the user that owns the access.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the brand that is accessible.
     */
    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }
}
