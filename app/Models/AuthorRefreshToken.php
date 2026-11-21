<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuthorRefreshToken extends Model
{
       protected $fillable = [
          'author_id',
          'family_id',
          'token_hash',
          'token_version',
          'expires_at',
          'revoked_at',
          'revoked_reason',
          'replaced_by_id',
          'ip_address',
          'user_agent',
       ];

       protected $hidden = [
          'token_hash',
       ];

       protected $casts = [
          'id'=>'integer',
          'author_id'=>'integer',
          'token_version'=>'integer',
          'replaced_by_id'=>'integer',
          'expires_at'=>'datetime',
          'revoked_at'=>'datetime',
       ];

       public function author()
       {
           return $this->belongsTo(Author::class);
       }
}
