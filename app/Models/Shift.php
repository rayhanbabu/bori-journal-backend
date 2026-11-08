<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'shift_status' => 'integer',
        'working_minutes' => 'integer',
        'break_minuties' => 'integer',
        'is_night_shift' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public static function timeToMinutes(?string $time): ?int
    {
        if (!$time) {
            return null;
        }

        [$hour, $minute] = array_map('intval', explode(':', $time));

        return ($hour * 60) + $minute;
    }

    public static function minutesBetween(?string $start, ?string $end, bool $isNightShift = false): int
    {
        $startMinutes = self::timeToMinutes($start);
        $endMinutes = self::timeToMinutes($end);

        if ($startMinutes === null || $endMinutes === null) {
            return 0;
        }

        if ($isNightShift || $endMinutes < $startMinutes) {
            $endMinutes += 24 * 60;
        }

        return max(0, $endMinutes - $startMinutes);
    }

    public static function calculateBreakMinutes(?string $breakStart, ?string $breakEnd, bool $isNightShift = false): int
    {
        return self::minutesBetween($breakStart, $breakEnd, $isNightShift);
    }

    public static function calculateWorkingMinutes(
        string $startTime,
        string $endTime,
        ?string $breakStart = null,
        ?string $breakEnd = null,
        bool $isNightShift = false
    ): int {
        $shiftMinutes = self::minutesBetween($startTime, $endTime, $isNightShift);
        $breakMinutes = self::calculateBreakMinutes($breakStart, $breakEnd, $isNightShift);

        return max(0, $shiftMinutes - $breakMinutes);
    }

    public static function calculateLateMinutes(?string $firstIn, ?string $lateAfter, ?string $startTime = null): int
    {
        $threshold = $lateAfter ?: $startTime;

        if (!$firstIn || !$threshold) {
            return 0;
        }

        $firstInMinutes = self::timeToMinutes($firstIn);
        $thresholdMinutes = self::timeToMinutes($threshold);

        if ($firstInMinutes === null || $thresholdMinutes === null) {
            return 0;
        }

        return max(0, $firstInMinutes - $thresholdMinutes);
    }

    public static function calculateEarlyExitMinutes(?string $lastOut, ?string $earlyLeaveBefore, ?string $endTime = null): int
    {
        $threshold = $earlyLeaveBefore ?: $endTime;

        if (!$lastOut || !$threshold) {
            return 0;
        }

        $lastOutMinutes = self::timeToMinutes($lastOut);
        $thresholdMinutes = self::timeToMinutes($threshold);

        if ($lastOutMinutes === null || $thresholdMinutes === null) {
            return 0;
        }

        return max(0, $thresholdMinutes - $lastOutMinutes);
    }

    public static function calculateOvertimeMinutes(?string $lastOut, ?string $endTime, bool $isNightShift = false): int
    {
        if (!$lastOut || !$endTime) {
            return 0;
        }

        $lastOutMinutes = self::timeToMinutes($lastOut);
        $endMinutes = self::timeToMinutes($endTime);

        if ($lastOutMinutes === null || $endMinutes === null) {
            return 0;
        }

        if ($isNightShift && $lastOutMinutes < $endMinutes) {
            $lastOutMinutes += 24 * 60;
        }

        return max(0, $lastOutMinutes - $endMinutes);
    }
}
