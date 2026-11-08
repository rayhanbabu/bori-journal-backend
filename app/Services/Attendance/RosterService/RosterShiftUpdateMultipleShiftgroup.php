<?php

namespace App\Services\Attendance\RosterService;

use App\Jobs\EmployeeSingleRosterJob;
use App\Models\Employeeroster;
use App\Models\Roster;
use App\Models\Shift;
use App\Models\Shiftgroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RosterShiftUpdateMultipleShiftgroup
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

            $validator = validator($request->all(), [
                'shiftgroup_id' => 'required|integer|exists:shiftgroups,id',
                'shift_id' => 'nullable|integer|exists:shifts,id',
                'start_date' => 'required|date_format:Y-m-d|after:today',
                'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $shiftgroup = Shiftgroup::query()
                ->where('school_username', $school_username)
                ->findOrFail($request->shiftgroup_id);

            if ($shiftgroup->shift_type !== 'Multiple') {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => [
                        'shiftgroup_id' => ['This endpoint only supports Multiple shift groups.'],
                    ],
                ], 422);
            }

            $shiftId = null;
            if ($request->filled('shift_id')) {
                Shift::query()
                    ->where('school_username', $school_username)
                    ->findOrFail($request->shift_id);
                $shiftId = (int) $request->shift_id;
            }

            $isWeekend = $shiftId === null;
            $shiftgroupId = (int) $shiftgroup->id;
            $startDate = $request->start_date;
            $endDate = $request->end_date;
            $isWeekendFlag = $isWeekend ? 1 : 0;

            $payload = [
                'shift_id' => $shiftId,
                'is_weekend' => $isWeekendFlag,
                'updated_by' => $user_auth->id,
            ];

            $rosterQuery = Roster::query()
                ->where('school_username', $school_username)
                ->where('shiftgroup_id', $shiftgroupId)
                ->where('date', '>=', $startDate)
                ->where('date', '<=', $endDate);

            if ($isWeekend) {
                $rosterQuery->where(function ($query) {
                    $query->where('is_weekend', '!=', 1)
                        ->orWhereNotNull('shift_id');
                });
            } else {
                $rosterQuery->where(function ($query) use ($shiftId) {
                    $query->where('is_weekend', '!=', 0)
                        ->orWhereNull('shift_id')
                        ->orWhere('shift_id', '!=', $shiftId);
                });
            }

            $rosterUpdated = $rosterQuery->update($payload);

            $employeeIds = Employeeroster::query()
                ->where('school_username', $school_username)
                ->where('shiftgroup_id', $shiftgroupId)
                ->where('date', '>=', $startDate)
                ->where('date', '<=', $endDate)
                ->distinct()
                ->pluck('employee_id');

            foreach ($employeeIds as $employeeId) {
                EmployeeSingleRosterJob::dispatch(
                    $school_username,
                    $shiftgroupId,
                    (int) $employeeId,
                    $shiftId,
                    $isWeekendFlag,
                    $startDate,
                    $endDate,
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
