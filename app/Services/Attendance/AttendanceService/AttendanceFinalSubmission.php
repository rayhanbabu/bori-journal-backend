<?php

namespace App\Services\Attendance\AttendanceService;

use App\Jobs\SendSmsJob;
use App\Models\Attendance;
use App\Models\Classdate;
use App\Models\School;
use App\Models\Smsgroup;
use Illuminate\Support\Facades\DB;

class AttendanceFinalSubmission
{
    public function handle($request, $school_username)
    {
        DB::beginTransaction();

        try {
            $validator = validator($request->all(), [
                'classdate_id' => 'required',
                'final_submit_status' => 'required|boolean',
            ]);

            $user_auth = user();

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json(['errors' => $validator->errors()], 400);
            }

            $classdate = Classdate::find($request->classdate_id);

            if (!$classdate) {
                DB::rollBack();
                return response()->json(['error' => 'Classdate not found'], 400);
            }

            $school = School::where('school_username', $school_username)->first();

            if (!$school) {
                DB::rollBack();
                return response()->json(['error' => 'School not found'], 400);
            }

            $queued = 0;
            $smsJobs = [];

            if (
                $school->sms_access === 'Yes'
                && $classdate->sms_status == 0
                && date('Y-m-d') === $classdate->date
            ) {
                $result = $this->prepareAttendanceSms($classdate, $school, $user_auth);

                if ($result instanceof \Illuminate\Http\JsonResponse) {
                    DB::rollBack();
                    return $result;
                }

                $queued = $result['queued'];
                $smsJobs = $result['jobs'];
            }

            $classdate->final_submit_status = $request->final_submit_status;
            $classdate->final_submited_by = $user_auth->id;
            $classdate->sms_status = 1;
            $classdate->save();

            DB::commit();

            foreach ($smsJobs as $job) {
                SendSmsJob::dispatch($job['phone'], $job['message'], $job['meta']);
            }

            return response()->json([
                'message' => 'Final submission successful',
                'queued' => $queued,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function prepareAttendanceSms(Classdate $classdate, School $school, $user): array|\Illuminate\Http\JsonResponse
    {
        $attendances = Attendance::with('enroll.user:id,name,sms_phone')
            ->where('classdate_id', $classdate->id)
            ->where('status', 0)
            ->get();

        if ($attendances->isEmpty()) {
            return ['queued' => 0, 'jobs' => []];
        }

        $message = date('F j, Y', strtotime($classdate->date)) . ' ' . $school->attendance_sms_text;
        $smsInfo = smsInfo($message);
        $recipientCount = $attendances->count();

        $metaBase = [
            'school_username' => $school->school_username,
            'message' => $message,
            'length' => $smsInfo['length'],
            'count' => $smsInfo['count'],
            'created_by' => $user->id,
            'sms_category' => 'Attendance',
        ];

        $smsgroup = Smsgroup::create([
            'school_username' => $school->school_username,
            'sms_category' => 'Attendance',
            'sessionyear_id' => $classdate->sessionyear_id,
            'programyear_id' => $classdate->programyear_id,
            'level_id' => $classdate->level_id,
            'faculty_id' => $classdate->faculty_id,
            'department_id' => $classdate->department_id,
            'section_id' => $classdate->section_id ?? null,
            'message' => $metaBase['message'],
            'sms_length' => $metaBase['length'],
            'sms_count' => $metaBase['count'],
            'sms_number' => $recipientCount,
            'total_sms' => $recipientCount * $metaBase['count'],
            'created_by' => $user->id,
            'date' => now()->format('Y-m-d'),
        ]);

        if ($school->available_sms < $smsgroup->total_sms) {
            return response()->json([
                'message' => 'Not enough available SMS. Please buy more SMS. Available SMS: ' . $school->available_sms . ' Total SMS: ' . $smsgroup->total_sms,
            ], 400);
        }

        $smsBalance = getSmsBalance();
        $balance = $smsBalance['balance'];
        $unitCost = config('sms.unit_cost');
        $sms_balance_count = round($balance / $unitCost);

        if ($sms_balance_count < $smsgroup->total_sms) {
            return response()->json([
                'message' => 'Not enough SMS balance. Please buy more SMS. Available SMS: ' . $sms_balance_count . ' Total SMS: ' . $smsgroup->total_sms,
                'balance' => $balance,
            ], 400);
        }

        $school->available_sms -= $smsgroup->total_sms;
        $school->save();

        $jobs = [];

        foreach ($attendances as $attendance) {
            if (empty($attendance->enroll?->user?->sms_phone)) {
                continue;
            }

            $jobs[] = [
                'phone' => $attendance->enroll->user->sms_phone,
                'message' => $smsgroup->message,
                'meta' => array_merge($metaBase, [
                    'smsgroup_id' => $smsgroup->id,
                    'student_id' => $attendance->enroll->student_id,
                ]),
            ];
        }

        return [
            'queued' => count($jobs),
            'jobs' => $jobs,
        ];
    }
}
