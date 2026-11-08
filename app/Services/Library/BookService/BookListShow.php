<?php

namespace App\Services\Library\BookService;

use App\Models\Booklist;
use Illuminate\Http\Request;

class BookListShow
{
   
public function handle(Request $request,$school_username)    
    {
        $query = Booklist::query();
        $query->with(['book:id,book_name,book_number', 'publisher:id,publisher_name',
         'bookcategory:id,bookcategory_name', 'bookshelf:id,bookshelf_name', 'authors:id,author_name']);
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->filled('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('book_code', 'like', "%$search%")
                    ->orWhere('book_description', 'like', "%$search%")
                     ->orWhereHas('book', function ($q) use ($search) {
                        $q->where('book_name', 'like', "%$search%")
                            ->orWhere('book_number', 'like', "%$search%");
                     });
             });
         }



       // Apply filters
        $filters = [
            'book_id',
            'book_code',
            'publisher_id',
            'bookcategory_id',
            'bookshelf_id',
            'viewById' => 'id'
        ];

   foreach ($filters as $requestKey => $dbColumn) {
       // if $filters is associative, otherwise key = value
       if (is_int($requestKey)) $requestKey = $dbColumn;
       if ($request->filled($requestKey)) {
           $query->where($dbColumn, $request->$requestKey);
       }
   }

        // Filter by status
        if ($request->filled('status')) {
                $query->where('status', $request->status);
        }

          if ($request->filled('author_id')) {
                $query->whereHas('authors', function ($q) use ($request) {
                    $q->where('author_id', $request->author_id);  
               });
            }

    
        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 20);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

        // Apply pagination
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
                  
         ]);
    }
}
