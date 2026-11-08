<?php

namespace App\Services\Attendance\ShiftgroupService;

use App\Models\Roster;
use App\Models\Shift;
use App\Models\Shiftgroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShiftgroupAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'shiftgroup_name' => 'required|string|max:255|unique:shiftgroups,shiftgroup_name,NULL,id,school_username,' . $school_username,
                'weekend' => 'nullable|array',
                'weekend.*' => 'in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday,Friday',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();
            $isFirst = !Shiftgroup::where('school_username', $school_username)->exists();

            $model = new Shiftgroup();
            $model->shiftgroup_name = $request->shiftgroup_name;
            $model->weekend = $request->weekend ?? [];
            $model->shiftgroup_isdefault = $isFirst;
            $model->shiftgroup_status = $request->status ?? true;
            $model->created_by = $user_auth->id;
            $model->school_username = $school_username;
            $model->save();

            $createdRosters = $this->createSixMonthRosters(
                $school_username,
                $model,
                $user_auth->id
            );

            DB::commit();

            return response()->json([
                'message' => 'Data added successfully',
                'rosters_created' => $createdRosters,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to Add ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function createSixMonthRosters(string $schoolUsername, Shiftgroup $shiftgroup, int $createdBy): int
    {
        $shiftId = Shift::query()
            ->where('school_username', $schoolUsername)
            ->orderBy('id')
            ->value('id');

        $startDate = now()->startOfMonth()->startOfDay();
        $endDate = now()->startOfMonth()->addMonths(5)->endOfMonth()->startOfDay();

        $weekendDays = $shiftgroup->weekend ?? [];

        $rows = [];
        $now = now();
        $cursor = $startDate->copy();

        while ($cursor->lte($endDate)) {
            $dateString = $cursor->toDateString();
            $dayName = $cursor->format('l');
            $isWeekend = in_array($dayName, $weekendDays, true);

            $rows[] = [
                'school_username' => $schoolUsername,
                'date' => $dateString,
                'shift_id' => $isWeekend ? null : $shiftId,
                'shiftgroup_id' => $shiftgroup->id,
                'is_weekend' => $isWeekend,
                'created_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];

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
