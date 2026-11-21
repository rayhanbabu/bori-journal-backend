<?php

namespace App\Services\ReviewerService;

use App\Models\Author;
use App\Models\Reviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewerAdminDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Reviewer::where('school_username', $school_username)->lockForUpdate()->findOrFail($id);

            // A verified reviewer cannot be deleted; un-verify it first
            if ((int) $model->verify_status === 1) {
                DB::rollback();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Verified reviewer cannot be deleted. Remove verification first.',
                ], 403);
            }

            $authorId = $model->author_id;
            $model->delete();

            // No reviewer record left, so no reviewer access
            Author::whereKey($authorId)->update(['reviewer_access' => 'No']);

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete reviewer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
