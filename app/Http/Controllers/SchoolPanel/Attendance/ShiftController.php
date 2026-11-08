<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\ShiftService\ShiftAdd;
use App\Services\Attendance\ShiftService\ShiftList;
use App\Services\Attendance\ShiftService\ShiftUpdate;
use App\Services\Attendance\ShiftService\ShiftDelete;

class ShiftController extends Controller
{
    protected $ShiftAdd;
    protected $ShiftList;
    protected $ShiftUpdate;
    protected $ShiftDelete;

    public function __construct(ShiftAdd $ShiftAdd, ShiftList $ShiftList, ShiftUpdate $ShiftUpdate, ShiftDelete $ShiftDelete)
    {
        $this->ShiftAdd = $ShiftAdd;
        $this->ShiftList = $ShiftList;
        $this->ShiftUpdate = $ShiftUpdate;
        $this->ShiftDelete = $ShiftDelete;
    }

    public function shift_add(Request $request, $school_username)
    {
        return $this->ShiftAdd->handle($request, $school_username);
    }

    public function shift(Request $request, $school_username)
    {
        return $this->ShiftList->handle($request, $school_username);
    }

    public function shift_update(Request $request, $school_username, $id)
    {
        return $this->ShiftUpdate->handle($request, $school_username, $id);
    }

    public function shift_delete(Request $request, $school_username, $id)
    {
        return $this->ShiftDelete->handle($request, $school_username, $id);
    }
}
