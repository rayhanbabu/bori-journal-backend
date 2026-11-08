<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;
    protected $fillable = [
        'bangla_name',
        'english_name',
        'designation_id',
        'shift_id',
        'user_id',
        'school_username',
        'level_id',
        'faculty_id',
        'department_id',
        'leavepolicy_id',
        'school_username',
        'gender',
        'relationship',
        'blood_group',
        'religion_id',
        'joining_date',
        'index_number',
        'tin_number',
        'dob',
        'father_name',
        'mother_name',
        'spouse_name',
        'present_address',
        'permanent_address',
        'biography',
        'biography_bn',
        'document',
        'created_by',
        'updated_by',
    ];


     protected $casts = [
        'id'=>'integer',
        'user_id'=>'integer',
        'religion_id'=>'integer',
        'designation_id'=>'integer',
        'shift_id'=>'integer',
        'level_id'=>'integer',
        'faculty_id'=>'integer',
        'department_id' => 'integer',
        'leavepolicy_id' => 'integer',
        'created_by'=>'integer',
        'updated_by'=>'integer',
        'serial' => 'integer',
        'employee_type'=>'string'
      ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function religion()
    {
        return $this->belongsTo(Religion::class);
    }

    public function workplace()
    {
        return $this->belongsTo(Workplace::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function subunit()
    {
        return $this->belongsTo(Subunit::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function leavepolicy()
    {
        return $this->belongsTo(Leavepolicy::class, 'leavepolicy_id');
    }

    public function shiftgroup()
    {
        return $this->belongsTo(Shiftgroup::class);
    }

    public function employeerosters()
    {
        return $this->hasMany(Employeeroster::class, 'employee_id');
    }

    public function employeefiles()
    {
        return $this->hasMany(Employeefile::class, 'employee_id');
    }

    public function deviceuser()
    {
        return $this->hasOne(Deviceuser::class, 'user_id', 'user_id')
            ->where('user_type', 'Employee');
    }

    public function school_info()
      {
          return $this->belongsTo(User::class, 'school_username', 'username');
      }

    
        
}
