<?php

namespace App\Jobs;

use App\Models\Employeeroster;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RosterRotationEmployeeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $shiftgroupId;
    public $employeeId;
    public $datePatternMap;
    public $updatedBy;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(
        $schoolUsername,
        $shiftgroupId,
        $employeeId,
        array $datePatternMap,
        $updatedBy
    ) {
        $this->schoolUsername = $schoolUsername;
        $this->shiftgroupId = $shiftgroupId;
        $this->employeeId = $employeeId;
        $this->datePatternMap = $datePatternMap;
        $this->updatedBy = $updatedBy;
        $this->afterCommit();
    }

    public function handle()
    {
        $targetDates = array_keys($this->datePatternMap);
        $updated = 0;

        $employeeRosters = Employeeroster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('employee_id', $this->employeeId)
            ->whereIn('date', $targetDates)
            ->get();

        foreach ($employeeRosters as $employeeRoster) {
            $dateString = Carbon::parse($employeeRoster->date)->toDateString();
            $slot = $this->datePatternMap[$dateString] ?? null;

            if ($slot === null) {
                continue;
            }

            $needsUpdate = (int) $employeeRoster->is_weekend !== (int) $slot['is_weekend']
                || (int) ($employeeRoster->shift_id ?? 0) !== (int) ($slot['shift_id'] ?? 0)
                || ($employeeRoster->shift_id === null) !== ($slot['shift_id'] === null);

            if (!$needsUpdate) {
                continue;
            }

            $employeeRoster->shift_id = $slot['shift_id'];
            $employeeRoster->is_weekend = $slot['is_weekend'];
            $employeeRoster->updated_by = $this->updatedBy;
            $employeeRoster->save();
            $updated++;
        }

        Log::info('Roster rotation employee synced', [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'employee_id' => $this->employeeId,
            'employeerosters_updated' => $updated,
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::error('RosterRotationEmployeeJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'employee_id' => $this->employeeId,
            'exception' => $exception->getMessage(),
        ]);
    }
}
