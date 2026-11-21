<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'author_id' => 'integer',
        'articletype_id' => 'integer',
    ];

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function articletype()
    {
        return $this->belongsTo(Articletype::class);
    }

    public function files()
    {
        return $this->hasMany(Submissionfile::class);
    }
}
