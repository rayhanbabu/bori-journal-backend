<?php

namespace App\Services\SmsService;

use App\Jobs\SendSmsJob;
use App\Models\Employee;
use App\Models\Enroll;
use App\Models\School;
use App\Models\Smsgroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsAddV1
{
    public function handle(Request $request)
    {
        try {
            $user = user();

            $request->validate([
                'sms_category' => 'required|in:Single,Employee,Student,Attendance',
                'message' => 'required|string',
            ]);

            $school = School::where('school_username', $request->school_username)->first();

            if (!$school || $school->sms_access !== 'Yes') {
                return response()->json(['message' => 'SMS not active'], 403);
            }

            $smsInfo = smsInfo($request->message);
            $length = $smsInfo['length'];
            $count = $smsInfo['count'];

            $metaBase = [
                'school_username' => $school->school_username,
                'message' => $request->message,
                'length' => $length,
                'count' => $count,
                'created_by' => $user->id,
                'sms_category' => $request->sms_category,
            ];

            $queued = 0;

            if ($request->sms_category == 'Single') {
                $result = $this->dispatchSingle($request, $school, $user, $metaBase);
                if ($result instanceof \Illuminate\Http\JsonResponse) {
                    return $result;
                }
                $queued = $result;
            }

            if ($request->sms_category == 'Student') {
                $result = $this->dispatchStudent($request, $school, $user, $metaBase);
                if ($result instanceof \Illuminate\Http\JsonResponse) {
                    return $result;
                }
                $queued = $result;
            }

            if ($request->sms_category == 'Employee') {
                $result = $this->dispatchEmployee($request, $school, $user, $metaBase);
                if ($result instanceof \Illuminate\Http\JsonResponse) {
                    return $result;
                }
                $queued = $result;
            }

            return response()->json([
                'message' => 'SMS queued successfully (processing in background)',
                'queued' => $queued,
            ]);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return response()->json([
                'message' => 'Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function dispatchSingle(Request $request, School $school, $user, array $metaBase)
    {
        if (!$request->phone) {
            return response()->json(['message' => 'Phone required'], 422);
        }

        DB::beginTransaction();

        $smsgroup = Smsgroup::create([
            'school_username' => $school->school_username,
            'sms_category' => $request->sms_category,
            'message' => $metaBase['message'],
            'sms_length' => $metaBase['length'],
            'sms_count' => $metaBase['count'],
            'sms_number' => 1,
            'total_sms' => 1 * $metaBase['count'],
            'created_by' => $user->id,
            'date' => now()->format('Y-m-d'),
        ]);

        if ($school->available_sms < $smsgroup->total_sms) {
            DB::rollBack();
            return response()->json([
                'message' => 'Not enough available SMS. Please buy more SMS. Available SMS: ' . $school->available_sms . ' Total SMS: ' . $smsgroup->total_sms,
            ], 400);
        }


        $smsBalance = getSmsBalance();
        $balance= $smsBalance['balance'];
        $unitCost = config('sms.unit_cost');
        $sms_balance_count = round($balance /$unitCost);
        if ($sms_balance_count < $smsgroup->total_sms) {
            DB::rollBack();
            return response()->json([
                'message' => 'Not enough SMS balance. Please buy more SMS. Available SMS: ' . $sms_balance_count . ' Total SMS: ' . $smsgroup->total_sms,
                'balance' => $balance,
            ], 400);
        }

        $school->available_sms -= $smsgroup->total_sms; // total sms count * count
        $school->save();

        DB::commit();

        SendSmsJob::dispatch($request->phone, $request->message, array_merge($metaBase, [
            'smsgroup_id' => $smsgroup->id,
        ]));

        return 1;
    }

    private function dispatchStudent(Request $request, School $school, $user, array $metaBase)
    {
        $students = Enroll::query()
            ->where('school_username', $school->school_username)
            ->where('sessionyear_id', $request->sessionyear_id)
            ->where('programyear_id', $request->programyear_id)
            ->where('level_id', $request->level_id)
            ->when($request->filled('faculty_id'), fn ($q) => $q->where('faculty_id', $request->faculty_id))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where('section_id', $request->section_id))
            ->where('enroll_status', 1)
            ->orderBy('id', 'asc')
            ->with('user:id,name,sms_phone')
            ->get();

        if ($students->isEmpty()) {
            return response()->json([
                'message' => 'Student not found in this school',
            ], 400);
        }

        $recipientCount = $students->count();

        DB::beginTransaction();

        $smsgroup = Smsgroup::create([
            'school_username' => $school->school_username,
            'sms_category' => $request->sms_category,
            'sessionyear_id' => $request->sessionyear_id,
            'programyear_id' => $request->programyear_id,
            'level_id' => $request->level_id,
            'faculty_id' => $request->faculty_id,
            'department_id' => $request->department_id,
            'section_id' => $request->section_id ?? null,
            'message' => $metaBase['message'],
            'sms_length' => $metaBase['length'],
            'sms_count' => $metaBase['count'],
            'sms_number' => $recipientCount,
            'total_sms' => $recipientCount * $metaBase['count'],
            'created_by' => $user->id,
            'date' => now()->format('Y-m-d'),
        ]);

        if ($school->available_sms < $smsgroup->total_sms) {
            DB::rollBack();
            return response()->json([
                'message' => 'Not enough available SMS. Please buy more SMS. Available SMS: ' . $school->available_sms . ' Total SMS: ' . $smsgroup->total_sms,
            ], 400);
        } 

        $smsBalance = getSmsBalance();
        $balance= $smsBalance['balance'];
        $unitCost = config('sms.unit_cost');
        $sms_balance_count = round($balance /$unitCost);
        if ($sms_balance_count < $smsgroup->total_sms) {
            DB::rollBack();
            return response()->json([
                'message' => 'Not enough SMS balance. Please buy more SMS. Available SMS: ' . $sms_balance_count . ' Total SMS: ' . $smsgroup->total_sms,
                'balance' => $balance,
            ], 400);
        }

        $school->available_sms -= $smsgroup->total_sms; // total sms count * count
        $school->save();

        DB::commit();

        $queued = 0;

        foreach ($students as $student) {
            if (empty($student->user?->sms_phone)) {
                continue;
            }

            SendSmsJob::dispatch(
                $student->user->sms_phone,
                $smsgroup->message,
                array_merge($metaBase, [
                    'smsgroup_id' => $smsgroup->id,
                    'student_id' => $student->student_id,
                ])
            );

            $queued++;
        }

        return $queued;
    }

    private function dispatchEmployee(Request $request, School $school, $user, array $metaBase)
    {
        $employees = Employee::where('school_username', $school->school_username)
            ->whereHas('user', fn ($q) => $q->where('status', 1))
            ->with('user:id,name,phone')
            ->get();

        if ($employees->isEmpty()) {
            return response()->json([
                'message' => 'Employee not found in this school',
            ], 400);
        }

        $recipientCount = $employees->count();

        DB::beginTransaction();

        $smsgroup = Smsgroup::create([
            'school_username' => $school->school_username,
            'sms_category' => $request->sms_category,
            'message' => $metaBase['message'],
            'sms_length' => $metaBase['length'],
            'sms_count' => $metaBase['count'],
            'sms_number' => $recipientCount,
            'total_sms' => $recipientCount * $metaBase['count'],
            'created_by' => $user->id,
            'date' => now()->format('Y-m-d'),
        ]);

        if ($school->available_sms < $smsgroup->total_sms) {
            DB::rollBack();
            return response()->json([
                'message' => 'Not enough available SMS. Please buy more SMS. Available SMS: ' . $school->available_sms . ' Total SMS: ' . $smsgroup->total_sms,
            ], 400);
        }

        $smsBalance = getSmsBalance();
        $balance= $smsBalance['balance'];
        $unitCost = config('sms.unit_cost');
        $sms_balance_count = round($balance /$unitCost);
        if ($sms_balance_count < $smsgroup->total_sms) {
            DB::rollBack();
            return response()->json([
                'message' => 'Not enough SMS balance. Please buy more SMS. Available SMS: ' . $sms_balance_count . ' Total SMS: ' . $smsgroup->total_sms,
                'balance' => $balance,
            ], 400);
        }

        $school->available_sms -= $smsgroup->total_sms; // total sms count * count
        $school->save();

        DB::commit();

        $queued = 0;

        foreach ($employees as $emp) {
            if (empty($emp->user?->phone)) {
                continue;
            }

            SendSmsJob::dispatch(
                $emp->user->phone,
                $request->message,
                array_merge($metaBase, [
                    'employee_id' => $emp->id,
                    'smsgroup_id' => $smsgroup->id,
                ])
            );

            $queued++;
        }

        return $queued;
    }
}
