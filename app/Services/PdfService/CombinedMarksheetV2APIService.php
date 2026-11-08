<?php

namespace App\Services\PdfService;

use App\Models\Combinedmark;
use App\Models\Combinedresult;
use App\Models\Enroll;
use App\Models\Finalresult;
use App\Models\Mark;
use App\Models\School;
use App\Models\Setting;
use Illuminate\Http\Request;

class CombinedMarksheetV2APIService extends PdfServiceBase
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

            $studentPanel = $request->filled('student_id') ? 'Yes' : 'No';

            $school = School::with('user:id,profile_picture')
                ->where('school_username', $schoolUsername)
                ->first();
            $setting = Setting::where('school_username', $schoolUsername)->first();

            $query = Enroll::query()
                ->with([
                    'student.user:id,profile_picture',
                    'sessionyear:id,sessionyear_name,exam_year',
                    'programyear:id,programyear_name',
                    'level:id,level_name',
                    'faculty:id,faculty_name',
                    'department:id,department_name',
                    'section:id,section_name,shift_name',
                ])
                ->where('school_username', $schoolUsername)
                ->where('sessionyear_id', $request->sessionyear_id)
                ->where('programyear_id', $request->programyear_id)
                ->where('level_id', $request->level_id)
                ->where('faculty_id', $request->faculty_id)
                ->where('department_id', $request->department_id)
                ->where('section_id', $request->section_id)
                ->where('enroll_status', 1);

            if ($studentPanel === 'Yes') {
                $query->where('student_id', $request->student_id);
            }

            $sortDirection = strtolower((string) $request->get('sortDirection', 'asc')) === 'desc' ? 'DESC' : 'ASC';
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

            $perPage = (int) $request->input('perPage', 50);
            $page = (int) $request->input('page', 1);
            $perPage = $perPage > 50 ? 50 : ($perPage < 1 ? 50 : $perPage);

            $enrolls = $query->paginate($perPage, ['*'], 'page', $page);

            if ($studentPanel === 'Yes' && $enrolls->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No enrollment found for the given student_id',
                ], 404);
            }

            $enrollIds = $enrolls->getCollection()->pluck('id');

            $finalresults = Finalresult::with('exam:id,exam_name,exam_full_name,serial')
                ->where('school_username', $schoolUsername)
                ->whereIn('enroll_id', $enrollIds)
                ->when($studentPanel === 'Yes', function ($query) {
                    $query->where('result_publish_status', 1);
                })
                ->get()
                ->groupBy('enroll_id');

            $marksQuery = Mark::with([
                'exam:id,exam_name,exam_full_name,serial',
                'subject.combined_subject',
            ])
                ->where('school_username', $schoolUsername)
                ->where('combined_result_status', 1)
                ->whereIn('enroll_id', $enrollIds);

            if ($studentPanel === 'Yes') {
                $publishedExamIds = $finalresults->flatten()->pluck('exam_id')->unique()->filter()->values();
                $marksQuery->whereIn('exam_id', $publishedExamIds);
            }

            $marks = $marksQuery->get()->groupBy('enroll_id');

            $combinedresults = Combinedresult::where('school_username', $schoolUsername)
                ->whereIn('enroll_id', $enrollIds)
                ->get()
                ->keyBy('enroll_id');

            $combinedmarks = Combinedmark::with('subject.combined_subject')
                ->where('school_username', $schoolUsername)
                ->whereIn('enroll_id', $enrollIds)
                ->whereExists(function ($markQuery) {
                    $markQuery->selectRaw('1')
                        ->from('marks')
                        ->whereColumn('marks.school_username', 'combinedmarks.school_username')
                        ->whereColumn('marks.enroll_id', 'combinedmarks.enroll_id')
                        ->whereColumn('marks.subject_id', 'combinedmarks.subject_id')
                        ->where('marks.combined_result_status', 1);
                })
                ->get()
                ->groupBy('enroll_id');

            $data = $enrolls->getCollection()->map(function ($enroll) use ($finalresults, $marks, $combinedresults, $combinedmarks) {
                $student = $enroll->student;
                $enroll->unsetRelation('student');

                $studentMarks = $this->sortBySubjectSerial($marks->get($enroll->id, collect()));
                $studentCombinedmarks = $this->sortBySubjectSerial($combinedmarks->get($enroll->id, collect()));

                return [
                    'student' => $student,
                    'enroll' => $enroll,
                    'exams' => $this->buildExams(
                        $finalresults->get($enroll->id, collect()),
                        $studentMarks
                    ),
                    'combinedresult' => $combinedresults->get($enroll->id),
                    'combinedmarks' => $studentCombinedmarks->values(),
                ];
            })->values();

            return response()->json([
                'school' => $school,
                'setting' => $setting,
                'data' => $data,
                'total' => $enrolls->total(),
                'per_page' => $enrolls->perPage(),
                'current_page' => $enrolls->currentPage(),
                'last_page' => $enrolls->lastPage(),
                'from' => $enrolls->firstItem(),
                'to' => $enrolls->lastItem(),
                'date' => date('m/d/Y'),
                'student_panel' => $studentPanel,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function buildExams($finalresults, $marks)
    {
        $exams = [];

        foreach ($finalresults as $finalresult) {
            $examId = $finalresult->exam_id;
            $exams[$examId]['exam'] = $finalresult->exam;
            $finalresult->unsetRelation('exam');
            $exams[$examId]['finalresult'] = $finalresult;
        }

        foreach ($marks as $mark) {
            $examId = $mark->exam_id;
            if (!isset($exams[$examId]['exam'])) {
                $exams[$examId]['exam'] = $mark->exam;
            }
            $mark->unsetRelation('exam');
            $exams[$examId]['subjects'][] = $mark;
        }

        uksort($exams, function ($a, $b) use ($exams) {
            $serialA = $exams[$a]['exam']->serial ?? null;
            $serialB = $exams[$b]['exam']->serial ?? null;

            if ($serialA === null && $serialB !== null) {
                return 1;
            }
            if ($serialA !== null && $serialB === null) {
                return -1;
            }
            if ($serialA !== $serialB) {
                return $serialA <=> $serialB;
            }

            return $a <=> $b;
        });

        $rows = [];
        foreach ($exams as $exam) {
            $subjects = $this->sortBySubjectSerial(collect($exam['subjects'] ?? []));

            if ($subjects->isEmpty()) {
                continue;
            }

            $rows[] = [
                'exam' => $exam['exam'] ?? null,
                'finalresult' => $exam['finalresult'] ?? null,
                'subjects' => $subjects->values(),
            ];
        }

        return $rows;
    }

    private function sortBySubjectSerial($rows)
    {
        return collect($rows)->sortBy(function ($row) {
            return $row->subject->serial ?? 0;
        })->values();
    }
}
