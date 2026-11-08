<?php

namespace App\Console\Commands;

use App\Jobs\EmployeeRosterGenerateJob;
use App\Models\Employee;
use App\Models\Roster;
use App\Models\School;
use App\Models\Shift;
use App\Models\Shiftgroup;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RosterGenerate extends Command
{
    protected $signature = 'roster:generate';

    protected $description = 'Ensure shiftgroup roster coverage (~6 months) and queue employee roster generate jobs';

    public function handle()
    {
        $coverageEnd = now()->startOfDay()->addMonths(6);
        $this->info('Coverage target date: ' . $coverageEnd->toDateString());

        $schools = School::query()
            ->where('attendance_employee_cornjob_status', 'CornJob')
            ->get(['school_username']);

        if ($schools->isEmpty()) {
            $this->warn('No active schools found.');
            return self::SUCCESS;
        }

        $this->info('Active employee schools found: ' . $schools->count());

        $rostersCreated = 0;
        $jobsQueued = 0;

        foreach ($schools as $school) {
            $schoolUsername = $school->school_username;
            $this->info("Generating roster for school: {$schoolUsername}");

            $shiftgroups = Shiftgroup::query()
                ->where('school_username', $schoolUsername)
                ->where('shiftgroup_status', 1)
                ->get();

            if ($shiftgroups->isEmpty()) {
                $this->line("[{$schoolUsername}] No active shift groups.");
                continue;
            }

            $defaultShiftId = Shift::query()
                ->where('school_username', $schoolUsername)
                ->orderBy('id')
                ->value('id');

            foreach ($shiftgroups as $shiftgroup) {
                $maxDate = Roster::query()
                    ->where('school_username', $schoolUsername)
                    ->where('shiftgroup_id', $shiftgroup->id)
                    ->max('date');

                $needsExtension = !$maxDate || Carbon::parse($maxDate)->lt($coverageEnd);

                if ($needsExtension) {
                    $createFrom = $maxDate
                        ? Carbon::parse($maxDate)->addDay()->startOfDay()
                        : now()->startOfDay();
                    $createTo = $createFrom->copy()->addMonths(2)->subDay()->startOfDay();

                    $created = $this->createRostersForRange(
                        $schoolUsername,
                        $shiftgroup,
                        $defaultShiftId,
                        $createFrom,
                        $createTo
                    );

                    $rostersCreated += $created;
                    $this->line("[{$schoolUsername}][{$shiftgroup->shiftgroup_name}] created {$created} roster day(s) ({$createFrom->toDateString()} to {$createTo->toDateString()}).");
                } else {
                    $this->line("[{$schoolUsername}][{$shiftgroup->shiftgroup_name}] roster coverage OK until {$maxDate}.");
                }

                $employeeIds = Employee::query()
                    ->where('school_username', $schoolUsername)
                    ->where('shiftgroup_id', $shiftgroup->id)
                    ->pluck('id');

                foreach ($employeeIds as $employeeId) {
                    EmployeeRosterGenerateJob::dispatch(
                        $schoolUsername,
                        (int) $employeeId,
                        (int) $shiftgroup->id,
                        now()->toDateString()
                    );
                    $jobsQueued++;
                }

                $this->line("[{$schoolUsername}][{$shiftgroup->shiftgroup_name}] queued {$employeeIds->count()} employee roster job(s).");
            }
        }

        $this->info("Done. Rosters created: {$rostersCreated}. Employee jobs queued: {$jobsQueued}");

        return self::SUCCESS;
    }

    private function createRostersForRange(
        string $schoolUsername,
        Shiftgroup $shiftgroup,
        $defaultShiftId,
        Carbon $startDate,
        Carbon $endDate
    ): int {
        if ($startDate->gt($endDate)) {
            return 0;
        }

        $weekendDays = $shiftgroup->weekend ?? [];

        $existingDates = Roster::query()
            ->where('school_username', $schoolUsername)
            ->where('shiftgroup_id', $shiftgroup->id)
            ->where('date', '>=', $startDate->toDateString())
            ->where('date', '<=', $endDate->toDateString())
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->all();
        $existingLookup = array_flip($existingDates);

        $rows = [];
        $now = now();
        $cursor = $startDate->copy();
        $createdBy = $shiftgroup->created_by;

        while ($cursor->lte($endDate)) {
            $dateString = $cursor->toDateString();

            if (!isset($existingLookup[$dateString])) {
                $dayName = $cursor->format('l');
                $isWeekend = in_array($dayName, $weekendDays, true);

                $rows[] = [
                    'school_username' => $schoolUsername,
                    'date' => $dateString,
                    'shift_id' => $isWeekend ? null : $defaultShiftId,
                    'shiftgroup_id' => $shiftgroup->id,
                    'is_weekend' => $isWeekend,
                    'created_by' => $createdBy,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $cursor->addDay();
        }

        if (!empty($rows)) {
            foreach (array_chunk($rows, 100) as $chunk) {
                Roster::insert($chunk);
            }
        }

        return count($rows);
    }
}
