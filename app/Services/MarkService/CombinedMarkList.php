<?php

namespace App\Services\MarkService;

use App\Models\Combinedmark;
use App\Models\Enroll;
use App\Models\Mark;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CombinedMarkList
{

   public function handle(Request $request,$school_username)
     {

         $school=School::with('user:id,profile_picture')->where('school_username', $school_username)->select('id','user_id','school_username','english_name','short_address')->first();

          if($request->has('GroupBySubject') && $request->GroupBySubject==1) {
                  $query = Combinedmark::query();
                  $query->join('enrolls', 'combinedmarks.enroll_id', '=', 'enrolls.id')
                     ->join('subjects', 'combinedmarks.subject_id', '=', 'subjects.id')
                     ->where('combinedmarks.school_username', $school_username)
                     ->where('enrolls.sessionyear_id', $request->sessionyear_id)
                     ->where('enrolls.programyear_id', $request->programyear_id)
                     ->where('enrolls.level_id', $request->level_id)
                     ->where('enrolls.faculty_id', $request->faculty_id)
                     ->where('enrolls.department_id', $request->department_id)
                     ->where('enrolls.section_id', $request->section_id);
                 $query->with('subject');
                 $query->where('enrolls.enroll_status',1);
                 $query->whereExists(function ($markQuery) {
                     $markQuery->select(DB::raw(1))
                         ->from('marks')
                         ->whereColumn('marks.school_username', 'combinedmarks.school_username')
                         ->whereColumn('marks.enroll_id', 'combinedmarks.enroll_id')
                         ->whereColumn('marks.subject_id', 'combinedmarks.subject_id')
                         ->where('marks.combined_result_status', 1);
                 });

                if ($request->filled('subject_id')) {
                    $query->where('combinedmarks.subject_id', $request->subject_id);
                }

                $query->select(
                    'combinedmarks.subject_id',
                    DB::raw('COUNT(combinedmarks.id) as total_students'),
                    DB::raw('SUM(CASE WHEN combinedmarks.gpa > 0 THEN 1 ELSE 0 END) as total_pass'),
                    DB::raw('MAX(enrolls.sessionyear_id) as sessionyear_id'),
                    DB::raw('MAX(enrolls.programyear_id) as programyear_id'),
                    DB::raw('MAX(enrolls.level_id) as level_id'),
                    DB::raw('MAX(enrolls.faculty_id) as faculty_id'),
                    DB::raw('MAX(enrolls.department_id) as department_id'),
                    DB::raw('MAX(enrolls.section_id) as section_id'),
                    DB::raw('MAX(subjects.serial) as subject_serial'),
                )->groupBy('combinedmarks.subject_id');

                $sortField = $request->get('sortField', 'subject_serial');
                $sortDirection = $request->get('sortDirection', 'asc');

                $query->orderBy($sortField, $sortDirection);

                $result = $query->get();

                return response()->json([
                    'data' => $result
                ]);
         }


        $enrollIds = Combinedmark::query()
            ->join('enrolls', 'combinedmarks.enroll_id', '=', 'enrolls.id')
            ->where('combinedmarks.school_username', $school_username)
            ->whereExists(function ($markQuery) {
                $markQuery->select(DB::raw(1))
                    ->from('marks')
                    ->whereColumn('marks.school_username', 'combinedmarks.school_username')
                    ->whereColumn('marks.enroll_id', 'combinedmarks.enroll_id')
                    ->whereColumn('marks.subject_id', 'combinedmarks.subject_id')
                    ->where('marks.combined_result_status', 1);
            });

        if ($request->filled('subject_id')) {
            $enrollIds->where('combinedmarks.subject_id', $request->subject_id);
        }

        $filterFields = [
            'sessionyear_id',
            'programyear_id',
            'level_id',
            'faculty_id',
            'department_id',
            'section_id',
            'student_id',
            'enroll_status',
        ];

        foreach ($filterFields as $field) {
            if ($request->filled($field)) {
                $enrollIds->where('enrolls.'.$field, $request->$field);
            }
        }

        $enrollIds->select('enrolls.id')->distinct();

        $query = Enroll::query()
            ->with([
                'student',
                'sessionyear:id,sessionyear_name',
                'programyear:id,programyear_name',
                'level:id,level_name',
                'faculty:id,faculty_name',
                'department:id,department_name',
                'section:id,section_name',
            ])
            ->whereIn('id', $enrollIds);

        $sortField = $request->get('sortField', 'roll');
        $sortDirection = strtolower((string) $request->get('sortDirection', 'asc')) === 'desc' ? 'DESC' : 'ASC';

        if ($sortField === 'roll') {
            $query->orderByRaw("
                CASE
                    WHEN roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END {$sortDirection},
                CASE
                    WHEN roll REGEXP '^[0-9]+$' THEN CAST(roll AS UNSIGNED)
                    ELSE NULL
                END {$sortDirection},
                roll {$sortDirection}
            ");
        } else {
            $query->orderBy($sortField, $sortDirection);
        }

        $perPage = (int) $request->input('perPage', 250);
        $page = (int) $request->input('page', 1);

        $result = $query->paginate($perPage, ['*'], 'page', $page);
        $pageEnrollIds = $result->getCollection()->pluck('id');

        $combinedmarks = Combinedmark::with('subject.combined_subject')
            ->where('school_username', $school_username)
            ->whereIn('enroll_id', $pageEnrollIds)
            ->whereExists(function ($markQuery) {
                $markQuery->select(DB::raw(1))
                    ->from('marks')
                    ->whereColumn('marks.school_username', 'combinedmarks.school_username')
                    ->whereColumn('marks.enroll_id', 'combinedmarks.enroll_id')
                    ->whereColumn('marks.subject_id', 'combinedmarks.subject_id')
                    ->where('marks.combined_result_status', 1);
            })
            ->when($request->filled('subject_id'), function ($query) use ($request) {
                $query->where('subject_id', $request->subject_id);
            })
            ->get()
            ->groupBy('enroll_id');

        $marks = Mark::with([
                'exam:id,exam_name,exam_full_name',
            ])
            ->where('school_username', $school_username)
            ->where('combined_result_status', 1)
            ->whereIn('enroll_id', $pageEnrollIds)
            ->when($request->filled('subject_id'), function ($query) use ($request) {
                $query->where('subject_id', $request->subject_id);
            })
            ->get()
            ->groupBy(function ($mark) {
                return $mark->enroll_id.'-'.$mark->subject_id;
            });

        $data = $result->getCollection()->map(function ($enroll) use ($combinedmarks, $marks) {
            $student = $enroll->student;
            $enroll->unsetRelation('student');

            $studentCombinedmarks = $combinedmarks->get($enroll->id, collect())
                ->sortBy(function ($row) {
                    return $row->subject->serial ?? 0;
                })
                ->values()
                ->map(function ($combinedmark) use ($marks) {
                    $relatedMarks = $marks->get($combinedmark->enroll_id.'-'.$combinedmark->subject_id, collect());
                    $combinedmark->setAttribute('exams', $this->examWiseMarks($relatedMarks));

                    return $combinedmark;
                });

            return [
                'roll' => $enroll->roll,
                'student' => $student,
                'enroll' => $enroll,
                'combinedmark' => $studentCombinedmarks,
            ];
        })->values();

        return response()->json([
                'data' => $data,
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem(),
                'school' => $school

        ]);
    }

    private function examWiseMarks($marks)
    {
        return $marks
            ->groupBy('exam_id')
            ->map(function ($rows) {
                $mark = $rows->first();
                $exam = $mark->exam;
                $mark->unsetRelation('exam');

                return [
                    'exam' => $exam,
                    'mark' => $mark,
                ];
            })
            ->sortBy(function ($row) {
                return $row['exam']->id ?? 0;
            })
            ->values();
    }
}
