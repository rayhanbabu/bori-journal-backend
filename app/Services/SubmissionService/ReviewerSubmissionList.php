<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionreviewer;
use Illuminate\Http\Request;

/**
 * Submissions assigned to the logged-in reviewer.
 *
 * Blind review: no submitting author, no co-authors, and only the anonymous
 * manuscript files (author information removed). Cover and Supplementary
 * files can identify the author, so they are not shown.
 */
class ReviewerSubmissionList
{
    public const BLIND_FILE_CATEGORIES = ['AnyManuscript', 'AnyManuscript1', 'AnyManuscript2'];

    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $query = Submissionreviewer::with([
                'submission' => function ($q) {
                    $q->select('id', 'articletype_id', 'volume_id', 'issue_id', 'title', 'abstract', 'keywords', 'submission_status', 'created_at')
                        ->with([
                            'articletype:id,article_type_name',
                            'volume:id,volume_name',
                            'issue:id,issue_name',
                            'files' => function ($q) {
                                $q->select('id', 'submission_id', 'file_category', 'file_title', 'created_at')
                                    ->whereIn('file_category', self::BLIND_FILE_CATEGORIES)
                                    ->orderBy('id');
                            },
                        ]);
                },
            ])
            ->where('school_username', $school_username)
            ->where('reviewer_author_id', $author->id);

        $filters = [
            'review_status',
            'review_step',
            'submission_id',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Search: submission title / keywords
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('submission', function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")
                    ->orWhere('keywords', 'like', "%$search%");
            });
        }

        // Sorting: newest assignment first by default
        $allowedSortFields = ['id', 'review_step', 'review_status', 'created_at'];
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
