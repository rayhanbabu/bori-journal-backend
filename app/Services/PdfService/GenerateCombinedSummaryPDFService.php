<?php

namespace App\Services\PdfService;

use App\Models\Combinedmark;
use App\Models\Combinedresult;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GenerateCombinedSummaryPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        try {
            if (
                !$request->sessionyear_id ||
                !$request->programyear_id ||
                !$request->level_id ||
                !$request->faculty_id ||
                !$request->department_id ||
                !$request->section_id
            ) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'sessionyear_id, programyear_id, level_id, faculty_id, department_id, and section_id are required',
                ], 422);
            }

            $sessionyear_id = $request->sessionyear_id;
            $programyear_id = $request->programyear_id;
            $level_id = $request->level_id;
            $faculty_id = $request->faculty_id;
            $department_id = $request->department_id;
            $section_id = $request->section_id;

            $school = School::with('user:id,profile_picture')->where('school_username', $schoolUsername)->first();

            $query = Combinedresult::query();
            $query->join('enrolls', 'combinedresults.enroll_id', '=', 'enrolls.id');
            $query->with([
                'student',
                'enroll.sessionyear:id,sessionyear_name,exam_year',
                'enroll.programyear:id,programyear_name',
                'enroll.level:id,level_name',
                'enroll.faculty:id,faculty_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name,shift_name',
            ]);

            $query->where('combinedresults.school_username', $schoolUsername)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->where('enrolls.enroll_status', 1);

            $query->select('combinedresults.*', 'enrolls.student_id', 'enrolls.roll');

            $sortField = $request->get('sortField', 'roll');
            $sortDirection = strtolower((string) $request->get('sortDirection', 'asc')) === 'desc' ? 'DESC' : 'ASC';

            if ($sortField === 'roll') {
                $query->orderByRaw("
                    CASE
                        WHEN enrolls.roll REGEXP '^[0-9]+$' THEN 0
                        ELSE 1
                    END {$sortDirection},
                    CASE
                        WHEN enrolls.roll REGEXP '^[0-9]+$' THEN CAST(enrolls.roll AS UNSIGNED)
                        ELSE NULL
                    END {$sortDirection},
                    enrolls.roll {$sortDirection}
                ");
            } else {
                $query->orderBy($sortField, strtolower($sortDirection));
            }

            $result = $query->get();

            if ($result->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No combined result found for this class and section',
                ], 404);
            }

            $result->transform(function ($item) {
                $item->subject = $this->subjectFunction($item->enroll_id);

                return $item;
            });

            $mark = Combinedmark::query();
            $mark->join('enrolls', 'combinedmarks.enroll_id', '=', 'enrolls.id')
                ->join('subjects', 'combinedmarks.subject_id', '=', 'subjects.id')
                ->where('combinedmarks.school_username', $schoolUsername)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->where('enrolls.enroll_status', 1)
                ->whereExists(function ($markQuery) {
                    $markQuery->select(DB::raw(1))
                        ->from('marks')
                        ->whereColumn('marks.school_username', 'combinedmarks.school_username')
                        ->whereColumn('marks.enroll_id', 'combinedmarks.enroll_id')
                        ->whereColumn('marks.subject_id', 'combinedmarks.subject_id')
                        ->where('marks.combined_result_status', 1);
                });
            $mark->with('subject');
            $mark->select(
                'combinedmarks.subject_id',
                DB::raw('COUNT(combinedmarks.id) as total_students'),
                DB::raw('MAX(enrolls.id) as enroll_id'),
                DB::raw('MAX(enrolls.additional_subject) as additional_subject'),
                DB::raw('SUM(CASE WHEN combinedmarks.gpa > 0 THEN 1 ELSE 0 END) as total_pass'),
                DB::raw('MAX(subjects.serial) as serial')
            )->groupBy('combinedmarks.subject_id', 'subjects.serial');

            $mark->orderBy('serial', 'asc');
            $subjectSummary = $mark->get();

            $finalresult = Combinedresult::query();
            $finalresult->join('enrolls', 'combinedresults.enroll_id', '=', 'enrolls.id')
                ->where('combinedresults.school_username', $schoolUsername)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->where('enrolls.enroll_status', 1);

            $finalresult->select(
                'sessionyear_id',
                'programyear_id',
                'level_id',
                'faculty_id',
                'department_id',
                'section_id',
                DB::raw('COUNT(combinedresults.id) as total_students'),
                DB::raw('SUM(result_status) as total_pass')
            )->groupBy(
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

            return $this->streamPdf('pdf.combined-summary', $data, 'combined-summary.pdf', 'a4', 'landscape');
        } catch (\Exception $e) {
            return 'Combined summary is not available. Please check the combined submission status. Error: ' . $e->getMessage();
        }
    }

    private function subjectFunction($enrollId)
    {
        $marks = Combinedmark::join('subjects', 'combinedmarks.subject_id', '=', 'subjects.id')
            ->with(['enroll:id,additional_subject', 'subject'])
            ->where('combinedmarks.enroll_id', $enrollId)
            ->whereExists(function ($markQuery) {
                $markQuery->select(DB::raw(1))
                    ->from('marks')
                    ->whereColumn('marks.school_username', 'combinedmarks.school_username')
                    ->whereColumn('marks.enroll_id', 'combinedmarks.enroll_id')
                    ->whereColumn('marks.subject_id', 'combinedmarks.subject_id')
                    ->where('marks.combined_result_status', 1);
            })
            ->orderBy('subjects.serial', 'asc')
            ->select('combinedmarks.*')
            ->get();

        $subjects = [];
        foreach ($marks as $mark) {
            $subjects[] = $mark;
        }

        return $subjects;
    }
}
