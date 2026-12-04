<?php

namespace App\Services\Setting\ArchiveauthorService;

use App\Models\Archiveauthor;
use Illuminate\Http\Request;

class ArchiveauthorList
{
    public function handle(Request $request, $school_username)
    {
        $query = Archiveauthor::with([
                'submission:id,title',
                'author:id,title,name,email',
                'contribution:id,contribution_name',
            ])
            ->where('school_username', $school_username);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%")
                    ->orWhere('institution', 'like', "%$search%");
            });
        }

        $filters = [
            'submission_id',
            'author_id',
            'contribution_id',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Sorting (only real columns): author order by default
        $allowedSortFields = ['id', 'submission_id', 'serial', 'name', 'email', 'created_at'];
        $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'serial';
        $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sortField, $sortDirection)->orderBy('id');

        // Pagination
        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : max($perPage, 1); // 1 to 100 per page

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
