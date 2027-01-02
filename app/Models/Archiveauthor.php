<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Archiveauthor extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'archive_id' => 'integer',
        'serial' => 'integer',
        'author_id' => 'integer',
        'contribution_id' => 'integer',
    ];

    public function archive()
    {
        return $this->belongsTo(Archive::class);
    }

    public function author()
    {
        return $this->belongsTo(Author::class);
    }

    public function contribution()
    {
        return $this->belongsTo(Contribution::class);
    }
}
