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
        'volume_id' => 'integer',
        'issue_id' => 'integer',
    ];

    public function volume()
    {
        return $this->belongsTo(Volume::class);
    }

    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }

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

    public function authors()
    {
        return $this->hasMany(Submissionauthor::class);
    }

    // Reviewer assignments (all review steps)
    public function reviewers()
    {
        return $this->hasMany(Submissionreviewer::class);
    }
}
