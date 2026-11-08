<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
            'user_id',
            'bangla_name',
            'english_name',
            'school_username',
            'religion_id',
            'father_name',
            'father_name_bangla',
            'father_phone',
            'mother_name',
            'mother_name_bangla',
            'mother_phone',
            'address',
            'address_bangla',
            'gender',
            'registration',
            'dob',
            'created_by',
            'updated_by',
      ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

     protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'religion_id'=>'integer',
        'created_by'=>'integer',
        'updated_by'=>'integer',
        'device_user_id'=>'integer',
      ];

      public function school()
      {
          return $this->belongsTo(School::class, 'school_username', 'username');
      }

        public function enroll()
        {
            return $this->hasOne(Enroll::class, 'student_id', 'id');
        }

    
      public function school_info()
      {
          return $this->belongsTo(User::class, 'school_username', 'username');
      }



}
