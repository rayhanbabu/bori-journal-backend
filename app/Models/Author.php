<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Author extends Model
{
       use HasFactory;

       protected $hidden = [
          'password',
          'token_version',
       ];

       protected $casts = [
          'id'=>'integer',
          'status'=>'integer',
          'email_verify_status'=>'integer',
          'is_online'=>'integer',
          'token_version'=>'integer',
       ];

       public function refreshTokens()
       {
           return $this->hasMany(AuthorRefreshToken::class);
       }

       public function reviewer()
       {
           return $this->hasOne(Reviewer::class);
       }
}
