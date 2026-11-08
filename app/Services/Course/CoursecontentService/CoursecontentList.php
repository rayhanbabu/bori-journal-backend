<?php

namespace App\Services\Course\CoursecontentService;

use App\Models\Coursecontent;
use Illuminate\Http\Request;

class CoursecontentList
{
   
public function handle(Request $request,$school_username)    
    {
        $query = Coursecontent::query();
        $query->with(['course:id,course_name']);
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('coursecontent_name', 'like', "%$search%")
                    ->orWhere('coursecontent_status', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->filled('status')) {
                $query->where('coursecontent_status', $request->status);
        }

       // Filter by course_id
        if ($request->filled('course_id')) {
                $query->where('course_id', $request->course_id);
        }

          // Filter by content_type
        if ($request->filled('content_type')) {
                $query->where('content_type', $request->content_type);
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
        $perPage = (int) $request->input('perPage', 10);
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
