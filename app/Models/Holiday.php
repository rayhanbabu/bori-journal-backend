<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'holiday_status' => 'integer',
        'shiftgroup_id' => 'integer',
        'from_date' => 'date:Y-m-d',
        'to_date' => 'date:Y-m-d',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function shiftgroup()
    {
        return $this->belongsTo(Shiftgroup::class, 'shiftgroup_id');
    }
}
