<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\SubunitService\SubunitAdd;
use App\Services\Attendance\SubunitService\SubunitList;
use App\Services\Attendance\SubunitService\SubunitUpdate;
use App\Services\Attendance\SubunitService\SubunitDelete;

class SubunitController extends Controller
{
    protected $SubunitAdd;
    protected $SubunitList;
    protected $SubunitUpdate;
    protected $SubunitDelete;

    public function __construct(SubunitAdd $SubunitAdd, SubunitList $SubunitList, SubunitUpdate $SubunitUpdate, SubunitDelete $SubunitDelete)
    {
        $this->SubunitAdd = $SubunitAdd;
        $this->SubunitList = $SubunitList;
        $this->SubunitUpdate = $SubunitUpdate;
        $this->SubunitDelete = $SubunitDelete;
    }

    public function subunit_add(Request $request, $school_username)
    {
        return $this->SubunitAdd->handle($request, $school_username);
    }

    public function subunit(Request $request, $school_username)
    {
        return $this->SubunitList->handle($request, $school_username);
    }

    public function subunit_update(Request $request, $school_username, $id)
    {
        return $this->SubunitUpdate->handle($request, $school_username, $id);
    }

    public function subunit_delete(Request $request, $school_username, $id)
    {
        return $this->SubunitDelete->handle($request, $school_username, $id);
    }
}
