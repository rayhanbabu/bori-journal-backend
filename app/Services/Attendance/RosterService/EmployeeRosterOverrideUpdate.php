<?php

namespace App\Services\Attendance\RosterService;

use App\Models\Employee;
use App\Models\Employeeroster;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeRosterOverrideUpdate
{
    public function handle(Request $request, $school_username, $employee_id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

            if (!$request->filled('from_date') && $request->filled('form_date')) {
                $request->merge(['from_date' => $request->form_date]);
            }

            $validator = validator(array_merge($request->all(), [
                'employee_id' => $employee_id,
            ]), [
                'employee_id' => 'required|integer|exists:employees,id',
                'from_date' => 'required|date_format:Y-m-d',
                'to_date' => 'required|date_format:Y-m-d|after_or_equal:from_date',
                'shift_id' => 'nullable|integer|exists:shifts,id',
                'override_reason' => 'required|string|max:1000',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $employee = Employee::query()
                ->where('school_username', $school_username)
                ->findOrFail($employee_id);

            $hasShift = $request->filled('shift_id');
            $isWeekend = !$hasShift;
            $shiftId = null;

            if ($hasShift) {
                Shift::query()
                    ->where('school_username', $school_username)
                    ->findOrFail($request->shift_id);
                $shiftId = (int) $request->shift_id;
            }

            $updated = Employeeroster::query()
                ->where('school_username', $school_username)
                ->where('employee_id', $employee->id)
                ->whereDate('date', '>=', $request->from_date)
                ->whereDate('date', '<=', $request->to_date)
                ->update([
                    'shift_id' => $shiftId,
                    'is_weekend' => $isWeekend ? 1 : 0,
                    'is_override' => 1,
                    'override_by' => $user_auth->id,
                    'overridden_at' => now(),
                    'override_reason' => $request->override_reason,
                    'updated_by' => $user_auth->id,
                    'updated_at' => now(),
                ]);

            DB::commit();

            return response()->json([
                'message' => 'Employee roster overridden successfully',
                'employee_id' => (int) $employee->id,
                'from_date' => $request->from_date,
                'to_date' => $request->to_date,
                'updated' => $updated,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to override employee roster',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
