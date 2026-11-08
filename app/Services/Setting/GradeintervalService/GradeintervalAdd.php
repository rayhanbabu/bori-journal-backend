<?php

namespace App\Services\Setting\GradeintervalService;

use App\Models\Gradeinterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradeintervalAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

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

            $Gradeinterval = new Gradeinterval();
            $Gradeinterval->school_username = $school_username;
            $Gradeinterval->start = $request->start;
            $Gradeinterval->end = $request->end;
            $Gradeinterval->gpa = $request->gpa;
            $Gradeinterval->gparange = $request->gparange;
            $Gradeinterval->grade = $request->grade;
            $Gradeinterval->created_by = $user_auth->id;
            $Gradeinterval->save();

            DB::commit();

            return response()->json([
                'message' => 'Data added successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to Add ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
