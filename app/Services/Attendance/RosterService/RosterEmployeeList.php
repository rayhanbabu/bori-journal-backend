<?php

namespace App\Services\Attendance\RosterService;

use App\Models\Employee;
use App\Models\Employeeroster;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RosterEmployeeList
{
    public function handle(Request $request, $school_username, $employee_id)
    {
        $validator = validator(array_merge($request->all(), [
            'employee_id' => $employee_id,
        ]), [
            'year' => 'nullable|integer|min:2000|max:2100',
            'month' => 'nullable|integer|min:1|max:12',
            'shiftgroup_id' => 'nullable|integer|exists:shiftgroups,id',
            'shift_type' => 'nullable|in:Single,Multiple',
            'employee_id' => 'required|integer|exists:employees,id',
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


        $employee = Employee::query()
            ->where('school_username', $school_username)
            ->where('id', $employee_id)
            ->first(['id', 'english_name', 'bangla_name', 'user_id', 'shiftgroup_id','user_id']);

        if (!$employee) {
            return response()->json([
                'message' => 'Employee not found',
            ], 404);
        }

        $year = (int) ($request->input('year') ?: now()->year);
        $month = (int) ($request->input('month') ?: now()->month);
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        $query = Employeeroster::query()
            ->with([
                'shift:id,shift_name,start_time,end_time,color,initial',
                'shiftgroup:id,shiftgroup_name,shift_type,weekend,shiftgroup_status',
            ])
            ->where('school_username', $school_username)
            ->where('employee_id', $employee->id)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date');

        if ($request->filled('shiftgroup_id')) {
            $query->where('shiftgroup_id', $request->shiftgroup_id);
        }

        if ($request->filled('shift_type')) {
            $query->whereHas('shiftgroup', function ($q) use ($request) {
                $q->where('shift_type', $request->shift_type);
            });
        }

        $rows = $query->get();
        $shiftgroup = optional($rows->first())->shiftgroup;

        $days = [];
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $days[$day] = null;
        }

        foreach ($rows as $row) {
            $day = (int) Carbon::parse($row->date)->format('j');
            $days[$day] = [
                'id' => $row->id,
                'date' => Carbon::parse($row->date)->toDateString(),
                'shift_id' => $row->shift_id,
                'shift' => $row->shift,
                'is_override' => (int) $row->is_override,
                'roster_id' => $row->roster_id,
                'is_weekend' => (int) $row->is_weekend,
            ];
        }

        return response()->json([
            'year' => $year,
            'month' => $month,
            'days_in_month' => $daysInMonth,
            'data' => [
                'employee_id' => $employee->id,
                'employee_name' => $employee->english_name,
                'user_id' => $employee->user_id,
                'shiftgroup_id' => $shiftgroup?->id ?? $employee->shiftgroup_id,
                'shiftgroup_name' => $shiftgroup?->shiftgroup_name,
                'shift_type' => $shiftgroup?->shift_type,
                'weekend' => $shiftgroup?->weekend ?? [],
                'days' => $days,
            ],
        ]);
    }
}
