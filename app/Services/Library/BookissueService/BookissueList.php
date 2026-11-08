<?php

namespace App\Services\Library\BookissueService;

use App\Models\Bookissue;
use Illuminate\Http\Request;

class BookissueList
{
   
public function handle(Request $request,$school_username)    
    {
        $query = Bookissue::query();
        $query->with(['user:id,name,phone,email,profile_picture', 'booklist:id,book_id,book_code,book_number,status'
        ,'booklist.book:id,book_name','return:id,name','createdBy:id,name']);
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->filled('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%$search%")
                    ->orWhere('bookissue_status', 'like', "%$search%")
                      ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                          ->orWhere('phone', 'like', "%$search%");
                      })
                      ->orWhereHas('booklist.book', function ($q) use ($search) {
                        $q->where('book_name', 'like', "%$search%");
                       });
             });
          }

         // Filter by status
         if($request->filled('issue_status')) {
                $query->where('issue_status', $request->status);
          }

         if($request->filled('user_id')) {
               $query->whereHas('user', function ($q) use ($request) {
                   $q->where('user_id', $request->user_id);
               });
          }

             if($request->filled('book_code')) {
               $query->whereHas('booklist', function ($q) use ($request) {
                   $q->where('book_code', $request->book_code);
               });
            }


        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 40);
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
