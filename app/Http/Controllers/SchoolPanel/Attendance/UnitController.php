<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\UnitService\UnitAdd;
use App\Services\Attendance\UnitService\UnitList;
use App\Services\Attendance\UnitService\UnitUpdate;
use App\Services\Attendance\UnitService\UnitDelete;

class UnitController extends Controller
{
    protected $UnitAdd;
    protected $UnitList;
    protected $UnitUpdate;
    protected $UnitDelete;

    public function __construct(UnitAdd $UnitAdd, UnitList $UnitList, UnitUpdate $UnitUpdate, UnitDelete $UnitDelete)
    {
        $this->UnitAdd = $UnitAdd;
        $this->UnitList = $UnitList;
        $this->UnitUpdate = $UnitUpdate;
        $this->UnitDelete = $UnitDelete;
    }

    public function unit_add(Request $request, $school_username)
    {
        return $this->UnitAdd->handle($request, $school_username);
    }

    public function unit(Request $request, $school_username)
    {
        return $this->UnitList->handle($request, $school_username);
    }

    public function unit_update(Request $request, $school_username, $id)
    {
        return $this->UnitUpdate->handle($request, $school_username, $id);
    }

    public function unit_delete(Request $request, $school_username, $id)
    {
        return $this->UnitDelete->handle($request, $school_username, $id);
    }
}
