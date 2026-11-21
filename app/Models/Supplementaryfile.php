<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplementaryfile extends Model
{
       use HasFactory;

       protected $casts = [
          'id'=>'integer',
          'serial'=>'integer',
          'status'=>'integer',
          'created_by'=>'integer',
          'updated_by'=>'integer',
       ];
}
