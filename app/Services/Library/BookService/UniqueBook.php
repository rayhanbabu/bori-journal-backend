<?php

namespace App\Services\Library\BookService;

use App\Models\Book;
use Illuminate\Http\Request;

class UniqueBook
{
   
public function handle(Request $request,$school_username)    
    {
        $query = Book::query();
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->filled('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('book_name', 'like', "%$search%")
                    ->orWhere('book_number', 'like', "%$search%");
             });
         }


     
        // Filter by status
        if ($request->filled('book_id')) {
                $query->where('id', $request->book_id);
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
