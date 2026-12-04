<?php

namespace App\Services\Setting\ArchiveService;

use App\Models\Archive;
use Illuminate\Http\Request;

class ArchiveList
{
    public function handle(Request $request, $school_username)
    {
        $query = Archive::with([
                'archiveauthor:id,title,name,email',
                'volume:id,volume_name',
                'issue:id,issue_name',
                'archiveauthors' => function ($q) {
                    $q->select('id', 'submission_id', 'serial', 'name', 'email', 'institution', 'author_id', 'contribution_id')
                        ->with('contribution:id,contribution_name')
                        ->orderBy('serial')
                        ->orderBy('id');
                },
            ])
            ->where('school_username', $school_username);

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")
                    ->orWhere('keywords', 'like', "%$search%")
                    ->orWhereHas('archiveauthor', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%");
                    });
            });
        }

        $filters = [
            'volume_id',
            'issue_id',
            'publish_status',
            'submission_id',
            'archiveauthor_id',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Sorting (only real columns)
        $allowedSortFields = ['id', 'title', 'page_number', 'publish_date', 'publish_status', 'created_at'];
        $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'id';
        $sortDirection = strtolower($request->get('sortDirection', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortField, $sortDirection);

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
