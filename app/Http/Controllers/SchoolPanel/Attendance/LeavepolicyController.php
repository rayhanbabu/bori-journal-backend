<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\LeavepolicyService\LeavepolicyAdd;
use App\Services\Attendance\LeavepolicyService\LeavepolicyList;
use App\Services\Attendance\LeavepolicyService\LeavepolicyUpdate;
use App\Services\Attendance\LeavepolicyService\LeavepolicyDelete;

class LeavepolicyController extends Controller
{
    protected $LeavepolicyAdd;
    protected $LeavepolicyList;
    protected $LeavepolicyUpdate;
    protected $LeavepolicyDelete;

    public function __construct(LeavepolicyAdd $LeavepolicyAdd, LeavepolicyList $LeavepolicyList, LeavepolicyUpdate $LeavepolicyUpdate, LeavepolicyDelete $LeavepolicyDelete)
    {
        $this->LeavepolicyAdd = $LeavepolicyAdd;
        $this->LeavepolicyList = $LeavepolicyList;
        $this->LeavepolicyUpdate = $LeavepolicyUpdate;
        $this->LeavepolicyDelete = $LeavepolicyDelete;
    }

    public function leavepolicy_add(Request $request, $school_username)
    {
        return $this->LeavepolicyAdd->handle($request, $school_username);
    }

    public function leavepolicy(Request $request, $school_username)
    {
        return $this->LeavepolicyList->handle($request, $school_username);
    }

    public function leavepolicy_update(Request $request, $school_username, $id)
    {
        return $this->LeavepolicyUpdate->handle($request, $school_username, $id);
    }

    public function leavepolicy_delete(Request $request, $school_username, $id)
    {
        return $this->LeavepolicyDelete->handle($request, $school_username, $id);
    }
}
