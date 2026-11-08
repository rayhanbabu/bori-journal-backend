<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Studentattendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'user_id',
        'employee_id',
        'enroll_id',
        'attendance_date',
        'shift_id',
        'shiftgroup_id',
        'shift_start_time',
        'shift_end_time',
        'first_in',
        'last_out',
        'working_minutes',
        'break_minutes',
        'late_minutes',
        'early_exit_minutes',
        'overtime_minutes',
        'total_punch',
        'status',
        'remarks',
        'user_type',
        'final_submit_status',
        'final_submited_by',
        'final_submited_at',
        'sms_status',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'employee_id' => 'integer',
        'enroll_id' => 'integer',
        'shift_id' => 'integer',
        'shiftgroup_id' => 'integer',
        'attendance_date' => 'date:Y-m-d',
        'working_minutes' => 'integer',
        'break_minutes' => 'integer',
        'late_minutes' => 'integer',
        'early_exit_minutes' => 'integer',
        'overtime_minutes' => 'integer',
        'total_punch' => 'integer',
        'final_submit_status' => 'integer',
        'final_submited_by' => 'integer',
        'final_submited_at' => 'datetime',
        'sms_status' => 'integer',
    ];

    public function enroll()
    {
        return $this->belongsTo(Enroll::class, 'enroll_id');
    }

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

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
