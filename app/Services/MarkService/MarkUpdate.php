<?php
namespace App\Services\MarkService;


use App\Models\Mark;
use App\Models\Markinfo;
use App\Models\Finalresult;
use Illuminate\Support\Facades\DB;

class MarkUpdate
{
    public function handle($request, $school_username)
    {
        $user_auth = user();

        // Validate input
        $validator = validator($request->all(), [
            'id'           => 'required|integer|exists:marks,id',
            'absent_class' => 'nullable|numeric|required_without_all:field_mark,field_name',
            'field_mark'   => 'nullable|numeric|required_without:absent_class|required_with:field_name',
            'field_name'   => 'nullable|string|required_without:absent_class|required_with:field_mark',
            'convert_field_mark' => 'nullable|numeric|required_with:convert_field_name',
            'convert_field_name' => 'nullable|string|required_with:convert_field_mark',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Find mark record
        $mark = Mark::with(['subject', 'enroll'])->find($request->id);
        if (!$mark) {
            return response()->json([
                'message' => 'Mark not found',
            ], 400);
        }

        if ($mark->final_submit_status > 0) {
            return response()->json([
                'message' => 'Final submission is already done. You cannot input marks.',
            ], 400);
        }

        if ($request->filled('absent_class')) {
            if ($mark->subject->subject_category != "Attendance") {
                return response()->json([
                    'message' => 'Attendance subject is required to update absent class.',
                ], 400);
            }

            $finalresult = Finalresult::where('school_username', $school_username)
                ->where('enroll_id', $mark->enroll_id)
                ->where('exam_id', $mark->exam_id)
                ->first();

            if (!$finalresult || empty($finalresult->total_class)) {
                return response()->json([
                    'message' => 'Total Class is not setup. Please setup Total Class.',
                ], 400);
            }

            $field_value = round((($finalresult->total_class - $request->absent_class) / $finalresult->total_class) * 100, 0);
            $maxLimit = $mark->subject->input_number4;

            if ($field_value > $maxLimit) {
                return response()->json([
                    'message' => 'Percent Class cannot exceed '.$maxLimit,
                ], 400);
            }
        } else {
            if ($mark->subject->subject_category == "Attendance") {
                return response()->json([
                    'message' => 'Attendance subject is not allowed to update marks.',
                ], 400);
            }

            $allowedFields = ['level1_mark', 'level2_mark', 'level3_mark',
                'level4_mark', 'level5_mark'];
            if (!in_array($request->field_name, $allowedFields)) {
                return response()->json([
                    'message' => 'Invalid field name',
                ], 400);
            }

            $limitMap = [
                'level1_mark' => $mark->subject->input_number1,
                'level2_mark' => $mark->subject->input_number2,
                'level3_mark' => $mark->subject->input_number3,
                'level4_mark' => $mark->subject->input_number4,
                'level5_mark' => $mark->subject->input_number5,
            ];

            $fieldName   = $request->field_name;
            $fieldValue  = (float) $request->field_mark;
            $maxLimit    = (float) $limitMap[$fieldName];

            if ($fieldValue > $maxLimit) {
                return response()->json([
                    'message' => ucfirst(str_replace('_', ' ', $fieldName)) . " cannot exceed {$maxLimit}",
                    'mark'    => $fieldValue,
                ], 400);
            }
        }

        $allowedConvertFields = [
            'convert_level1_mark',
            'convert_level2_mark',
            'convert_level3_mark',
            'convert_level4_mark',
            'convert_level5_mark',
        ];

        if ($request->filled('convert_field_name') || $request->filled('convert_field_mark')) {
            if (!in_array($request->convert_field_name, $allowedConvertFields, true)) {
                return response()->json([
                    'message' => 'Invalid convert field name',
                ], 400);
            }
        }

        DB::beginTransaction();
        try {
            if ($request->filled('absent_class')) {
                $finalresult->absent_class = $request->absent_class;
                $finalresult->present_class = $finalresult->total_class - $request->absent_class;
                $finalresult->percent_class = round(($finalresult->present_class / $finalresult->total_class) * 100, 0);
                $finalresult->save();

                $mark->level4_mark = $finalresult->percent_class;
            } else {
                $mark->{$request->field_name} = (float) $request->field_mark;
            }

            if ($request->filled('convert_field_name')) {
                $mark->{$request->convert_field_name} = (float) $request->convert_field_mark;
            }

            // Fetch markinfo
            $markinfo = Markinfo::where([
                ['school_username', $school_username],
                ['sessionyear_id', $mark->enroll->sessionyear_id],
                ['programyear_id', $mark->enroll->programyear_id],
                ['level_id', $mark->enroll->level_id],
                ['faculty_id', $mark->enroll->faculty_id],
                ['department_id', $mark->enroll->department_id],
            ])->get();

            // Recalculate total
            $mark->sub_total = $mark->level1_mark + $mark->level2_mark + $mark->level3_mark + $mark->level4_mark + $mark->level5_mark;

            $combinedMark = null;
            if ($mark->subject->subject_type == "Combined") {
                $combined_subject = $mark->subject->combined_subject;
                if (!$combined_subject) {
                    throw new \Exception('Combined subject not found for this subject.');
                }

                $combinedMark = Mark::where('school_username', $school_username)
                    ->where('enroll_id', $mark->enroll_id)
                    ->where('exam_id', $mark->exam_id)
                    ->where('subject_id', $combined_subject->id)
                    ->first();

                if (!$combinedMark) {
                    throw new \Exception('Combined mark record not found.');
                }

                $mark->total = $mark->sub_total + $combinedMark->sub_total;
                $total_subject_mark = $mark->subject->total_number + $mark->subject->combined_subject->total_number;
                $level1_mark = $mark->level1_mark + $combinedMark->level1_mark;
                $level2_mark = $mark->level2_mark + $combinedMark->level2_mark;
                $level3_mark = $mark->level3_mark + $combinedMark->level3_mark;
                $level4_mark = $mark->level4_mark + $combinedMark->level4_mark;
                $level5_mark = $mark->level5_mark + $combinedMark->level5_mark;
            } else {
                $mark->total = $mark->sub_total;
                $total_subject_mark = $mark->subject->total_number;
                $level1_mark = $mark->level1_mark;
                $level2_mark = $mark->level2_mark;
                $level3_mark = $mark->level3_mark;
                $level4_mark = $mark->level4_mark;
                $level5_mark = $mark->level5_mark;
            }

            $levelMarks = [
                'level1_mark' => (float) $level1_mark,
                'level2_mark' => (float) $level2_mark,
                'level3_mark' => (float) $level3_mark,
                'level4_mark' => (float) $level4_mark,
                'level5_mark' => (float) $level5_mark,
            ];

            $passLevel1Mark = $this->resolveCombinedPassMark($level1_mark, $mark->subject->combined_pass_number1, $levelMarks);
            $passLevel2Mark = $this->resolveCombinedPassMark($level2_mark, $mark->subject->combined_pass_number2, $levelMarks);
            $passLevel3Mark = $this->resolveCombinedPassMark($level3_mark, $mark->subject->combined_pass_number3, $levelMarks);
            $passLevel4Mark = $this->resolveCombinedPassMark($level4_mark, $mark->subject->combined_pass_number4, $levelMarks);
            $passLevel5Mark = $this->resolveCombinedPassMark($level5_mark, $mark->subject->combined_pass_number5, $levelMarks);

            // Calculate GPA & Grade
            $mark->gpa = $this->calculateGpa(
                $passLevel1Mark, $mark->subject->pass_number1,
                $passLevel2Mark, $mark->subject->pass_number2,
                $passLevel3Mark, $mark->subject->pass_number3,
                $passLevel4Mark, $mark->subject->pass_number4,
                $passLevel5Mark, $mark->subject->pass_number5,
                $mark->total, $markinfo, $total_subject_mark
            );

            $mark->grade = $this->calculateGrade(
                $passLevel1Mark, $mark->subject->pass_number1,
                $passLevel2Mark, $mark->subject->pass_number2,
                $passLevel3Mark, $mark->subject->pass_number3,
                $passLevel4Mark, $mark->subject->pass_number4,
                $passLevel5Mark, $mark->subject->pass_number5,
                $mark->total, $markinfo, $total_subject_mark
            );

            if ($mark->enroll->additional_subject == $mark->subject_id) {
                $mark->additional_gpa = $this->AdditionalSubject($mark->gpa);
            }

            $mark->save();

            if ($mark->subject->subject_type == "Combined" && $combinedMark) {
                $combinedMark->update([
                    'total' => $mark->sub_total + $combinedMark->sub_total,
                    'gpa'   => $mark->gpa,
                    'grade' => $mark->grade,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
                'mark'    => $mark,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to update mark',
                'error'   => $e->getMessage(),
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

    public function calculateGpa($subc, $cfail, $subm, $mfail, $subp, $pfail, $subp4, $pfail4, $subp5, $pfail5, $total, $markinfo, $tmark)
    {
        if ($subc < $cfail || $subm < $mfail || $subp < $pfail || $subp4 < $pfail4 || $subp5 < $pfail5) {
            return 0;
        }

        foreach ($markinfo as $item) {
            $startMark = ($item->start * $tmark) / 100;
            $endMark   = ($item->end * $tmark) / 100;

            if ($total >= $startMark && $total < $endMark) {
                return $item->gpa;
            }
        }

        return 0;
    }

    public function calculateGrade($subc, $cfail, $subm, $mfail, $subp, $pfail, $subp4, $pfail4, $subp5, $pfail5, $total, $markinfo, $tmark)
    {
        if ($subc < $cfail || $subm < $mfail || $subp < $pfail || $subp4 < $pfail4 || $subp5 < $pfail5) {
            return "F";
        }

        foreach ($markinfo as $item) {
            $startMark = ($item->start * $tmark) / 100;
            $endMark   = ($item->end * $tmark) / 100;

            if ($total >= $startMark && $total < $endMark) {
                return $item->grade;
            }
        }

        return "F";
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
