<?php

namespace App\Services\ReviewerService;

use App\Models\Author;
use App\Models\Reviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewerVerify
{
    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'verify_status' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            DB::transaction(function () use ($request, $school_username, $id) {
                $model = Reviewer::where('school_username', $school_username)
                    ->lockForUpdate()
                    ->findOrFail($id);

                $model->verify_status = (int) $request->verify_status;
                $model->save();

                // Keep the author's reviewer_access in step with verification
                Author::whereKey($model->author_id)->update([
                    'reviewer_access' => $model->verify_status === 1 ? 'Yes' : 'No',
                ]);
            });

            return response()->json([
                'message' => (int) $request->verify_status === 1
                    ? 'Reviewer verified successfully'
                    : 'Reviewer verification removed',
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reviewer not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update verify status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
