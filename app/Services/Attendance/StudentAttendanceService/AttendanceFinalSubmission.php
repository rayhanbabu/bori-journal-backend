<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Jobs\SendSmsJob;
use App\Models\School;
use App\Models\Smsgroup;
use App\Models\Studentattendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceFinalSubmission
{
    public function handle(Request $request, $schoolUsername)
    {
        DB::beginTransaction();

        try {
            $validator = validator($request->all(), [
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',
                'attendance_date' => 'required|date',
                'final_submit_status' => 'required|boolean',
            ]);

            $userAuth = user();

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json(['errors' => $validator->errors()], 400);
            }

            $school = School::where('school_username', $schoolUsername)->first();

            if (!$school) {
                DB::rollBack();
                return response()->json(['error' => 'School not found'], 400);
            }

            $attendanceQuery = Studentattendance::query()
                ->where('school_username', $schoolUsername)
                ->whereDate('attendance_date', $request->attendance_date)
                ->where('user_type', 'Student')
                ->whereHas('enroll', function ($query) use ($request) {
                    $query->where('sessionyear_id', $request->sessionyear_id)
                        ->where('programyear_id', $request->programyear_id)
                        ->where('level_id', $request->level_id)
                        ->where('faculty_id', $request->faculty_id)
                        ->where('department_id', $request->department_id)
                        ->where('section_id', $request->section_id);
                });

            $attendances = (clone $attendanceQuery)
                ->with('enroll.user:id,name,sms_phone')
                ->get();

            if ($attendances->isEmpty()) {
                DB::rollBack();
                return response()->json(['error' => 'No attendance records found for this academic group'], 400);
            }


            $allowedUpdateDays = (int) ($school->attendance_update_day ?? 0);
            $referenceDate = $attendances->first()->final_submited_at
                ?? $attendances->first()->attendance_date;
            $daysSince = (int) \Carbon\Carbon::parse($referenceDate)
                ->startOfDay()
                ->diffInDays(now()->startOfDay());

            if ($daysSince > $allowedUpdateDays) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Attendance update period has expired',
                    'allowed_update_days' => $allowedUpdateDays,
                    'days_since' => $daysSince,
                ], 403);
            }
    

            $queued = 0;
            $smsJobs = [];
            $smsStatus = 0;

            if (
                $school->sms_access === 'YesNo'
                && date('Y-m-d') === date('Y-m-d', strtotime($request->attendance_date))
            ) {
                $smsCandidates = $attendances->filter(function (Studentattendance $attendance) {
                    return $attendance->status === 'Absent'
                        && (int) $attendance->sms_status === 0
                        && $attendance->enroll_id;
                });

                if ($smsCandidates->isNotEmpty()) {
                    $result = $this->prepareAttendanceSms($smsCandidates, $school, $userAuth, $request);

                    if ($result instanceof \Illuminate\Http\JsonResponse) {
                        DB::rollBack();
                        return $result;
                    }

                    $queued = $result['queued'];
                    $smsJobs = $result['jobs'];
                }

                $smsStatus = 1;
            }

            $attendanceQuery->update([
                'final_submit_status' => $request->final_submit_status,
                'final_submited_by' => $userAuth->id,
                'final_submited_at' => now(),
                'sms_status' => $smsStatus,
            ]);

            DB::commit();

            foreach ($smsJobs as $job) {
                SendSmsJob::dispatch($job['phone'], $job['message'], $job['meta']);
            }

            return response()->json([
                'message' => 'Final submission successful',
                'updated' => $attendances->count(),
                'queued' => $queued,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to finalize attendance submission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function prepareAttendanceSms($attendances, School $school, $user, Request $request): array|\Illuminate\Http\JsonResponse
    {
        $recipients = $attendances->filter(function (Studentattendance $attendance) {
            return !empty($attendance->enroll?->user?->sms_phone);
        });

        if ($recipients->isEmpty()) {
            return ['queued' => 0, 'jobs' => []];
        }

        $message = date('F j, Y', strtotime($request->attendance_date)) . ' ' . $school->attendance_sms_text;
        $smsInfo = smsInfo($message);
        $recipientCount = $recipients->count();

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
            'sessionyear_id' => $request->sessionyear_id,
            'programyear_id' => $request->programyear_id,
            'level_id' => $request->level_id,
            'faculty_id' => $request->faculty_id,
            'department_id' => $request->department_id,
            'section_id' => $request->section_id,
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
        $smsBalanceCount = round($balance / $unitCost);

        if ($smsBalanceCount < $smsgroup->total_sms) {
            return response()->json([
                'message' => 'Not enough SMS balance. Please buy more SMS. Available SMS: ' . $smsBalanceCount . ' Total SMS: ' . $smsgroup->total_sms,
                'balance' => $balance,
            ], 400);
        }

        $school->available_sms -= $smsgroup->total_sms;
        $school->save();

        $jobs = [];

        foreach ($recipients as $attendance) {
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
