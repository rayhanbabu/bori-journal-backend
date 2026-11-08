<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\WeekendService\WeekendAdd;
use App\Services\Attendance\WeekendService\WeekendList;
use App\Services\Attendance\WeekendService\WeekendUpdate;
use App\Services\Attendance\WeekendService\WeekendDelete;

class WeekendController extends Controller
{
    protected $WeekendAdd;
    protected $WeekendList;
    protected $WeekendUpdate;
    protected $WeekendDelete;

    public function __construct(WeekendAdd $WeekendAdd, WeekendList $WeekendList, WeekendUpdate $WeekendUpdate, WeekendDelete $WeekendDelete)
    {
        $this->WeekendAdd = $WeekendAdd;
        $this->WeekendList = $WeekendList;
        $this->WeekendUpdate = $WeekendUpdate;
        $this->WeekendDelete = $WeekendDelete;
    }

    public function weekend_add(Request $request, $school_username)
    {
        return $this->WeekendAdd->handle($request, $school_username);
    }

    public function weekend(Request $request, $school_username)
    {
        return $this->WeekendList->handle($request, $school_username);
    }

    public function weekend_update(Request $request, $school_username, $id)
    {
        return $this->WeekendUpdate->handle($request, $school_username, $id);
    }

    public function weekend_delete(Request $request, $school_username, $id)
    {
        return $this->WeekendDelete->handle($request, $school_username, $id);
    }
}
