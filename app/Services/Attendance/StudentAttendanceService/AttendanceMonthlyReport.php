<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\School;
use App\Models\Studentattendance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceMonthlyReport
{
    public function handle(Request $request, $schoolUsername)
    {
        $validator = validator($request->all(), [
            'year' => 'required|integer|min:2000|max:2100',
            'month' => 'required|integer|min:1|max:12',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $year = (int) $request->year;
        $month = (int) $request->month;
        $daysInMonth = Carbon::create($year, $month, 1)->daysInMonth;

        $school = School::query()
            ->where('school_username', $schoolUsername)
            ->select('english_name', 'short_address')
            ->first();

        $query = Studentattendance::query()
            ->with([
                'user:id,name,profile_picture,username',
                'enroll:id,user_id,student_id,sessionyear_id,programyear_id,level_id,faculty_id,department_id,section_id,roll',
                'enroll.student:id,user_id',
                'enroll.sessionyear:id,sessionyear_name',
                'enroll.programyear:id,programyear_name',
                'enroll.level:id,level_name',
                'enroll.faculty:id,faculty_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name',
            ])
            ->select(
                'studentattendances.user_id',
                'studentattendances.enroll_id',
                'studentattendances.school_username'
            );

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($year, $month, $day)->format('Y-m-d');

            $query->selectRaw(
                "MAX(CASE WHEN attendance_date = ? THEN status END) AS d{$day}",
                [$date]
            );
        }

        $query->selectRaw("
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS total_present,
            SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) AS total_absent,
            SUM(CASE WHEN late_minutes > 0 THEN 1 ELSE 0 END) AS total_late,
            SUM(CASE WHEN status = 'Leave' THEN 1 ELSE 0 END) AS total_leave,
            SUM(CASE WHEN status = 'Holiday' THEN 1 ELSE 0 END) AS total_holiday,
            SUM(CASE WHEN status = 'Weekend' THEN 1 ELSE 0 END) AS total_weekend
        ");

        $filters = [
            'user_id',
            'enroll_id',
            'status',
            'user_type',
        ];

        foreach ($filters as $filter) {
            if ($request->filled($filter)) {
                $query->where(
                    "studentattendances.{$filter}",
                    $request->input($filter)
                );
            }
        }

        $enrollFilters = [
            'sessionyear_id',
            'programyear_id',
            'level_id',
            'faculty_id',
            'department_id',
            'section_id',
        ];

        $activeEnrollFilters = [];

        foreach ($enrollFilters as $filter) {
            if ($request->filled($filter)) {
                $activeEnrollFilters[$filter] = $request->input($filter);
            }
        }

        if (!empty($activeEnrollFilters)) {
            $query->whereExists(function ($enrollQuery) use ($activeEnrollFilters) {
                $enrollQuery->selectRaw('1')
                    ->from('enrolls')
                    ->whereColumn('enrolls.id', 'studentattendances.enroll_id');

                foreach ($activeEnrollFilters as $filter => $value) {
                    $enrollQuery->where("enrolls.{$filter}", $value);
                }
            });
        }

        $perPage = max(1, min((int) $request->input('perPage', 10), 200));
        $page = max(1, (int) $request->input('page', 1));

        $result = $query
            ->leftJoin('enrolls', 'enrolls.id', '=', 'studentattendances.enroll_id')
            ->where('studentattendances.school_username', $schoolUsername)
            ->whereYear('studentattendances.attendance_date', $year)
            ->whereMonth('studentattendances.attendance_date', $month)
            ->groupBy(
                'studentattendances.user_id',
                'studentattendances.enroll_id',
                'studentattendances.school_username',
                'enrolls.roll'
            )
            ->orderByRaw("
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END asc,
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN CAST(enrolls.roll AS UNSIGNED)
                    ELSE NULL
                END asc,
                enrolls.roll asc
            ")
            ->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
            'year' => $year,
            'month' => $month,
            'days_in_month' => $daysInMonth,
            'english_name' => $school->english_name ?? null,
            'short_address' => $school->short_address ?? null,
        ]);
    }
}
