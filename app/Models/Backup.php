<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'device_id',
        'file_name',
        'file_path',
        'file_size',
        'created_by',
        'status',
        'restored_at',
        'notes'
    ];

    protected $casts = [
        'file_size' => 'integer',
        'restored_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function device()
    {
        return $this->belongsTo(PosDevice::class, 'device_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the full file path
     */
    public function getFullPathAttribute()
    {
        return storage_path('app/backups/' . $this->file_name);
    }

    /**
     * Check if backup file exists
     */
    public function fileExists()
    {
        return file_exists($this->full_path);
    }

    /**
     * Get human readable file size
     */
    public function getFormattedSizeAttribute()
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
