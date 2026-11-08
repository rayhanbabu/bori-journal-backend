<?php

namespace App\Services\TestimonialService;

use App\Models\Testimonial;
use Illuminate\Http\Request;

class TestimonialList
{
   
public function handle(Request $request,$school_username)
    
    {
        $query = Testimonial::query();
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                     ->orWhere('father_name', 'like', "%$search%")
                      ->orWhere('mother_name', 'like', "%$search%")
                      ->orWhere('address', 'like', "%$search%")
                      ->orWhere('year', 'like', "%$search%")
                     ->orWhere('status', 'like', "%$search%");
               });
         }

        // Filter by status
        if ($request->has('status')) {
                $query->where('status', $request->status);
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
