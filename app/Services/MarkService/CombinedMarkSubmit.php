<?php

namespace App\Services\MarkService;

use App\Models\Mark;
use App\Models\Combinedmark;
use App\Models\Combinedresult;
use App\Models\Enroll;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Markinfo;

class CombinedMarkSubmit
{
    public function handle(Request $request, $school_username)
    {
        $user_auth = user();

        $validator = validator($request->all(), [
            'sessionyear_id' => 'required|integer|exists:sessionyears,id',
            'programyear_id' => 'required|integer|exists:programyears,id',
            'level_id' => 'required|integer|exists:levels,id',
            'faculty_id' => 'required|integer|exists:faculties,id',
            'department_id' => 'required|integer|exists:departments,id',
            'section_id' => 'required|integer|exists:sections,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $sessionyear_id = $request->sessionyear_id;
        $programyear_id = $request->programyear_id;
        $level_id = $request->level_id;
        $faculty_id = $request->faculty_id;
        $department_id = $request->department_id;
        $section_id = $request->section_id;

        $averages = Mark::join('enrolls', 'marks.enroll_id', '=', 'enrolls.id')
            ->where('marks.school_username', $school_username)
            ->where('enrolls.sessionyear_id', $sessionyear_id)
            ->where('enrolls.programyear_id', $programyear_id)
            ->where('enrolls.level_id', $level_id)
            ->where('enrolls.faculty_id', $faculty_id)
            ->where('enrolls.department_id', $department_id)
            ->where('enrolls.section_id', $section_id)
            ->where('enrolls.enroll_status', 1)
            ->where('marks.combined_result_status', 1)
            ->select(
                'marks.school_username',
                'marks.enroll_id',
                'marks.subject_id',
                DB::raw('ROUND(AVG(marks.level1_mark), 0) as level1_mark'),
                DB::raw('ROUND(AVG(marks.level2_mark), 0) as level2_mark'),
                DB::raw('ROUND(AVG(marks.level3_mark), 0) as level3_mark'),
                DB::raw('ROUND(AVG(marks.level4_mark), 0) as level4_mark'),
                DB::raw('ROUND(AVG(marks.level5_mark), 0) as level5_mark'),
                DB::raw('ROUND(AVG(marks.highest_mark), 0) as highest_mark')
            )
            ->groupBy('marks.school_username', 'marks.enroll_id', 'marks.subject_id')
            ->get();

        $averages->each(function ($row) {
            $row->sub_total = ($row->level1_mark ?? 0)
                + ($row->level2_mark ?? 0)
                + ($row->level3_mark ?? 0)
                + ($row->level4_mark ?? 0)
                + ($row->level5_mark ?? 0);
        });

        $markinfo = Markinfo::where([
            ['school_username', $school_username],
            ['sessionyear_id', $sessionyear_id],
            ['programyear_id', $programyear_id],
            ['level_id', $level_id],
            ['faculty_id', $faculty_id],
            ['department_id', $department_id],
        ])
            ->orderBy('gpa', 'asc')
            ->get();

        $subjects = Subject::with('combined_subject')
            ->whereIn('id', $averages->pluck('subject_id')->unique())
            ->get()
            ->keyBy('id');

        $averageByEnrollSubject = $averages->keyBy(function ($item) {
            return $item->enroll_id.'-'.$item->subject_id;
        });

        $enrolls = Enroll::whereIn('id', $averages->pluck('enroll_id')->unique())
            ->get(['id', 'additional_subject'])
            ->keyBy('id');

        $computedRows = [];

        foreach ($averages as $row) {
            $subject = $subjects->get($row->subject_id);
            $enroll = $enrolls->get($row->enroll_id);

            if (!$subject || !$enroll) {
                continue;
            }

            $level1_mark = $row->level1_mark ?? 0;
            $level2_mark = $row->level2_mark ?? 0;
            $level3_mark = $row->level3_mark ?? 0;
            $level4_mark = $row->level4_mark ?? 0;
            $level5_mark = $row->level5_mark ?? 0;
            $sub_total = $row->sub_total ?? 0;
            $combinedSubject = $subject->subject_type == 'Combined' ? $subject->combined_subject : null;
            $combinedPair = $combinedSubject
                ? $averageByEnrollSubject->get($row->enroll_id.'-'.$combinedSubject->id)
                : null;

            if ($combinedSubject && $combinedPair) {
                $total = $sub_total + ($combinedPair->sub_total ?? 0);
                $total_subject_mark = $subject->total_number + $combinedSubject->total_number;
                $level1_mark = ($row->level1_mark ?? 0) + ($combinedPair->level1_mark ?? 0);
                $level2_mark = ($row->level2_mark ?? 0) + ($combinedPair->level2_mark ?? 0);
                $level3_mark = ($row->level3_mark ?? 0) + ($combinedPair->level3_mark ?? 0);
                $level4_mark = ($row->level4_mark ?? 0) + ($combinedPair->level4_mark ?? 0);
                $level5_mark = ($row->level5_mark ?? 0) + ($combinedPair->level5_mark ?? 0);
            } else {
                $total = $sub_total;
                $total_subject_mark = $subject->total_number;
            }

            $levelMarks = [
                'level1_mark' => (float) $level1_mark,
                'level2_mark' => (float) $level2_mark,
                'level3_mark' => (float) $level3_mark,
                'level4_mark' => (float) $level4_mark,
                'level5_mark' => (float) $level5_mark,
            ];

            $passLevel1Mark = $this->resolveCombinedPassMark($level1_mark, $subject->combined_pass_number1, $levelMarks);
            $passLevel2Mark = $this->resolveCombinedPassMark($level2_mark, $subject->combined_pass_number2, $levelMarks);
            $passLevel3Mark = $this->resolveCombinedPassMark($level3_mark, $subject->combined_pass_number3, $levelMarks);
            $passLevel4Mark = $this->resolveCombinedPassMark($level4_mark, $subject->combined_pass_number4, $levelMarks);
            $passLevel5Mark = $this->resolveCombinedPassMark($level5_mark, $subject->combined_pass_number5, $levelMarks);

            $gpa = $this->calculateGpa(
                $passLevel1Mark, $subject->pass_number1,
                $passLevel2Mark, $subject->pass_number2,
                $passLevel3Mark, $subject->pass_number3,
                $passLevel4Mark, $subject->pass_number4,
                $passLevel5Mark, $subject->pass_number5,
                $total, $markinfo, $total_subject_mark
            );

            $grade = $this->calculateGrade(
                $passLevel1Mark, $subject->pass_number1,
                $passLevel2Mark, $subject->pass_number2,
                $passLevel3Mark, $subject->pass_number3,
                $passLevel4Mark, $subject->pass_number4,
                $passLevel5Mark, $subject->pass_number5,
                $total, $markinfo, $total_subject_mark
            );

            $additional_gpa = 0;
            if ($enroll->additional_subject == $row->subject_id) {
                $additional_gpa = $this->AdditionalSubject($gpa);
            }

            $computedRows[] = [
                'row' => $row,
                'subject' => $subject,
                'combinedPair' => $combinedPair,
                'total' => $total,
                'gpa' => $gpa,
                'grade' => $grade,
                'additional_gpa' => $additional_gpa,
                'sub_total' => $sub_total,
            ];
        }

        DB::beginTransaction();
        try {
            foreach ($computedRows as $computed) {
                $row = $computed['row'];

                Combinedmark::updateOrCreate(
                    [
                        'school_username' => $school_username,
                        'enroll_id' => $row->enroll_id,
                        'subject_id' => $row->subject_id,
                    ],
                    [
                        'level1_mark' => $row->level1_mark ?? 0,
                        'level2_mark' => $row->level2_mark ?? 0,
                        'level3_mark' => $row->level3_mark ?? 0,
                        'level4_mark' => $row->level4_mark ?? 0,
                        'level5_mark' => $row->level5_mark ?? 0,
                        'sub_total' => $computed['sub_total'],
                        'total' => $computed['total'],
                        'highest_mark' => $row->highest_mark ?? 0,
                        'gpa' => $computed['gpa'],
                        'additional_gpa' => $computed['additional_gpa'],
                        'grade' => $computed['grade'],
                        'updated_by' => $user_auth->id,
                        'created_by' => $user_auth->id,
                    ]
                );
            }

            foreach ($computedRows as $computed) {
                if ($computed['subject']->subject_type == 'Combined' && $computed['combinedPair']) {
                    Combinedmark::where('school_username', $school_username)
                        ->where('enroll_id', $computed['row']->enroll_id)
                        ->where('subject_id', $computed['subject']->combined_subject_id)
                        ->update([
                            'total' => $computed['sub_total'] + ($computed['combinedPair']->sub_total ?? 0),
                            'gpa' => $computed['gpa'],
                            'grade' => $computed['grade'],
                        ]);
                }
            }

            $sectionEnrollIds = Enroll::where('school_username', $school_username)
                ->where('sessionyear_id', $sessionyear_id)
                ->where('programyear_id', $programyear_id)
                ->where('level_id', $level_id)
                ->where('faculty_id', $faculty_id)
                ->where('department_id', $department_id)
                ->where('section_id', $section_id)
                ->where('enroll_status', 1)
                ->pluck('id');

            $includedKeys = collect($computedRows)->map(function ($computed) {
                return $computed['row']->enroll_id.'-'.$computed['row']->subject_id;
            })->flip();

            Combinedmark::where('school_username', $school_username)
                ->whereIn('enroll_id', $sectionEnrollIds)
                ->get(['id', 'enroll_id', 'subject_id'])
                ->each(function ($combinedmark) use ($includedKeys) {
                    $key = $combinedmark->enroll_id.'-'.$combinedmark->subject_id;
                    if (!$includedKeys->has($key)) {
                        $combinedmark->delete();
                    }
                });

            $result = Combinedmark::join('enrolls', 'combinedmarks.enroll_id', '=', 'enrolls.id')
                ->join('subjects', 'combinedmarks.subject_id', '=', 'subjects.id')
                ->where('combinedmarks.school_username', $school_username)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->where('enrolls.enroll_status', 1)
                ->select(
                    DB::raw('COUNT(combinedmarks.subject_id) as total_subject'),
                    DB::raw('MAX(enrolls.roll) as roll'),
                    DB::raw('SUM(CASE WHEN enrolls.additional_subject = combinedmarks.subject_id THEN 0 ELSE subjects.gpa_calculation END) as gpa_calculation_subject'),
                    DB::raw('SUM(CASE WHEN enrolls.additional_subject = combinedmarks.subject_id THEN 0 WHEN subjects.gpa_calculation = 1 AND combinedmarks.gpa > 0 THEN 1 ELSE 0 END) as total_subject_pass'),
                    DB::raw('
                        CASE
                            WHEN SUM(CASE WHEN enrolls.additional_subject = combinedmarks.subject_id THEN 0 WHEN subjects.gpa_calculation = 1 AND combinedmarks.gpa > 0 THEN 1 ELSE 0 END)
                                = SUM(CASE WHEN enrolls.additional_subject = combinedmarks.subject_id THEN 0 ELSE subjects.gpa_calculation END)
                            THEN 1
                            ELSE 0
                        END as result_status
                    '),
                    DB::raw('MAX(enrolls.sessionyear_id) as sessionyear_id'),
                    DB::raw('MAX(enrolls.programyear_id) as programyear_id'),
                    DB::raw('MAX(enrolls.level_id) as level_id'),
                    DB::raw('MAX(enrolls.faculty_id) as faculty_id'),
                    DB::raw('MAX(enrolls.department_id) as department_id'),
                    DB::raw('MAX(enrolls.section_id) as section_id'),
                    DB::raw('MAX(combinedmarks.enroll_id) as enroll_id'),
                    DB::raw('SUM(combinedmarks.total) as total_mark'),
                    DB::raw('SUM(CASE WHEN subjects.subject_type = "Combined" THEN combinedmarks.total ELSE 0 END) / 2 as combined_total_mark'),
                    DB::raw('SUM(combinedmarks.total) - (SUM(CASE WHEN subjects.subject_type = "Combined" THEN combinedmarks.total ELSE 0 END) / 2) as calculation_total_mark'),
                    DB::raw('SUM(CASE WHEN enrolls.additional_subject = combinedmarks.subject_id THEN 0 WHEN subjects.gpa_calculation = 1 THEN combinedmarks.gpa ELSE 0 END) as gpa_total_without_additional'),
                    DB::raw('SUM(CASE WHEN enrolls.additional_subject = subjects.id THEN combinedmarks.gpa ELSE 0 END) as gpa_additional_subject'),
                    DB::raw('
                        CASE
                            WHEN SUM(CASE WHEN enrolls.additional_subject > 0 THEN 1 ELSE 0 END) > 0
                            THEN SUM(combinedmarks.additional_gpa)
                            ELSE 0
                        END as gpa_additional
                    '),
                    DB::raw('
                        SUM(
                            CASE
                                WHEN enrolls.additional_subject = combinedmarks.subject_id THEN combinedmarks.additional_gpa
                                WHEN subjects.gpa_calculation = 1 THEN combinedmarks.gpa
                                ELSE combinedmarks.additional_gpa
                            END
                        ) as calculation_total_gpa
                    '),
                    DB::raw('
                        ROUND(
                            SUM(
                                CASE
                                    WHEN enrolls.additional_subject = combinedmarks.subject_id THEN combinedmarks.additional_gpa
                                    WHEN subjects.gpa_calculation = 1 THEN combinedmarks.gpa
                                    ELSE combinedmarks.additional_gpa
                                END
                            ) / NULLIF(SUM(CASE WHEN enrolls.additional_subject = combinedmarks.subject_id THEN 0 ELSE subjects.gpa_calculation END), 0),
                            2
                        ) as calculation_gpa
                    ')
                )
                ->groupBy('combinedmarks.enroll_id')
                ->get();

            foreach ($result as $student) {
                $finalResultData = [
                    'school_username' => $school_username,
                    'enroll_id' => $student->enroll_id,
                    'total_subject' => $student->total_subject,
                    'gpa_calculation_subject' => $student->gpa_calculation_subject,
                    'total_subject_pass' => $student->total_subject_pass,
                    'result_status' => $student->result_status,
                    'total_mark' => $student->total_mark,
                    'combined_total_mark' => $student->combined_total_mark,
                    'calculation_total_mark' => $student->calculation_total_mark,
                    'gpa_total_without_additional' => $student->gpa_total_without_additional,
                    'gpa_additional_subject' => $student->gpa_additional_subject,
                    'gpa_additional' => $student->gpa_additional,
                    'calculation_total_gpa' => $student->calculation_total_gpa,
                    'calculation_gpa' => $student->calculation_gpa ?? 0,
                    'gpa' => $student->result_status == 1 ? $this->calculateResultGpa($student->calculation_gpa ?? 0) : 0,
                    'grade' => $student->result_status == 1 ? $this->calculateResultGrade($markinfo, $student->calculation_gpa ?? 0) : 'F',
                    'updated_by' => $user_auth->id,
                    'created_by' => $user_auth->id,
                ];

                Combinedresult::updateOrCreate(
                    [
                        'enroll_id' => $student->enroll_id,
                        'school_username' => $school_username,
                    ],
                    $finalResultData
                );
            }

            $resultEnrollIds = $result->pluck('enroll_id');
            $staleResults = Combinedresult::where('school_username', $school_username)
                ->whereIn('enroll_id', $sectionEnrollIds);

            if ($resultEnrollIds->isNotEmpty()) {
                $staleResults->whereNotIn('enroll_id', $resultEnrollIds);
            }

            $staleResults->delete();

            $baseQuery = Combinedresult::join('enrolls', 'combinedresults.enroll_id', '=', 'enrolls.id')
                ->where('combinedresults.school_username', $school_username)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id);

            $sectionResults = (clone $baseQuery)
                ->where('enrolls.section_id', $section_id)
                ->select(
                    'combinedresults.id',
                    DB::raw(
                        'RANK() OVER (
                            ORDER BY combinedresults.gpa DESC,
                                     combinedresults.calculation_total_mark DESC,
                                     enrolls.roll ASC
                        ) AS merit_position'
                    )
                )
                ->get();

            foreach ($sectionResults as $row) {
                Combinedresult::where('id', $row->id)
                    ->update(['merit_position' => $row->merit_position]);
            }

            $classResults = (clone $baseQuery)
                ->select(
                    'combinedresults.id',
                    DB::raw(
                        'RANK() OVER (
                            ORDER BY combinedresults.gpa DESC,
                                     combinedresults.calculation_total_mark DESC,
                                     enrolls.roll ASC
                        ) AS class_merit_position'
                    )
                )
                ->get();

            foreach ($classResults as $row) {
                Combinedresult::where('id', $row->id)
                    ->update(['class_merit_position' => $row->class_merit_position]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Combined Submitted Status successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to Submit combined mark',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function resolveCombinedPassMark($baseMark, $combinedLevels, array $levelMarks): float
    {
        $sum = (float) $baseMark;

        if (!is_array($combinedLevels) || empty($combinedLevels)) {
            return $sum;
        }

        foreach ($combinedLevels as $levelField) {
            if (isset($levelMarks[$levelField])) {
                $sum += (float) $levelMarks[$levelField];
            }
        }

        return $sum;
    }

    public function calculateResultGrade($markinfo, $gpa)
    {
        foreach ($markinfo as $item) {
            if ($gpa >= $item->gpa && $gpa < $item->gparange) {
                return $item->grade;
            }
        }

        return 'F';
    }

    public function calculateResultGpa($gpa)
    {
        if ($gpa >= 5.00) {
            return 5.00;
        }

        return $gpa;
    }

    public function calculateGpa($subc, $cfail, $subm, $mfail, $subp, $pfail, $subp4, $pfail4, $subp5, $pfail5, $total, $markinfo, $tmark)
    {
        if ($subc < $cfail || $subm < $mfail || $subp < $pfail || $subp4 < $pfail4 || $subp5 < $pfail5) {
            return 0;
        }

        foreach ($markinfo as $item) {
            $startMark = ($item->start * $tmark) / 100;
            $endMark = ($item->end * $tmark) / 100;

            if ($total >= $startMark && $total < $endMark) {
                return $item->gpa;
            }
        }

        return 0;
    }

    public function calculateGrade($subc, $cfail, $subm, $mfail, $subp, $pfail, $subp4, $pfail4, $subp5, $pfail5, $total, $markinfo, $tmark)
    {
        if ($subc < $cfail || $subm < $mfail || $subp < $pfail || $subp4 < $pfail4 || $subp5 < $pfail5) {
            return 'F';
        }

        foreach ($markinfo as $item) {
            $startMark = ($item->start * $tmark) / 100;
            $endMark = ($item->end * $tmark) / 100;

            if ($total >= $startMark && $total < $endMark) {
                return $item->grade;
            }
        }

        return 'F';
    }

    public function AdditionalSubject($gpa)
    {
        if ($gpa == 5) {
            return 3;
        } elseif ($gpa == 4) {
            return 2;
        } elseif ($gpa == 3.5) {
            return 1.5;
        } elseif ($gpa == 3.0) {
            return 1;
        } else {
            return 0;
        }
    }
}
