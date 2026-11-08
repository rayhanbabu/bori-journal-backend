<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bookissue extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'user_type',
        'student_id',
        'employee_id',
        'booklist_id',
        'issue_date',
        'provide_date',
        'return_date',
        'issue_status',
        'created_by',
        'updated_by',
    ];


     public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

      public function booklist()
    {
        return $this->belongsTo(Booklist::class, 'booklist_id');
    }

      public function return()
      {
        return $this->belongsTo(User::class, 'return_by');
      }

       public function createdBy()
      {
        return $this->belongsTo(User::class, 'created_by');
      }






}
