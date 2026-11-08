<?php

namespace App\Services\Course\CourseService;

use App\Models\Course;
use Illuminate\Http\Request;

class CourseList
{
   
public function handle(Request $request,$school_username)    
    {
        $query = Course::query();
        $query->with(['coursecategory', 'instructor:id,name,profile_picture']);
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('course_name', 'like', "%$search%")
                    ->orWhere('course_status', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->filled('status')) {
                $query->where('course_status', $request->status);
        }

           // Filter by status
        if ($request->filled('coursecategory_id')) {
                $query->where('coursecategory_id', $request->coursecategory_id);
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
