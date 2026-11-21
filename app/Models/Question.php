<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
       use HasFactory;

       protected $casts = [
          'id'=>'integer',
          'step_number'=>'integer',
          'rating'=>'integer',
          'serial'=>'integer',
          'status'=>'integer',
          'created_by'=>'integer',
          'updated_by'=>'integer',
       ];
}
