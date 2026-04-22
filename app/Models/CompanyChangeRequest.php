<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyChangeRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'entity_id',
        'requested_by',
        'reviewed_by',
        'field_type',
        'current_value',
        'requested_value',
        'request_reason',
        'id_photo_path',
        'reset_proof_path',
        'status',
        'review_notes',
        'reviewed_at',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
