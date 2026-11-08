<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\HolidayService\HolidayAdd;
use App\Services\Attendance\HolidayService\HolidayList;
use App\Services\Attendance\HolidayService\HolidayUpdate;
use App\Services\Attendance\HolidayService\HolidayDelete;

class HolidayController extends Controller
{
    protected $HolidayAdd;
    protected $HolidayList;
    protected $HolidayUpdate;
    protected $HolidayDelete;

    public function __construct(HolidayAdd $HolidayAdd, HolidayList $HolidayList, HolidayUpdate $HolidayUpdate, HolidayDelete $HolidayDelete)
    {
        $this->HolidayAdd = $HolidayAdd;
        $this->HolidayList = $HolidayList;
        $this->HolidayUpdate = $HolidayUpdate;
        $this->HolidayDelete = $HolidayDelete;
    }

    public function holiday_add(Request $request, $school_username)
    {
        return $this->HolidayAdd->handle($request, $school_username);
    }

    public function holiday(Request $request, $school_username)
    {
        return $this->HolidayList->handle($request, $school_username);
    }

    public function holiday_update(Request $request, $school_username, $id)
    {
        return $this->HolidayUpdate->handle($request, $school_username, $id);
    }

    public function holiday_delete(Request $request, $school_username, $id)
    {
        return $this->HolidayDelete->handle($request, $school_username, $id);
    }
}
