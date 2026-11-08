<?php

namespace App\Jobs;

use App\Models\Employeeroster;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EmployeeSingleRosterJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $shiftgroupId;
    public $employeeId;
    public $shiftId;
    public $isWeekend;
    public $startDate;
    public $endDate;
    public $updatedBy;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(
        $schoolUsername,
        $shiftgroupId,
        $employeeId,
        $shiftId,
        $isWeekend,
        $startDate,
        $endDate,
        $updatedBy
    ) {
        $this->schoolUsername = $schoolUsername;
        $this->shiftgroupId = $shiftgroupId;
        $this->employeeId = $employeeId;
        $this->shiftId = $shiftId;
        $this->isWeekend = (int) $isWeekend;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->updatedBy = $updatedBy;
        $this->afterCommit();
    }

    public function handle()
    {
        $query = Employeeroster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('employee_id', $this->employeeId)
            ->where('date', '>=', $this->startDate)
            ->where('date', '<=', $this->endDate);

        if ($this->isWeekend === 1) {
            $query->where(function ($q) {
                $q->where('is_weekend', '!=', 1)
                    ->orWhereNotNull('shift_id');
            });
        } else {
            $query->where(function ($q) {
                $q->where('is_weekend', '!=', 0)
                    ->orWhereNull('shift_id')
                    ->orWhere('shift_id', '!=', $this->shiftId);
            });
        }

        $updated = $query->update([
            'shift_id' => $this->shiftId,
            'is_weekend' => $this->isWeekend,
            'updated_by' => $this->updatedBy,
        ]);

        Log::info('Employee single roster synced', [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'employee_id' => $this->employeeId,
            'shift_id' => $this->shiftId,
            'is_weekend' => $this->isWeekend,
            'employeerosters_updated' => $updated,
        ]);
    }

    public function failed(\Throwable $exception)
    {
        Log::error('EmployeeSingleRosterJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'employee_id' => $this->employeeId,
            'exception' => $exception->getMessage(),
        ]);
    }
}
