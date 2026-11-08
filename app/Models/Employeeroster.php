<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employeeroster extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'date',
        'employee_id',
        'shiftgroup_id',
        'shift_id',
        'roster_id',
        'is_weekend',
        'is_override',
        'override_by',
        'overridden_at',
        'override_reason',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'date' => 'date:Y-m-d',
        'employee_id' => 'integer',
        'shiftgroup_id' => 'integer',
        'shift_id' => 'integer',
        'roster_id' => 'integer',
        'is_weekend' => 'integer',
        'is_override' => 'integer',
        'override_by' => 'integer',
        'overridden_at' => 'datetime',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function shiftgroup()
    {
        return $this->belongsTo(Shiftgroup::class, 'shiftgroup_id');
    }

    public function roster()
    {
        return $this->belongsTo(Roster::class, 'roster_id');
    }

    public function overriddenBy()
    {
        return $this->belongsTo(User::class, 'override_by');
    }
}
