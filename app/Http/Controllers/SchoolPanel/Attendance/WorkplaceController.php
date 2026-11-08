<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Attendance\WorkplaceService\WorkplaceAdd;
use App\Services\Attendance\WorkplaceService\WorkplaceList;
use App\Services\Attendance\WorkplaceService\WorkplaceUpdate;
use App\Services\Attendance\WorkplaceService\WorkplaceDelete;

class WorkplaceController extends Controller
{
    protected $WorkplaceAdd;
    protected $WorkplaceList;
    protected $WorkplaceUpdate;
    protected $WorkplaceDelete;

    public function __construct(WorkplaceAdd $WorkplaceAdd, WorkplaceList $WorkplaceList, WorkplaceUpdate $WorkplaceUpdate, WorkplaceDelete $WorkplaceDelete)
    {
        $this->WorkplaceAdd = $WorkplaceAdd;
        $this->WorkplaceList = $WorkplaceList;
        $this->WorkplaceUpdate = $WorkplaceUpdate;
        $this->WorkplaceDelete = $WorkplaceDelete;
    }

    public function workplace_add(Request $request, $school_username)
    {
        return $this->WorkplaceAdd->handle($request, $school_username);
    }

    public function workplace(Request $request, $school_username)
    {
        return $this->WorkplaceList->handle($request, $school_username);
    }

    public function workplace_update(Request $request, $school_username, $id)
    {
        return $this->WorkplaceUpdate->handle($request, $school_username, $id);
    }

    public function workplace_delete(Request $request, $school_username, $id)
    {
        return $this->WorkplaceDelete->handle($request, $school_username, $id);
    }
}
