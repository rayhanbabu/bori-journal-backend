<?php

namespace App\Services\Attendance\LeaveapplyService;

use App\Models\Employee;
use App\Models\Leaveapply;
use App\Models\Leaveconfiger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RemainingLeave
{
    public function handle(Request $request, $school_username, $employee_id, $year)
    {
        $validator = validator(array_merge($request->all(), [
            'year' => $year,
            'employee_id' => $employee_id,
        ]), [
            'year' => 'required|integer|min:2000|max:2100',
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->where(function ($query) use ($school_username) {
                    return $query->where('school_username', $school_username);
                }),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!authorize_role($school_username, $employee_id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'You are not authorized to perform this action.',
            ], 403);
        }

        $employee = Employee::where('school_username', $school_username)
             ->with('leavepolicy:id,leavepolicy_name')
            ->findOrFail($employee_id);

        if (!$employee) {
            return response()->json([
                'message' => 'Employee not found',
            ], 404);
        }

        $year = (int) $year;
        $startDate = Carbon::create($year, 1, 1)->startOfDay();
        $endDate = Carbon::create($year, 12, 31)->endOfDay();

        if (!$employee->leavepolicy_id) {
            return response()->json([
                'message' => 'Success',
                'year' => $year,
                'period' => $startDate->format('M Y') . ' – ' . $endDate->format('M Y'),
                'employee_id' => $employee->id,
                'data' => [],
                'leave_logs' => [],
            ]);
        }

        $usedByCategory = Leaveapply::query()
            ->where('school_username', $school_username)
            ->where('employee_id', $employee->id)
            ->where('leave_year', $year)
            ->where('apply_status','Approved')
            ->selectRaw('leavecategory_id, SUM(day) as used')
            ->groupBy('leavecategory_id')
            ->pluck('used', 'leavecategory_id');

        $configs = Leaveconfiger::query()
            ->with(['leavecategory:id,leavecategory_name,leavecategory_status'])
            ->where('school_username', $school_username)
            ->where('leavepolicy_id', $employee->leavepolicy_id)
            ->orderBy('id')
            ->get();

        $data = $configs->map(function ($config) use ($usedByCategory, $year, $employee, $startDate, $endDate) {
            $total = (float) $config->max_leave_day;
            $used = (float) ($usedByCategory[$config->leavecategory_id] ?? 0);
            $remaining = round($total - $used, 1);

            return [
                'id' => $config->id,
                'employee_id' => $employee->id,
                'leavecategory_id' => $config->leavecategory_id,
                'leavecategory' => $config->leavecategory,
                'leavepolicy_id' => $config->leavepolicy_id,
                'year' => $year,
                'total' => $total,
                'used' => round($used, 1),
                'remaining' => $remaining,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'max_leave_day_per_month' => $config->max_leave_day_per_month,
                'max_consecutive_leave_day' => $config->max_consecutive_leave_day,
                'apply_leave_before_day' => $config->apply_leave_before_day,
                'is_single_approval' => (bool) $config->is_single_approval,
                'is_sequential_approval' => (bool) $config->is_sequential_approval,
            ];
        })->values();

        $leaveLogs = Leaveapply::query()
            ->with(['leavecategory:id,leavecategory_name', 'leavepolicy:id,leavepolicy_name'])
            ->where('school_username', $school_username)
            ->where('employee_id', $employee->id)
            ->where('leave_year', $year)
            ->where('apply_status','Approved')
            ->orderByDesc('from_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'message' => 'Success',
            'year' => $year,
            'period' => $startDate->format('M Y') . ' – ' . $endDate->format('M Y'),
            'employee_id' => $employee->id,
            'user_id' => $employee->user_id,
            'employee_name' => $employee->english_name,
            'leavepolicy_id' => $employee->leavepolicy_id,
            'leavepolicy_name' => $employee->leavepolicy->leavepolicy_name,
            'data' => $data,
            'leave_logs' => $leaveLogs,
       
        ]);
    }
}
