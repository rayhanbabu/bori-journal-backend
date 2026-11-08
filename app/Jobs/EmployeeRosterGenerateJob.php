<?php

namespace App\Jobs;

use App\Models\Employee;
use App\Models\Employeeroster;
use App\Models\Roster;
use App\Models\Shiftgroup;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EmployeeRosterGenerateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $employeeId;
    public $shiftgroupId;
    public $fromDate;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(
        $schoolUsername,
        $employeeId,
        $shiftgroupId,
        $fromDate = null
    ) {
        $this->schoolUsername = $schoolUsername;
        $this->employeeId = $employeeId;
        $this->shiftgroupId = $shiftgroupId;
        $this->fromDate = $fromDate ?: now()->toDateString();
        $this->afterCommit();
    }

    public function handle()
    {
        $employee = Employee::query()
            ->where('school_username', $this->schoolUsername)
            ->find($this->employeeId);

        if (!$employee || !(int) $employee->shiftgroup_id) {
            return;
        }

        $shiftgroup = Shiftgroup::query()->find($this->shiftgroupId);
        $createdBy = $employee->created_by ?: ($shiftgroup?->created_by);

        if (!$createdBy) {
            Log::warning('EmployeeRosterGenerateJob skipped: missing created_by', [
                'employee_id' => $this->employeeId,
                'shiftgroup_id' => $this->shiftgroupId,
            ]);
            return;
        }

        $existingDates = Employeeroster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('employee_id', $this->employeeId)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('date', '>=', $this->fromDate)
            ->pluck('date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->all();

        $existingLookup = array_flip($existingDates);

        $rosters = Roster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('date', '>=', $this->fromDate)
            ->orderBy('date')
            ->get();

        $rows = [];
        $now = now();

        foreach ($rosters as $roster) {
            $dateString = Carbon::parse($roster->date)->toDateString();

            if (isset($existingLookup[$dateString])) {
                continue;
            }

            $rows[] = [
                'school_username' => $this->schoolUsername,
                'date' => $dateString,
                'employee_id' => $this->employeeId,
                'shiftgroup_id' => $roster->shiftgroup_id,
                'shift_id' => $roster->shift_id,
                'roster_id' => $roster->id,
                'is_weekend' => (int) $roster->is_weekend,
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            foreach (array_chunk($rows, 100) as $chunk) {
                Employeeroster::insert($chunk);
            }
        }

        Log::info('Employee roster generate completed', [
            'school_username' => $this->schoolUsername,
            'employee_id' => $this->employeeId,
            'shiftgroup_id' => $this->shiftgroupId,
            'created' => count($rows),
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::error('EmployeeRosterGenerateJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'employee_id' => $this->employeeId,
            'shiftgroup_id' => $this->shiftgroupId,
            'exception' => $exception->getMessage(),
        ]);
    }
}
