<?php

namespace App\Jobs;

use App\Models\Employeeroster;
use App\Models\Roster;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncShiftgroupWeekendJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $shiftgroupId;
    public $weekendDays;

    public $tries = 3;
    public $backoff = 10;

    public function __construct($schoolUsername, $shiftgroupId, array $weekendDays)
    {
        $this->schoolUsername = $schoolUsername;
        $this->shiftgroupId = $shiftgroupId;
        $this->weekendDays = $weekendDays;
        $this->afterCommit();
    }

    public function handle()
    {
        $today = now()->toDateString();

        $dates = Roster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('date', '>=', $today)
            ->distinct()
            ->pluck('date');

        if ($dates->isEmpty()) {
            return;
        }

        $weekendDates = [];
        $weekdayDates = [];

        foreach ($dates as $date) {
            $dateString = Carbon::parse($date)->toDateString();
            $dayName = Carbon::parse($date)->format('l');

            if (in_array($dayName, $this->weekendDays, true)) {
                $weekendDates[] = $dateString;
            } else {
                $weekdayDates[] = $dateString;
            }
        }

        $currentShiftId = $this->resolveCurrentShiftId($today);

        $this->bulkUpdateIsWeekend(Roster::class, $weekendDates, $weekdayDates, $currentShiftId);
        $this->bulkUpdateIsWeekend(Employeeroster::class, $weekendDates, $weekdayDates, $currentShiftId);

        Log::info('Shiftgroup weekend flags synced', [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'current_shift_id' => $currentShiftId,
            'weekend_dates' => count($weekendDates),
            'weekday_dates' => count($weekdayDates),
        ]);
    }

    protected function resolveCurrentShiftId(string $today): ?int
    {
        $currentShiftId = Roster::query()
            ->where('school_username', $this->schoolUsername)
            ->where('shiftgroup_id', $this->shiftgroupId)
            ->where('date', '>=', $today)
            ->where('is_weekend', 0)
            ->whereNotNull('shift_id')
            ->orderBy('date')
            ->value('shift_id');

        if ($currentShiftId) {
            return (int) $currentShiftId;
        }

        $fallbackShiftId = Shift::query()
            ->where('school_username', $this->schoolUsername)
            ->orderBy('id')
            ->value('id');

        return $fallbackShiftId ? (int) $fallbackShiftId : null;
    }

    protected function bulkUpdateIsWeekend(
        string $modelClass,
        array $weekendDates,
        array $weekdayDates,
        ?int $currentShiftId
    ): void {
        if (!empty($weekendDates)) {
            $modelClass::query()
                ->where('school_username', $this->schoolUsername)
                ->where('shiftgroup_id', $this->shiftgroupId)
                ->whereIn('date', $weekendDates)
                ->update([
                    'is_weekend' => 1,
                    'shift_id' => null,
                ]);
        }

        if (!empty($weekdayDates)) {
            $modelClass::query()
                ->where('school_username', $this->schoolUsername)
                ->where('shiftgroup_id', $this->shiftgroupId)
                ->whereIn('date', $weekdayDates)
                ->update(['is_weekend' => 0, 'shift_id' => $currentShiftId]);

        }
    }

    public function failed(\Throwable $exception)
    {
        Log::error('SyncShiftgroupWeekendJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'shiftgroup_id' => $this->shiftgroupId,
            'weekend_days' => $this->weekendDays,
            'exception' => $exception->getMessage(),
        ]);
    }
}