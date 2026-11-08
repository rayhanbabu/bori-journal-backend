<?php

namespace App\Jobs;

use App\Models\Employeeroster;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RosterSingleGroupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $shiftgroupId;
    public $employeeId;
    public $shiftId;
    public $executiveDate;
    public $updatedBy;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(
        $schoolUsername,
        $shiftgroupId,
        $employeeId,
        $shiftId,
        $executiveDate,
        $updatedBy
    ) {
        $this->schoolUsername = $schoolUsername;
        $this->shiftgroupId = $shiftgroupId;
        $this->employeeId = $employeeId;
        $this->shiftId = $shiftId;
        $this->executiveDate = $executiveDate;
        $this->updatedBy = $updatedBy;
        $this->afterCommit();
    }

    public function handle()
    {
        $updated = Employeeroster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('employee_id', $this->employeeId)
            ->where('date', '>=', $this->executiveDate)
            ->where('is_weekend', 0)
            ->whereNotNull('shift_id')
            ->where('shift_id', '!=', $this->shiftId)
            ->update([
                'shift_id' => $this->shiftId,
                'updated_by' => $this->updatedBy,
            ]);

        Log::info('Roster single group employee synced', [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'employee_id' => $this->employeeId,
            'shift_id' => $this->shiftId,
            'executive_date' => $this->executiveDate,
            'employeerosters_updated' => $updated,
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::error('RosterSingleGroupJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'employee_id' => $this->employeeId,
            'shift_id' => $this->shiftId,
            'executive_date' => $this->executiveDate,
            'exception' => $exception->getMessage(),
        ]);
    }
}
