<?php

namespace App\Services\ReviewerService;

use App\Models\Reviewer;
use Illuminate\Http\Request;

class ReviewerShow
{
    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $data = Reviewer::with('articletype:id,article_type_name')
            ->where('school_username', $school_username)
            ->where('author_id', $author->id)
            ->first();

        if (!$data) {
            return response()->json([
                'status' => 'error',
                'message' => 'You have not applied as a reviewer',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ], 200);
    }
}
