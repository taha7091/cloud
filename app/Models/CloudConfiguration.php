<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CloudConfiguration extends Model
{
    protected $fillable = [
        'company_id',
        'company_name',
        'street_address',
        'city',
        'header_line_1',
        'header_line_2',
        'header_line_3',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
