<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use Illuminate\Http\Request;

class EditorSubmissionList
{
    public function handle(Request $request, $school_username)
    {
        $query = Submission::with([
                'author:id,title,name,email,phone,country',
                'articletype:id,article_type_name',
                'volume:id,volume_name',
                'issue:id,issue_name',
                'files' => function ($q) {
                    $q->select('id', 'submission_id', 'file_category', 'file_name', 'file_title', 'created_at')
                        ->orderBy('id');
                },
                'authors' => function ($q) {
                    $q->select('id', 'submission_id', 'author_id', 'name', 'email', 'institution', 'contribution_id')
                        ->with('contribution:id,contribution_name')
                        ->orderBy('id');
                },
            ])
            ->withCount('files')
            ->where('school_username', $school_username);

        // Drafts are unfinished: hidden unless the editor asks for a status
        if ($request->filled('submission_status')) {
            $query->where('submission_status', $request->submission_status);
        } 

        $filters = [
            'articletype_id',
            'author_id',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Search: title, keywords, submitting author's name / email
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")
                    ->orWhere('keywords', 'like', "%$search%")
                    ->orWhereHas('author', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                            ->orWhere('email', 'like', "%$search%");
                    });
            });
        }

        // Sorting (only real columns)
        $allowedSortFields = ['id', 'title', 'submission_status', 'created_at', 'updated_at'];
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
