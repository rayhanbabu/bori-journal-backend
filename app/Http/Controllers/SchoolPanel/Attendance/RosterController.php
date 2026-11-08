<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use App\Services\Attendance\RosterService\EmployeeRosterOverrideUpdate;
use App\Services\Attendance\RosterService\RosterEmployeeList;
use App\Services\Attendance\RosterService\RosterList;
use App\Services\Attendance\RosterService\RosterRotationUpdate;
use App\Services\Attendance\RosterService\RosterShiftUpdateMultipleShiftgroup;
use App\Services\Attendance\RosterService\RosterShiftUpdateSingleShiftgroup;
use Illuminate\Http\Request;

class RosterController extends Controller
{
    protected $RosterList;
    protected $RosterEmployeeList;
    protected $RosterShiftUpdateSingleShiftgroup;
    protected $RosterShiftUpdateMultipleShiftgroup;
    protected $RosterRotationUpdate;
    protected $EmployeeRosterOverrideUpdate;

    public function __construct(
        RosterList $RosterList,
        RosterEmployeeList $RosterEmployeeList,
        RosterShiftUpdateSingleShiftgroup $RosterShiftUpdateSingleShiftgroup,
        RosterShiftUpdateMultipleShiftgroup $RosterShiftUpdateMultipleShiftgroup,
        RosterRotationUpdate $RosterRotationUpdate,
        EmployeeRosterOverrideUpdate $EmployeeRosterOverrideUpdate
    ) {
        $this->RosterList = $RosterList;
        $this->RosterEmployeeList = $RosterEmployeeList;
        $this->RosterShiftUpdateSingleShiftgroup = $RosterShiftUpdateSingleShiftgroup;
        $this->RosterShiftUpdateMultipleShiftgroup = $RosterShiftUpdateMultipleShiftgroup;
        $this->RosterRotationUpdate = $RosterRotationUpdate;
        $this->EmployeeRosterOverrideUpdate = $EmployeeRosterOverrideUpdate;
    }

    public function roster_list(Request $request, $school_username)
    {
        return $this->RosterList->handle($request, $school_username);
    }

    public function roster_employee_list(Request $request, $school_username, $employee_id)
    {
        return $this->RosterEmployeeList->handle($request, $school_username, $employee_id);
    }

    public function roster_shift_update_single_shiftgroup(Request $request, $school_username, $id)
    {
        return $this->RosterShiftUpdateSingleShiftgroup->handle($request, $school_username, $id);
    }

    public function roster_shift_update_multiple_shiftgroup(Request $request, $school_username)
    {
        return $this->RosterShiftUpdateMultipleShiftgroup->handle($request, $school_username);
    }

    public function roster_rotation_update(Request $request, $school_username)
    {
        return $this->RosterRotationUpdate->handle($request, $school_username);
    }

    public function employee_roster_override_update(Request $request, $school_username, $employee_id)
    {
        return $this->EmployeeRosterOverrideUpdate->handle($request, $school_username, $employee_id);
    }
}
