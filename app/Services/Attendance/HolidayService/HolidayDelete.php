<?php

namespace App\Services\Attendance\HolidayService;

use App\Models\Holiday;
use App\Models\Studentattendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HolidayDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Holiday::where('school_username', $school_username)->findOrFail($id);

            if ($model->holiday_type == 'Employee') {
                $this->syncHolidayAttendances($school_username, $model);
            }

            $model->delete();

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete agent',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function syncHolidayAttendances(string $schoolUsername, Holiday $model): void
    {
        $from = Carbon::parse($model->from_date)->toDateString();
        $to = Carbon::parse($model->to_date)->toDateString();

        $baseQuery = fn () => Studentattendance::query()
            ->where('school_username', $schoolUsername)
            ->where('shiftgroup_id', $model->shiftgroup_id)
            ->where('user_type', 'Employee')
            ->where('status', 'Holiday')
            ->whereDate('attendance_date', '>=', $from)
            ->whereDate('attendance_date', '<=', $to);

        $baseQuery()
            ->whereNull('first_in')
            ->update(['status' => 'Absent']);

        $baseQuery()
            ->whereNotNull('first_in')
            ->update(['status' => 'Present']);
    }
}
