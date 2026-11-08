<?php

namespace App\Services\PdfService;

use App\Models\Combinedresult;
use App\Models\School;
use Illuminate\Http\Request;

class GenerateCombinedMeritListPDFService extends PdfServiceBase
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

        $query = Combinedresult::query();
        $query->where('combinedresults.school_username', $schoolUsername)
            ->join('enrolls as enroll', 'combinedresults.enroll_id', '=', 'enroll.id')
            ->with([
                'enroll',
                'enroll.student:id,english_name',
                'enroll.sessionyear:id,sessionyear_name,exam_year',
                'enroll.programyear:id,programyear_name',
                'enroll.level:id,level_name',
                'enroll.faculty:id,faculty_name',
                'enroll.department:id,department_name',
                'enroll.section:id,section_name,shift_name',
            ])
            ->where('enroll.enroll_status', 1)
            ->where(function ($q) use ($filters) {
                foreach ($filters as $column => $value) {
                    if (!is_null($value)) {
                        $q->where("enroll.$column", $value);
                    }
                }
            })
            ->select('combinedresults.*');

        $sortField = $request->get('sortField', 'roll');
        $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';

        if ($sortField === 'roll') {
            $query->orderBy('enroll.section_id', 'asc');

            $query->orderByRaw("
                CASE
                    WHEN enroll.roll REGEXP '^[0-9]+$' AND CAST(enroll.roll AS UNSIGNED) = 0 THEN 2
                    WHEN enroll.roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END {$sortDirection},
                CASE
                    WHEN enroll.roll REGEXP '^[0-9]+$' AND CAST(enroll.roll AS UNSIGNED) > 0 THEN CAST(enroll.roll AS UNSIGNED)
                    ELSE NULL
                END {$sortDirection},
                enroll.roll {$sortDirection}
            ");
        } else {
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

            $query->orderByRaw("CASE WHEN combinedresults.{$sortField} = 0 OR combinedresults.{$sortField} IS NULL THEN 1 ELSE 0 END ASC")
                ->orderBy('combinedresults.'.$sortField, $sortDirection);
        }

        $result = $query->get();

        $data = [
            'school' => $school,
            'result' => $result,
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.combined-merit-list', $data, 'Combined-Merit-List.pdf', 'a4', 'portrait');
    }
}
