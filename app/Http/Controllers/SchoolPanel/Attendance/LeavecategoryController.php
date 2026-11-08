<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\LeavecategoryService\LeavecategoryAdd;
use App\Services\Attendance\LeavecategoryService\LeavecategoryList;
use App\Services\Attendance\LeavecategoryService\LeavecategoryUpdate;
use App\Services\Attendance\LeavecategoryService\LeavecategoryDelete;

class LeavecategoryController extends Controller
{
    protected $LeavecategoryAdd;
    protected $LeavecategoryList;
    protected $LeavecategoryUpdate;
    protected $LeavecategoryDelete;

    public function __construct(LeavecategoryAdd $LeavecategoryAdd, LeavecategoryList $LeavecategoryList, LeavecategoryUpdate $LeavecategoryUpdate, LeavecategoryDelete $LeavecategoryDelete)
    {
        $this->LeavecategoryAdd = $LeavecategoryAdd;
        $this->LeavecategoryList = $LeavecategoryList;
        $this->LeavecategoryUpdate = $LeavecategoryUpdate;
        $this->LeavecategoryDelete = $LeavecategoryDelete;
    }

    public function leavecategory_add(Request $request, $school_username)
    {
        return $this->LeavecategoryAdd->handle($request, $school_username);
    }

    public function leavecategory(Request $request, $school_username)
    {
        return $this->LeavecategoryList->handle($request, $school_username);
    }

    public function leavecategory_update(Request $request, $school_username, $id)
    {
        return $this->LeavecategoryUpdate->handle($request, $school_username, $id);
    }

    public function leavecategory_delete(Request $request, $school_username, $id)
    {
        return $this->LeavecategoryDelete->handle($request, $school_username, $id);
    }
}
