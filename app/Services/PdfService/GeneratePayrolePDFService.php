<?php

namespace App\Services\PdfService;

use App\Models\payrole;
use Illuminate\Http\Request;

class GeneratePayrolePDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        $school = $this->resolveSchool($schoolUsername);

        if (!$school) {
            return back()->with('error', 'School not found.');
        }

        $query = payrole::query();
        $query->with('user');
        $query->where('school_username', $schoolUsername);

        if ($request->has('year') && $request->has('month')) {
            $year = $request->input('year');
            $month = $request->input('month');

            $query->whereYear('payrole_date', '=', $year)
                ->whereMonth('payrole_date', '=', $month);
        } else {
            return 'Year and month are required.';
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);
        $result = $query->get();

        $data = [
            'school' => $school,
            'result' => $result,
            'year' => $year,
            'month' => $month,
            'date' => date('m/d/Y')
        ];

        return $this->streamPdf('pdf.payrole_form', $data, 'payrole-form.pdf', 'a4', 'portrait');
    }
}