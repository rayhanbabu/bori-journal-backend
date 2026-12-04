<?php

namespace App\Services\Setting\EmailtamplateService;

use App\Models\Emailtamplate;
use Illuminate\Http\Request;

class EmailtamplateList
{

public function handle(Request $request,$school_username)
    {
        $query = Emailtamplate::query();
        $query->where('school_username', $school_username);

        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('category_name', 'like', "%$search%")
                    ->orWhere('subject', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->filled('status')) {
                $query->where('status', $request->status);
        }

        // Filter by category
        if ($request->filled('category_name')) {
                $query->where('category_name', $request->category_name);
        }

        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        // Sorting
        $allowedSortFields = ['id', 'category_name', 'subject', 'status', 'created_at', 'updated_at'];
        $sortField = in_array($request->get('sortField'), $allowedSortFields) ? $request->get('sortField') : 'id';
        $sortDirection = strtolower($request->get('sortDirection', 'desc')) === 'asc' ? 'asc' : 'desc';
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
