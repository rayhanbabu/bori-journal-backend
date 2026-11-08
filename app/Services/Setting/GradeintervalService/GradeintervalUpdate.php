<?php

namespace App\Services\Setting\GradeintervalService;

use App\Models\Gradeinterval;
use Illuminate\Support\Facades\DB;

class GradeintervalUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $Gradeinterval = Gradeinterval::findOrFail($id);

            $validator = validator($request->all(), [
                'start' => 'required|decimal:0,2',
                'end' => 'required|decimal:0,2',
                'gpa' => 'required|decimal:0,2',
                'gparange' => 'required|decimal:0,2',
                'grade' => 'required|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $Gradeinterval->start = $request->start;
            $Gradeinterval->end = $request->end;
            $Gradeinterval->gpa = $request->gpa;
            $Gradeinterval->gparange = $request->gparange;
            $Gradeinterval->grade = $request->grade;
            $Gradeinterval->updated_by = $user_auth->id;
            $Gradeinterval->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
