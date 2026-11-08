<?php

namespace App\Http\Controllers\SchoolPanel\StudentAccount;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\StudentAccount\WaiverService\WaiverAdd;
use App\Services\StudentAccount\WaiverService\WaiverList;
use App\Services\StudentAccount\WaiverService\WaiverUpdate;
use App\Services\StudentAccount\WaiverService\WaiverDelete;
use App\Services\StudentAccount\WaiverService\WaiverStatus;

class WaiverController extends Controller
{
    protected $WaiverAdd;
    protected $WaiverList;
    protected $WaiverUpdate;
    protected $WaiverDelete;
    protected $WaiverStatus;

    public function __construct(
        WaiverAdd $WaiverAdd,
        WaiverList $WaiverList,
        WaiverUpdate $WaiverUpdate,
        WaiverDelete $WaiverDelete,
        WaiverStatus $WaiverStatus
    ) {
        $this->WaiverAdd = $WaiverAdd;
        $this->WaiverList = $WaiverList;
        $this->WaiverUpdate = $WaiverUpdate;
        $this->WaiverDelete = $WaiverDelete;
        $this->WaiverStatus = $WaiverStatus;
    }

    public function waiver_add(Request $request, $school_username)
    {
        return $this->WaiverAdd->handle($request, $school_username);
    }

    public function waiver(Request $request, $school_username)
    {
        return $this->WaiverList->handle($request, $school_username);
    }

    public function waiver_update(Request $request, $school_username, $id)
    {
        return $this->WaiverUpdate->handle($request, $school_username, $id);
    }

    public function waiver_delete(Request $request, $school_username, $id)
    {
        return $this->WaiverDelete->handle($request, $school_username, $id);
    }

    public function waiver_status(Request $request, $school_username, $id)
    {
        return $this->WaiverStatus->handle($request, $school_username, $id);
    }
}
