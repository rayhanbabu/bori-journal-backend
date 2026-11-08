<?php

namespace App\Services\Attendance\RosterService;

use App\Jobs\RosterSingleGroupJob;
use App\Models\Employeeroster;
use App\Models\Roster;
use App\Models\Shift;
use App\Models\Shiftgroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RosterShiftUpdateSingleShiftgroup
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

            $validator = validator($request->all(), [
                'shift_id' => 'required|integer|exists:shifts,id',
                'executive_date' => 'required|date_format:Y-m-d|after:today',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $shiftgroup = Shiftgroup::query()
                ->where('school_username', $school_username)
                ->findOrFail($id);

            if ($shiftgroup->shift_type !== 'Single') {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => [
                        'id' => ['This endpoint only supports Single shift groups.'],
                    ],
                ], 422);
            }

            Shift::query()
                ->where('school_username', $school_username)
                ->findOrFail($request->shift_id);

            $shiftgroupId = (int) $shiftgroup->id;
            $shiftId = (int) $request->shift_id;
            $executiveDate = $request->executive_date;

            $rosterUpdated = Roster::query()
                ->where('school_username', $school_username)
                ->where('shiftgroup_id', $shiftgroupId)
                ->where('date', '>=', $executiveDate)
                ->where('is_weekend', 0)
                ->whereNotNull('shift_id')
                ->where('shift_id', '!=', $shiftId)
                ->update([
                    'shift_id' => $shiftId,
                    'updated_by' => $user_auth->id,
                ]);

            $employeeIds = Employeeroster::query()
                ->where('school_username', $school_username)
                ->where('shiftgroup_id', $shiftgroupId)
                ->where('date', '>=', $executiveDate)
                ->distinct()
                ->pluck('employee_id');

            foreach ($employeeIds as $employeeId) {
                RosterSingleGroupJob::dispatch(
                    $school_username,
                    $shiftgroupId,
                    (int) $employeeId,
                    $shiftId,
                    $executiveDate,
                    $user_auth->id
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Roster shifts updated successfully',
                'rosters_updated' => $rosterUpdated,
                'employees' => $employeeIds->count(),
                'employee_sync_queued' => true,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update roster shifts',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
