<?php

namespace App\Http\Middleware;

use App\Models\Reviewer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The logged-in author must be a reviewer of this school:
 * reviewer_access = Yes and a verified reviewer application.
 * Use after AuthorJwtMiddleware.
 */
class ReviewerMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $author = $request->attributes->get('author');

        if (!$author) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not authenticated',
            ], 401);
        }

        $isReviewer = $author->reviewer_access === 'Yes'
            && Reviewer::where('school_username', $request->route('school_username'))
                ->where('author_id', $author->id)
                ->where('verify_status', 1)
                ->exists();

        if (!$isReviewer) {
            return response()->json([
                'status' => 'error',
                'message' => 'Forbidden: You do not have reviewer access.',
            ], 403);
        }

        return $next($request);
    }
}
