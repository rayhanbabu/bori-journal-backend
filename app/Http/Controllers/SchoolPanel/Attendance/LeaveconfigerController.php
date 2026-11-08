<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\LeaveconfigerService\LeaveconfigerAdd;
use App\Services\Attendance\LeaveconfigerService\LeaveconfigerList;
use App\Services\Attendance\LeaveconfigerService\LeaveconfigerUpdate;
use App\Services\Attendance\LeaveconfigerService\LeaveconfigerDelete;

class LeaveconfigerController extends Controller
{
    protected $LeaveconfigerAdd;
    protected $LeaveconfigerList;
    protected $LeaveconfigerUpdate;
    protected $LeaveconfigerDelete;

    public function __construct(LeaveconfigerAdd $LeaveconfigerAdd, LeaveconfigerList $LeaveconfigerList, LeaveconfigerUpdate $LeaveconfigerUpdate, LeaveconfigerDelete $LeaveconfigerDelete)
    {
        $this->LeaveconfigerAdd = $LeaveconfigerAdd;
        $this->LeaveconfigerList = $LeaveconfigerList;
        $this->LeaveconfigerUpdate = $LeaveconfigerUpdate;
        $this->LeaveconfigerDelete = $LeaveconfigerDelete;
    }

    public function leaveconfiger_add(Request $request, $school_username)
    {
        return $this->LeaveconfigerAdd->handle($request, $school_username);
    }

    public function leaveconfiger(Request $request, $school_username)
    {
        return $this->LeaveconfigerList->handle($request, $school_username);
    }

    public function leaveconfiger_update(Request $request, $school_username, $id)
    {
        return $this->LeaveconfigerUpdate->handle($request, $school_username, $id);
    }

    public function leaveconfiger_delete(Request $request, $school_username, $id)
    {
        return $this->LeaveconfigerDelete->handle($request, $school_username, $id);
    }
}
