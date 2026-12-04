<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Archive extends Model
{
    use HasFactory;

    // Published article files: public/uploads/archives/{school_username}/
    public const FILE_DIR = 'uploads/archives';

    protected $casts = [
        'id' => 'integer',
        'submission_id' => 'integer',
        'archiveauthor_id' => 'integer',
        'volume_id' => 'integer',
        'issue_id' => 'integer',
        'publish_date' => 'date:Y-m-d',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    protected $appends = ['submission_file_url'];

    public function getSubmissionFileUrlAttribute(): ?string
    {
        return $this->submission_file
            ? asset(self::FILE_DIR . '/' . $this->school_username . '/' . $this->submission_file)
            : null;
    }

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    public function archiveauthor()
    {
        return $this->belongsTo(Author::class, 'archiveauthor_id');
    }

    // Author list of the published article (linked through submission_id)
    public function archiveauthors()
    {
        return $this->hasMany(Archiveauthor::class, 'submission_id', 'submission_id');
    }

    public function volume()
    {
        return $this->belongsTo(Volume::class);
    }

    public function issue()
    {
        return $this->belongsTo(Issue::class);
    }
}
