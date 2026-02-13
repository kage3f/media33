<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'token',
        'expires_at',
        'status',
        'user_id',
        'ip_address',
        'user_agent',
        'payload',
        'last_activity',
        'name'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function files()
    {
        return $this->hasMany(File::class);
    }
}
