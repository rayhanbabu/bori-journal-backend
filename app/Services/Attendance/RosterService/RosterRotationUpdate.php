<?php

namespace App\Services\Attendance\RosterService;

use App\Jobs\RosterRotationEmployeeJob;
use App\Models\Employeeroster;
use App\Models\Roster;
use App\Models\Shiftgroup;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RosterRotationUpdate
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

            $validator = validator($request->all(), [
                'shiftgroup_id' => 'required|integer|exists:shiftgroups,id',
                'select_from_date' => 'required|date_format:Y-m-d',
                'select_to_date' => 'required|date_format:Y-m-d|after_or_equal:select_from_date',
                'start_date' => 'required|date_format:Y-m-d|after:today',
                'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $shiftgroup = Shiftgroup::query()
                ->where('school_username', $school_username)
                ->findOrFail($request->shiftgroup_id);

            $shiftgroupId = (int) $shiftgroup->id;
            $pattern = $this->buildPattern(
                $school_username,
                $shiftgroupId,
                $request->select_from_date,
                $request->select_to_date
            );

            if (empty($pattern)) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => [
                        'select_from_date' => ['No roster data found for the selected date range.'],
                    ],
                ], 422);
            }

            $groups = $this->buildTargetGroups(
                $request->start_date,
                $request->end_date,
                $pattern
            );

            $rosterUpdated = 0;
            $datePatternMap = $this->buildDatePatternMap(
                $request->start_date,
                $request->end_date,
                $pattern
            );
            $targetDates = array_keys($datePatternMap);

            foreach ($groups as $group) {
                $rosterUpdated += Roster::query()
                    ->where('school_username', $school_username)
                    ->where('shiftgroup_id', $shiftgroupId)
                    ->whereIn('date', $group['dates'])
                    ->where(function ($query) use ($group) {
                        $query->where('is_weekend', '!=', $group['is_weekend']);

                        if ($group['shift_id'] === null) {
                            $query->orWhereNotNull('shift_id');
                        } else {
                            $query->orWhereNull('shift_id')
                                ->orWhere('shift_id', '!=', $group['shift_id']);
                        }
                    })
                    ->update([
                        'shift_id' => $group['shift_id'],
                        'is_weekend' => $group['is_weekend'],
                        'updated_by' => $user_auth->id,
                    ]);
            }

            $employeeIds = Employeeroster::query()
                ->where('school_username', $school_username)
                ->where('shiftgroup_id', $shiftgroupId)
                ->whereIn('date', $targetDates)
                ->distinct()
                ->pluck('employee_id');

            foreach ($employeeIds as $employeeId) {
                RosterRotationEmployeeJob::dispatch(
                    $school_username,
                    $shiftgroupId,
                    (int) $employeeId,
                    $datePatternMap,
                    $user_auth->id
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Roster rotation updated successfully',
                'pattern_days' => count($pattern),
                'employees' => $employeeIds->count(),
                'rosters_updated' => $rosterUpdated,
                'employee_sync_queued' => true,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update roster rotation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function buildPattern(
        string $schoolUsername,
        int $shiftgroupId,
        string $fromDate,
        string $toDate
    ): array {
        $sourceRosters = Roster::query()
            ->where('school_username', $schoolUsername)
            ->where('shiftgroup_id', $shiftgroupId)
            ->where('date', '>=', $fromDate)
            ->where('date', '<=', $toDate)
            ->get()
            ->keyBy(function ($roster) {
                return Carbon::parse($roster->date)->toDateString();
            });

        $pattern = [];
        $cursor = Carbon::parse($fromDate)->startOfDay();
        $end = Carbon::parse($toDate)->startOfDay();

        while ($cursor->lte($end)) {
            $dateString = $cursor->toDateString();
            $row = $sourceRosters->get($dateString);

            $pattern[] = [
                'shift_id' => $row?->shift_id !== null ? (int) $row->shift_id : null,
                'is_weekend' => (int) ($row?->is_weekend ?? 0),
            ];

            $cursor->addDay();
        }

        return $pattern;
    }

    private function buildDatePatternMap(string $startDate, string $endDate, array $pattern): array
    {
        $map = [];
        $patternLength = count($pattern);
        $cursor = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $index = 0;

        while ($cursor->lte($end)) {
            $map[$cursor->toDateString()] = $pattern[$index % $patternLength];
            $index++;
            $cursor->addDay();
        }

        return $map;
    }

    private function buildTargetGroups(string $startDate, string $endDate, array $pattern): array
    {
        $groups = [];
        $patternLength = count($pattern);
        $cursor = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->startOfDay();
        $index = 0;

        while ($cursor->lte($end)) {
            $slot = $pattern[$index % $patternLength];
            $key = ($slot['shift_id'] ?? 'null') . '|' . $slot['is_weekend'];

            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'shift_id' => $slot['shift_id'],
                    'is_weekend' => $slot['is_weekend'],
                    'dates' => [],
                ];
            }

            $groups[$key]['dates'][] = $cursor->toDateString();
            $index++;
            $cursor->addDay();
        }

        return array_values($groups);
    }
}
