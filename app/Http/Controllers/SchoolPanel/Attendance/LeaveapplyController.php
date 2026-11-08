<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\LeaveapplyService\LeaveapplyAdd;
use App\Services\Attendance\LeaveapplyService\LeaveapplyList;
use App\Services\Attendance\LeaveapplyService\LeaveapplyUpdate;
use App\Services\Attendance\LeaveapplyService\LeaveapplyDelete;
use App\Services\Attendance\LeaveapplyService\LeaveapplySecondApprove;
use App\Services\Attendance\LeaveapplyService\RemainingLeave;

class LeaveapplyController extends Controller
{
    protected $LeaveapplyAdd;
    protected $LeaveapplyList;
    protected $LeaveapplyUpdate;
    protected $LeaveapplyDelete;
    protected $LeaveapplySecondApprove;
    protected $RemainingLeave;

    public function __construct(
        LeaveapplyAdd $LeaveapplyAdd,
        LeaveapplyList $LeaveapplyList,
        LeaveapplyUpdate $LeaveapplyUpdate,
        LeaveapplyDelete $LeaveapplyDelete,
        LeaveapplySecondApprove $LeaveapplySecondApprove,
        RemainingLeave $RemainingLeave
    ) {
        $this->LeaveapplyAdd = $LeaveapplyAdd;
        $this->LeaveapplyList = $LeaveapplyList;
        $this->LeaveapplyUpdate = $LeaveapplyUpdate;
        $this->LeaveapplyDelete = $LeaveapplyDelete;
        $this->LeaveapplySecondApprove = $LeaveapplySecondApprove;
        $this->RemainingLeave = $RemainingLeave;
    }

    public function leaveapply_add(Request $request, $school_username)
    {
        return $this->LeaveapplyAdd->handle($request, $school_username);
    }

    public function leaveapply(Request $request, $school_username)
    {
        return $this->LeaveapplyList->handle($request, $school_username);
    }

    public function leaveapply_update(Request $request, $school_username, $id)
    {
        return $this->LeaveapplyUpdate->handle($request, $school_username, $id);
    }

    public function leaveapply_delete(Request $request, $school_username, $id)
    {
        return $this->LeaveapplyDelete->handle($request, $school_username, $id);
    }

    public function leaveapply_second_approve(Request $request, $school_username, $id)
    {
        return $this->LeaveapplySecondApprove->handle($request, $school_username, $id);
    }

    public function remaining_leave(Request $request, $school_username, $employee_id, $year)
    {
        return $this->RemainingLeave->handle($request, $school_username, $employee_id, $year);
    }
}
