<?php

namespace App\Services\SubmissionService;

use App\Models\Reviewer;
use Illuminate\Http\Request;

/**
 * Reviewers an editor can choose from (to assign to a submission).
 */
class EditorReviewerList
{
    public function handle(Request $request, $school_username)
    {
        $query = Reviewer::with([
                'author:id,title,name,email,phone,country,reviewer_access,status',
                'articletype:id,article_type_name',
            ])
            // Workload: reviews not finished yet / all reviews
            ->withCount([
                'assignments as pending_reviews_count' => function ($q) use ($school_username) {
                    $q->where('school_username', $school_username)->whereIn('review_status', ['Pending', 'Acknowledge']);
                },
                'assignments as total_reviews_count' => function ($q) use ($school_username) {
                    $q->where('school_username', $school_username);
                },
            ])
            ->where('school_username', $school_username);

        // By default only reviewers ready to be assigned:
        // verified application, active author account with reviewer access
        if ($request->input('all') != 1) {
            $query->where('verify_status', 1)
                ->whereHas('author', function ($q) {
                    $q->where('status', 1)->where('reviewer_access', 'Yes');
                });
        }

        $filters = [
            'articletype_id',
            'verify_status',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Search: reviewer name / email / phone
        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('author', function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%")
                    ->orWhere('phone', 'like', "%$search%");
            });
        }

        // Sorting: fewest pending reviews first by default (spread the work)
        $allowedSortFields = ['id', 'pending_reviews_count', 'total_reviews_count', 'created_at'];
        $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'pending_reviews_count';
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
