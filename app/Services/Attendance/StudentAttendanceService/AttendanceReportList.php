<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\School;
use App\Models\Studentattendance;
use Illuminate\Http\Request;

class AttendanceReportList
{
    public function handle(Request $request, $school_username)
    {
        $school = School::query()
            ->where('school_username', $school_username)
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
            ->where('studentattendances.school_username', $school_username);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('studentattendances.user_id', 'like', "%{$search}%")
                    ->orWhere('studentattendances.status', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    })
                    ->orWhereHas('enroll', function ($enrollQuery) use ($search) {
                        $enrollQuery->where('roll', 'like', "%{$search}%");
                    });
            });
        }

        $filters = [
            'user_id',
            'enroll_id',
            'shift_id',
            'status',
            'user_type',
        ];

        foreach ($filters as $filter) {
            if ($request->filled($filter)) {
                $query->where("studentattendances.{$filter}", $request->input($filter));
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

        foreach ($enrollFilters as $filter) {
            if ($request->filled($filter)) {
                $query->whereHas('enroll', function ($enrollQuery) use ($request, $filter) {
                    $enrollQuery->where($filter, $request->input($filter));
                });
            }
        }

        if ($request->filled('date')) {
            $query->whereDate('studentattendances.attendance_date', $request->date);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('studentattendances.attendance_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('studentattendances.attendance_date', '<=', $request->to_date);
        }

        if ($request->filled('viewById')) {
            $query->where('studentattendances.id', $request->viewById);
        }

        $query->leftJoin('enrolls', 'enrolls.id', '=', 'studentattendances.enroll_id')
            ->select('studentattendances.*');
            
            $sortField = $request->get('sortField', 'roll');
            $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'DESC' : 'ASC';

            if ($sortField === 'roll') {
            $query->orderByRaw("
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END asc,
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN CAST(enrolls.roll AS UNSIGNED)
                    ELSE NULL
                END asc,
                enrolls.roll asc
            ");
        } else {
            $query->orderBy($sortField, $sortDirection);
        }

        $perPage = max(1, min((int) $request->input('perPage', 10), 200));
        $page = max(1, (int) $request->input('page', 1));
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
            'english_name' => $school->english_name ?? null,
            'short_address' => $school->short_address ?? null,
        ]);
    }
}
