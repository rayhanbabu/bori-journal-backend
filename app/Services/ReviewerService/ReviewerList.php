<?php

namespace App\Services\ReviewerService;

use App\Models\Reviewer;
use Illuminate\Http\Request;

class ReviewerList
{
    public function handle(Request $request, $school_username)
    {
        $query = Reviewer::with([
            'author:id,title,name,email,phone,country,reviewer_access',
            'articletype:id,article_type_name',
        ])->where('school_username', $school_username);

        $filters = [
            'verify_status',
            'articletype_id',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('author', function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%")
                    ->orWhere('phone', 'like', "%$search%");
            });
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'desc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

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
