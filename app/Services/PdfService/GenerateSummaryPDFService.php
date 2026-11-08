<?php

namespace App\Services\PdfService;

use App\Models\Finalresult;
use App\Models\Mark;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GenerateSummaryPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        try {
            if (
                !$request->exam_id ||
                !$request->sessionyear_id ||
                !$request->programyear_id ||
                !$request->level_id ||
                !$request->faculty_id ||
                !$request->department_id ||
                !$request->section_id
            ) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'exam_id, sessionyear_id, programyear_id, level_id, faculty_id, department_id, and section_id are required'
                ], 422);
            }

            $sessionyear_id = $request->sessionyear_id;
            $programyear_id = $request->programyear_id;
            $level_id = $request->level_id;
            $faculty_id = $request->faculty_id;
            $department_id = $request->department_id;
            $section_id = $request->section_id;
            $exam_id = $request->exam_id;

            $school = School::with('user:id,profile_picture')->where('school_username', $schoolUsername)->first();
            $query = Finalresult::query();
            $query->join('enrolls', 'finalresults.enroll_id', '=', 'enrolls.id');
            $query->with([
                'student',
                'enroll.sessionyear:id,sessionyear_name,exam_year',
                'enroll.programyear:id,programyear_name',
                'enroll.level:id,level_name',
                'enroll.faculty:id,faculty_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name',
                'exam:id,exam_name,exam_full_name',
            ]);

            $query->where('finalresults.school_username', $schoolUsername)
                ->where('finalresults.exam_id', $exam_id)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->where('enrolls.enroll_status', 1);

            $sortField = $request->get('sortField', 'roll');
            $sortDirection = $request->get('sortDirection', 'asc');

            $sortField = $request->get('sortField', 'roll');
            $sortDirection = $request->get('sortDirection', 'asc');
           if ($sortField === 'roll') {
            // Natural-style sorting for roll strings:
            // numeric rolls (e.g. 1, 2, 43) are sorted numerically,
            // non-numeric rolls (e.g. P-01) are sorted lexicographically.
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
            $query->orderBy($sortField, strtolower($sortDirection));
        }
            $result = $query->get();

            $result->transform(function ($item) {
                $item->subject = $this->subjectFunction($item->enroll_id, $item->exam_id);

                return $item;
            });

            $mark = Mark::query();
            $mark->join('enrolls', 'marks.enroll_id', '=', 'enrolls.id')
                ->join('subjects', 'marks.subject_id', '=', 'subjects.id')
                ->where('marks.school_username', $schoolUsername)
                ->where('marks.exam_id', $exam_id)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.enroll_status', 1);
            $mark->with('subject', 'exam:id,exam_name');
            $mark->where('enrolls.section_id', $section_id);
            $mark->select(
                'marks.subject_id',
                DB::raw('COUNT(marks.id) as total_students'),
                DB::raw('MAX(enrolls.id) as enroll_id'),
                DB::raw('MAX(enrolls.additional_subject) as additional_subject'),
                DB::raw('SUM(CASE WHEN marks.gpa > 0 THEN 1 ELSE 0 END) as total_pass'),
                DB::raw('SUM(marks.attendance_status) as total_attendance'),
                DB::raw('MAX(marks.exam_id) as exam_id'),
                DB::raw('MAX(subjects.serial) as serial'),
                DB::raw('MAX(marks.updated_at) as final_submited_at'),
                DB::raw('MAX(marks.final_submited_by) as final_submited_by'),
                DB::raw('MAX(CASE WHEN marks.final_submit_status = 1 THEN 1 ELSE 0 END) as final_submit_status')
            )->groupBy('marks.subject_id', 'subjects.serial');

            $mark->orderBy('serial', 'asc');
            $subjectSummary = $mark->get();

            $finalresult = Finalresult::query();
            $finalresult->join('enrolls', 'finalresults.enroll_id', '=', 'enrolls.id')
                ->where('finalresults.school_username', $schoolUsername)
                ->where('finalresults.exam_id', $exam_id)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->where('enrolls.enroll_status', 1);

            $finalresult->select(
                'exam_id',
                'sessionyear_id',
                'programyear_id',
                'level_id',
                'faculty_id',
                'department_id',
                'section_id',
                DB::raw('COUNT(finalresults.id) as total_students'),
                DB::raw('SUM(result_status) as total_pass')
            )->groupBy(
                'exam_id',
                'sessionyear_id',
                'programyear_id',
                'level_id',
                'faculty_id',
                'department_id',
                'section_id'
            );
            $finalresult = $finalresult->first();

            $data = [
                'school' => $school,
                'result' => $result,
                'subject_summary' => $subjectSummary,
                'finalresult' => $finalresult,
                'date' => date('m/d/Y'),
            ];

            return $this->streamPdf('pdf.summary', $data, 'summary.pdf', 'a4', 'landscape');
        } catch (\Exception $e) {
            return 'At least one subject final Submission is not available for this exam. Please check the final submission status' . ' Error: ' . $e->getMessage();
        }
    }

    private function subjectFunction($enrollId, $examId)
    {
        $marks = Mark::join('subjects', 'marks.subject_id', '=', 'subjects.id')
            ->with('enroll:id,additional_subject')
            ->where('enroll_id', $enrollId)
            ->where('exam_id', $examId)
            ->orderBy('subjects.serial', 'asc')
            ->get();

        $subjects = [];
        foreach ($marks as $mark) {
            $subjects[] = $mark;
        }

        return $subjects;
    }
}