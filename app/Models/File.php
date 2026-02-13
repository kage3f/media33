<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id', 'session_id', 'uploaded_by_device_id', 'file_name',
        'file_path', 'file_size', 'mime_type', 'expires_at', 'status'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function session()
    {
        return $this->belongsTo(Session::class);
    }

    public function uploadedBy()
    {
        return $this->belongsTo(Device::class, 'uploaded_by_device_id');
    }
}
