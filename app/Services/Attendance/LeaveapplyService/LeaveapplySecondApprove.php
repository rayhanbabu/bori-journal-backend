<?php

namespace App\Services\Attendance\LeaveapplyService;

use App\Models\Employee;
use App\Models\Employeeroster;
use App\Models\Leaveapply;
use App\Models\Leaveconfiger;
use App\Models\Shift;
use App\Models\Studentattendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveapplySecondApprove
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Leaveapply::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'second_approved_status' => 'required|in:Pending,Approved,Rejected',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $status = $request->second_approved_status;

            if($model->apply_status === 'Approved') {
                return response()->json([
                    'message' => 'Leave already approved',
                    'data' => $model,
                ], 400);
            }

            $model->second_approved_status = $status;
            $model->second_approved_at = $status === 'Pending' ? null : now();
            $model->second_approved_by = $status === 'Pending' ? null : ($user_auth->username ?? (string) $user_auth->id);
            $model->apply_status = $this->resolveApplyStatus($model, $school_username, $status);
            $model->save();


            if ($model->apply_status === 'Approved') {
                $this->syncLeaveAttendances($school_username, $model);
            }

            DB::commit();

            return response()->json([
                'message' => 'Leave second approval updated successfully',
                'data' => $model,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update leave approval',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function resolveApplyStatus(Leaveapply $model, string $schoolUsername, string $secondStatus): string
    {
        if ($secondStatus === 'Rejected') {
            return 'Rejected';
        }

        if ($secondStatus === 'Pending') {
            return  'Pending';
        }

        if ($secondStatus === 'Approved') {
            return 'Approved';
        }

        // $leaveconfiger = Leaveconfiger::query()
        //     ->where('school_username', $schoolUsername)
        //     ->where('leavepolicy_id', $model->leavepolicy_id)
        //     ->where('leavecategory_id', $model->leavecategory_id)
        //     ->first();

        // if ($leaveconfiger && (int) $leaveconfiger->is_single_approval === 1) {
        //     return 'Approved';
        // }

        // if ($model->first_approved_status === 'Approved') {
        //     return 'Approved';
        // }

        // if ($model->first_approved_status === 'Rejected') {
        //     return 'Rejected';
        // }

        return 'Pending';
    }

    private function syncLeaveAttendances(string $schoolUsername, Leaveapply $model): void
    {
        $from = Carbon::parse($model->from_date)->startOfDay();
        $to = Carbon::parse($model->to_date)->startOfDay();

        $rosters = Employeeroster::query()
            ->with('shift:id,start_time,end_time')
            ->where('school_username', $schoolUsername)
            ->where('employee_id', $model->employee_id)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get()
            ->keyBy(fn ($roster) => Carbon::parse($roster->date)->toDateString());

        $employee = Employee::query()
            ->where('school_username', $schoolUsername)
            ->find($model->employee_id);

        $fallbackShift = null;
        if ($employee?->shift_id) {
            $fallbackShift = Shift::query()
                ->where('school_username', $schoolUsername)
                ->where('id', $employee->shift_id)
                ->first(['id', 'start_time', 'end_time']);
        }

        if (!$fallbackShift) {
            $fallbackShift = Shift::query()
                ->where('school_username', $schoolUsername)
                ->orderBy('id')
                ->first(['id', 'start_time', 'end_time']);
        }

        $cursor = $from->copy();

        while ($cursor->lte($to)) {
            $dateString = $cursor->toDateString();
            $roster = $rosters->get($dateString);
            $shift = $roster?->shift ?? $fallbackShift;
            $shiftId = $roster?->shift_id ?? $shift?->id;

            if (!$shiftId) {
                $cursor->addDay();
                continue;
            }

            Studentattendance::updateOrCreate(
                [
                    'school_username' => $schoolUsername,
                    'user_id' => $model->user_id,
                    'attendance_date' => $dateString,
                ],
                [
                    'employee_id' => $model->employee_id,
                    'enroll_id' => null,
                    'user_type' => 'Employee',
                    'status' => 'Leave',
                    'remarks' => $model->reason,
                    'shift_id' => $shiftId,
                    'shiftgroup_id' => $roster?->shiftgroup_id ?? $employee?->shiftgroup_id,
                    'shift_start_time' => $shift?->start_time,
                    'shift_end_time' => $shift?->end_time,
                ]
            );

            $cursor->addDay();
        }
    }
}
