<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Emailtamplate extends Model
{
       use HasFactory;

       protected $table = 'emailtamplates';

       protected $casts = [
          'id'=>'integer',
          'status'=>'integer',
          'created_by'=>'integer',
          'updated_by'=>'integer',
       ];
}
