<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $fillable = ['session_id', 'device_token', 'device_name', 'device_type', 'last_connected_at'];

    protected $casts = [
        'last_connected_at' => 'datetime',
    ];

    public function session()
    {
        return $this->belongsTo(Session::class);
    }

    public function uploadedFiles()
    {
        return $this->hasMany(File::class, 'uploaded_by_device_id');
    }
}
