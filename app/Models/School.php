<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'agent_id',
        'bangla_name',
        'english_name',
        'full_address',
        'short_address',
        'eiin',
        'bangla_name_front_size',
        'english_name_front_size',
        'full_address_front_size',
        'short_address_front_size',
        'convert_mark_access',
        'combined_result_access',
        'payroll_access',
        'attendance_time',
        'combined_pass_number_access',
        'organization_type',
        'current_volume_id',
        'current_issue_id',
        'issn',
        'doi',
        'deadline',
        'application_status',
    ];


       protected $casts = [
          'id'=>'integer',
          'user_id'=>'integer',
          'agent_user_id'=>'integer',
          'current_sessionyear_id'=>'integer',
          'current_programyear_id'=>'integer',
          'current_volume_id'=>'integer',
          'current_issue_id'=>'integer',
          'deadline'=>'date:Y-m-d',
        ];

    public function currentVolume()
    {
        return $this->belongsTo(Volume::class, 'current_volume_id');
    }

    public function currentIssue()
    {
        return $this->belongsTo(Issue::class, 'current_issue_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_user_id');
    }

    public function schoolassigns()
    {
        return $this->hasMany(Schoolassign::class, 'school_username', 'school_username');
    }

    public function currentSessionyear()
    {
        return $this->belongsTo(Sessionyear::class, 'current_sessionyear_id');
    }

    public function currentProgramyear()
    {
        return $this->belongsTo(Programyear::class, 'current_programyear_id');
    }
}
