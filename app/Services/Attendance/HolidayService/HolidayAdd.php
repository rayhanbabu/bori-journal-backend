<?php

namespace App\Services\Attendance\HolidayService;

use App\Models\Employeeroster;
use App\Models\Holiday;
use App\Models\Shiftgroup;
use App\Models\Studentattendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HolidayAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'holiday_name' => 'required|string|max:255',
                'from_date' => 'required|date',
                'to_date' => 'required|date|after_or_equal:from_date',
                'type' => 'required|in:Public,Festival,Company',
                'holiday_type' => 'required|in:Student,Employee',
                'shiftgroup_id' => [
                    Rule::requiredIf($request->input('holiday_type') === 'Employee'),
                    'nullable',
                    'integer',
                    Rule::exists('shiftgroups', 'id')->where(function ($query) use ($school_username) {
                        $query->where('school_username', $school_username);
                    }),
                ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();
            $holidayType = $request->holiday_type;
            $shiftgroupId = null;

            if ($holidayType === 'Employee') {
                $shiftgroupId = Shiftgroup::query()
                    ->where('school_username', $school_username)
                    ->findOrFail($request->shiftgroup_id)->id;
            }

            $model = new Holiday();
            $model->holiday_name = $request->holiday_name;
            $model->from_date = $request->from_date;
            $model->to_date = $request->to_date;
            $model->type = $request->type;
            $model->holiday_type = $holidayType;
            $model->shiftgroup_id = $shiftgroupId;
            $model->holiday_status = $request->status ?? true;
            $model->created_by = $user_auth->id;
            $model->school_username = $school_username;
            $model->save();

            if ($model->holiday_type == 'Employee') {
                $this->syncHolidayAttendances($school_username, $model);
            }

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

    private function syncHolidayAttendances(string $schoolUsername, Holiday $model): void
    {
        $from = Carbon::parse($model->from_date)->startOfDay();
        $to = Carbon::parse($model->to_date)->startOfDay();

        $rosters = Employeeroster::query()
            ->with([
                'shift:id,start_time,end_time',
                'employee:id,user_id,shiftgroup_id',
            ])
            ->where('school_username', $schoolUsername)
            ->where('shiftgroup_id', $model->shiftgroup_id)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get();

        foreach ($rosters as $roster) {
            $userId = $roster->employee?->user_id;
            $shiftId = $roster->shift_id ?? null;

            if (!$userId) {
                continue;
            }

            Studentattendance::updateOrCreate(
                [
                    'school_username' => $schoolUsername,
                    'user_id' => $userId,
                    'attendance_date' => Carbon::parse($roster->date)->toDateString(),
                ],
                [
                    'employee_id' => $roster->employee_id,
                    'enroll_id' => null,
                    'user_type' => 'Employee',
                    'status' => 'Holiday',
                    'remarks' => $model->holiday_name,
                    'shift_id' => $shiftId,
                    'shiftgroup_id' => $roster->shiftgroup_id,
                    'shift_start_time' => $roster->shift->start_time ?? null,
                    'shift_end_time' => $roster->shift->end_time ?? null,
                ]
            );
        }
    }
}
