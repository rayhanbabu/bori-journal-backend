<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Roster extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'date' => 'date:Y-m-d',
        'shift_id' => 'integer',
        'shiftgroup_id' => 'integer',
        'is_weekend' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function shiftgroup()
    {
        return $this->belongsTo(Shiftgroup::class, 'shiftgroup_id');
    }
}
