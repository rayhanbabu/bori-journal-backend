<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booklist extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'book_id',
        'book_name',
        'publisher_id',
        'bookcategory_id',
        'bookshelf_id',
        'book_number',
        'author_id',

    ];

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class, 'booklistauthors', 'booklist_id', 'author_id');
    }

    public function publisher()
    {
        return $this->belongsTo(Publisher::class);
    }

    public function bookcategory()
    {
        return $this->belongsTo(Bookcategory::class, 'bookcategory_id');
    }

    public function bookshelf()
    {
        return $this->belongsTo(Bookshelf::class, 'bookshelf_id');
    }
}
