<?php

namespace App\Http\Controllers\SchoolPanel\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Employee\EmployeefileService\EmployeefileAdd;
use App\Services\Employee\EmployeefileService\EmployeefileList;
use App\Services\Employee\EmployeefileService\EmployeefileUpdate;
use App\Services\Employee\EmployeefileService\EmployeefileDelete;

class EmployeefileController extends Controller
{
    protected $EmployeefileAdd;
    protected $EmployeefileList;
    protected $EmployeefileUpdate;
    protected $EmployeefileDelete;

    public function __construct(
        EmployeefileAdd $EmployeefileAdd,
        EmployeefileList $EmployeefileList,
        EmployeefileUpdate $EmployeefileUpdate,
        EmployeefileDelete $EmployeefileDelete
    ) {
        $this->EmployeefileAdd = $EmployeefileAdd;
        $this->EmployeefileList = $EmployeefileList;
        $this->EmployeefileUpdate = $EmployeefileUpdate;
        $this->EmployeefileDelete = $EmployeefileDelete;
    }

    public function employeefile_add(Request $request, $school_username)
    {
        return $this->EmployeefileAdd->handle($request, $school_username);
    }

    public function employeefile(Request $request, $school_username)
    {
        return $this->EmployeefileList->handle($request, $school_username);
    }

    public function employeefile_update(Request $request, $school_username, $id)
    {
        return $this->EmployeefileUpdate->handle($request, $school_username, $id);
    }

    public function employeefile_delete(Request $request, $school_username, $id)
    {
        return $this->EmployeefileDelete->handle($request, $school_username, $id);
    }
}
