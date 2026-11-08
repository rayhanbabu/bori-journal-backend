<?php

namespace App\Services\MarkService;

use App\Jobs\MeritPositionJob;
use App\Models\Mark;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Finalresult;
use App\Models\Markinfo;
use App\Models\Markprocess;

class MarkSubmit
{
    public function handle(Request $request, $school_username)
    {
        $update_type = $request->update_type;
        $final_submit_status = $request->final_submit_status ?? 0;
        $user_auth = user();

        $validator = validator($request->all(), [
            'sessionyear_id' => 'required|integer|exists:sessionyears,id',
            'programyear_id' => 'required|integer|exists:programyears,id',
            'level_id' => 'required|integer|exists:levels,id',
            'faculty_id' => 'required|integer|exists:faculties,id',
            'department_id' => 'required|integer|exists:departments,id',
            'section_id' => 'required|integer|exists:sections,id',
            'exam_id' => 'required|integer|exists:exams,id',
            'subject_id' => 'required|integer|exists:subjects,id',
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
        $exam_id = $request->exam_id;
        $subject_id = $request->subject_id;

        $markprocess = Markprocess::where('school_username', $school_username)
            ->where('programyear_id', $programyear_id)
            ->where('level_id', $level_id)
            ->where('faculty_id', $faculty_id)
            ->where('department_id', $department_id)
            ->first();

        $query = Mark::where('school_username', $school_username)
            ->where('exam_id', $exam_id)
            ->where('subject_id', $subject_id)
            ->with('enroll', 'subject')
            ->whereHas('enroll', function ($q) use ($sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id, $section_id) {
                $q->where('sessionyear_id', $sessionyear_id)
                    ->where('programyear_id', $programyear_id)
                    ->where('level_id', $level_id)
                    ->where('faculty_id', $faculty_id)
                    ->where('department_id', $department_id)
                    ->where('section_id', $section_id)
                    ->where('enroll_status', 1);
            });

        $query_result = $query->get();
        $isSupperadmin = ($user_auth->user_role->role_type ?? null) === 'Supperadmin';

        if ($update_type !== 'SubjectDelete' && $markprocess && $markprocess->teacher_submit_status == 1) {
            if ($query_result->sum('teacher_submit_status') < $query_result->count()) {
                return response()->json([
                    'message' => 'Subject Teacher has not submitted the marks for all students',
                ], 400);
            }
        }

        DB::beginTransaction();
        try {
            // Department wise Highest Mark Calculation
            $query_highest_mark = Mark::where('school_username', $school_username)
                ->where('exam_id', $exam_id)
                ->where('subject_id', $subject_id)
                ->with('enroll', 'subject')
                ->whereHas('enroll', function ($q) use ($sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id) {
                    $q->where('sessionyear_id', $sessionyear_id)
                        ->where('programyear_id', $programyear_id)
                        ->where('level_id', $level_id)
                        ->where('faculty_id', $faculty_id)
                        ->where('department_id', $department_id)
                        ->where('enroll_status', 1);
                });

            $highest_mark = $query_highest_mark->max('sub_total');
            (clone $query_highest_mark)->update(['highest_mark' => $highest_mark ?? 0]);

            foreach ($query_result as $row) {
                $row->gpa_calculation_subject = ($row->enroll->additional_subject == $row->subject->id)
                    ? 0
                    : $row->subject->gpa_calculation;

                if ($update_type !== 'SubjectDelete') {
                    $row->final_submit_status = $final_submit_status;
                    if (!$isSupperadmin) {
                        $row->final_submited_by = $user_auth->id;
                        $row->final_submited_at = now();
                    }
                }
                $row->save();
            }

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

            $result = Mark::join('enrolls', 'marks.enroll_id', '=', 'enrolls.id')
                ->join('subjects', 'marks.subject_id', '=', 'subjects.id')
                ->where('marks.school_username', $school_username)
                ->where('marks.exam_id', $exam_id)
                ->where('enrolls.sessionyear_id', $sessionyear_id)
                ->where('enrolls.programyear_id', $programyear_id)
                ->where('enrolls.level_id', $level_id)
                ->where('enrolls.faculty_id', $faculty_id)
                ->where('enrolls.department_id', $department_id)
                ->where('enrolls.section_id', $section_id)
                ->with('exam:id,exam_name', 'student')
                ->select(
                    'enrolls.student_id',
                    DB::raw('COUNT(marks.subject_id) as total_subject'),
                    DB::raw('MAX(marks.exam_id) as exam_id'),
                    DB::raw('MAX(enrolls.roll) as roll'),
                    DB::raw('SUM(CASE WHEN marks.gpa_calculation_subject = 1 THEN 1 ELSE 0 END) as gpa_calculation_subject'),
                    DB::raw('SUM(CASE WHEN marks.gpa_calculation_subject = 1 AND marks.gpa > 0 THEN 1 ELSE 0 END) as total_subject_pass'),
                    DB::raw('
                        CASE
                            WHEN SUM(CASE WHEN marks.gpa_calculation_subject = 1 AND marks.gpa > 0 THEN 1 ELSE 0 END)
                                = SUM(CASE WHEN marks.gpa_calculation_subject = 1 THEN 1 ELSE 0 END)
                            THEN 1
                            ELSE 0
                        END as result_status
                    '),
                    DB::raw('SUM(marks.attendance_status) as total_attendance'),
                    DB::raw('MAX(enrolls.sessionyear_id) as sessionyear_id'),
                    DB::raw('MAX(enrolls.programyear_id) as programyear_id'),
                    DB::raw('MAX(enrolls.level_id) as level_id'),
                    DB::raw('MAX(enrolls.faculty_id) as faculty_id'),
                    DB::raw('MAX(enrolls.department_id) as department_id'),
                    DB::raw('MAX(enrolls.section_id) as section_id'),
                    DB::raw('MAX(marks.enroll_id) as enroll_id'),
                    DB::raw('SUM(marks.total) as total_mark'),
                    DB::raw('SUM(CASE WHEN subjects.subject_type = "Combined" THEN marks.total ELSE 0 END) / 2 as combined_total_mark'),
                    DB::raw('SUM(marks.total) - (SUM(CASE WHEN subjects.subject_type = "Combined" THEN marks.total ELSE 0 END) / 2) as calculation_total_mark'),
                    DB::raw('SUM(CASE WHEN marks.gpa_calculation_subject = 1 THEN marks.gpa ELSE 0 END) as gpa_total_without_additional'),
                    DB::raw('SUM(CASE WHEN enrolls.additional_subject = subjects.id THEN marks.gpa ELSE 0 END) as gpa_additional_subject'),
                    DB::raw('
                        CASE
                            WHEN SUM(CASE WHEN enrolls.additional_subject > 0 THEN 1 ELSE 0 END) > 0
                            THEN SUM(marks.additional_gpa)
                            ELSE 0
                        END as gpa_additional
                    '),
                    DB::raw('
                        SUM(
                            CASE
                                WHEN marks.gpa_calculation_subject = 1 THEN marks.gpa
                                ELSE marks.additional_gpa
                            END
                        ) as calculation_total_gpa
                    '),
                    DB::raw('
                        ROUND(
                            SUM(
                                CASE
                                    WHEN marks.gpa_calculation_subject = 1 THEN marks.gpa
                                    ELSE marks.additional_gpa
                                END
                            ) / NULLIF(SUM(CASE WHEN marks.gpa_calculation_subject = 1 THEN 1 ELSE 0 END), 0),
                            2
                        ) as calculation_gpa
                    ')
                )
                ->groupBy('enrolls.student_id')
                ->get();

            foreach ($result as $student) {
                $finalResultData = [
                    'student_id' => $student->student_id,
                    'school_username' => $school_username,
                    'enroll_id' => $student->enroll_id,
                    'exam_id' => $student->exam_id,
                    'total_subject' => $student->total_subject,
                    'gpa_calculation_subject' => $student->gpa_calculation_subject,
                    'total_subject_pass' => $student->total_subject_pass,
                    'result_status' => $student->result_status,
                    'total_attendance' => $student->total_attendance,
                    'total_mark' => $student->total_mark,
                    'combined_total_mark' => $student->combined_total_mark,
                    'calculation_total_mark' => $student->calculation_total_mark,
                    'gpa_total_without_additional' => $student->gpa_total_without_additional,
                    'gpa_additional_subject' => $student->gpa_additional_subject,
                    'gpa_additional' => $student->gpa_additional,
                    'calculation_total_gpa' => $student->calculation_total_gpa,
                    'calculation_gpa' => $student->calculation_gpa ?? 0,
                    'gpa' => $student->result_status == 1 ? $this->calculateGpa($student->calculation_gpa ?? 0) : 0,
                    'grade' => $student->result_status == 1 ? $this->calculateGrade($markinfo, $student->calculation_gpa ?? 0) : 'F',
                ];

                Finalresult::updateOrCreate(
                    [
                        'enroll_id' => $student->enroll_id,
                        'exam_id' => $student->exam_id,
                        'school_username' => $school_username,
                    ],
                    $finalResultData
                );
            }

            DB::commit();

            MeritPositionJob::dispatch([
                'sessionyear_id' => $sessionyear_id,
                'programyear_id' => $programyear_id,
                'level_id' => $level_id,
                'faculty_id' => $faculty_id,
                'department_id' => $department_id,
                'section_id' => $section_id,
                'exam_id' => $exam_id,
            ], $school_username);

            return response()->json([
                'message' => 'Final Submitted Status successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to Submit agent',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function calculateGrade($markinfo, $gpa)
    {
        foreach ($markinfo as $item) {
            if ($gpa >= $item->gpa && $gpa < $item->gparange) {
                return $item->grade;
            }
        }

        return 'F';
    }

    public function calculateGpa($gpa)
    {
        if ($gpa >= 5.00) {
            return 5.00;
        }

        return $gpa;
    }
}
