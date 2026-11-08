<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shiftgroup extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'shiftgroup_isdefault' => 'integer',
        'weekend' => 'array',
        'shiftgroup_status' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];
}
