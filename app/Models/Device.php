<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'device_status' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
        'last_seen_at' => 'datetime:Y-m-d H:i:s',
    ];
}
