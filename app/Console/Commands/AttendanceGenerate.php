<?php

namespace App\Console\Commands;

use App\Jobs\AttendanceJob;
use App\Models\School;
use App\Models\Studentshift;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AttendanceGenerate extends Command
{
    protected $signature = 'attendance:generate';

    protected $description = 'Generate student and employee attendance rows for active schools';

    public function handle()
    {
        $attendanceDate = Carbon::today()->format('Y-m-d');

        $this->info("Generating student attendance for date: {$attendanceDate}");

        $schools = School::query()
            ->where('attendance_cornjob_status', 'CornJob')
            ->get(['school_username']);

        
        $employeeschools = School::query()
            ->where('attendance_employee_cornjob_status', 'CornJob')
            ->get(['school_username']);

        $this->info('Active student schools found: ' . $schools->count());
        $this->info('Active employee schools found: ' . $employeeschools->count());

        $queued = 0;

        foreach ($schools as $school) {
            $schoolUsername = $school->school_username;

            $studentShifts = Studentshift::query()
                ->where('school_username', $schoolUsername)
                ->where('studentshift_status', 1)
                ->where('effective_from_date', '<=', $attendanceDate)
                ->where(function ($query) use ($attendanceDate) {
                    $query->whereNull('effective_to_date')
                        ->orWhere('effective_to_date', '>=', $attendanceDate);
                })
                ->get();

            if ($studentShifts->isEmpty()) {
                $this->line("[{$schoolUsername}] No active student shifts.");
                continue;
            }

            foreach ($studentShifts as $studentShift) {
                AttendanceJob::dispatch($schoolUsername, $studentShift->id, $attendanceDate);
                $queued++;
            }

            $this->line("[{$schoolUsername}] queued {$studentShifts->count()} student shift job(s).");
        }

        foreach ($employeeschools as $school) {
            $schoolUsername = $school->school_username;

            AttendanceJob::dispatch($schoolUsername, null, $attendanceDate);
            $queued++;

            $this->line("[{$schoolUsername}] queued employee attendance job.");
        }

        $this->info("Done. Jobs queued: {$queued}");

        return self::SUCCESS;
    }
}
