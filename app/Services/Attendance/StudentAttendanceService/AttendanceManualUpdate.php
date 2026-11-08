<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\School;
use App\Models\Studentattendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceManualUpdate
{
    public function handle(Request $request, $schoolUsername)
    {
        $validator = validator($request->all(), [
            'studentattendance_id' => 'required|integer|exists:studentattendances,id',
            'status' => 'required|in:Present,Absent,Leave,Holiday,Weekend',
            'remarks' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

    

        $studentAttendance = Studentattendance::query()
            ->where('school_username', $schoolUsername)
            ->find($request->studentattendance_id);

        if (!$studentAttendance) {
            return response()->json([
                'message' => 'Attendance record not found',
            ], 404);
        }

        if ($studentAttendance->final_submit_status == 1) {
            return response()->json([
                'message' => 'Attendance has already been submitted',
            ], 400);
        }

     
        DB::beginTransaction();

        try {
            $studentAttendance->status = $request->status;

            if ($request->has('remarks')) {
                $studentAttendance->remarks = $request->remarks;
            }

            $studentAttendance->save();

            DB::commit();

            return response()->json([
                'message' => 'Attendance updated successfully',
                'data' => $studentAttendance->fresh(),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to update attendance',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
