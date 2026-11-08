<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\StudentshiftService\StudentshiftAdd;
use App\Services\Attendance\StudentshiftService\StudentshiftList;
use App\Services\Attendance\StudentshiftService\StudentshiftUpdate;
use App\Services\Attendance\StudentshiftService\StudentshiftDelete;

class StudentshiftController extends Controller
{
    protected $StudentshiftAdd;
    protected $StudentshiftList;
    protected $StudentshiftUpdate;
    protected $StudentshiftDelete;

    public function __construct(
        StudentshiftAdd $StudentshiftAdd,
        StudentshiftList $StudentshiftList,
        StudentshiftUpdate $StudentshiftUpdate,
        StudentshiftDelete $StudentshiftDelete
    ) {
        $this->StudentshiftAdd = $StudentshiftAdd;
        $this->StudentshiftList = $StudentshiftList;
        $this->StudentshiftUpdate = $StudentshiftUpdate;
        $this->StudentshiftDelete = $StudentshiftDelete;
    }

    public function studentshift_add(Request $request, $school_username)
    {
        return $this->StudentshiftAdd->handle($request, $school_username);
    }

    public function studentshift(Request $request, $school_username)
    {
        return $this->StudentshiftList->handle($request, $school_username);
    }

    public function studentshift_update(Request $request, $school_username, $id)
    {
        return $this->StudentshiftUpdate->handle($request, $school_username, $id);
    }

    public function studentshift_delete(Request $request, $school_username, $id)
    {
        return $this->StudentshiftDelete->handle($request, $school_username, $id);
    }
}
