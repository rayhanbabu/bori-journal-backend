<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\School;
use App\Models\Shift;
use App\Models\Studentattendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AttendanceList
{
    public function handle(Request $request, $schoolUsername)
    {
        $validator = validator($request->all(), [
            'from_date' => 'required|date',
            'to_date' => [
                'required',
                'date',
                'after_or_equal:from_date',
                function ($attribute, $value, $fail) use ($request) {
                    if (!$request->filled('from_date')) {
                        return;
                    }

                    try {
                        $fromDate = Carbon::parse($request->from_date)->startOfDay();
                        $toDate = Carbon::parse($value)->startOfDay();
                    } catch (\Exception $e) {
                        return;
                    }

                    // Inclusive range: from + 30 days = 31 calendar days max
                    if ($fromDate->diffInDays($toDate) > 30) {
                        $fail('The date range must not exceed 31 days.');
                    }
                },
            ],
            'user_type' => 'nullable|in:Student,Employee',
            'sessionyear_id' => 'nullable|integer|exists:sessionyears,id',
            'programyear_id' => 'nullable|integer|exists:programyears,id',
            'level_id' => 'nullable|integer|exists:levels,id',
            'faculty_id' => 'nullable|integer|exists:faculties,id',
            'department_id' => 'nullable|integer|exists:departments,id',
            'section_id' => 'nullable|integer|exists:sections,id',
            'user_id' => 'nullable|integer',
            'enroll_id' => 'nullable|integer',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'status' => 'nullable|in:Present,Absent,Leave,Holiday,Weekend',
            'is_late' => 'nullable|boolean',
            'is_early' => 'nullable|boolean',
            'is_overtime' => 'nullable|boolean',
            'search' => 'nullable|string',
            'page' => 'nullable|integer|min:1',
            'perPage' => 'nullable|integer|min:1|max:300',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $fromDate = Carbon::parse($request->from_date)->startOfDay();
        $toDate = Carbon::parse($request->to_date)->startOfDay();

        $school = School::with('user:id,name,profile_picture,username')->where('school_username', $schoolUsername)->first();
        $schoolName = $school?->english_name ?? $schoolUsername;
        $schoolAddress = $school?->short_address ?? null;

        $query = Studentattendance::query()
            ->with([
                'user:id,name,profile_picture,username',
                'shift:id,shift_name,start_time,end_time,working_minutes,is_night_shift',
                'shiftgroup:id,shiftgroup_name',
                'enroll:id,user_id,student_id,sessionyear_id,programyear_id,level_id,faculty_id,department_id,section_id,roll',
                'enroll.sessionyear:id,sessionyear_name',
                'enroll.programyear:id,programyear_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name',
                'enroll.faculty:id,faculty_name',
                'enroll.level:id,level_name',
                'employee:id,english_name,bangla_name,workplace_id,unit_id,subunit_id,designation_id',
                'employee.workplace:id,workplace_name',
                'employee.unit:id,unit_name',
                'employee.subunit:id,subunit_name',
                'employee.designation:id,designation_name',
            ])
            ->where('studentattendances.school_username', $schoolUsername)
            ->whereDate('studentattendances.attendance_date', '>=', $fromDate->toDateString())
            ->whereDate('studentattendances.attendance_date', '<=', $toDate->toDateString());

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('studentattendances.user_id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%");
                    })
                    ->orWhereHas('enroll', function ($enrollQuery) use ($search) {
                        $enrollQuery->where('roll', 'like', "%{$search}%");
                    });
            });
        }

        foreach (['user_id', 'enroll_id', 'user_type', 'shift_id', 'status', 'employee_id','shiftgroup_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where("studentattendances.{$filter}", $request->input($filter));
            }
        }

        if ($request->has('is_late')) {
            if ($request->boolean('is_late')) {
                $query->where('studentattendances.late_minutes', '>', 0);
            } else {
                $query->where(function ($q) {
                    $q->whereNull('studentattendances.late_minutes')
                        ->orWhere('studentattendances.late_minutes', '<=', 0);
                });
            }
        }

        if ($request->has('is_early')) {
            if ($request->boolean('is_early')) {
                $query->where('studentattendances.early_exit_minutes', '>', 0);
            } else {
                $query->where(function ($q) {
                    $q->whereNull('studentattendances.early_exit_minutes')
                        ->orWhere('studentattendances.early_exit_minutes', '<=', 0);
                });
            }
        }

        if ($request->has('is_overtime')) {
            if ($request->boolean('is_overtime')) {
                $query->where('studentattendances.overtime_minutes', '>', 0);
            } else {
                $query->where(function ($q) {
                    $q->whereNull('studentattendances.overtime_minutes')
                        ->orWhere('studentattendances.overtime_minutes', '<=', 0);
                });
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

        $employeeFilters = [
            'workplace_id',
            'unit_id',
            'subunit_id',
            'designation_id',
        ];
        
        
        foreach ($employeeFilters as $filter) {         
            if ($request->filled($filter)) {
                $query->whereHas('employee', function ($employeeQuery) use ($request, $filter) {
                    $employeeQuery->where($filter, $request->input($filter));
                });
            }
        }

        $rows = $query
            ->leftJoin('enrolls', 'enrolls.id', '=', 'studentattendances.enroll_id')
            ->select('studentattendances.*')
            ->orderByRaw("
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END asc,
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN CAST(enrolls.roll AS UNSIGNED)
                    ELSE NULL
                END asc,
                enrolls.roll asc,
                studentattendances.user_id asc,
                studentattendances.attendance_date asc
            ")
            ->get();

        $existingIsoDates = $rows
            ->map(fn (Studentattendance $row) => Carbon::parse($row->attendance_date)->toDateString())
            ->unique()
            ->sort()
            ->values()
            ->all();

        $dateKeys = $this->buildDateKeysFromIsoDates($existingIsoDates);

        $grouped = $rows->groupBy(function (Studentattendance $row) {
            return $row->user_id ;
        });

        $allPeople = [];
        $net = [
            'total_absent_count' => 0,
            'total_late_count' => 0,
            'total_leave_count' => 0,
            'total_present_count' => 0,
            'total_weekend_count' => 0,
            'total_holiday_count' => 0,
            'total_early_exit_count' => 0,
            'total_working_minutes' => 0,
            'total_expected_minutes' => 0,
            'total_overtime_minutes' => 0,
            'total_late_minutes' => 0,
            'total_early_exit_minutes' => 0,
        ];

        foreach ($grouped as $personRows) {
            $mapped = $this->mapPersonAttendance($personRows, $dateKeys, $schoolName, $schoolAddress, $net);
            $allPeople[] = $mapped;
        }

        $perPage = max(1, min((int) $request->input('perPage', 10), 300));
        $page = max(1, (int) $request->input('page', 1));
        $total = count($allPeople);

        $paginator = new LengthAwarePaginator(
            array_values(array_slice($allPeople, ($page - 1) * $perPage, $perPage)),
            $total,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return response()->json([
            'message' => 'Success',
            'data' => $paginator->items(),
            'date_list' => $dateKeys['dates'],
            'date_and_day_list' => $dateKeys['dateAndDay'],
            'start_of_day_list' => $dateKeys['startOfDayList'],
            'summary' => [
                'total_absent_count' => $net['total_absent_count'],
                'total_late_count' => $net['total_late_count'],
                'total_leave_count' => $net['total_leave_count'],
                'total_present_count' => $net['total_present_count'],
                'total_weekend_count' => $net['total_weekend_count'],
                'total_holiday_count' => $net['total_holiday_count'],
                'total_early_exit_count' => $net['total_early_exit_count'],
                'total_working_minutes' => $net['total_working_minutes'],
                'total_expected_minutes' => $net['total_expected_minutes'],
                'total_overtime_minutes' => $net['total_overtime_minutes'],
                'total_late_minutes' => $net['total_late_minutes'],
                'total_early_exit_minutes' => $net['total_early_exit_minutes'],
                'total_working_hours' => $this->minutesToHourString($net['total_working_minutes']),
                'total_overtime_hours' => $this->minutesToHourString($net['total_overtime_minutes']),
                'total_expected_hours' => $this->minutesToHourString($net['total_expected_minutes']),
                'total_late_hours' => $this->minutesToHourString($net['total_late_minutes']),
                'total_early_exit_hours' => $this->minutesToHourString($net['total_early_exit_minutes']),
            ],
            'school_name' => $schoolName,
            'profile_picture' => $school->user->profile_picture ?? null,
            'username' => $school->user->username ?? null,
            'address' => $schoolAddress,
            'total' => $paginator->total(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'month_year' => $fromDate->format('F Y'),
            'from_date' => $fromDate->toDateString(),
            'to_date' => $toDate->toDateString(),
        ]);
    }

    private function mapPersonAttendance(Collection $personRows, array $dateKeys, string $schoolName, string $schoolAddress, array &$net): array
    {
        $first = $personRows->first();
        $personAttendance = [];
        $summary = [
            'total_late_entry' => 0,
            'total_early_exit' => 0,
            'total_leave' => 0,
            'total_weekend' => 0,
            'total_holiday' => 0,
            'total_absent' => 0,
            'total_present' => 0,
            'total_working_minutes' => 0,
            'total_expected_minutes' => 0,
            'total_overtime_minutes' => 0,
            'total_late_minutes' => 0,
            'total_early_exit_minutes' => 0,
            'total_applicable_days' => count($dateKeys['startOfDayList']),
        ];

        $byDate = $personRows->keyBy(function (Studentattendance $row) {
            return Carbon::parse($row->attendance_date)->format('Y-m-d');
        });

        foreach ($dateKeys['startOfDayList'] as $index => $startMillis) {
            $dateString = $dateKeys['isoDates'][$index];
            $row = $byDate->get($dateString);

            if (!$row) {
                continue;
            }

            $personAttendance[(string) $startMillis] = $this->mapDayAttendance($row, $dateString, $startMillis);

            $status = $row->status;
            if ($status === 'Present') {
                $summary['total_present']++;
                $net['total_present_count']++;
                if ((int) $row->late_minutes > 0) {
                    $summary['total_late_entry']++;
                    $net['total_late_count']++;
                }
            } elseif ($status === 'Absent') {
                $summary['total_absent']++;
                $net['total_absent_count']++;
            } elseif ($status === 'Leave') {
                $summary['total_leave']++;
                $net['total_leave_count']++;
            } elseif ($status === 'Holiday') {
                $summary['total_holiday']++;
                $net['total_holiday_count']++;
            } elseif ($status === 'Weekend') {
                $summary['total_weekend']++;
                $net['total_weekend_count']++;
            }

            if ((int) $row->early_exit_minutes > 0) {
                $summary['total_early_exit']++;
                $net['total_early_exit_count']++;
            }

            $summary['total_working_minutes'] += (int) $row->working_minutes;
            $expectedMinutes = Shift::minutesBetween(
                $row->shift_start_time ? substr((string) $row->shift_start_time, 0, 8) : null,
                $row->shift_end_time ? substr((string) $row->shift_end_time, 0, 8) : null,
                (bool) ($row->shift->is_night_shift ?? false)
            );
            $summary['total_expected_minutes'] += $expectedMinutes;
            $summary['total_overtime_minutes'] += (int) $row->overtime_minutes;
            $summary['total_late_minutes'] += (int) $row->late_minutes;
            $summary['total_early_exit_minutes'] += (int) $row->early_exit_minutes;
            $net['total_working_minutes'] += (int) $row->working_minutes;
            $net['total_expected_minutes'] += $expectedMinutes;
            $net['total_overtime_minutes'] += (int) $row->overtime_minutes;
            $net['total_late_minutes'] += (int) $row->late_minutes;
            $net['total_early_exit_minutes'] += (int) $row->early_exit_minutes;
        }

        $summary['total_applicable_days'] = count($personAttendance);
        $summary['total_day'] = $summary['total_applicable_days'];
        $summary['total_working_day'] = max(
            0,
            $summary['total_day'] - ($summary['total_holiday'] + $summary['total_weekend'])
        );

        return [
            'user_id' => $first->user_id,
            'employee_id' => $first->employee_id ?? null,
            'student_id' => $first->enroll->student_id ?? null,
            'name' => $first->user->name ?? null,
            'roll' => $first->enroll->roll ?? null,
            'enroll_id' => $first->enroll_id,
            'user_type' => $first->user_type,
            'workplace_id' => $first->employee->workplace_id ?? null,
            'workplace_name' => $first->employee->workplace->workplace_name ?? null,
            'unit_id' => $first->employee->unit_id ?? null,
            'unit_name' => $first->employee->unit->unit_name ?? null,
            'subunit_id' => $first->employee->subunit_id ?? null,
            'subunit_name' => $first->employee->subunit->subunit_name ?? null,
            'designation_id' => $first->employee->designation_id ?? null,
            'designation_name' => $first->employee->designation->designation_name ?? null,
            'sessionyear_id' => $first->enroll->sessionyear_id ?? null,
            'sessionyear_name' => $first->enroll->sessionyear->sessionyear_name ?? null,
            'programyear_id' => $first->enroll->programyear_id ?? null,
            'programyear_name' => $first->enroll->programyear->programyear_name ?? null,
            'department_id' => $first->enroll->department_id ?? null,
            'department_name' => $first->enroll->department->department_name ?? null,
            'section_id' => $first->enroll->section_id ?? null,
            'section_name' => $first->enroll->section->section_name ?? null,
            'faculty_id' => $first->enroll->faculty_id ?? null,
            'faculty_name' => $first->enroll->faculty->faculty_name ?? null,
            'level_id' => $first->enroll->level_id ?? null,
            'level_name' => $first->enroll->level->level_name ?? null,
            'shift_group_id' => $first->shiftgroup_id,
            'shift_group_name' => $first->shiftgroup->shiftgroup_name ?? null,
            'shift_start_time' => $this->formatShiftTime($first->shift_start_time ?? $first->shift->start_time ?? null),
            'shift_end_time' => $this->formatShiftTime($first->shift_end_time ?? $first->shift->end_time ?? null),
            'daily_office_hours_in_minutes' => Shift::minutesBetween(
                $first->shift_start_time ?? $first->shift->start_time ?? null,
                $first->shift_end_time ?? $first->shift->end_time ?? null,
                (bool) ($first->shift->is_night_shift ?? false)
            ) ?: ($first->shift->working_minutes ?? null),
            'attendance' => $personAttendance,
            'summary' => array_merge($summary, [
                'total_working_hour' => $this->minutesToHourString($summary['total_working_minutes']),
                'total_expected_hour' => $this->minutesToHourString($summary['total_expected_minutes']),
                'total_overtime_hour' => $this->minutesToHourString($summary['total_overtime_minutes']),
                'total_late_hour' => $this->minutesToHourString($summary['total_late_minutes']),
                'total_early_exit_hour' => $this->minutesToHourString($summary['total_early_exit_minutes']),
            ]),
        ];
    }

    private function buildDateKeysFromIsoDates(array $isoDates): array
    {
        $dates = [];
        $dateAndDay = [];
        $startOfDayList = [];

        foreach ($isoDates as $isoDate) {
            $cursor = Carbon::parse($isoDate)->startOfDay();
            $dates[] = $cursor->format('d.m.Y (D)');
            $dateAndDay[] = [
                'date' => $cursor->format('d'),
                'day' => $cursor->format('D'),
            ];
            $startOfDayList[] = (int) ($cursor->timestamp * 1000);
        }

        return [
            'dates' => $dates,
            'dateAndDay' => $dateAndDay,
            'startOfDayList' => $startOfDayList,
            'isoDates' => array_values($isoDates),
        ];
    }

    private function mapDayAttendance(Studentattendance $row, string $dateString, int $startMillis): array
    {
        $dateLabel = Carbon::parse($dateString)->format('d.m.Y (D)');
        $status = $row->status;
        $display = match ($status) {
            'Present' => 'P',
            'Absent' => 'A',
            'Leave' => 'Lv',
            'Holiday' => 'H',
            'Weekend' => 'W',
            default => '--',
        };

        return [
            'date' => $dateLabel,
            'shift_start_time' => $row->shift_start_time ? substr((string) $row->shift_start_time, 0, 5) : '-',
            'shift_end_time' => $row->shift_end_time ? substr((string) $row->shift_end_time, 0, 5) : '-',
            'first_in' => $row->first_in ? substr((string) $row->first_in, 0, 5) : '-',
            'last_out' => $row->last_out ? substr((string) $row->last_out, 0, 5) : '-',
            'working_hour' => $row->working_minutes > 0
                ? $this->minutesToHourString((int) $row->working_minutes)
                : '-',
            'is_late' => (int) $row->late_minutes > 0,
            'is_early' => (int) $row->early_exit_minutes > 0,
            'status' => $status,
            'monthly_report_display_string' => $display,
            'late_by' => (int) $row->late_minutes > 0
                ? $this->minutesToHourString((int) $row->late_minutes)
                : '-',
            'early_exit_by' => (int) $row->early_exit_minutes > 0
                ? $this->minutesToHourString((int) $row->early_exit_minutes)
                : '-',
            'overtime_hour' => (int) $row->overtime_minutes > 0
                ? $this->minutesToHourString((int) $row->overtime_minutes)
                : '-',
            'remarks' => $row->remarks,
            'studentattendance_id' => $row->id,
            'final_submit_status' => (int) $row->final_submit_status,
            'sms_status' => (int) $row->sms_status,
        ];
    }

    private function formatShiftTime(?string $time): ?string
    {
        if (!$time) {
            return null;
        }

        try {
            return Carbon::createFromFormat('H:i:s', $time)->format('h:i A');
        } catch (\Exception $e) {
            try {
                return Carbon::createFromFormat('H:i', $time)->format('h:i A');
            } catch (\Exception $e2) {
                return $time;
            }
        }
    }

    private function minutesToHourString(int $minutes): string
    {
        $hours = intdiv(abs($minutes), 60);
        $mins = abs($minutes) % 60;

        return "{$hours}h {$mins}m";
    }
}
