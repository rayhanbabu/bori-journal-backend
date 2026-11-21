<?php

namespace App\Services\ReviewerService;

use App\Models\Reviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewerDelete
{
    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        try {
            $result = DB::transaction(function () use ($school_username, $author) {
                $model = Reviewer::where('school_username', $school_username)
                    ->where('author_id', $author->id)
                    ->lockForUpdate()
                    ->first();

                if (!$model) {
                    return ['code' => 404, 'message' => 'You have not applied as a reviewer'];
                }

                if ((int) $model->verify_status === 1) {
                    return ['code' => 403, 'message' => 'Your reviewer application is verified and can no longer be deleted'];
                }

                $model->delete();

                return ['code' => 200, 'message' => 'Data deleted successfully'];
            });

            return response()->json([
                'status' => $result['code'] === 200 ? 'success' : 'error',
                'message' => $result['message'],
            ], $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete reviewer application',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
