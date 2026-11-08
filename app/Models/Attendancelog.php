<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendancelog extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'device_id',
        'user_id',
        'user_type',
        'record_id',
        'punch_time',
        'verify_state',
        'event_type',
        'raw_data',
        'device_user_id',
        'user_type',
    ];

    protected $casts = [
        'id' => 'integer',
        'device_id' => 'integer',
        'user_id' => 'integer',
        'record_id' => 'integer',
        'punch_time' => 'datetime:Y-m-d H:i:s',
        'verify_state' => 'integer',
        'event_type' => 'integer',
        'device_user_id' => 'integer',
        'user_type' => 'string',
    ];

    public function device()
    {
        return $this->belongsTo(Device::class, 'device_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

   
}
