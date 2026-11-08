<?php

namespace App\Services\PdfService;

use App\Models\Enroll;
use App\Models\Exam;
use Illuminate\Http\Request;

class GenerateInputFormPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        $school = $this->resolveSchool($schoolUsername);

        if (!$school) {
            return back()->with('error', 'School not found.');
        }

        $parts = explode('-', $request->finalresult_group);

        if (count($parts) < 7) {
            return back()->with('error', 'Invalid finalresult_group format.');
        }

        [$sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id, $section_id, $exam_id] = $parts;

        $query = Enroll::query()
            ->where('school_username', $schoolUsername)
            ->where('sessionyear_id', $sessionyear_id)
            ->where('programyear_id', $programyear_id)
            ->where('level_id', $level_id)
            ->where('faculty_id', $faculty_id)
            ->where('department_id', $department_id)
            ->where('section_id', $section_id)
            ->where('enroll_status', 1)
            ->with([
                'student',
                'sessionyear:id,sessionyear_name,exam_year',
                'programyear:id,programyear_name',
                'level:id,level_name',
                'faculty:id,faculty_name',
                'department:id,department_name',
                'section:id,section_name',
            ]);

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

        $exam = Exam::find($exam_id);

        if (!$exam) {
            return back()->with('error', 'Exam not found.');
        }

        $data = [
            'school' => $school,
            'result' => $result,
            'exam' => $exam,
            'part' => $parts,
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.input-form', $data, 'Input-form.pdf', 'a4', 'portrait');
    }
}