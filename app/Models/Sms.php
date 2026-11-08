<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sms extends Model
{
    use HasFactory;

    

        protected $fillable = [
            'school_username',
            'student_id',
            'phone_number',
            'message',
            'message',
            'date',
            'year',
            'month',
            'day',
            'created_by',
            'updated_by',
            'sms_category',
            'employee_id',
            'length',
            'count',
            'status',
            'smsgroup_id',
        ];

        public function student()
        {
            return $this->belongsTo(Student::class, 'student_id', 'id');
        }

        public function employee()
        {
            return $this->belongsTo(Employee::class, 'employee_id', 'id');
        }

        public function school()
        {
            return $this->belongsTo(School::class, 'school_username', 'school_username');
        }
}
