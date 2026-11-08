<?php

namespace App\Services\Attendance\LeaveapplyService;

use App\Models\Employee;
use App\Models\Leaveapply;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Leaveconfiger;
class LeaveapplyAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'leave_year' => 'required|integer|min:' . date('Y'),
                'employee_id' => [
                    'required',
                    Rule::exists('employees', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
               
                'leavecategory_id' => [
                    'required',
                    Rule::exists('leavecategories', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
                'from_date' => 'required|date',
                'to_date' => [
                    'required',
                    'date',
                    $request->apply_type === 'Half' ? 'same:from_date' : 'after_or_equal:from_date',
                ],
                'reason' => 'required|string',
                'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
                'apply_type' => 'required|in:Full,Half',
                'half_type' => 'nullable|required_if:apply_type,Half|in:First,Second',
              
            ], [
                'to_date.same' => 'Half leave is allowed for one day only. from_date and to_date must be equal.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }


            $unauthorized = authorize_role($school_username, $request->employee_id);
            if (!$unauthorized) {
                return response()->json([
                    'message' => 'You are not authorized to add leave apply',
                ], 403);
            }

            $employee = Employee::where('school_username', $school_username)
                ->findOrFail($request->employee_id);

            $leavepolicyId = $request->leavepolicy_id ?? $employee->leavepolicy_id;

            if (!$leavepolicyId) {
                return response()->json([
                    'message' => 'Leave policy is not assigned to this employee',
                ], 400);
            }

            $leaveconfiger = Leaveconfiger::where('school_username', $school_username)
                ->where('leavepolicy_id', $leavepolicyId)
                ->where('leavecategory_id', $request->leavecategory_id)
                ->first();

            if (!$leaveconfiger) {
                return response()->json([
                    'message' => 'Leave configuration is not set for this leave category',
                ], 400);
            }

            $applyBeforeDay = (int) $leaveconfiger->apply_leave_before_day;
            $fromDate = Carbon::parse($request->from_date)->startOfDay();
            $minAllowedDate = Carbon::today()->addDays($applyBeforeDay);

            if ($fromDate->lt($minAllowedDate)) {
                return response()->json([
                    'message' => "You must apply leave at least {$applyBeforeDay} day(s) before the leave date",
                ], 400);
            }

            $alreadyExists = Leaveapply::where('school_username', $school_username)
                ->where('employee_id', $employee->id)
                ->where('apply_status', '!=', 'Rejected')
                ->whereDate('from_date', '<=', $request->to_date)
                ->whereDate('to_date', '>=', $request->from_date)
                ->exists();

            if ($alreadyExists) {
                return response()->json([
                    'message' => 'Leave already applied for this date range',
                ], 400);
            }

            $model = new Leaveapply();
            $model->school_username = $school_username;
            $model->leave_year = $request->leave_year;
            $model->employee_id = $employee->id;
            $model->user_id = $employee->user_id;
            $model->leavecategory_id = $request->leavecategory_id;
            $model->leavepolicy_id = $leavepolicyId;
            $model->from_date = $request->from_date;
            $model->to_date = $request->to_date;
            $model->reason = $request->reason;
            $model->apply_type = $request->apply_type;
            $model->half_type = $request->apply_type === 'Half' ? $request->half_type : null;
            $model->day = $this->calculateDay($request);
            $model->apply_status = 'Pending';
            $model->first_approved_status = 'Pending';
            $model->second_approved_status = 'Pending';

            if ($request->hasFile('file')) {
                $model->file = $this->uploadFile($request->file('file'), 'leaveapply');
            }

            $model->save();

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

    private function calculateDay(Request $request)
    {
        if ($request->apply_type === 'Half') {
            return 0.5;
        }

        $from = Carbon::parse($request->from_date)->startOfDay();
        $to = Carbon::parse($request->to_date)->startOfDay();

        return $from->diffInDays($to) + 1;
    }

    private function uploadFile($file, $prefix)
    {
        $fileName = $prefix . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);

        return $fileName;
    }
}
