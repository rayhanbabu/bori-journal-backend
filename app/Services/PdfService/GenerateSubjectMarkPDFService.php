<?php

namespace App\Services\PdfService;

use App\Models\Mark;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;

class GenerateSubjectMarkPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        try {
            $school = School::with('user:id,profile_picture')->where('school_username', $schoolUsername)->first();

            $query = Mark::query();
            $query->join('enrolls', 'marks.enroll_id', '=', 'enrolls.id');
            $query->with([
                'student', 'subject.combined_subject',
                'enroll.sessionyear:id,sessionyear_name',
                'enroll.programyear:id,programyear_name',
                'enroll.level:id,level_name',
                'enroll.faculty:id,faculty_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name',
                'exam:id,exam_name'
            ]);

            $query->where('marks.school_username', $schoolUsername);
           
            $query->where('enrolls.enroll_status', 1);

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
            $userNames = User::whereIn('id', $result->pluck('final_submited_by'))->pluck('name', 'id');
            $result->transform(function ($item) use ($userNames) {
                $item->final_submited_by_name = $userNames[$item->final_submited_by] ?? null;
                return $item;
            });

            $data = [
                'school' => $school,
                'result' => $result,
                'from_date' => $request->from_date ?? null,
                'to_date' => $request->to_date ?? null,
                'date' => date('m/d/Y')
            ];

            return $this->streamPdf('pdf.subject_mark_pdf', $data, 'marksheet.pdf', 'a4', 'portrait');
        } catch (\Exception $e) {
            return 'At least one subject final Submission is not available for this exam. Please check the final submission status' . $e->getMessage();
        }
    }
}