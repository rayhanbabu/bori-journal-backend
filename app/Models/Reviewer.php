<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reviewer extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'author_id' => 'integer',
        'articletype_id' => 'integer',
        'verify_status' => 'integer',
    ];

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function articletype()
    {
        return $this->belongsTo(Articletype::class);
    }

    // Review assignments of this reviewer (submissionreviewers.reviewer_author_id = reviewers.author_id)
    public function assignments()
    {
        return $this->hasMany(Submissionreviewer::class, 'reviewer_author_id', 'author_id');
    }
}
