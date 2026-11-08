<?php

namespace App\Services\PdfService;

use App\Models\Attendance;
use App\Models\Enroll;
use App\Models\School;
use Illuminate\Http\Request;

class GenerateAttendancePDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        try {
            $school = $this->resolveSchool($schoolUsername);

            $parts = explode('-', $request->attendance_group);
            $fromDate = $request->from_date;
            $toDate = $request->to_date;

            $sessionyear_id = $parts[0] ?? null;
            $programyear_id = $parts[1] ?? null;
            $level_id = $parts[2] ?? null;
            $faculty_id = $parts[3] ?? null;
            $department_id = $parts[4] ?? null;
            $section_id = $parts[5] ?? null;
            $subject_id = $parts[6] ?? null;

            $enroll = Enroll::query()
                ->with([
                    'student:id,english_name',
                    'sessionyear:id,sessionyear_name',
                    'programyear:id,programyear_name',
                    'level:id,level_name',
                    'faculty:id,faculty_name',
                    'department:id,department_name',
                    'section:id,section_name',
                ])
                ->where('school_username', $schoolUsername)
                ->where('sessionyear_id', $sessionyear_id)
                ->where('programyear_id', $programyear_id)
                ->where('level_id', $level_id)
                ->where('faculty_id', $faculty_id)
                ->where('department_id', $department_id)
                ->where('section_id', $section_id)
                ->orderByRaw("
                    CASE
                        WHEN roll REGEXP '^[0-9]+$' THEN 0
                        ELSE 1
                    END asc,
                    CASE
                        WHEN roll REGEXP '^[0-9]+$' THEN CAST(roll AS UNSIGNED)
                        ELSE NULL
                    END asc,
                    roll asc
                ")
                ->get();

            foreach ($enroll as $item) {
                $item->attendance = $this->attendanceFunction(
                    $schoolUsername,
                    $item->id,
                    $sessionyear_id,
                    $programyear_id,
                    $level_id,
                    $faculty_id,
                    $department_id,
                    $section_id,
                    $subject_id,
                    $fromDate,
                    $toDate
                );
            }

            $data = [
                'school' => $school,
                'result' => $enroll,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'date' => date('m/d/Y'),
            ];

            return $this->streamPdf('pdf.attendance', $data, 'attendance.pdf', 'a4', 'landscape');
        } catch (\Exception $e) {
            return 'At least one subject final submission is not available for this exam. Please check the final submission status. ' . $e->getMessage();
        }
    }

    private function attendanceFunction(
        $schoolUsername,
        $enrollId,
        $sessionyearId,
        $programyearId,
        $levelId,
        $facultyId,
        $departmentId,
        $sectionId,
        $subjectId,
        $fromDate,
        $toDate
    ) {
        $query = Attendance::query()
            ->with(['classdate.subject'])
            ->where('school_username', $schoolUsername)
            ->whereHas('enroll', function ($q) use ($enrollId, $sessionyearId, $programyearId, $levelId, $facultyId, $departmentId, $sectionId) {
                $q->where('id', $enrollId)
                    ->where('sessionyear_id', $sessionyearId)
                    ->where('programyear_id', $programyearId)
                    ->where('level_id', $levelId)
                    ->where('faculty_id', $facultyId)
                    ->where('department_id', $departmentId)
                    ->where('section_id', $sectionId);
            });

        if ($subjectId) {
            $query->whereHas('classdate', function ($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            });
        }

        if ($fromDate && $toDate) {
            $query->whereHas('classdate', function ($q) use ($fromDate, $toDate) {
                $q->whereBetween('date', [$fromDate, $toDate]);
            });
        }

        return $query->get();
    }
}