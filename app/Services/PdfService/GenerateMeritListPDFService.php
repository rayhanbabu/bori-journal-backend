<?php

namespace App\Services\PdfService;

use App\Models\Finalresult;
use App\Models\School;
use Illuminate\Http\Request;

class GenerateMeritListPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        $school = $this->resolveSchool($schoolUsername);

        if (!$school) {
            return back()->with('error', 'School not found.');
        }

        $filters = [
            'sessionyear_id' => $request->input('sessionyear_id'),
            'programyear_id' => $request->input('programyear_id'),
            'level_id' => $request->input('level_id'),
            'faculty_id' => $request->input('faculty_id'),
            'department_id' => $request->input('department_id'),
            'section_id' => $request->input('section_id'),
        ];

        $examId = $request->exam_id;

        $query = Finalresult::query();
        $query->where('finalresults.school_username', $schoolUsername)
            ->where('finalresults.exam_id', $examId)
            ->join('enrolls as enroll', 'finalresults.enroll_id', '=', 'enroll.id')
            ->with([
                'enroll', 'exam',
                'enroll.student:id,english_name',
                'enroll.sessionyear:id,sessionyear_name',
                'enroll.programyear:id,programyear_name',
                'enroll.level:id,level_name',
                'enroll.faculty:id,faculty_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name,shift_name',
            ])
            ->where(function ($q) use ($filters) {
                foreach ($filters as $column => $value) {
                    if (!is_null($value)) {
                        $q->where("enroll.$column", $value);
                    }
                }
            });
            //

        $sortField = $request->get('sortField', 'roll');
        $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortField === 'roll') {
            // Natural-style sorting for roll strings:
            // numeric rolls start at 1, 2, 3... (roll 0 goes last);
            // non-numeric rolls (e.g. P-01) come after numeric rolls.

            $query->orderBy('enroll.section_id', 'asc');

            $query->orderByRaw("
                CASE
                    WHEN roll REGEXP '^[0-9]+$' AND CAST(roll AS UNSIGNED) = 0 THEN 2
                    WHEN roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END {$sortDirection},
                CASE
                    WHEN roll REGEXP '^[0-9]+$' AND CAST(roll AS UNSIGNED) > 0 THEN CAST(roll AS UNSIGNED)
                    ELSE NULL
                END {$sortDirection},
                roll {$sortDirection}
            ");
        } else {
            // Keep all rows, but push 0/null last so order starts 1, 2, 3...
            $allowedSortFields = [
                'merit_position',
                'class_merit_position',
                'gpa',
                'calculation_total_mark',
                'total_mark',
            ];

            if (!in_array($sortField, $allowedSortFields, true)) {
                $sortField = 'merit_position';
            }

            $query->orderByRaw("CASE WHEN {$sortField} = 0 OR {$sortField} IS NULL THEN 1 ELSE 0 END ASC")
                ->orderBy($sortField, $sortDirection);
        }

        $result = $query->get();

        $data = [
            'school' => $school,
            'result' => $result,
            'date' => date('m/d/Y')
        ];

        return $this->streamPdf('pdf.merit-list', $data, 'Merit-List.pdf', 'a4', 'portrait');
    }
}