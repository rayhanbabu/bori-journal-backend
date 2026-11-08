<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Attendance\StudentAttendanceService\AttendanceDemoSend;
use App\Services\Attendance\StudentAttendanceService\AttendanceDeviceSend;
use App\Services\Attendance\StudentAttendanceService\AttendanceGetRequest;
use App\Services\Attendance\StudentAttendanceService\AttendanceLogList;
use App\Services\Attendance\StudentAttendanceService\AttendanceReportList;
use App\Services\Attendance\StudentAttendanceService\AttendanceMonthlyReport;
use App\Services\Attendance\StudentAttendanceService\AttendanceList;
use App\Services\Attendance\StudentAttendanceService\AttendanceManualUpdate;
use App\Services\Attendance\StudentAttendanceService\AttendanceFinalSubmission;
use App\Services\Attendance\StudentAttendanceService\AttendanceCreate;
use App\Services\Attendance\StudentAttendanceService\AttendanceDelete;

class StudentattendanceController extends Controller
{
    protected $AttendanceDemoSend;
    protected $AttendanceDeviceSend;
    protected $AttendanceGetRequest;
    protected $AttendanceLogList;
    protected $AttendanceReportList;
    protected $AttendanceMonthlyReport;
    protected $AttendanceList;
    protected $AttendanceManualUpdate;
    protected $AttendanceFinalSubmission;
    protected $AttendanceCreate;
    protected $AttendanceDelete;

    public function __construct(
        AttendanceDemoSend $AttendanceDemoSend,
        AttendanceDeviceSend $AttendanceDeviceSend,
        AttendanceGetRequest $AttendanceGetRequest,
        AttendanceLogList $AttendanceLogList,
        AttendanceReportList $AttendanceReportList,
        AttendanceMonthlyReport $AttendanceMonthlyReport,
        AttendanceList $AttendanceList,
        AttendanceManualUpdate $AttendanceManualUpdate,
        AttendanceFinalSubmission $AttendanceFinalSubmission,
        AttendanceCreate $AttendanceCreate,
        AttendanceDelete $AttendanceDelete
    ) {
        $this->AttendanceDemoSend = $AttendanceDemoSend;
        $this->AttendanceDeviceSend = $AttendanceDeviceSend;
        $this->AttendanceGetRequest = $AttendanceGetRequest;
        $this->AttendanceLogList = $AttendanceLogList;
        $this->AttendanceReportList = $AttendanceReportList;
        $this->AttendanceMonthlyReport = $AttendanceMonthlyReport;
        $this->AttendanceList = $AttendanceList;
        $this->AttendanceManualUpdate = $AttendanceManualUpdate;
        $this->AttendanceFinalSubmission = $AttendanceFinalSubmission;
        $this->AttendanceCreate = $AttendanceCreate;
        $this->AttendanceDelete = $AttendanceDelete;
    }

    public function attendance_demo_send(Request $request, $school_username)
    {
        return $this->AttendanceDemoSend->handle($request, $school_username);
    }

    public function attendance_device_send(Request $request)
    {
        return $this->AttendanceDeviceSend->handle($request);
    }

    public function getRequest(Request $request)
    {
        return $this->AttendanceGetRequest->handle($request);
    }

    public function attendance_log_list(Request $request, $school_username)
    {
        return $this->AttendanceLogList->handle($request, $school_username);
    }

    public function attendance_report_list(Request $request, $school_username)
    {
        return $this->AttendanceReportList->handle($request, $school_username);
    }

    public function attendance_monthly_report(Request $request, $school_username)
    {
        return $this->AttendanceMonthlyReport->handle($request, $school_username);
    }

    public function attendance_list(Request $request, $school_username)
    {
        return $this->AttendanceList->handle($request, $school_username);
    }

    public function attendance_manual_update(Request $request, $school_username)
    {
        return $this->AttendanceManualUpdate->handle($request, $school_username);
    }

    public function attendance_final_submission(Request $request, $school_username)
    {
        return $this->AttendanceFinalSubmission->handle($request, $school_username);
    }

    public function attendance_create(Request $request, $school_username)
    {
        return $this->AttendanceCreate->handle($request, $school_username);
    }

    public function attendance_delete(Request $request, $school_username)
    {
        return $this->AttendanceDelete->handle($request, $school_username);
    }
}
