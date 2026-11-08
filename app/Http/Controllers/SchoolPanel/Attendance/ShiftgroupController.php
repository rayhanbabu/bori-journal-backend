<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\ShiftgroupService\ShiftgroupAdd;
use App\Services\Attendance\ShiftgroupService\ShiftgroupList;
use App\Services\Attendance\ShiftgroupService\ShiftgroupUpdate;
use App\Services\Attendance\ShiftgroupService\ShiftgroupDelete;

class ShiftgroupController extends Controller
{
    protected $ShiftgroupAdd;
    protected $ShiftgroupList;
    protected $ShiftgroupUpdate;
    protected $ShiftgroupDelete;

    public function __construct(ShiftgroupAdd $ShiftgroupAdd, ShiftgroupList $ShiftgroupList, ShiftgroupUpdate $ShiftgroupUpdate, ShiftgroupDelete $ShiftgroupDelete)
    {
        $this->ShiftgroupAdd = $ShiftgroupAdd;
        $this->ShiftgroupList = $ShiftgroupList;
        $this->ShiftgroupUpdate = $ShiftgroupUpdate;
        $this->ShiftgroupDelete = $ShiftgroupDelete;
    }

    public function shiftgroup_add(Request $request, $school_username)
    {
        return $this->ShiftgroupAdd->handle($request, $school_username);
    }

    public function shiftgroup(Request $request, $school_username)
    {
        return $this->ShiftgroupList->handle($request, $school_username);
    }

    public function shiftgroup_update(Request $request, $school_username, $id)
    {
        return $this->ShiftgroupUpdate->handle($request, $school_username, $id);
    }

    public function shiftgroup_delete(Request $request, $school_username, $id)
    {
        return $this->ShiftgroupDelete->handle($request, $school_username, $id);
    }
}
