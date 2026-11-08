<?php

namespace App\Services\Attendance\RosterService;

use App\Models\Roster;
use App\Models\Shiftgroup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use App\Models\School;

class RosterList
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'from_month' => 'nullable|date_format:Y-m',
            'to_month' => 'nullable|date_format:Y-m|after_or_equal:from_month',
            'shiftgroup_id' => 'nullable|integer|exists:shiftgroups,id',
            'shift_type' => 'nullable|in:Single,Multiple',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        } 


         $school = School::with('user:id,name,profile_picture,username')
          ->where('school_username', $school_username)
           ->select('id','user_id', 'english_name', 'short_address')->first();

        [$fromMonth, $toMonth] = $this->resolveMonthRange($request);

        if ($fromMonth->diffInMonths($toMonth) > 11) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => [
                    'to_month' => ['The month range must not exceed 12 months.'],
                ],
            ], 422);
        }

        $startDate = $fromMonth->copy()->startOfMonth()->toDateString();
        $endDate = $toMonth->copy()->endOfMonth()->toDateString();
        $monthKeys = $this->buildMonthKeys($fromMonth, $toMonth);

        $shiftgroups = $this->loadShiftgroups($request, $school_username);

        $rosters = Roster::query()
            ->with(['shift:id,shift_name,start_time,end_time,color,initial'])
            ->where('school_username', $school_username)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->when($request->filled('shiftgroup_id'), fn ($q) => $q->where('shiftgroup_id', $request->shiftgroup_id))
            ->when(
                $shiftgroups->isNotEmpty(),
                fn ($q) => $q->whereIn('shiftgroup_id', $shiftgroups->pluck('id'))
            )
            ->orderBy('date')
            ->get()
            ->groupBy(function (Roster $roster) {
                return Carbon::parse($roster->date)->format('Y-m') . ':' . $roster->shiftgroup_id;
            });

        $data = [];
        foreach ($monthKeys as $monthKey) {
            $dateHeaders = $this->buildDateHeaders($monthKey['year'], $monthKey['month'], $monthKey['days_in_month']);

            $groups = $shiftgroups->map(function (Shiftgroup $shiftgroup) use ($monthKey, $rosters) {
                $days = [];
                for ($day = 1; $day <= $monthKey['days_in_month']; $day++) {
                    $days[$day] = null;
                }

                $groupRows = $rosters->get($monthKey['month_label'] . ':' . $shiftgroup->id, collect());

                foreach ($groupRows as $roster) {
                    $date = Carbon::parse($roster->date);
                    $day = (int) $date->format('j');
                    $isWeekend = (int) $roster->is_weekend;

                    $days[$day] = [
                        'id' => $roster->id,
                        'date' => $date->toDateString(),
                        'shift_id' => $roster->shift_id,
                        'shift' => $roster->shift,
                        'is_weekend' => $isWeekend,
                    ];
                }

                return [
                    'shiftgroup_id' => $shiftgroup->id,
                    'shiftgroup_name' => $shiftgroup->shiftgroup_name,
                    'shift_type' => $shiftgroup->shift_type,
                    'weekend' => $shiftgroup->weekend ?? [],
                    'days' => $days,
                ];
            })->values();

            $data[] = [
                'year' => $monthKey['year'],
                'month' => $monthKey['month'],
                'month_label' => $monthKey['month_label'],
                'month_name' => Carbon::create($monthKey['year'], $monthKey['month'], 1)->format('F Y'),
                'days_in_month' => $monthKey['days_in_month'],
                'date_headers' => $dateHeaders,
                'groups' => $groups,
            ];
        }

        return response()->json([
            'from_month' => $fromMonth->format('Y-m'),
            'to_month' => $toMonth->format('Y-m'),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'school' => $school,
            'data' => $data,
        ]);
    }

    private function loadShiftgroups(Request $request, string $schoolUsername): Collection
    {
        $query = Shiftgroup::query()
            ->where('school_username', $schoolUsername)
            ->where('shiftgroup_status', 1)
            ->orderBy('id');

        if ($request->filled('shiftgroup_id')) {
            $query->where('id', $request->shiftgroup_id);
        }

        if ($request->filled('shift_type')) {
            $query->where('shift_type', $request->shift_type);
        }

        return $query->get([
            'id',
            'shiftgroup_name',
            'shift_type',
            'weekend',
            'shiftgroup_status',
        ]);
    }

    private function buildDateHeaders(int $year, int $month, int $daysInMonth): array
    {
        $headers = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($year, $month, $day);
            $headers[] = [
                'day' => $day,
                'date' => $date->toDateString(),
                'weekday' => $date->format('D'),
            ];
        }

        return $headers;
    }

    private function cellDisplay(Roster $roster, int $isWeekend): string
    {
        if ($isWeekend) {
            return 'O';
        }

        $initial = trim((string) ($roster->shift->initial ?? ''));
        if ($initial !== '') {
            return $initial;
        }

        $name = trim((string) ($roster->shift->shift_name ?? ''));
        if ($name === '') {
            return '-';
        }

        if (strcasecmp($name, 'Night') === 0 || str_starts_with(strtolower($name), 'night')) {
            return 'n';
        }

        return strtoupper(substr($name, 0, 1));
    }

    private function resolveMonthRange(Request $request): array
    {
        if ($request->filled('from_month') || $request->filled('to_month')) {
            $from = Carbon::createFromFormat('Y-m', $request->input('from_month', $request->input('to_month')))->startOfMonth();
            $to = Carbon::createFromFormat('Y-m', $request->input('to_month', $request->input('from_month')))->startOfMonth();

            return [$from, $to];
        }

        $current = now()->startOfMonth();

        return [$current->copy(), $current->copy()];
    }

    private function buildMonthKeys(Carbon $fromMonth, Carbon $toMonth): array
    {
        $keys = [];
        $cursor = $fromMonth->copy()->startOfMonth();

        while ($cursor->lte($toMonth)) {
            $keys[] = [
                'year' => (int) $cursor->year,
                'month' => (int) $cursor->month,
                'month_label' => $cursor->format('Y-m'),
                'days_in_month' => $cursor->daysInMonth,
            ];
            $cursor->addMonth();
        }

        return $keys;
    }
}
