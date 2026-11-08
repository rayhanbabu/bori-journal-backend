<?php

namespace App\Services\PdfService;

use App\Models\Combinedmark;
use App\Models\Combinedresult;
use App\Models\Enroll;
use App\Models\Finalresult;
use App\Models\Mark;
use App\Models\School;
use Illuminate\Http\Request;

class GenerateCombinedTabulationPDFService extends PdfServiceBase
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

            if ($enrolls->isEmpty()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No enrollment found for this combined tabulation',
                ], 404);
            }

            $enrollIds = $enrolls->getCollection()->pluck('id');

            $finalresults = Finalresult::with('exam:id,exam_name,exam_full_name')
                ->where('school_username', $schoolUsername)
                ->whereIn('enroll_id', $enrollIds)
                ->when($studentPanel === 'Yes', function ($query) {
                    $query->where('result_publish_status', 1);
                })
                ->get()
                ->groupBy('enroll_id');

            $marksQuery = Mark::with([
                'exam:id,exam_name,exam_full_name',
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

            $enrolls->setCollection(
                $enrolls->getCollection()->map(function ($enroll) use ($finalresults, $marks, $combinedresults, $combinedmarks) {
                    $studentMarks = $this->sortBySubjectSerial($marks->get($enroll->id, collect()));
                    $studentCombinedmarks = $this->sortBySubjectSerial($combinedmarks->get($enroll->id, collect()));
                    $studentCombinedmarks->each(function ($mark) use ($enroll) {
                        $mark->setRelation('enroll', $enroll);
                    });

                    return (object) [
                        'student_id' => $enroll->student_id,
                        'student' => $enroll->student,
                        'enroll' => $enroll,
                        'sections' => $this->buildSections(
                            $this->buildExams(
                                $finalresults->get($enroll->id, collect()),
                                $studentMarks
                            ),
                            $studentCombinedmarks,
                            $combinedresults->get($enroll->id),
                            $enroll
                        ),
                    ];
                })
            );

            return $this->streamPdf(
                'pdf.combined-tabulation',
                [
                    'school' => $school,
                    'result' => $enrolls,
                    'date' => date('m/d/Y'),
                ],
                'combined-tabulation.pdf',
                'a4',
                'landscape',
                true
            );
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Combined tabulation is not available. Please check the combined submission status. Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function buildSections($examRows, $averageSubjects, $combinedresult, $enroll): array
    {
        $sections = [];

        foreach ($examRows as $examRow) {
            $subjects = collect($examRow['subjects'] ?? []);
            $subjects->each(function ($mark) use ($enroll) {
                $mark->setRelation('enroll', $enroll);
            });

            $result = $examRow['finalresult'] ?? null;
            $sections[] = (object) [
                'label' => $examRow['exam']->exam_name ?? 'Exam',
                'subject' => $subjects->values(),
                'gpa' => $result?->gpa ?? 0,
                'grade' => $result?->grade ?? '',
                'calculation_total_mark' => $result?->calculation_total_mark ?? 0,
                'gpa_additional' => $result?->gpa_additional ?? 0,
            ];
        }

        if ($averageSubjects->isNotEmpty()) {
            $sections[] = (object) [
                'label' => 'Average',
                'subject' => $averageSubjects->values(),
                'gpa' => $combinedresult?->gpa ?? 0,
                'grade' => $combinedresult?->grade ?? '',
                'calculation_total_mark' => $combinedresult?->calculation_total_mark ?? 0,
                'gpa_additional' => $combinedresult?->gpa_additional ?? 0,
            ];
        }

        return $sections;
    }

    private function buildExams($finalresults, $marks): array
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

        ksort($exams, SORT_NUMERIC);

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
