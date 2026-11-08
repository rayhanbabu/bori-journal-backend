<?php

namespace App\Services\AlumniService;

use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Exception;

class AlumniList
{
    public function handle(Request $request, $school_username)
    
    {
        $query = Alumni::query();
        $query->where('school_username', $school_username);
        $query->select('alumnis.*')->with('user:id,name,email,phone,username,profile_picture,status');

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('current_address', 'like', "%$search%")
                    ->orWhere('organization', 'like', "%$search%")
                    ->orWhereHas('user', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                            ->orWhere('email', 'like', "%$search%")
                            ->orWhere('phone', 'like', "%$search%");
                    });
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }

        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

          // View By Id
        if ($request->has('batch_id')) {
            $query->where('batch_id', $request->batch_id);
        }

       
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

      
        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
             'data' => $result->items(),
             'total' => $result->total(),
             'per_page' => $result->perPage(),
             'current_page' => $result->currentPage(),
             'last_page' => $result->lastPage(),
         ]);
    }
}
