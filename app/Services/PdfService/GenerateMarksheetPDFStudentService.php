<?php

namespace App\Services\PdfService;

use Illuminate\Http\Request;

class GenerateMarksheetPDFStudentService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        $validator = validator($request->all(), [
            'exam_id' => 'required',
            'sessionyear_id' => 'required',
            'programyear_id' => 'required',
            'level_id' => 'required',
            'faculty_id' => 'required',
            'department_id' => 'required',
            'section_id' => 'required',
            'student_id' => 'required|exists:students,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        return app(GenerateMarksheetPDFService::class)->handle($request, $schoolUsername);
    }
}